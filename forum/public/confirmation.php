<?php
require_once __DIR__ . '/../config/database.php';
$erreur='';
$success='';
$token = $_GET['token'] ?? '';
if ($token === ''){
    $erreur = 'Lien de confirmation invalide.';
} else {
    $pdo = getPDO();
    $tokenHash = hash('sha256', $token);
    
    // On cherche le hash ET on vérifie que la date d'expiration est dans le futur
    $stmt = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE token_confirmation = ? AND token_expiration > ?');
    $stmt->execute([$tokenHash, date('Y-m-d H:i:s')]);
    $utilisateur = $stmt->fetch();
    
    if (!$utilisateur){
        $erreur = 'Ce lien de confirmation est invalide ou a expiré.';
    } else {
        $update = $pdo->prepare('UPDATE utilisateurs SET email_confirme = 1, token_confirmation = NULL, token_expiration = NULL WHERE id_utilisateur = ?');
        $update->execute([$utilisateur['id_utilisateur']]);
        $success = 'Ton compte a été confirmé ! Tu peux maintenant te connecter.';
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<main>
    <p><a href="/index.php">&larr; Retour aux catégories</a></p>
    <?php if ($erreur): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?><br><br>
        <a href="/connexion.php" class="btn btn-success btn-sm">Se connecter</a>
    </div>
	<?php endif; ?>
</main>