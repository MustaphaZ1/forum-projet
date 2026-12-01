<?php
$pageTitle = 'Mini-jeu Pendu';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$id_utilisateur = $_SESSION['id_utilisateur'];
// Configuration du jeu
define('MAX_ERRORS', 6);
$liste_mots = ['ROBOT','MAISON','LAPIN','BALLON','PAPILLON','BOULANGER','ATTRACTION','AVENTURE','LYNX','PARAPLUIE','BOUSSOLE','COURGETTE','GINGEMBRE','FRAMBOISE','ORDINATEUR',];
// Initialisation ou réinitialisation du jeu
if (!isset($_SESSION['word_to_guess']) || isset($_POST['reset'])) {
    $mot_choisi = $liste_mots[array_rand($liste_mots)];
    $_SESSION['word_to_guess'] = strtoupper($mot_choisi);
    $_SESSION['used_letters'] = [];
    $_SESSION['errors'] = 0;
    $_SESSION['game_over'] = false;
    $_SESSION['victory'] = false;
    $_SESSION['message'] = "Trouvez le mot secret avant le pendu !";
}
// Traitement de la lettre proposée
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['letter']) && !$_SESSION['game_over']) {
    $letter = strtoupper($_POST['letter']);
    if (!in_array($letter, $_SESSION['used_letters'])) {
        $_SESSION['used_letters'][] = $letter;
        if (strpos($_SESSION['word_to_guess'], $letter) === false) {
            $_SESSION['errors']++;
            $_SESSION['message'] = "❌ La lettre '$letter' n'est pas dans le mot !";
        } else {
            $_SESSION['message'] = "✅ Bonne pioche ! La lettre '$letter' y est.";
        }
    }
    $word_revealed = true;
    for ($i = 0; $i < strlen($_SESSION['word_to_guess']); $i++) {
        if (!in_array($_SESSION['word_to_guess'][$i], $_SESSION['used_letters'])) {
            $word_revealed = false;
            break;
        }
    }
    if ($word_revealed) {
        $_SESSION['message'] = "Bien joué ! Vous avez trouvé le mot secret !";
        $_SESSION['victory'] = true;
        $_SESSION['game_over'] = true;
    } elseif ($_SESSION['errors'] >= MAX_ERRORS) {
        $_SESSION['message'] = "Dommage ! Le mot secret était : " . $_SESSION['word_to_guess'];
        $_SESSION['game_over'] = true;
    }
}
$display_word = '';
for ($i = 0; $i < strlen($_SESSION['word_to_guess']); $i++) {
    $letter = $_SESSION['word_to_guess'][$i];
    if (in_array($letter, $_SESSION['used_letters']) || $_SESSION['game_over']) {
        $display_word .= $letter . ' ';
    } else {
        $display_word .= '_ ';
    }
}
?>
<!-- Lien vers le fichier CSS UNIQUE pour le pendu -->
<link rel="stylesheet" href="/forum/public/assets/theme_pendu.css">
<p><a href="/forum/public/index.php">&larr; Retour à l'accueil</a></p>
<div class="pendu-container">
    <h1>Le Jeu du Pendu</h1> 
    <div class="pendu-scoreboard">
        <div>Erreurs : <span class="pendu-score"><?php echo $_SESSION['errors']; ?> / <?php echo MAX_ERRORS; ?></span></div>
    </div>  
    <div class="pendu-results">
        <div id="pendu-detail" class="<?php 
            if ($_SESSION['victory']) echo 'victory'; 
            elseif ($_SESSION['game_over']) echo 'defeat'; 
        ?>">
            <?php echo $_SESSION['message']; ?>
        </div>
    </div>
    <div class="pendu-word-display">
        <?php echo trim($display_word); ?>
    </div>
    <form method="POST" action="" class="pendu-form">
        <?php if (!$_SESSION['game_over']): ?>
            <div class="pendu-keyboard">
                <?php 
                $alphabet = range('A', 'Z');
                foreach ($alphabet as $char): 
                    $disabled = in_array($char, $_SESSION['used_letters']) ? 'disabled' : '';
                ?>
                    <button type="submit" name="letter" value="<?php echo $char; ?>" class="pendu-letter-btn" <?php echo $disabled; ?>>
                        <?php echo $char; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <button type="submit" name="reset" class="pendu-reset-btn">Rejouer une partie</button>
        <?php endif; ?>
        <?php if (!$_SESSION['game_over'] && !empty($_SESSION['used_letters'])): ?>
            <button type="submit" name="reset" class="pendu-reset-btn secondary">Changer de mot</button>
        <?php endif; ?>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php' ?>