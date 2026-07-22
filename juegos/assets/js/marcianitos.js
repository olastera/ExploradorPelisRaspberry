// Juegos/assets/js/marcianitos.js

class SpaceInvaders {
    constructor() {
        this.canvas = document.getElementById('gameCanvas');
        this.ctx = this.canvas.getContext('2d');

        // Dimensiones
        this.canvasWidth = 800;
        this.canvasHeight = 600;

        // Jugador - Nave mejorada
        this.player = {
            x: this.canvasWidth / 2 - 30,
            y: this.canvasHeight - 70,
            width: 60,
            height: 40,
            speed: 7,
            lives: 3
        };

        // Balas
        this.bullets = [];
        this.bulletSpeed = 7;
        this.bulletWidth = 4;
        this.bulletHeight = 12;
        this.lastShot = 0;
        this.shootCooldown = 300;

        // Enemigos - Marcianos mejorados
        this.enemies = [];
        this.enemyRows = 5;
        this.enemyCols = 8;
        this.enemyWidth = 50;
        this.enemyHeight = 40;
        this.enemySpacing = 15;
        this.enemySpeed = 0.8;
        this.enemyDirection = 1;
        this.enemyMoveDown = 25;

        // Balas enemigas
        this.enemyBullets = [];
        this.enemyBulletSpeed = 4;
        this.lastEnemyShoot = 0;
        this.enemyShootInterval = 800;

        // Obstáculos
        this.obstacles = [];

        // Puntuación
        this.score = 0;
        this.level = 1;

        // Estado del juego
        this.isRunning = false;
        this.isPaused = false;
        this.gameOver = false;

        // Controles
        this.keys = {};

        // Animation frame
        this.animationFrame = null;

        // Animación de marcianos
        this.enemyAnimationFrame = 0;
        this.enemyAnimationSpeed = 10;

        // Partículas y efectos
        this.particles = [];
        this.shakeTime = 0;
        this.stars = [];
        this.createStars();

        // Power-ups
        this.powerUps = [];
        this.lastPowerUp = 0;

        this.setupControls();
        this.createObstacles();
        this.createEnemies();

        // Mostrar mensaje inicial
        document.getElementById('startMessage').style.display = 'flex';
    }

    createStars() {
        this.stars = [];
        for (let i = 0; i < 150; i++) {
            this.stars.push({
                x: Math.random() * this.canvasWidth,
                y: Math.random() * this.canvasHeight,
                size: Math.random() * 2 + 0.5,
                speed: Math.random() * 3 + 0.5,
                color: Math.random() > 0.8 ? '#4ecdc4' : '#fff'
            });
        }
    }

    createParticles(x, y, color, count = 15) {
        for (let i = 0; i < count; i++) {
            this.particles.push({
                x: x,
                y: y,
                vx: (Math.random() - 0.5) * 10,
                vy: (Math.random() - 0.5) * 10,
                radius: Math.random() * 3 + 1,
                color: color,
                life: 1.0,
                decay: 0.02 + Math.random() * 0.03
            });
        }
    }

    shake(duration = 200, intensity = 10) {
        this.shakeTime = duration;
        this.canvas.parentElement.classList.add('screen-shake');

        // Efecto visual de daño
        if (intensity > 15) {
            this.canvas.parentElement.classList.add('damage');
        }

        setTimeout(() => {
            this.canvas.parentElement.classList.remove('screen-shake');
            this.canvas.parentElement.classList.remove('damage');
        }, duration);
    }

    createObstacles() {
        this.obstacles = [];
        for (let i = 0; i < 4; i++) {
            this.obstacles.push({
                x: 150 + i * 160,
                y: this.canvasHeight - 180,
                width: 90,
                height: 50,
                health: 4
            });
        }
    }

    createEnemies() {
        this.enemies = [];
        const startX = (this.canvasWidth - (this.enemyCols * (this.enemyWidth + this.enemySpacing))) / 2;

        const enemyTypes = [
            { color: '#ff6b6b', points: 30, shape: 'invader1' },
            { color: '#feca57', points: 20, shape: 'invader2' },
            { color: '#48dbfb', points: 20, shape: 'invader2' },
            { color: '#1dd1a1', points: 10, shape: 'invader3' },
            { color: '#ff9ff3', points: 10, shape: 'invader3' }
        ];

        for (let row = 0; row < this.enemyRows; row++) {
            for (let col = 0; col < this.enemyCols; col++) {
                const type = enemyTypes[row % enemyTypes.length];
                this.enemies.push({
                    x: startX + col * (this.enemyWidth + this.enemySpacing),
                    y: 50 + row * (this.enemyHeight + this.enemySpacing),
                    width: this.enemyWidth,
                    height: this.enemyHeight,
                    row: row,
                    col: col,
                    alive: true,
                    color: type.color,
                    points: type.points,
                    shape: type.shape,
                    animationOffset: Math.random() * Math.PI * 2
                });
            }
        }
    }

    drawEnemy(x, y, width, height, color, shape, animationPhase) {
        const ctx = this.ctx;
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        const size = width * 0.4;

        ctx.save();
        ctx.fillStyle = color;
        ctx.shadowColor = color;
        ctx.shadowBlur = 10;

        // Pequeña animación de flotación
        const floatOffset = Math.sin(animationPhase) * 3;

        if (shape === 'invader1') {
            // Marciano clásico de Space Invaders - Versión mejorada
            ctx.beginPath();

            // Cuerpo principal
            ctx.fillRect(x + 5, y + 10 + floatOffset, width - 10, height - 20);

            // Cabeza (antena)
            ctx.fillRect(x + width / 2 - 5, y + floatOffset, 10, 15);

            // Ojos grandes
            ctx.fillStyle = 'white';
            ctx.fillRect(x + 10, y + 15 + floatOffset, 8, 8);
            ctx.fillRect(x + width - 18, y + 15 + floatOffset, 8, 8);

            // Pupilas
            ctx.fillStyle = 'black';
            ctx.fillRect(x + 12, y + 17 + floatOffset, 4, 4);
            ctx.fillRect(x + width - 16, y + 17 + floatOffset, 4, 4);

            // Brazos
            ctx.fillStyle = color;
            ctx.fillRect(x - 5, y + 15 + floatOffset, 8, 5);
            ctx.fillRect(x + width - 3, y + 15 + floatOffset, 8, 5);

            // Piernas
            ctx.fillRect(x + 8, y + height - 10 + floatOffset, 8, 8);
            ctx.fillRect(x + width - 16, y + height - 10 + floatOffset, 8, 8);

        } else if (shape === 'invader2') {
            // Marciano mediano
            ctx.beginPath();

            // Cuerpo redondeado
            ctx.beginPath();
            ctx.ellipse(centerX, centerY - 5 + floatOffset, width / 3, height / 4, 0, 0, Math.PI * 2);
            ctx.fill();

            // Cabeza
            ctx.beginPath();
            ctx.ellipse(centerX, centerY - 15 + floatOffset, width / 4, height / 5, 0, 0, Math.PI * 2);
            ctx.fill();

            // Ojos
            ctx.fillStyle = 'white';
            ctx.beginPath();
            ctx.arc(centerX - 8, centerY - 18 + floatOffset, 4, 0, Math.PI * 2);
            ctx.arc(centerX + 8, centerY - 18 + floatOffset, 4, 0, Math.PI * 2);
            ctx.fill();

            // Pupilas
            ctx.fillStyle = 'black';
            ctx.beginPath();
            ctx.arc(centerX - 8, centerY - 18 + floatOffset, 2, 0, Math.PI * 2);
            ctx.arc(centerX + 8, centerY - 18 + floatOffset, 2, 0, Math.PI * 2);
            ctx.fill();

            // Tentáculos
            ctx.fillStyle = color;
            for (let i = 0; i < 3; i++) {
                ctx.fillRect(x + 10 + i * 10, y + height - 10 + floatOffset, 6, 8);
            }

        } else {
            // Marciano pequeño
            ctx.beginPath();

            // Cuerpo
            ctx.ellipse(centerX, centerY - 3 + floatOffset, width / 3, height / 3.5, 0, 0, Math.PI * 2);
            ctx.fill();

            // Ojos grandes
            ctx.fillStyle = 'white';
            ctx.beginPath();
            ctx.arc(centerX - 7, centerY - 8 + floatOffset, 5, 0, Math.PI * 2);
            ctx.arc(centerX + 7, centerY - 8 + floatOffset, 5, 0, Math.PI * 2);
            ctx.fill();

            // Pupilas
            ctx.fillStyle = 'black';
            ctx.beginPath();
            ctx.arc(centerX - 7, centerY - 8 + floatOffset, 2, 0, Math.PI * 2);
            ctx.arc(centerX + 7, centerY - 8 + floatOffset, 2, 0, Math.PI * 2);
            ctx.fill();

            // Antenas
            ctx.fillStyle = color;
            ctx.fillRect(centerX - 3, y - 5 + floatOffset, 2, 8);
            ctx.fillRect(centerX + 1, y - 5 + floatOffset, 2, 8);
        }

        ctx.restore();
    }

    drawPlayer() {
        const ctx = this.ctx;
        const x = this.player.x;
        const y = this.player.y;
        const width = this.player.width;
        const height = this.player.height;

        ctx.save();

        // Cuerpo principal de la nave
        ctx.fillStyle = '#4ecdc4';
        ctx.shadowColor = '#4ecdc4';
        ctx.shadowBlur = 15;

        // Cabina
        ctx.beginPath();
        ctx.ellipse(x + width / 2, y - 5, width / 4, height / 4, 0, 0, Math.PI * 2);
        ctx.fillStyle = '#a5f0e8';
        ctx.fill();

        // Alas
        ctx.fillStyle = '#45b7d1';
        ctx.beginPath();
        ctx.moveTo(x, y + height);
        ctx.lineTo(x + width / 2, y);
        ctx.lineTo(x + width, y + height);
        ctx.closePath();
        ctx.fill();

        // Detalles de las alas
        ctx.fillStyle = '#2e86ab';
        ctx.beginPath();
        ctx.moveTo(x + 10, y + height - 10);
        ctx.lineTo(x + width / 2, y + 20);
        ctx.lineTo(x + width - 10, y + height - 10);
        ctx.closePath();
        ctx.fill();

        // Motores
        ctx.fillStyle = '#ff6b6b';
        ctx.fillRect(x + 10, y + height - 5, 8, 8);
        ctx.fillRect(x + width - 18, y + height - 5, 8, 8);

        // Fuego del motor (animado)
        if (this.isRunning && !this.isPaused) {
            const fireSize = 5 + Math.sin(Date.now() * 0.02) * 2;
            ctx.fillStyle = '#ffa502';
            ctx.beginPath();
            ctx.moveTo(x + 18, y + height + 2);
            ctx.lineTo(x + width / 2, y + height + fireSize * 2);
            ctx.lineTo(x + width - 18, y + height + 2);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#ff6b6b';
            ctx.beginPath();
            ctx.moveTo(x + 20, y + height + 2);
            ctx.lineTo(x + width / 2, y + height + fireSize);
            ctx.lineTo(x + width - 20, y + height + 2);
            ctx.closePath();
            ctx.fill();
        }

        ctx.restore();
    }

    setupControls() {
        document.addEventListener('keydown', (e) => {
            this.keys[e.key] = true;

            if (e.key === ' ') {
                e.preventDefault();
                this.shoot();
            }

            if (e.key === 'p' || e.key === 'P') {
                this.togglePause();
            }
        });

        document.addEventListener('keyup', (e) => {
            this.keys[e.key] = false;
        });
    }

    shoot() {
        if (!this.isRunning || this.isPaused || this.gameOver) return;

        const now = Date.now();
        if (now - this.lastShot < this.shootCooldown) return;

        // Disparo desde la cabina
        this.bullets.push({
            x: this.player.x + this.player.width / 2 - this.bulletWidth / 2,
            y: this.player.y - 10,
            width: this.bulletWidth,
            height: this.bulletHeight
        });

        this.lastShot = now;
    }

    enemyShoot() {
        const aliveEnemies = this.enemies.filter(e => e.alive);
        if (aliveEnemies.length === 0) return;

        // Los enemigos de las primeras filas disparan más
        const weightedEnemies = [];
        aliveEnemies.forEach(enemy => {
            const weight = 5 - enemy.row; // Más peso para filas superiores
            for (let i = 0; i < weight; i++) {
                weightedEnemies.push(enemy);
            }
        });

        const randomEnemy = weightedEnemies[Math.floor(Math.random() * weightedEnemies.length)];

        this.enemyBullets.push({
            x: randomEnemy.x + randomEnemy.width / 2 - this.bulletWidth / 2,
            y: randomEnemy.y + randomEnemy.height,
            width: this.bulletWidth,
            height: this.bulletHeight
        });
    }

    update() {
        if (!this.isRunning || this.isPaused || this.gameOver) return;

        // Actualizar animación
        this.enemyAnimationFrame = (this.enemyAnimationFrame + 1) % (this.enemyAnimationSpeed * 2);

        // Mover jugador
        if (this.keys['ArrowLeft'] && this.player.x > 0) {
            this.player.x -= this.player.speed;
        }
        if (this.keys['ArrowRight'] && this.player.x < this.canvasWidth - this.player.width) {
            this.player.x += this.player.speed;
        }

        // Actualizar balas del jugador
        this.bullets = this.bullets.filter(bullet => {
            bullet.y -= this.bulletSpeed;
            return bullet.y > 0;
        });

        // Actualizar balas enemigas
        this.enemyBullets = this.enemyBullets.filter(bullet => {
            bullet.y += this.enemyBulletSpeed;
            return bullet.y < this.canvasHeight;
        });

        // Mover enemigos
        let edgeReached = false;
        this.enemies.forEach(enemy => {
            if (enemy.alive) {
                enemy.x += this.enemySpeed * this.enemyDirection;

                if (enemy.x <= 10 || enemy.x + enemy.width >= this.canvasWidth - 10) {
                    edgeReached = true;
                }
            }
        });

        if (edgeReached) {
            this.enemyDirection *= -1;
            this.enemies.forEach(enemy => {
                if (enemy.alive) {
                    enemy.y += this.enemyMoveDown;
                }
            });
            this.enemySpeed += 0.05;
        }

        // Disparo enemigo
        const now = Date.now();
        if (now - this.lastEnemyShoot > this.enemyShootInterval) {
            this.enemyShoot();
            this.lastEnemyShoot = now;
        }

        // Actualizar partículas
        this.particles = this.particles.filter(p => {
            p.x += p.vx;
            p.y += p.vy;
            p.life -= p.decay;
            return p.life > 0;
        });

        // Actualizar power-ups
        this.powerUps = this.powerUps.filter(p => {
            p.y += 2;
            if (this.collision(p, this.player)) {
                this.applyPowerUp(p.type);
                return false;
            }
            return p.y < this.canvasHeight;
        });

        // Generar power-ups ocasionalmente
        if (now - this.lastPowerUp > 10000 && Math.random() < 0.05) {
            this.spawnPowerUp();
            this.lastPowerUp = now;
        }

        // Colisiones balas con enemigos
        this.bullets.forEach((bullet, bulletIndex) => {
            this.enemies.forEach((enemy, enemyIndex) => {
                if (enemy.alive && this.collision(bullet, enemy)) {
                    enemy.alive = false;
                    this.bullets.splice(bulletIndex, 1);
                    this.score += enemy.points;
                    this.updateHUD();
                    this.createParticles(enemy.x + enemy.width / 2, enemy.y + enemy.height / 2, enemy.color, 40);
                    this.shake(150, 12);

                    // Flash blanco al impactar
                    this.ctx.fillStyle = 'rgba(255, 255, 255, 0.3)';
                    this.ctx.fillRect(0, 0, this.canvasWidth, this.canvasHeight);
                }
            });
        });

        // Colisiones balas enemigas con jugador
        this.enemyBullets.forEach((bullet, bulletIndex) => {
            if (this.collision(bullet, this.player)) {
                this.enemyBullets.splice(bulletIndex, 1);
                this.player.lives--;
                this.updateHUD();
                this.createParticles(this.player.x + this.player.width / 2, this.player.y + this.player.height / 2, '#ff6b6b', 60);
                this.shake(400, 25); // Sacudida mucho más fuerte

                if (this.player.lives <= 0) {
                    this.gameOver = true;
                    this.isRunning = false;
                    document.getElementById('finalScore').textContent = this.score;
                    document.getElementById('finalLevel').textContent = this.level;
                    document.getElementById('gameOver').style.display = 'block';
                    document.getElementById('saveScoreForm').style.display = 'flex';
                }
            }
        });

        // Colisiones con obstáculos
        this.bullets.forEach((bullet, bulletIndex) => {
            this.obstacles.forEach((obstacle, obstacleIndex) => {
                if (this.collision(bullet, obstacle)) {
                    this.bullets.splice(bulletIndex, 1);
                    obstacle.health--;
                    if (obstacle.health <= 0) {
                        this.obstacles.splice(obstacleIndex, 1);
                    }
                }
            });
        });

        this.enemyBullets.forEach((bullet, bulletIndex) => {
            this.obstacles.forEach((obstacle, obstacleIndex) => {
                if (this.collision(bullet, obstacle)) {
                    this.enemyBullets.splice(bulletIndex, 1);
                    obstacle.health--;
                    if (obstacle.health <= 0) {
                        this.obstacles.splice(obstacleIndex, 1);
                    }
                }
            });
        });

        // Verificar si todos los enemigos han sido destruidos
        if (this.enemies.every(enemy => !enemy.alive)) {
            this.level++;
            document.getElementById('level').textContent = this.level;
            this.enemySpeed = 0.8 + (this.level - 1) * 0.3;
            this.createEnemies();
        }

        // Verificar si los enemigos llegaron abajo
        this.enemies.forEach(enemy => {
            if (enemy.alive && enemy.y + enemy.height > this.player.y - 20) {
                this.gameOver = true;
                this.isRunning = false;
                document.getElementById('finalScore').textContent = this.score;
                document.getElementById('finalLevel').textContent = this.level;
                document.getElementById('gameOver').style.display = 'block';
                document.getElementById('saveScoreForm').style.display = 'flex';
            }
        });
    }

    collision(rect1, rect2) {
        return rect1.x < rect2.x + rect2.width &&
            rect1.x + rect1.width > rect2.x &&
            rect1.y < rect2.y + rect2.height &&
            rect1.y + rect1.height > rect2.y;
    }

    draw() {
        // Limpiar canvas
        this.ctx.fillStyle = '#000';
        this.ctx.fillRect(0, 0, this.canvasWidth, this.canvasHeight);

        // Dibujar estrellas de fondo
        this.drawStars();

        // Dibujar obstáculos
        this.obstacles.forEach(obstacle => {
            this.drawObstacle(obstacle);
        });

        // Dibujar balas del jugador
        this.ctx.fillStyle = '#fff';
        this.ctx.shadowColor = '#fff';
        this.ctx.shadowBlur = 10;
        this.bullets.forEach(bullet => {
            // Estela del proyectil
            const gradient = this.ctx.createLinearGradient(bullet.x, bullet.y, bullet.x, bullet.y + bullet.height * 2);
            gradient.addColorStop(0, '#ffd700');
            gradient.addColorStop(1, 'transparent');

            this.ctx.fillStyle = gradient;
            this.ctx.fillRect(bullet.x, bullet.y, bullet.width, bullet.height * 3);

            // Nucleo del laser
            this.ctx.beginPath();
            this.ctx.moveTo(bullet.x, bullet.y);
            this.ctx.lineTo(bullet.x + bullet.width, bullet.y);
            this.ctx.lineTo(bullet.x + bullet.width / 2, bullet.y - bullet.height);
            this.ctx.closePath();
            this.ctx.fillStyle = '#fff';
            this.ctx.fill();
        });

        // Dibujar balas enemigas
        this.enemyBullets.forEach(bullet => {
            this.ctx.beginPath();
            this.ctx.arc(bullet.x + bullet.width / 2, bullet.y + bullet.height / 2, 3, 0, Math.PI * 2);
            this.ctx.fillStyle = '#ff6b6b';
            this.ctx.shadowColor = '#ff6b6b';
            this.ctx.fill();
        });

        // Dibujar partículas
        this.particles.forEach(p => {
            this.ctx.globalAlpha = p.life;
            this.ctx.fillStyle = p.color;
            this.ctx.beginPath();
            this.ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
            this.ctx.fill();
        });
        this.ctx.globalAlpha = 1.0;

        // Dibujar power-ups
        this.powerUps.forEach(p => {
            this.ctx.fillStyle = p.color;
            this.ctx.shadowColor = p.color;
            this.ctx.shadowBlur = 15;
            this.ctx.beginPath();
            this.ctx.arc(p.x + p.width / 2, p.y + p.height / 2, p.width / 2, 0, Math.PI * 2);
            this.ctx.fill();

            this.ctx.fillStyle = '#fff';
            this.ctx.font = '16px Arial';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(p.icon, p.x + p.width / 2, p.y + p.height / 2 + 6);
        });
        this.ctx.shadowBlur = 0;

        // Dibujar enemigos
        this.enemies.forEach(enemy => {
            if (enemy.alive) {
                const animationPhase = (this.enemyAnimationFrame / this.enemyAnimationSpeed) + enemy.animationOffset;
                this.drawEnemy(enemy.x, enemy.y, enemy.width, enemy.height, enemy.color, enemy.shape, animationPhase);
            }
        });

        // Dibujar jugador
        this.drawPlayer();

        // Dibujar pausa
        if (this.isPaused) {
            this.ctx.fillStyle = 'rgba(0,0,0,0.7)';
            this.ctx.fillRect(0, 0, this.canvasWidth, this.canvasHeight);
            this.ctx.fillStyle = '#fff';
            this.ctx.font = 'bold 48px "Orbitron", sans-serif';
            this.ctx.textAlign = 'center';
            this.ctx.shadowColor = '#4ecdc4';
            this.ctx.shadowBlur = 20;
            this.ctx.fillText('PAUSED', this.canvasWidth / 2, this.canvasHeight / 2);
        }

        this.ctx.shadowBlur = 0;
    }

    updateHUD() {
        document.getElementById('score').textContent = this.score.toString().padStart(6, '0');
        document.getElementById('level').textContent = this.level;

        const livesIcons = document.getElementById('lives-icons');
        livesIcons.innerHTML = '';
        for (let i = 0; i < this.player.lives; i++) {
            const heart = document.createElement('span');
            heart.className = 'heart';
            heart.textContent = '❤️';
            livesIcons.appendChild(heart);
        }
    }

    drawStars() {
        if (!this.stars) {
            this.stars = [];
            for (let i = 0; i < 100; i++) {
                this.stars.push({
                    x: Math.random() * this.canvasWidth,
                    y: Math.random() * this.canvasHeight,
                    size: Math.random() * 2 + 1,
                    speed: Math.random() * 2 + 1
                });
            }
        }

        this.ctx.fillStyle = '#fff';
        this.stars.forEach(star => {
            star.y += star.speed * 0.1;
            if (star.y > this.canvasHeight) {
                star.y = 0;
                star.x = Math.random() * this.canvasWidth;
            }
            this.ctx.beginPath();
            this.ctx.arc(star.x, star.y, star.size, 0, Math.PI * 2);
            this.ctx.fill();
        });
    }

    drawObstacle(obstacle) {
        this.ctx.save();

        // Base del obstáculo
        this.ctx.fillStyle = '#45aaf2';
        this.ctx.shadowColor = '#45aaf2';
        this.ctx.shadowBlur = 10;
        this.ctx.fillRect(obstacle.x, obstacle.y, obstacle.width, obstacle.height);

        // Textura de escudo
        this.ctx.strokeStyle = '#2d98da';
        this.ctx.lineWidth = 2;
        for (let i = 0; i < obstacle.health; i++) {
            this.ctx.beginPath();
            this.ctx.arc(obstacle.x + 15 + i * 20, obstacle.y + 20, 8, 0, Math.PI * 2);
            this.ctx.stroke();
        }

        // Indicador de salud
        this.ctx.fillStyle = '#fff';
        this.ctx.font = 'bold 14px Arial';
        this.ctx.fillText('🛡️'.repeat(obstacle.health), obstacle.x + 10, obstacle.y + 30);

        this.ctx.restore();
    }

    gameLoop() {
        this.update();
        this.draw();

        if (this.isRunning) {
            this.animationFrame = requestAnimationFrame(() => this.gameLoop());
        }
    }

    start() {
        if (!this.isRunning) {
            document.getElementById('startMessage').style.display = 'none';
            this.isRunning = true;
            this.isPaused = false;
            this.gameOver = false;
            this.updateHUD();
            this.gameLoop();
        }
    }

    pause() {
        this.isPaused = !this.isPaused;
    }

    spawnPowerUp() {
        const types = [
            { type: 'life', color: '#ff6b6b', icon: '❤️' },
            { type: 'speed', color: '#feca57', icon: '⚡' },
            { type: 'shield', color: '#48dbfb', icon: '🛡️' }
        ];
        const type = types[Math.floor(Math.random() * types.length)];
        this.powerUps.push({
            x: Math.random() * (this.canvasWidth - 30),
            y: -30,
            width: 30,
            height: 30,
            ...type
        });
    }

    applyPowerUp(type) {
        if (type === 'life') {
            if (this.player.lives < 5) this.player.lives++;
        } else if (type === 'speed') {
            this.player.speed += 2;
            setTimeout(() => this.player.speed -= 2, 5000);
        } else if (type === 'shield') {
            this.shootCooldown = 150;
            setTimeout(() => this.shootCooldown = 300, 5000);
        }
        this.updateHUD();
        this.createParticles(this.player.x, this.player.y, '#fff', 20);
    }

    reset() {
        this.isRunning = false;
        this.isPaused = false;
        this.gameOver = false;

        if (this.animationFrame) {
            cancelAnimationFrame(this.animationFrame);
        }

        // Reiniciar variables
        this.player = {
            x: this.canvasWidth / 2 - 30,
            y: this.canvasHeight - 70,
            width: 60,
            height: 40,
            speed: 7,
            lives: 3
        };

        this.bullets = [];
        this.enemyBullets = [];
        this.particles = [];
        this.powerUps = [];
        this.score = 0;
        this.level = 1;
        this.enemySpeed = 0.8;
        this.enemyDirection = 1;
        this.shootCooldown = 300;

        this.createEnemies();
        this.createObstacles();

        this.updateHUD();
        document.getElementById('gameOver').style.display = 'none';
        document.getElementById('saveScoreForm').style.display = 'none';
        document.getElementById('startMessage').style.display = 'flex';

        this.ctx.clearRect(0, 0, this.canvasWidth, this.canvasHeight);
    }

    togglePause() {
        if (this.isRunning) {
            this.pause();
        }
    }
}

// Instancia global del juego
const game = new SpaceInvaders();

// Funciones de control
function startGame() {
    game.start();
}

function pauseGame() {
    game.pause();
}

function resetGame() {
    game.reset();
}

// Funciones de puntuaciones
async function loadScores() {
    try {
        const response = await fetch('api.php?game=marcianitos');
        const scores = await response.json();
        displayScores(scores);
    } catch (error) {
        console.error('Error loading scores:', error);
    }
}

function displayScores(scores) {
    const tbody = document.getElementById('scoresBody');

    if (scores.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4">No hay puntuaciones guardadas</td></tr>';
        return;
    }

    tbody.innerHTML = scores.map(score => `
        <tr>
            <td>${escapeHtml(score.playerName)}</td>
            <td>${score.score}</td>
            <td>${score.level}</td>
            <td>${score.date}</td>
        </tr>
    `).join('');
}

async function saveScore() {
    const playerName = document.getElementById('playerName').value.trim();

    if (!playerName) {
        showMessage('Por favor, introduce tu nombre', 'error');
        return;
    }

    try {
        const response = await fetch('api.php?game=marcianitos', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                playerName: playerName,
                score: game.score,
                level: game.level,
                game: 'marcianitos'
            })
        });

        const result = await response.json();

        if (result.success) {
            showMessage('¡Puntuación guardada!', 'success');
            displayScores(result.scores);
            document.getElementById('saveScoreForm').style.display = 'none';
            document.getElementById('playerName').value = '';
        }
    } catch (error) {
        console.error('Error saving score:', error);
        showMessage('Error al guardar la puntuación', 'error');
    }
}

function showMessage(text, type) {
    const messageElement = document.getElementById('message');
    messageElement.textContent = text;
    messageElement.className = 'message ' + (type || '');

    if (text) {
        setTimeout(() => {
            messageElement.textContent = '';
            messageElement.className = 'message';
        }, 3000);
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}