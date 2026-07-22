<?php
// Juegos/zip.php
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zip Game - Number Link</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .game-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 800px;
            width: 100%;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 10px;
            font-size: 2.5em;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 1.1em;
        }

        .game-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 10px;
        }

        .current-number {
            font-size: 1.2em;
            color: #333;
            font-weight: bold;
        }

        .current-number span {
            color: #667eea;
            font-size: 1.4em;
            margin-left: 5px;
        }

        .timer {
            font-size: 1.2em;
            color: #333;
            font-weight: bold;
        }

        .board {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 4px;
            background: #333;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .cell {
            aspect-ratio: 1;
            background: white;
            border: 2px solid #ddd;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2em;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .cell:hover {
            transform: scale(1.05);
            z-index: 10;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .cell.selected {
            border: 3px solid #4CAF50;
            transform: scale(0.98);
        }

        .cell.number-1 {
            background: #FFB6C1;
            color: #8B0000;
        }

        .cell.number-2 {
            background: #87CEEB;
            color: #00008B;
        }

        .cell.number-3 {
            background: #98FB98;
            color: #006400;
        }

        .cell.number-4 {
            background: #FFD700;
            color: #8B4513;
        }

        .cell.number-5 {
            background: #DDA0DD;
            color: #4B0082;
        }

        .cell.number-6 {
            background: #FFA07A;
            color: #B22222;
        }

        .cell.connected {
            opacity: 0.9;
            background-size: cover;
        }

        .cell.connected::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.3);
            pointer-events: none;
        }

        .controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        button {
            padding: 12px 24px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: bold;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        button:active {
            transform: translateY(0);
        }

        button.reset {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        button.check {
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
        }

        .message {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .scores-section {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
        }

        .scores-section h3 {
            color: #333;
            margin-bottom: 15px;
            text-align: center;
        }

        .scores-table {
            width: 100%;
            border-collapse: collapse;
        }

        .scores-table th,
        .scores-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .scores-table th {
            background: #667eea;
            color: white;
        }

        .scores-table tr:hover {
            background: #f5f5f5;
        }

        .save-score-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .save-score-form input {
            flex: 1;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .save-score-form input:focus {
            outline: none;
            border-color: #667eea;
        }

        .difficulty-selector {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 15px 0;
        }

        .difficulty-btn {
            padding: 8px 16px;
            background: #e0e0e0;
            color: #333;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .difficulty-btn.active {
            background: #667eea;
            color: white;
        }

        .difficulty-btn:hover {
            background: #764ba2;
            color: white;
        }
    </style>
</head>

<body>
    <div class="game-container">
        <h1>🎮 Zip Game</h1>
        <p class="subtitle">Conecta los números en orden - Panel 8x8</p>

        <div class="game-info">
            <div class="current-number">
                🔢 Número actual: <span id="currentNumber">1</span>
            </div>
            <div class="timer">
                ⏱️ Tiempo: <span id="timer">00:00</span>
            </div>
        </div>

        <div class="difficulty-selector">
            <button class="difficulty-btn active" onclick="setDifficulty('easy')">Fácil</button>
            <button class="difficulty-btn" onclick="setDifficulty('medium')">Medio</button>
            <button class="difficulty-btn" onclick="setDifficulty('hard')">Difícil</button>
        </div>

        <div id="board" class="board"></div>

        <!-- Reemplaza la sección de controles en zip.php con esta versión -->
        <div class="controls">
            <button onclick="checkSolution()" class="check">✓ Verificar</button>
            <button onclick="undoLastMove()" class="reset">↩ Deshacer</button>
            <button onclick="resetGame()" class="reset">↺ Reiniciar</button>
            <button onclick="generateNewPuzzle()">🎲 Nuevo puzzle</button>
            <button onclick="showHint()">💡 Pista</button>
        </div>
        <div id="message" class="message"></div>

        <div class="scores-section">
            <h3>🏆 Mejores Puntuaciones</h3>
            <table class="scores-table" id="scoresTable">
                <thead>
                    <tr>
                        <th>Jugador</th>
                        <th>Tiempo</th>
                        <th>Movimientos</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody id="scoresBody">
                    <tr>
                        <td colspan="4">Cargando puntuaciones...</td>
                    </tr>
                </tbody>
            </table>

            <div class="save-score-form" id="saveScoreForm" style="display: none;">
                <input type="text" id="playerName" placeholder="Tu nombre" maxlength="20">
                <button onclick="saveScore()">💾 Guardar puntuación</button>
            </div>
        </div>
    </div>

    <!-- Cargar el archivo JavaScript desde assets/js/ -->
    <script src="assets/js/game.js"></script>
    <script>
        // Inicializar el juego cuando carga la página
        document.addEventListener('DOMContentLoaded', () => {
            initializeGame();
            loadScores();
            startTimer();
        });
    </script>
</body>

</html>