<?php
// Juegos/marcianitos.php
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marcianitos - Space Invaders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Rajdhani:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/marcianitos.css">
</head>

<body>
    <div class="stars-bg"></div>
    <div class="game-container">
        <a href="index.php" class="back-button">
            <span class="icon">←</span> Volver al menú
        </a>

        <h1>MARCIANITOS</h1>

        <div class="game-info">
            <div class="info-item score-container">
                <span class="label">SCORE</span>
                <span id="score" class="value">000000</span>
            </div>
            <div class="info-item level-container">
                <span class="label">LEVEL</span>
                <span id="level" class="value">1</span>
            </div>
            <div class="info-item lives-container">
                <span class="label">LIVES</span>
                <div id="lives-icons" class="lives-icons">
                    <span class="heart">❤️</span>
                    <span class="heart">❤️</span>
                    <span class="heart">❤️</span>
                </div>
                <span id="lives" style="display:none">3</span>
            </div>
        </div>

        <div class="canvas-wrapper">
            <div class="crt-overlay"></div>
            <div class="scanlines"></div>
            <canvas id="gameCanvas" width="800" height="600"></canvas>
            <div id="startMessage" class="overlay-message">
                <div class="glitch-text" data-text="SPACE INVADERS">SPACE INVADERS</div>
                <p>PRESS START TO DEFEND EARTH</p>
                <button onclick="startGame()" class="pulse-button">START MISSION</button>
            </div>
            <div id="message" class="message"></div>
        </div>

        <div class="instructions">
            <h3>📝 Instrucciones</h3>
            <p><kbd>←</kbd> <kbd>→</kbd> - Mover la nave</p>
            <p><kbd>Espacio</kbd> - Disparar</p>
            <p><kbd>P</kbd> - Pausar/Reanudar</p>
            <p>💥 Destruye todos los marcianitos para pasar de nivel</p>
            <p>🛡️ Los marcianitos se vuelven más rápidos cada nivel</p>
        </div>

        <div class="scores-section">
            <h3>🏆 Mejores Puntuaciones</h3>
            <table class="scores-table" id="scoresTable">
                <thead>
                    <tr>
                        <th>Jugador</th>
                        <th>Puntuación</th>
                        <th>Nivel</th>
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

    <div class="game-over" id="gameOver">
        <h2>GAME OVER</h2>
        <p>Puntuación final: <span id="finalScore">0</span></p>
        <p>Nivel alcanzado: <span id="finalLevel">1</span></p>
        <button onclick="resetGame()">Jugar de nuevo</button>
    </div>

    <script src="assets/js/marcianitos.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            loadScores();
        });
    </script>
</body>

</html>