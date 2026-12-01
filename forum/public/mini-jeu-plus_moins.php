<?php
$pageTitle = 'Mini-jeu Juste Prix';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
// Configuration du jeu
define('MIN', 1);
define('MAX', 100);
define('MAX_TRIES', 10);
// Initialisation ou réinitialisation du jeu
if (!isset($_SESSION['secret_number']) || isset($_POST['reset'])) {
    $_SESSION['secret_number'] = rand(MIN, MAX);
    $_SESSION['tries'] = 0;
    $_SESSION['message'] = "Le jeu a commencé ! Devinez le nombre entre " . MIN . " et " . MAX . ".";
    $_SESSION['game_over'] = false;
    $_SESSION['victory'] = false;
}
// Traitement de la proposition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guess']) && !$_SESSION['game_over']) {
    $player_guess = intval($_POST['guess']);
    $_SESSION['tries']++;

    if ($player_guess < MIN || $player_guess > MAX) {
        $_SESSION['message'] = "⚠️ Oups ! Votre nombre doit être entre " . MIN . " et " . MAX . ".";
        $_SESSION['tries']--; 
    } elseif ($player_guess < $_SESSION['secret_number']) {
        $_SESSION['message'] = "📈 C'est PLUS grand que $player_guess !";
    } elseif ($player_guess > $_SESSION['secret_number']) {
        $_SESSION['message'] = "📉 C'est MOINS grand que $player_guess !";
    } else {
        $_SESSION['message'] = "🎉 Bravo ! Vous avez trouvé le nombre secret (" . $_SESSION['secret_number'] . ") en " . $_SESSION['tries'] . " essais !";
        $_SESSION['victory'] = true;
        $_SESSION['game_over'] = true;
    }
    if ($_SESSION['tries'] >= MAX_TRIES && !$_SESSION['victory']) {
        $_SESSION['message'] = "💥 Dommage ! Le nombre secret était " . $_SESSION['secret_number'] . ".";
        $_SESSION['game_over'] = true;
    }
}
?>
<!-- Lien vers le fichier CSS externe (ajuste le chemin selon ton dossier public/css) -->
<link rel="stylesheet" href="/forum/public/assets/theme_plus-moins.css">
<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>
<div class="game-container">
    <h1>Plus ou Moins</h1>
    <div class="scoreboard">
        <div>Essais: <span class="score"><?php echo $_SESSION['tries']; ?> / <?php echo MAX_TRIES; ?></span></div>
    </div>
    <div class="results">
        <div id="game-detail" class="<?php 
            if ($_SESSION['victory']) echo 'victory'; 
            elseif ($_SESSION['game_over']) echo 'defeat'; 
        ?>">
            <?php echo $_SESSION['message']; ?>
        </div>
    </div>
    <form method="POST" action="" class="game-form">
        <?php if (!$_SESSION['game_over']): ?>
            <div class="input-group">
            <input type="number" name="guess" min="<?php echo MIN; ?>" max="<?php echo MAX; ?>" required placeholder="Votre proposition..." value="<?php echo isset($_POST['guess']) ? htmlspecialchars($_POST['guess']) : ''; ?>" autofocus>
            </div>
            <button type="submit" class="choice-btn text-btn">Valider</button>
        <?php else: ?>
            <button type="submit" name="reset" class="reset-btn">Rejouer une partie</button>
        <?php endif; ?>
        <?php if (!$_SESSION['game_over'] && $_SESSION['tries'] > 0): ?>
            <button type="submit" name="reset" class="reset-btn secondary">Recommencer</button>
        <?php endif; ?>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php' ?>
