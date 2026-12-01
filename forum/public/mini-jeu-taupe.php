<?php
$pageTitle = 'Mini-jeu Tape-Taupe';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
?>

<!-- Lien vers le fichier CSS UNIQUE pour le jeu de la taupe -->
<link rel="stylesheet" href="/forum/public/assets/theme_taupe.css">

<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>

<div class="taupe-container">
    <h1>Attrape la Taupe !</h1> 
    
    <div class="taupe-scoreboard">
        <div>Score : <span id="taupe-current-score" class="taupe-score">0</span></div>
        <div>Temps : <span id="taupe-timer" class="taupe-time">20s</span></div>
    </div>  
    
    <div class="taupe-results">
        <div id="taupe-detail">
            Cliquez sur le bouton pour lancer une partie de 20 secondes !
        </div>
    </div>

    <!-- Grille de 9 trous pour les taupes -->
    <div class="taupe-grid">
        <div class="taupe-hole" data-hole="0"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="1"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="2"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="3"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="4"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="5"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="6"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="7"><div class="taupe-mole"></div></div>
        <div class="taupe-hole" data-hole="8"><div class="taupe-mole"></div></div>
    </div>

    <button type="button" id="taupe-btn-action" class="taupe-reset-btn" onclick="startGame()">
        Commencer la partie
    </button>
</div>

<script>
    let score = 0;
    let lastHole;
    let timeUp = false;
    let countdownInterval;
    let molePeepTimeout;

    const holes = document.querySelectorAll('.taupe-hole');
    const scoreDisplay = document.getElementById('taupe-current-score');
    const timerDisplay = document.getElementById('taupe-timer');
    const detailDisplay = document.getElementById('taupe-detail');
    const actionBtn = document.getElementById('taupe-btn-action');

    // Choisir un trou au hasard de manière unique
    function getRandomHole(holesList) {
        const index = Math.floor(Math.random() * holesList.length);
        const hole = holesList[index];
        if (hole === lastHole) {
            return getRandomHole(holesList);
        }
        lastHole = hole;
        return hole;
    }

    // Gérer l'apparition intermittente des taupes
    function peep() {
        const speed = Math.floor(Math.random() * 700) + 400; // Entre 400ms et 1100ms
        const hole = getRandomHole(holes);
        hole.classList.add('up');
        
        molePeepTimeout = setTimeout(() => {
            hole.classList.remove('up');
            if (!timeUp) peep();
        }, speed);
    }

    // Initialiser et démarrer la boucle de jeu
    function startGame() {
        score = 0;
        timeUp = false;
        scoreDisplay.innerText = score;
        actionBtn.disabled = true;
        detailDisplay.innerText = "💥 Restez à l'affût ! Frappez les taupes !";
        
        let timeLeft = 20;
        timerDisplay.innerText = timeLeft + "s";

        peep();

        countdownInterval = setInterval(() => {
            timeLeft--;
            timerDisplay.innerText = timeLeft + "s";

            if (timeLeft <= 0) {
                clearInterval(countdownInterval);
                clearTimeout(molePeepTimeout);
                timeUp = true;
                
                // Masquer toutes les taupes à l'écran
                holes.forEach(h => h.classList.remove('up'));
                
                detailDisplay.innerText = `🎉 Partie finie ! Vous avez fait un score de ${score} points.`;
                actionBtn.disabled = false;
                actionBtn.innerText = "Rejouer une partie";
            }
        }, 1000);
    }

    // Détecter les clics sur les taupes valides
    holes.forEach(hole => {
        hole.addEventListener('click', (e) => {
            if (!e.isTrusted) return; // Sécurité de base contre la triche par scripts automatisés
            if (hole.classList.contains('up')) {
                score++;
                hole.classList.remove('up');
                scoreDisplay.innerText = score;
            }
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php' ?>
