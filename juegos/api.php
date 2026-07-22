<?php
// Juegos/api.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

class GameAPI
{
    private $dataDir = 'data/';

    public function __construct()
    {
        if (!file_exists($this->dataDir)) {
            mkdir($this->dataDir, 0777, true);
        }
    }

    private function getFilePath($game)
    {
        $game = preg_replace('/[^a-z0-9_-]/', '', strtolower($game));
        return $this->dataDir . $game . '_scores.json';
    }

    public function handleRequest()
    {
        $method = $_SERVER['REQUEST_METHOD'];

        switch ($method) {
            case 'GET':
                $this->getScores();
                break;
            case 'POST':
                $this->saveScore();
                break;
            case 'OPTIONS':
                http_response_code(200);
                break;
            default:
                http_response_code(405);
                echo json_encode(['error' => 'Método no permitido']);
        }
    }

    private function getScores()
    {
        $game = isset($_GET['game']) ? $_GET['game'] : 'zip';
        $filePath = $this->getFilePath($game);

        if (file_exists($filePath)) {
            $scores = json_decode(file_get_contents($filePath), true);

            // Ordenar según el juego
            if ($game === 'zip') {
                usort($scores, function ($a, $b) {
                    return $a['time'] - $b['time'];
                });
            } else {
                usort($scores, function ($a, $b) {
                    return $b['score'] - $a['score']; // Mayor puntuación mejor
                });
            }

            echo json_encode(array_slice($scores, 0, 10));
        } else {
            echo json_encode([]);
        }
    }

    private function saveScore()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $game = isset($data['game']) ? $data['game'] : 'zip';
        $filePath = $this->getFilePath($game);

        if (!isset($data['playerName'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Nombre de jugador requerido']);
            return;
        }

        $playerName = substr(trim($data['playerName']), 0, 20);
        $newScore = [
            'playerName' => htmlspecialchars($playerName),
            'date' => date('Y-m-d H:i:s')
        ];

        // Validar y añadir datos específicos del juego
        if ($game === 'zip') {
            if (!isset($data['time']) || !isset($data['moves'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Datos de Zip incompletos']);
                return;
            }
            $newScore['time'] = intval($data['time']);
            $newScore['moves'] = intval($data['moves']);
        } else {
            if (!isset($data['score']) || !isset($data['level'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Datos de juego incompletos']);
                return;
            }
            $newScore['score'] = intval($data['score']);
            $newScore['level'] = intval($data['level']);
        }

        $scores = [];
        if (file_exists($filePath)) {
            $scores = json_decode(file_get_contents($filePath), true);
            if (!is_array($scores)) $scores = [];
        }

        $scores[] = $newScore;

        // Ordenar y limitar
        if ($game === 'zip') {
            usort($scores, function ($a, $b) {
                return $a['time'] - $b['time'];
            });
        } else {
            usort($scores, function ($a, $b) {
                return $b['score'] - $a['score'];
            });
        }

        $scores = array_slice($scores, 0, 10);
        file_put_contents($filePath, json_encode($scores, JSON_PRETTY_PRINT));

        echo json_encode([
            'success' => true,
            'scores' => $scores
        ]);
    }
}

$api = new GameAPI();
$api->handleRequest();
