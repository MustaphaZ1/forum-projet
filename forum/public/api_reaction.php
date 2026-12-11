<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_utilisateur'])) {
    http_response_code(401);
    echo json_encode(['succes' => false, 'erreur' => 'Non connecté']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['succes' => false, 'erreur' => 'Méthode non autorisée']);
    exit;
}

csrf_verifier_json();

$id_utilisateur = (int)$_SESSION['id_utilisateur'];
$id_message = (int)($_POST['id_message'] ?? 0);

if ($id_message <= 0) {
    echo json_encode(['succes' => false, 'erreur' => 'Message invalide']);
    exit;
}

$pdo = getPDO();

// On cherche à qui appartient le message (pour la notification)
$stmt_msg = $pdo->prepare('SELECT id_utilisateur, id_sujet FROM messages WHERE id_message = ?');
$stmt_msg->execute([$id_message]);
$message_info = $stmt_msg->fetch();
$id_auteur = $message_info ? (int)$message_info['id_utilisateur'] : 0;
$id_sujet = $message_info ? (int)$message_info['id_sujet'] : 0;

// On vérifie si l'utilisateur a déjà réagi
$stmt = $pdo->prepare('SELECT id_reaction FROM reactions WHERE id_utilisateur=? AND id_message=?');
$stmt->execute([$id_utilisateur, $id_message]);
$deja_reagi = $stmt->fetch();

if ($deja_reagi) {
    // --- RETIRER LE LIKE ---
    $pdo->prepare('DELETE FROM reactions WHERE id_reaction=?')->execute([$deja_reagi['id_reaction']]);
    $action = 'retire';

    // On supprime la notification associée pour ne pas spammer
    if ($id_auteur && $id_auteur != $id_utilisateur) {
        $pdo->prepare('DELETE FROM notifications_forum WHERE id_utilisateur = ? AND id_message = ? AND type = "like"')
            ->execute([$id_auteur, $id_message]);
    }

} else {
    // --- AJOUTER LE LIKE ---
    $pdo->prepare('INSERT INTO reactions (id_utilisateur, id_message) VALUES (?, ?)')
        ->execute([$id_utilisateur, $id_message]);
    $action = 'ajoute';

    // On crée la notification si ce n'est pas notre propre message
    if ($id_auteur && $id_auteur != $id_utilisateur) {
        // On vérifie qu'il n'y a pas déjà une notification de like (sécurité anti-doublon)
        $stmt_check = $pdo->prepare('SELECT id_notification FROM notifications_forum WHERE id_utilisateur = ? AND id_message = ? AND type = "like"');
        $stmt_check->execute([$id_auteur, $id_message]);
        
        if (!$stmt_check->fetch()) {
            $stmt_notif = $pdo->prepare('INSERT INTO notifications_forum (id_utilisateur, id_message, id_sujet, type) VALUES (?, ?, ?, "like")');
            $stmt_notif->execute([$id_auteur, $id_message, $id_sujet]);
        }
    }
}

// On compte le nouveau total de likes pour ce message
$stmt = $pdo->prepare('SELECT COUNT(*) FROM reactions WHERE id_message=?');
$stmt->execute([$id_message]);
$total = $stmt->fetchColumn();

echo json_encode(['succes' => true, 'action' => $action, 'total' => $total]);