<?php
$pageTitle = 'Mini-jeu Chifoumi';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur=$_SESSION['id_utilisateur'];
?>
<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>
<div class="game-container">
    <h1>Chifoumi</h1>
    <div class="scoreboard">
        <div>Joueur: <span id="player-score" class="score">0</span></div>
        <div>Robot: <span id="computer-score" class="score">0</span></div>
    </div>
    
    <div class="choices">
        <button class="choice-btn" onclick="play('🪨')">🪨</button>
        <button class="choice-btn" onclick="play('📄')">📄</button>
        <button class="choice-btn" onclick="play('✂️')">✂️</button>
    </div>
    
    <div class="results">
        <div id="game-detail">Choisissez votre arme pour commencer !</div>
        <div id="game-status" class="result-text"></div>
    </div>
    
    <button class="reset-btn" onclick="resetGame()">Réinitialiser</button>
</div>

<script>
    let playerScore = 0;
    let computerScore = 0;
    
    const weapons = ['🪨', '📄', '✂️'];
    
    function play(playerChoice) {
        const computerChoice = weapons[Math.floor(Math.random() * 3)];
        let result = '';
        
        if (playerChoice === computerChoice) {
            result = "Égalité !";
        } else if (
            (playerChoice === '🪨' && computerChoice === '✂️') ||
            (playerChoice === '📄' && computerChoice === '🪨') ||
            (playerChoice === '✂️' && computerChoice === '📄')
        ) {
            result = "Vous gagnez ! 🎉";
            playerScore++;
        } else {
            result = "Le robot gagne ! 🤖";
            computerScore++;
        }
        
        document.getElementById('player-score').innerText = playerScore;
        document.getElementById('computer-score').innerText = computerScore;
        
        document.getElementById('game-detail').innerText = `Vous avez choisi ${playerChoice} | Le robot a choisi ${computerChoice}`;
        
        const statusEl = document.getElementById('game-status');
        statusEl.innerText = result;
        
        if(result.includes("gagnez")) {
            statusEl.style.color = "#2ecc71";
        } else if(result.includes("robot")) {
            statusEl.style.color = "#e74c3c";
        } else {
            statusEl.style.color = "#f39c12";
        }
    }
    
    function resetGame() {
        playerScore = 0;
        computerScore = 0;
        document.getElementById('player-score').innerText = 0;
        document.getElementById('computer-score').innerText = 0;
        document.getElementById('game-detail').innerText = "Choisissez votre arme pour commencer !";
        document.getElementById('game-status').innerText = "";
    }
</script>
<?php require_once __DIR__ . '/../includes/footer.php' ?>
