// Juegos/assets/js/zip.js

class ZipGame {
    constructor() {
        this.board = [];
        this.size = 8;
        this.numbers = [];
        this.selectedNumber = 1;
        this.paths = {};
        this.currentPath = [];
        this.isDrawing = false;
        this.moves = 0;
        this.startTime = null;
        this.timerInterval = null;
        this.difficulty = 'easy';
        this.hintsRemaining = 3;
        this.startNode = null;
        this.maxPairs = 4;
    }

    generatePuzzle() {
        switch (this.difficulty) {
            case 'easy':
                this.maxPairs = 4;
                break;
            case 'medium':
                this.maxPairs = 6;
                break;
            case 'hard':
                this.maxPairs = 8;
                break;
        }

        this.numbers = [];
        this.board = Array(this.size).fill().map(() => Array(this.size).fill(null));

        for (let num = 1; num <= this.maxPairs; num++) {
            let placed = 0;
            while (placed < 2) {
                const row = Math.floor(Math.random() * this.size);
                const col = Math.floor(Math.random() * this.size);

                if (this.board[row][col] === null) {
                    this.board[row][col] = num;
                    this.numbers.push({
                        value: num,
                        row: row,
                        col: col,
                        index: placed
                    });
                    placed++;
                }
            }
        }

        this.paths = {};
        for (let i = 1; i <= this.maxPairs; i++) {
            this.paths[i] = [];
        }

        this.selectedNumber = 1;
        this.currentPath = [];
        this.moves = 0;
        this.hintsRemaining = 3;
        this.startNode = null;
    }

    isValidMove(row, col) {
        if (row < 0 || row >= this.size || col < 0 || col >= this.size) {
            return false;
        }

        for (let num = 1; num <= this.maxPairs; num++) {
            if (this.paths[num] && this.paths[num].some(p => p.row === row && p.col === col)) {
                return false;
            }
        }

        return true;
    }

    areAdjacent(cell1, cell2) {
        return (Math.abs(cell1.row - cell2.row) === 1 && cell1.col === cell2.col) ||
            (Math.abs(cell1.col - cell2.col) === 1 && cell1.row === cell2.row);
    }

    completePath() {
        if (this.currentPath.length < 2) {
            this.currentPath = [];
            this.startNode = null;
            return false;
        }

        const startPos = this.currentPath[0];
        const endPos = this.currentPath[this.currentPath.length - 1];

        const startValue = this.board[startPos.row][startPos.col];
        const endValue = this.board[endPos.row][endPos.col];

        if (startValue === this.selectedNumber && endValue === this.selectedNumber) {
            this.paths[this.selectedNumber] = [...this.currentPath];
            this.moves++;

            this.selectedNumber++;
            this.currentPath = [];
            this.startNode = null;

            if (this.selectedNumber > this.maxPairs) {
                if (this.isComplete()) {
                    return true;
                }
            }
            return true;
        }

        this.currentPath = [];
        this.startNode = null;
        return false;
    }

    isComplete() {
        for (let num = 1; num <= this.maxPairs; num++) {
            if (!this.paths[num] || this.paths[num].length === 0) {
                return false;
            }
        }
        return true;
    }

    getBoard() {
        return this.board;
    }

    getHint() {
        if (this.hintsRemaining <= 0) {
            return null;
        }

        this.hintsRemaining--;

        const numberPositions = this.numbers.filter(n => n.value === this.selectedNumber);
        if (numberPositions.length === 2) {
            return {
                start: { row: numberPositions[0].row, col: numberPositions[0].col },
                end: { row: numberPositions[1].row, col: numberPositions[1].col }
            };
        }

        return null;
    }

    clearLastPath() {
        if (this.selectedNumber > 1) {
            this.selectedNumber--;
            this.paths[this.selectedNumber] = [];
            this.currentPath = [];
            this.startNode = null;
            return true;
        }
        return false;
    }
}

// Instancia global del juego
const game = new ZipGame();

// Variables de UI
let timerSeconds = 0;
let isMouseDown = false;

function initializeGame() {
    game.generatePuzzle();
    renderBoard();
    resetTimer();
    setupMouseEvents();
}

function renderBoard() {
    const boardElement = document.getElementById('board');
    const board = game.getBoard();

    boardElement.innerHTML = '';

    for (let i = 0; i < game.size; i++) {
        for (let j = 0; j < game.size; j++) {
            const cell = document.createElement('div');
            cell.className = 'cell';
            cell.dataset.row = i;
            cell.dataset.col = j;

            if (board[i][j] !== null) {
                cell.textContent = board[i][j];
                cell.classList.add(`number-${board[i][j]}`);
            }

            if (game.currentPath.some(p => p.row === i && p.col === j)) {
                cell.classList.add('selected');
            }

            for (let num = 1; num <= game.maxPairs; num++) {
                if (game.paths[num] && game.paths[num].some(p => p.row === i && p.col === j)) {
                    cell.classList.add('connected', `number-${num}`);
                    if (!board[i][j]) {
                        cell.textContent = '•';
                    }
                }
            }

            cell.addEventListener('mousedown', (e) => handleMouseDown(e, i, j));
            cell.addEventListener('mouseenter', (e) => handleMouseEnter(e, i, j));
            cell.addEventListener('mouseup', () => handleMouseUp());

            boardElement.appendChild(cell);
        }
    }

    document.getElementById('currentNumber').textContent = game.selectedNumber;
    document.getElementById('moves').textContent = game.moves;
    updateDifficultyButtons();
}

function setupMouseEvents() {
    document.addEventListener('mouseup', () => {
        handleMouseUp();
    });

    document.addEventListener('mousemove', (e) => {
        if (isMouseDown) {
            e.preventDefault();
        }
    });
}

function handleMouseDown(e, row, col) {
    e.preventDefault();

    const board = game.getBoard();
    const cellValue = board[row][col];

    if (cellValue === game.selectedNumber) {
        isMouseDown = true;
        game.startNode = { row, col };
        game.currentPath = [{ row, col }];
        renderBoard();
    }
}

function handleMouseEnter(e, row, col) {
    if (!isMouseDown || !game.startNode) return;

    e.preventDefault();

    const board = game.getBoard();
    const lastCell = game.currentPath[game.currentPath.length - 1];
    const currentCell = { row, col };

    if (game.areAdjacent(lastCell, currentCell)) {
        if (!game.currentPath.some(cell => cell.row === row && cell.col === col)) {
            const cellValue = board[row][col];

            if (cellValue === null) {
                game.currentPath.push({ row, col });
                renderBoard();
            } else if (cellValue === game.selectedNumber &&
                game.currentPath.length > 1 &&
                (row !== game.startNode.row || col !== game.startNode.col)) {
                game.currentPath.push({ row, col });
                const completed = game.completePath();
                renderBoard();

                if (completed && game.isComplete()) {
                    stopTimer();
                    showMessage('¡Felicidades! Has completado el puzzle 🎉', 'success');
                    document.getElementById('saveScoreForm').style.display = 'flex';
                }

                isMouseDown = false;
                game.startNode = null;
            }
        }
    }
}

function handleMouseUp() {
    if (isMouseDown) {
        if (game.currentPath.length > 0) {
            game.currentPath = [];
            game.startNode = null;
            renderBoard();
        }
    }
    isMouseDown = false;
}

function checkSolution() {
    if (game.isComplete()) {
        stopTimer();
        showMessage('¡Correcto! Has conectado todos los números 🎯', 'success');
        document.getElementById('saveScoreForm').style.display = 'flex';
    } else {
        showMessage('Aún faltan números por conectar correctamente', 'error');
    }
}

function resetGame() {
    game.generatePuzzle();
    renderBoard();
    resetTimer();
    showMessage('', '');
    document.getElementById('saveScoreForm').style.display = 'none';
    isMouseDown = false;
    game.startNode = null;
}

function generateNewPuzzle() {
    game.generatePuzzle();
    renderBoard();
    resetTimer();
    showMessage('', '');
    document.getElementById('saveScoreForm').style.display = 'none';
    isMouseDown = false;
    game.startNode = null;
}

function undoLastMove() {
    if (game.clearLastPath()) {
        renderBoard();
        showMessage('Último camino eliminado', 'success');
    } else {
        showMessage('No hay nada que deshacer', 'error');
    }
}

function setDifficulty(level) {
    game.difficulty = level;
    generateNewPuzzle();
}

function updateDifficultyButtons() {
    const buttons = document.querySelectorAll('.difficulty-btn');
    buttons.forEach(btn => {
        if (btn.textContent.toLowerCase().includes(game.difficulty)) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}

function showHint() {
    const hint = game.getHint();
    if (hint) {
        showMessage(`💡 Conecta la posición (${hint.start.row + 1},${hint.start.col + 1}) con (${hint.end.row + 1},${hint.end.col + 1})`, 'success');
    } else {
        showMessage('No quedan pistas disponibles', 'error');
    }
}

function startTimer() {
    if (game.timerInterval) {
        clearInterval(game.timerInterval);
    }

    game.startTime = Date.now() - (timerSeconds * 1000);

    game.timerInterval = setInterval(() => {
        const currentTime = Math.floor((Date.now() - game.startTime) / 1000);
        timerSeconds = currentTime;
        updateTimerDisplay();
    }, 1000);
}

function stopTimer() {
    if (game.timerInterval) {
        clearInterval(game.timerInterval);
        game.timerInterval = null;
    }
}

function resetTimer() {
    stopTimer();
    timerSeconds = 0;
    updateTimerDisplay();
    startTimer();
}

function updateTimerDisplay() {
    const minutes = Math.floor(timerSeconds / 60);
    const seconds = timerSeconds % 60;
    document.getElementById('timer').textContent =
        `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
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

async function loadScores() {
    try {
        const response = await fetch('api.php?game=zip');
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
            <td>${formatTime(score.time)}</td>
            <td>${score.moves}</td>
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
        const response = await fetch('api.php?game=zip', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                playerName: playerName,
                time: timerSeconds,
                moves: game.moves,
                game: 'zip'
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

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
}