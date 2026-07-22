<?php
header('Content-Type: application/json');
header('Cache-Control: public, max-age=86400');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
if (empty($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing query parameter q']);
    exit;
}

$cacheDir = __DIR__ . '/.imdb_cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

function imdbCacheGet($key) {
    global $cacheDir;
    $file = $cacheDir . '/' . $key . '.json';
    if (!file_exists($file)) return null;
    $age = time() - filemtime($file);
    if ($age > 86400 * 30) { unlink($file); return null; }
    return json_decode(file_get_contents($file), true);
}

function imdbCacheSet($key, $data) {
    global $cacheDir;
    $file = $cacheDir . '/' . $key . '.json';
    file_put_contents($file, json_encode($data), LOCK_EX);
}

function imdbCleanQuery($name) {
    $q = $name;
    if (preg_match('/\.[a-z0-9]{2,4}$/i', $q)) {
        $q = preg_replace('/\.[a-z0-9]{2,4}$/i', '', $q);
    }
    $q = preg_replace('/\[.*?\]/', ' ', $q);
    $q = preg_replace('/\(.*?\)/', ' ', $q);
    $q = preg_replace('/\b(1080p|720p|480p|4k|2160p|hdrip|brrip|dvdrip|webrip|webdl|hdtv|bluray|ac3|dts|x264|x265|hevc|aac|flac|mp3|subspanish|spanish|espanol|latino|dual|extended|unrated|directors.?cut|remux|bdrip|hdrip)\b/i', ' ', $q);
    $q = preg_replace('/[._\-]+/u', ' ', $q);
    $q = preg_replace('/[^\p{L}\p{N}\s]/u', '', $q);
    $q = preg_replace('/\s+/', ' ', trim($q));
    return $q;
}

$cleanQuery = imdbCleanQuery($query);
if (empty($cleanQuery)) {
    echo json_encode(['found' => false]);
    exit;
}

$ctx = stream_context_create([
    'http' => [
        'timeout' => 5,
        'follow_location' => true,
        'ignore_errors' => true,
        'header' => "Accept: application/json\r\nUser-Agent: Mozilla/5.0\r\n"
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false
    ]
]);

$cacheKey = md5(strtolower($cleanQuery));
$cached = imdbCacheGet($cacheKey);
if ($cached !== null) {
    if (isset($cached['plot']) || empty($cached['imdb_id'])) {
        echo json_encode($cached);
        exit;
    }
    // Cache existente sin datos de OMDb — reobtener solo OMDb
    $omdbUrl = "https://www.omdbapi.com/?i=" . $cached['imdb_id'] . "&apikey=35c00561&plot=full";
    $omdbResponse = @file_get_contents($omdbUrl, false, $ctx);
    if ($omdbResponse !== false) {
        $omdbData = json_decode($omdbResponse, true);
        if (!empty($omdbData['Response']) && $omdbData['Response'] === 'True') {
            $cached['plot'] = $omdbData['Plot'] ?? '';
            $cached['rating'] = $omdbData['imdbRating'] ?? '';
            $cached['genre'] = $omdbData['Genre'] ?? '';
            $cached['runtime'] = $omdbData['Runtime'] ?? '';

            if (!empty($cached['plot'])) {
                $plotToTranslate = substr($cached['plot'], 0, 500);
                $mmUrl = "https://api.mymemory.translated.net/get?q=" . rawurlencode($plotToTranslate) . "&langpair=en|ca";
                $mmResponse = @file_get_contents($mmUrl, false, $ctx);
                if ($mmResponse !== false) {
                    $mmData = json_decode($mmResponse, true);
                    if (!empty($mmData['responseData']['translatedText'])) {
                        $cached['plot'] = $mmData['responseData']['translatedText'];
                    }
                }
            }

            imdbCacheSet($cacheKey, $cached);
        }
    }
    echo json_encode($cached);
    exit;
}

$encodedQuery = rawurlencode($cleanQuery);
$firstLetter = strtolower($cleanQuery[0]);
if (!preg_match('/[a-z0-9]/', $firstLetter)) {
    $firstLetter = 'a';
}

$url = "https://v2.sg.media-imdb.com/suggestion/{$firstLetter}/{$encodedQuery}.json";

$response = @file_get_contents($url, false, $ctx);
$meta = isset($http_response_header) ? $http_response_header : [];
$httpCode = 0;
if (!empty($meta[0])) {
    preg_match('/\s(\d{3})\s/', $meta[0], $m);
    $httpCode = isset($m[1]) ? (int)$m[1] : 0;
}

if ($httpCode !== 200 || $response === false) {
    $result = ['found' => false];
    imdbCacheSet($cacheKey, $result);
    echo json_encode($result);
    exit;
}

$data = json_decode($response, true);
if (!isset($data['d']) || empty($data['d'])) {
    $result = ['found' => false];
    imdbCacheSet($cacheKey, $result);
    echo json_encode($result);
    exit;
}

$movie = null;
foreach ($data['d'] as $item) {
    if (isset($item['q']) && in_array($item['q'], ['feature', 'movie', 'tvMovie'])) {
        $movie = $item;
        break;
    }
}
if (!$movie && !empty($data['d'])) {
    $movie = $data['d'][0];
}

$result = [
    'found' => true,
    'title' => $movie['l'] ?? '',
    'year' => $movie['y'] ?? null,
    'poster' => $movie['i']['imageUrl'] ?? null,
    'imdb_id' => $movie['id'] ?? null,
    'imdb_url' => isset($movie['id']) ? 'https://www.imdb.com/title/' . $movie['id'] : null
];

// Obtener detalles adicionales desde OMDb (plot, rating, etc.)
if (!empty($result['imdb_id'])) {
    $omdbUrl = "https://www.omdbapi.com/?i=" . $result['imdb_id'] . "&apikey=35c00561&plot=full";
    $omdbResponse = @file_get_contents($omdbUrl, false, $ctx);
    if ($omdbResponse !== false) {
        $omdbData = json_decode($omdbResponse, true);
        if (!empty($omdbData['Response']) && $omdbData['Response'] === 'True') {
            $result['plot'] = $omdbData['Plot'] ?? '';
            $result['rating'] = $omdbData['imdbRating'] ?? '';
            $result['genre'] = $omdbData['Genre'] ?? '';
            $result['runtime'] = $omdbData['Runtime'] ?? '';
            $result['year'] = $omdbData['Year'] ?? $result['year'];

            // Traducir el resumen al català via MyMemory
            if (!empty($result['plot'])) {
                $plotToTranslate = substr($result['plot'], 0, 500);
                $mmUrl = "https://api.mymemory.translated.net/get?q=" . rawurlencode($plotToTranslate) . "&langpair=en|ca";
                $mmResponse = @file_get_contents($mmUrl, false, $ctx);
                if ($mmResponse !== false) {
                    $mmData = json_decode($mmResponse, true);
                    if (!empty($mmData['responseData']['translatedText'])) {
                        $result['plot'] = $mmData['responseData']['translatedText'];
                    }
                }
            }
        }
    }
}

imdbCacheSet($cacheKey, $result);
echo json_encode($result);
