<?php
require_once __DIR__ . '/security.php';

if ($currentUser['role'] !== 'admin') {
    http_response_code(403);
    die(json_encode(['error' => 'Acceso denegado']));
}

header('Content-Type: application/json');

$conversionsDir = __DIR__ . '/.conversions';
if (!is_dir($conversionsDir)) {
    @mkdir($conversionsDir, 0700, true);
}

$action = $_GET['action'] ?? '';
$maxConcurrent = 2;

// --- LIST ---
if ($action === 'list') {
    processQueue($conversionsDir, $maxConcurrent);
    $conversions = [];
    $files = scandir($conversionsDir);
    foreach ($files as $f) {
        if (substr($f, -5) !== '.json') continue;
        $data = json_decode(file_get_contents($conversionsDir . '/' . $f), true);
        if ($data) {
            if ($data['status'] === 'running') {
                $data['progress'] = updateConversionProgress($conversionsDir, $data, $maxConcurrent);
            }
            $conversions[] = $data;
        }
    }
    usort($conversions, function ($a, $b) {
        return ($b['startedAt'] ?? 0) - ($a['startedAt'] ?? 0);
    });
    echo json_encode($conversions);
    exit;
}

// --- STATUS ---
if ($action === 'status') {
    $id = preg_replace('/[^a-f0-9]/', '', $_GET['id'] ?? '');
    if (!$id) {
        http_response_code(400);
        die(json_encode(['error' => 'ID requerido']));
    }
    $path = $conversionsDir . '/' . $id . '.json';
    if (!file_exists($path)) {
        http_response_code(404);
        die(json_encode(['error' => 'Conversión no encontrada']));
    }
    $data = json_decode(file_get_contents($path), true);
    if ($data['status'] === 'running') {
        $data['progress'] = updateConversionProgress($conversionsDir, $data, $maxConcurrent);
    }
    echo json_encode($data);
    exit;
}

// --- GENERATE TOKEN ---
if ($action === 'gentoken') {
    $file = $_GET['file'] ?? '';
    if (empty($file)) {
        http_response_code(400);
        die(json_encode(['error' => 'Archivo requerido']));
    }
    $token = tokenGenerate($file);
    echo json_encode(['token' => $token]);
    exit;
}

// --- DELETE ---
if ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die(json_encode(['error' => 'Método no permitido']));
    }
    $id = preg_replace('/[^a-f0-9]/', '', $_POST['id'] ?? '');
    if (!$id) {
        http_response_code(400);
        die(json_encode(['error' => 'ID requerido']));
    }
    @unlink($conversionsDir . '/' . $id . '.json');
    @unlink($conversionsDir . '/' . $id . '.log');
    echo json_encode(['ok' => true]);
    exit;
}

// --- CANCEL ---
if ($action === 'cancel') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die(json_encode(['error' => 'Método no permitido']));
    }
    $id = preg_replace('/[^a-f0-9]/', '', $_POST['id'] ?? '');
    if (!$id) {
        http_response_code(400);
        die(json_encode(['error' => 'ID requerido']));
    }
    $path = $conversionsDir . '/' . $id . '.json';
    if (!file_exists($path)) {
        http_response_code(404);
        die(json_encode(['error' => 'Conversión no encontrada']));
    }
    $data = json_decode(file_get_contents($path), true);
    if ($data['status'] === 'running') {
        $pid = $data['pid'] ?? 0;
        if ($pid > 0 && file_exists("/proc/$pid")) {
            exec("kill $pid 2>/dev/null");
        }
        $outputPath = '';
        if (!empty($data['outputRelative'])) {
            $validated = validatePath(__DIR__, $data['outputRelative']);
            $outputPath = $validated['path'];
        }
        if (!empty($outputPath) && file_exists($outputPath)) {
            @unlink($outputPath);
        }
    }
    $data['status'] = 'failed';
    $data['error'] = 'Cancelada por el usuario';
    $data['completedAt'] = time();
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    @unlink($conversionsDir . '/' . $id . '.log');
    processQueue($conversionsDir, $maxConcurrent);
    echo json_encode(['ok' => true, 'status' => 'cancelled']);
    exit;
}

// --- START ---
if ($action === 'start') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die(json_encode(['error' => 'Método no permitido']));
    }

    $token = $_POST['csrf_token'] ?? '';
    if (!csrfVerify($token)) {
        http_response_code(403);
        die(json_encode(['error' => 'Token CSRF inválido']));
    }

    $root = __DIR__;
    $relativeFile = $_POST['file'] ?? '';
    if (empty($relativeFile)) {
        http_response_code(400);
        die(json_encode(['error' => 'Archivo requerido']));
    }

    $validated = validatePath($root, $relativeFile);
    $inputFile = $validated['path'];
    if (!file_exists($inputFile) || !is_file($inputFile)) {
        http_response_code(400);
        die(json_encode(['error' => 'Archivo no encontrado']));
    }

    $fileBase = pathinfo($relativeFile, PATHINFO_FILENAME);
    if (substr($fileBase, -4) === '_web') {
        http_response_code(400);
        die(json_encode(['error' => 'Este archivo ya es una conversión web']));
    }

    $existing = scandir($conversionsDir);
    foreach ($existing as $f) {
        if (substr($f, -5) !== '.json') continue;
        $data = json_decode(file_get_contents($conversionsDir . '/' . $f), true);
        if ($data && $data['inputRelative'] === $relativeFile && in_array($data['status'], ['running', 'pending'])) {
            http_response_code(409);
            $label = $data['status'] === 'running' ? 'en curso' : 'en cola';
            die(json_encode(['error' => 'Ya hay una conversión ' . $label . ' para este archivo', 'id' => $data['id']]));
        }
    }

    $dir = pathinfo($inputFile, PATHINFO_DIRNAME);
    $baseName = pathinfo($relativeFile, PATHINFO_FILENAME);
    $outputRelative = $baseName . '_web.mp4';
    $outputFile = $dir . '/' . $outputRelative;

    if (file_exists($outputFile)) {
        http_response_code(409);
        die(json_encode(['error' => 'El archivo ' . $outputRelative . ' ya existe. Bórralo primero si quieres reconvertir.']));
    }

    $escapedInput = escapeshellarg($inputFile);
    $durationCmd = "ffprobe -v error -show_entries format=duration -of csv=p=0 $escapedInput 2>/dev/null";
    $totalDuration = floatval(trim(shell_exec($durationCmd)));

    $id = substr(md5($relativeFile . microtime()), 0, 12);

    $statusData = [
        'id' => $id,
        'input' => basename($inputFile),
        'inputRelative' => $relativeFile,
        'output' => $outputRelative,
        'outputRelative' => (dirname($relativeFile) !== '.' ? dirname($relativeFile) . '/' : '') . $outputRelative,
        'status' => 'pending',
        'progress' => 0,
        'pid' => 0,
        'totalDuration' => $totalDuration,
        'startedAt' => time(),
        'completedAt' => null,
        'error' => null,
    ];
    file_put_contents($conversionsDir . '/' . $id . '.json', json_encode($statusData, JSON_PRETTY_PRINT), LOCK_EX);

    $status = processQueue($conversionsDir, $maxConcurrent);

    $finalStatus = 'pending';
    $updated = json_decode(file_get_contents($conversionsDir . '/' . $id . '.json'), true);
    if ($updated && $updated['status'] === 'running') {
        $finalStatus = 'running';
    }

    echo json_encode(['id' => $id, 'status' => $finalStatus]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Acción no válida']);

function processQueue($conversionsDir, $maxConcurrent) {
    $files = scandir($conversionsDir);
    $running = 0;
    $pending = [];

    foreach ($files as $f) {
        if (substr($f, -5) !== '.json') continue;
        $data = json_decode(file_get_contents($conversionsDir . '/' . $f), true);
        if (!$data) continue;
        if ($data['status'] === 'running') $running++;
        elseif ($data['status'] === 'pending') $pending[] = $data;
    }

    usort($pending, function ($a, $b) {
        return ($a['startedAt'] ?? 0) - ($b['startedAt'] ?? 0);
    });

    $started = 0;
    while ($running < $maxConcurrent && count($pending) > 0) {
        $job = array_shift($pending);
        $id = $job['id'];

        $dir = dirname($job['inputRelative']);
        $outputFile = __DIR__ . '/' . ($dir !== '.' ? $dir . '/' : '') . $job['output'];
        $logFile = $conversionsDir . '/' . $id . '.log';

        $escapedInput = escapeshellarg(__DIR__ . '/' . $job['inputRelative']);
        $escapedOutput = escapeshellarg($outputFile);
        $escapedLog = escapeshellarg($logFile);
        $cmd = "nohup ffmpeg -i $escapedInput -c:v libx264 -preset medium -crf 23 -c:a aac -movflags +faststart $escapedOutput >/dev/null 2> $escapedLog & echo $!";

        $pid = trim(shell_exec($cmd));

        $job['status'] = 'running';
        $job['pid'] = intval($pid);
        $job['progress'] = 0;
        file_put_contents($conversionsDir . '/' . $id . '.json', json_encode($job, JSON_PRETTY_PRINT), LOCK_EX);

        $running++;
        $started++;
    }

    return $started;
}

function updateConversionProgress($conversionsDir, $data, $maxConcurrent) {
    if ($data['totalDuration'] <= 0) return 0;

    $pid = $data['pid'] ?? 0;
    if ($pid > 0) {
        $running = file_exists("/proc/$pid");
        if (!$running) {
            $root = __DIR__;
            $validated = validatePath($root, $data['outputRelative'] ?? '');
            $outputPath = $validated['path'];
            if (file_exists($outputPath) && filesize($outputPath) > 0) {
                $data['status'] = 'completed';
                $data['progress'] = 100;
                $data['completedAt'] = time();
            } else {
                $data['status'] = 'failed';
                $data['progress'] = $data['progress'] ?? 0;
                $data['error'] = 'El proceso terminó inesperadamente';
            }
            file_put_contents($conversionsDir . '/' . $data['id'] . '.json', json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
            processQueue($conversionsDir, $maxConcurrent);
            return $data['progress'];
        }
    }

    $logPath = $conversionsDir . '/' . $data['id'] . '.log';
    if (!file_exists($logPath)) return $data['progress'] ?? 0;

    $log = file_get_contents($logPath);
    if (preg_match_all('/time=(\d+):(\d+):(\d+)\.(\d+)/', $log, $m, PREG_SET_ORDER)) {
        $lastMatch = end($m);
        $parsed = intval($lastMatch[1]) * 3600 + intval($lastMatch[2]) * 60 + intval($lastMatch[3]) + intval($lastMatch[4]) / 100;
        $progress = min(99, round(($parsed / $data['totalDuration']) * 100));
        if ($progress > ($data['progress'] ?? 0)) {
            $data['progress'] = $progress;
            file_put_contents($conversionsDir . '/' . $data['id'] . '.json', json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    return $data['progress'] ?? 0;
}
