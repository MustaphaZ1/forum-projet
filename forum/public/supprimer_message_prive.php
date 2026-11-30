<?php
session_start();
$estAjax = !empty($_POST['ajax']);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

// PROTECTION : Si l'utilisateur n'est pas connecté
if (!isset($_SESSION['id_utilisateur'])){
    if ($estAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['succes' => false, 'erreur' => 'Session expirée. Veuillez vous reconnecter.']);
        exit;
    }
    header('Location: connexion.php');
    exit;
}

// Sécurité : On vérifie TOUJOURS le token CSRF, qu'on soit en AJAX ou non
csrf_verifier();

// Récupération des données
$id_message_prive = $_POST['id_message_prive'] ?? null;
$id_interlocuteur = $_POST['id_interlocuteur'] ?? null;

// Gestion des erreurs (Version AJAX + Version classique)
if (!$id_message_prive || !ctype_digit((string)$id_message_prive)){
    if ($estAjax) { header('Content-Type: application/json'); echo json_encode(['succes' => false, 'erreur' => 'Message invalide']); exit; }
    die('Message invalide');
}

if (!$id_interlocuteur || !ctype_digit((string)$id_interlocuteur)){
    if ($estAjax) { header('Content-Type: application/json'); echo json_encode(['succes' => false, 'erreur' => 'Interlocuteur invalide']); exit; }
    die('Interlocuteur invalide');
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id_expediteur, id_destinataire FROM messages_prives WHERE id_message_prive=?');
$stmt->execute([$id_message_prive]);
$message = $stmt->fetch();

if (!$message){
    if ($estAjax) { header('Content-Type: application/json'); echo json_encode(['succes' => false, 'erreur' => 'Message introuvable']); exit; }
    die('Message introuvable');
}

// Logique de masquage du message
if ((int)$message['id_expediteur'] === (int)$_SESSION['id_utilisateur']){
    $stmt = $pdo->prepare('UPDATE messages_prives SET suppression_expediteur=1 WHERE id_message_prive=?');
    $stmt->execute([$id_message_prive]);
} elseif ((int)$message['id_destinataire'] === (int)$_SESSION['id_utilisateur']){
    $stmt = $pdo->prepare('UPDATE messages_prives SET suppression_destinataire=1 WHERE id_message_prive=?');
    $stmt->execute([$id_message_prive]);
} else {
    if ($estAjax) { header('Content-Type: application/json'); echo json_encode(['succes' => false, 'erreur' => 'Action non autorisée']); exit; }
    die('Tu ne peux pas supprimer ce message');
}

// Suppression définitive de la BDD si les deux l'ont masqué
$stmt = $pdo->prepare('DELETE FROM messages_prives WHERE id_message_prive=? AND suppression_expediteur=1 AND suppression_destinataire=1');
$stmt->execute([$id_message_prive]);

// RÉPONSE AJAX PROPRE
if ($estAjax){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['succes' => true]);
    exit; // On stoppe ici ! Le header.php ne sera jamais chargé en AJAX.
}

// Si ce n'est pas de l'AJAX, on charge le visuel et on redirige
require_once __DIR__ . '/../includes/header.php';
header('Location: conversation.php?id_utilisateur=' . $id_interlocuteur);
exit;
?>
<?php require_once __DIR__ . '/../includes/footer.php' ?>