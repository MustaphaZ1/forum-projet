<?php 
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
?>

<!-- Lien vers le fichier CSS dédié au snake -->
<link rel="stylesheet" href="/forum/public/assets/theme_snake.css">

<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>

<div class="snake-container">
    <h1>Le Jeu du Serpent</h1> 
    
    <div class="snake-scoreboard">
        <div>Score : <span id="snake-current-score" class="snake-score">0</span></div>
    </div>  
    
    <div class="snake-results">
        <div id="snake-detail">
            Utilisez les flèches du clavier ou Z-Q-S-D pour diriger le serpent !
        </div>
    </div>

    <!-- Zone d'affichage du jeu vidéo -->
    <div class="snake-canvas-wrapper">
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

    const gridSize = 20; // Taille d'une case (400 / 20 = 20 cases de large/haut)
    let snake, apple, dx, dy, score, gameInterval, gameRunning;

    function initGameVariables() {
        // Position initiale du serpent (au milieu)
        snake = [
            {x: 10 * gridSize, y: 10 * gridSize},
            {x: 9 * gridSize, y: 10 * gridSize},
            {x: 8 * gridSize, y: 10 * gridSize}
        ];
        // Direction initiale (va vers la droite)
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
        // Place la pomme sur une case aléatoire
        apple = {
            x: Math.floor(Math.random() * (canvas.width / gridSize)) * gridSize,
            y: Math.floor(Math.random() * (canvas.height / gridSize)) * gridSize
        };
        // Empêche la pomme d'apparaître sur le corps du serpent
        snake.forEach(part => {
            if (part.x === apple.x && part.y === apple.y) generateApple();
        });
    }

    function startGame() {
        if (gameInterval) clearInterval(gameInterval);
        initGameVariables();
        // Boucle de rendu (vitesse du jeu à 100ms par frame)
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
        // Efface le terrain
        ctx.fillStyle = "#1a1a1a";
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Dessine la pomme
        ctx.fillStyle = "#e74c3c";
        ctx.beginPath();
        ctx.arc(apple.x + gridSize/2, apple.y + gridSize/2, gridSize/2 - 2, 0, 2 * Math.PI);
        ctx.fill();

        // Dessine le serpent
        snake.forEach((part, index) => {
            ctx.fillStyle = index === 0 ? "#2ecc71" : "#27ae60"; // Tête plus claire
            ctx.fillRect(part.x + 1, part.y + 1, gridSize - 2, gridSize - 2);
        });
    }

    function moveSnake() {
        // Crée la nouvelle tête du serpent selon la direction actuelle
        const head = {x: snake[0].x + dx, y: snake[0].y + dy};
        snake.unshift(head);
        // On retire la queue par défaut (sauf si on mange une pomme)
        snake.pop();
    }

    function checkAppleCollision() {
        if (snake[0].x === apple.x && snake[0].y === apple.y) {
            score += 10;
            scoreDisplay.innerText = score;
            // On fait grandir le serpent en dupliquant le dernier morceau
            snake.push({ ...snake[snake.length - 1] });
            generateApple();
        }
    }

    function checkGameOver() {
        const head = snake[0];
        // Collision avec les murs
        if (head.x < 0 || head.x >= canvas.width || head.y < 0 || head.y >= canvas.height) {
            return true;
        }
        // Collision avec sa propre queue
        for (let i = 1; i < snake.length; i++) {
            if (head.x === snake[i].x && head.y === snake[i].y) return true;
        }
        return false;
    }

    function endGame() {
        gameRunning = false;
        clearInterval(gameInterval);
        detailDisplay.innerText = `💥 Dommage ! Vous vous êtes écrasé. Score final : ${score} points.`;
        detailDisplay.className = "defeat";
        actionBtn.disabled = false;
        actionBtn.innerText = "Rejouer une partie";
    }

    // Capture des touches de direction
    window.addEventListener("keydown", e => {
        if (!gameRunning) return;
        
        const key = e.key.toLowerCase();
        const goingUp = dy === -gridSize;
        const goingDown = dy === gridSize;
        const goingRight = dx === gridSize;
        const goingLeft = dx === -gridSize;

        // Évite le retournement immédiat sur soi-même (ex: aller à gauche si on va à droite)
        if ((key === "arrowleft" || key === "q") && !goingRight) { dx = -gridSize; dy = 0; e.preventDefault(); }
        if ((key === "arrowright" || key === "d") && !goingLeft) { dx = gridSize; dy = 0; e.preventDefault(); }
        if ((key === "arrowup" || key === "z") && !goingDown) { dx = 0; dy = -gridSize; e.preventDefault(); }
        if ((key === "arrowdown" || key === "s") && !goingUp) { dx = 0; dy = gridSize; e.preventDefault(); }
    });

    // Dessin initial à l'ouverture de la page
    ctx.fillStyle = "#1a1a1a";
    ctx.fillRect(0, 0, canvas.width, canvas.height);
</script>

<?php require_once __DIR__ . '/../includes/footer.php' ?>