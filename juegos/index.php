<?php
// Juegos/index.php
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Colección de Juegos</title>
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

        .menu-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 1000px;
            width: 100%;
            text-align: center;
        }

        h1 {
            color: #333;
            margin-bottom: 20px;
            font-size: 3em;
        }

        .subtitle {
            color: #666;
            margin-bottom: 40px;
            font-size: 1.2em;
        }

        .games-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .game-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 15px;
            padding: 30px;
            text-decoration: none;
            color: #333;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .game-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .game-icon {
            font-size: 5em;
            margin-bottom: 20px;
        }

        .game-title {
            font-size: 1.8em;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .game-description {
            color: #666;
            margin-bottom: 20px;
        }

        .game-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            color: #888;
            font-size: 0.9em;
        }

        .footer {
            margin-top: 40px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="menu-container">
        <h1>🎮 Colección de Juegos</h1>
        <p class="subtitle">Selecciona un juego para comenzar</p>

        <div class="games-grid">
            <a href="zip.php" class="game-card">
                <div class="game-icon">🔗</div>
                <div class="game-title">Zip Game</div>
                <div class="game-description">Conecta los números en orden en un panel 8x8. Dibuja caminos con el ratón.</div>
                <div class="game-stats">
                    <span>🎯 3 dificultades</span>
                    <span>⏱️ Temporizador</span>
                </div>
            </a>

            <a href="marcianitos.php" class="game-card">
                <div class="game-icon">👾</div>
                <div class="game-title">Marcianitos</div>
                <div class="game-description">Space Invaders clásico. Defiende la Tierra de la invasión alienígena.</div>
                <div class="game-stats">
                    <span>💥 4 niveles</span>
                    <span>❤️ 3 vidas</span>
                </div>
            </a>
        </div>

        <div class="footer">
            <p>© 2024 - Todos los juegos son gratuitos</p>
        </div>
    </div>
</body>

</html>