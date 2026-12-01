<?php
$pageTitle = 'Mini-jeu Memoire';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
?>

<!-- Lien vers le fichier CSS dédié au memory -->
<link rel="stylesheet" href="/forum/public/assets/theme_memory.css">

<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>

<div class="memory-container">
    <h1>Le Jeu des Couples</h1> 
    
    <div class="memory-scoreboard">
        <div>Coups : <span id="memory-moves" class="memory-score">0</span></div>
        <div>Paires : <span id="memory-pairs" class="memory-time">0 / 8</span></div>
    </div>  
    
    <div class="memory-results">
        <div id="memory-detail">
            Retournez deux cartes identiques pour former une paire !
        </div>
    </div>

    <!-- Grille dynamique générée par JavaScript -->
    <div class="memory-grid" id="game-grid"></div>

    <button type="button" class="memory-btn" onclick="initGame()">
        Recommencer la partie
    </button>
</div>

<script>
    // Liste des icônes (8 paires = 16 cartes)
    const icons = ['🎮', '🎮', '🚀', '🚀', '🐱', '🐱', '🍕', '🍕', '💎', '💎', '👻', '👻', '🍀', '🍀', '🍎', '🍎'];
    
    let flippedCards = [];
    let matchedPairs = 0;
    let moves = 0;
    let lockBoard = false;

    const grid = document.getElementById('game-grid');
    const movesDisplay = document.getElementById('memory-moves');
    const pairsDisplay = document.getElementById('memory-pairs');
    const detailDisplay = document.getElementById('memory-detail');

    // Mélanger le tableau d'icônes (Algorithme de Fisher-Yates)
    function shuffle(array) {
        for (let i = array.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [array[i], array[j]] = [array[j], array[i]];
        }
        return array;
    }

    // Initialisation ou réinitialisation complète du jeu
    function initGame() {
        grid.innerHTML = '';
        flippedCards = [];
        matchedPairs = 0;
        moves = 0;
        lockBoard = false;
        
        movesDisplay.innerText = moves;
        pairsDisplay.innerText = `${matchedPairs} / 8`;
        detailDisplay.innerText = "Trouvez toutes les paires en un minimum de coups !";
        detailDisplay.className = "text-center";

        // Mélange et création des éléments HTML
        const shuffledIcons = shuffle([...icons]);
        shuffledIcons.forEach((icon, index) => {
            const card = document.createElement('div');
            card.classList.add('memory-card');
            card.dataset.icon = icon;
            card.dataset.index = index;
            card.innerText = icon;
            card.addEventListener('click', flipCard);
            grid.appendChild(card);
        });
    }

    // Gestion du clic sur une carte
    function flipCard() {
        if (lockBoard) return;
        if (this === flippedCards[0]) return; // Évite de double-cliquer sur la même carte
        if (this.classList.contains('matched') || this.classList.contains('flipped')) return;

        this.classList.add('flipped');
        flippedCards.push(this);

        if (flippedCards.length === 2) {
            moves++;
            movesDisplay.innerText = moves;
            checkMatch();
        }
    }

    // Vérification de la correspondance des deux cartes retournées
    function checkMatch() {
        const [card1, card2] = flippedCards;
        const isMatch = card1.dataset.icon === card2.dataset.icon;

        if (isMatch) {
            disableCards();
        } else {
            unflipCards();
        }
    }

    // En cas de paire trouvée
    function disableCards() {
        flippedCards[0].classList.add('matched');
        flippedCards[1].classList.add('matched');
        
        matchedPairs++;
        pairsDisplay.innerText = `${matchedPairs} / 8`;
        
        resetTurn();

        if (matchedPairs === 8) {
            detailDisplay.innerText = `🎉 Victoire ! Vous avez assemblé les 8 paires en ${moves} coups.`;
            detailDisplay.className = "victory";
        }
    }

    // En cas d'erreur (on retourne les cartes face cachée)
    function unflipCards() {
        lockBoard = true;

        setTimeout(() => {
            flippedCards[0].classList.remove('flipped');
            flippedCards[1].classList.remove('flipped');
            resetTurn();
        }, 1000); // Laisse les cartes visibles 1 seconde
    }

    // Nettoyage des sélections pour le coup suivant
    function resetTurn() {
        flippedCards = [];
        lockBoard = false;
    }

    // Lancer automatiquement le jeu au chargement de la page
    initGame();
</script>

<?php require_once __DIR__ . '/../includes/footer.php' ?>
