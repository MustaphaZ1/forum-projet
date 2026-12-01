<?php
$pageTitle = 'Mini-jeu Snake';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
?>

<!-- Lien vers le fichier CSS dédié au snake tactile invisible -->
<link rel="stylesheet" href="/forum/public/assets/theme_snake.css">

<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>

<div class="snake-container">
    <h1>Le Jeu du Serpent</h1> 
    
    <div class="snake-scoreboard">
        <div>Score : <span id="snake-current-score" class="snake-score">0</span></div>
    </div>  
    
    <div class="snake-results">
        <div id="snake-detail">
            Clavier (PC) ou glissez le doigt sur l'écran (Mobile) !
        </div>
    </div>

    <!-- Zone d'affichage du jeu -->
    <div class="snake-canvas-wrapper" id="snake-touch-zone">
        <canvas id="snake-canvas" width="400" height="400"></canvas>
    </div>

    <button type="button" id="snake-action-btn" class="snake-btn" onclick="startGame()">
        Lancer la partie
    </button>
</div>

<script>
    const canvas = document.getElementById("snake-canvas");
    const ctx = canvas.getContext("2d");

    const scoreDisplay = document.getElementById("snake-current-score");
    const detailDisplay = document.getElementById("snake-detail");
    const actionBtn = document.getElementById("snake-action-btn");
    const touchZone = document.getElementById("snake-touch-zone");

    const gridSize = 20;
    let snake, apple, dx, dy, score, gameInterval, gameRunning;

    // Variables pour l'enregistrement du balayage (Swipe)
    let touchStartX = 0;
    let touchStartY = 0;

    function initGameVariables() {
        snake = [
            {x: 10 * gridSize, y: 10 * gridSize},
            {x: 9 * gridSize, y: 10 * gridSize},
            {x: 8 * gridSize, y: 10 * gridSize}
        ];
        dx = gridSize;
        dy = 0;
        score = 0;
        gameRunning = true;
        scoreDisplay.innerText = score;
        detailDisplay.innerText = "🍏 Mangez les pommes pour grandir !";
        detailDisplay.className = "";
        actionBtn.disabled = true;
        generateApple();
    }

    function generateApple() {
        apple = {
            x: Math.floor(Math.random() * (canvas.width / gridSize)) * gridSize,
            y: Math.floor(Math.random() * (canvas.height / gridSize)) * gridSize
        };
        snake.forEach(part => {
            if (part.x === apple.x && part.y === apple.y) generateApple();
        });
    }

    function startGame() {
        if (gameInterval) clearInterval(gameInterval);
        initGameVariables();
        gameInterval = setInterval(updateGame, 100);
    }

    function updateGame() {
        if (!gameRunning) return;

        moveSnake();
        if (checkGameOver()) {
            endGame();
            return;
        }
        checkAppleCollision();
        drawGame();
    }

    function drawGame() {
        ctx.fillStyle = "#1a1a1a";
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        ctx.fillStyle = "#e74c3c";
        ctx.beginPath();
        ctx.arc(apple.x + gridSize/2, apple.y + gridSize/2, gridSize/2 - 2, 0, 2 * Math.PI);
        ctx.fill();

        snake.forEach((part, index) => {
            ctx.fillStyle = index === 0 ? "#2ecc71" : "#27ae60";
            ctx.fillRect(part.x + 1, part.y + 1, gridSize - 2, gridSize - 2);
        });
    }

    function moveSnake() {
        const head = {x: snake[0].x + dx, y: snake[0].y + dy};
        snake.unshift(head);
        snake.pop();
    }

    function checkAppleCollision() {
        if (snake[0].x === apple.x && snake[0].y === apple.y) {
            score += 10;
            scoreDisplay.innerText = score;
            snake.push({ ...snake[snake.length - 1] });
            generateApple();
        }
    }

    function checkGameOver() {
        const head = snake[0];
        if (head.x < 0 || head.x >= canvas.width || head.y < 0 || head.y >= canvas.height) {
            return true;
        }
        for (let i = 1; i < snake.length; i++) {
            if (head.x === snake[i].x && head.y === snake[i].y) return true;
        }
        return false;
    }

    function endGame() {
        gameRunning = false;
        clearInterval(gameInterval);
        detailDisplay.innerText = `💥 Dommage ! Score final : ${score} points.`;
        detailDisplay.className = "defeat";
        actionBtn.disabled = false;
        actionBtn.innerText = "Rejouer une partie";
    }

    function changeDirection(dir) {
        if (!gameRunning) return;

        const goingUp = dy === -gridSize;
        const goingDown = dy === gridSize;
        const goingRight = dx === gridSize;
        const goingLeft = dx === -gridSize;

        if (dir === 'left' && !goingRight) { dx = -gridSize; dy = 0; }
        if (dir === 'right' && !goingLeft) { dx = gridSize; dy = 0; }
        if (dir === 'up' && !goingDown) { dx = 0; dy = -gridSize; }
        if (dir === 'down' && !goingUp) { dx = 0; dy = gridSize; }
    }

    // --- CONTRÔLES CLAVIER (PC) ---
    window.addEventListener("keydown", e => {
        const key = e.key.toLowerCase();
        if (["arrowleft", "q"].includes(key)) { changeDirection('left'); e.preventDefault(); }
        if (["arrowright", "d"].includes(key)) { changeDirection('right'); e.preventDefault(); }
        if (["arrowup", "z"].includes(key)) { changeDirection('up'); e.preventDefault(); }
        if (["arrowdown", "s"].includes(key)) { changeDirection('down'); e.preventDefault(); }
    });

    // --- CONTRÔLES TACTILES PAR BALAYAGE (MOBILE) ---
        // --- CONTRÔLES TACTILES PAR BALAYAGE (MOBILE) ---
    touchZone.addEventListener('touchstart', e => {
        touchStartX = e.changedTouches[0].screenX;
        touchStartY = e.changedTouches[0].screenY;
    }, { passive: true });

    // Bloque le défilement de l'écran du smartphone pendant le mouvement du doigt
    touchZone.addEventListener('touchmove', e => {
        if (gameRunning) {
            e.preventDefault(); 
        }
    }, { passive: false });

    touchZone.addEventListener('touchend', e => {
        if (!gameRunning) return;

        const touchEndX = e.changedTouches[0].screenX;
        const touchEndY = e.changedTouches[0].screenY;

        const diffX = touchEndX - touchStartX;
        const diffY = touchEndY - touchStartY;

        // Seuil minimum en pixels pour valider un glissement
        const threshold = 30; 

        if (Math.abs(diffX) > Math.abs(diffY)) {
            // Mouvement horizontal majoritaire
            if (Math.abs(diffX) > threshold) {
                if (diffX > 0) changeDirection('right');
                else changeDirection('left');
            }
        } else {
            // Mouvement vertical majoritaire
            if (Math.abs(diffY) > threshold) {
                if (diffY > 0) changeDirection('down');
                else changeDirection('up');
            }
        }
    }, { passive: true });

</script>

<?php require_once __DIR__ . '/../includes/footer.php' ?>