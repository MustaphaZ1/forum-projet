<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_utilisateur'])) {
    http_response_code(401);
    echo json_encode(['succes' => false]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id_notification = (int)($_POST['id_notification'] ?? 0);
$id_utilisateur = (int)$_SESSION['id_utilisateur'];

if ($id_notification > 0) {
    $pdo = getPDO();
    // On SUPPRIME définitivement la notification de la base de données
    $stmt = $pdo->prepare('DELETE FROM notifications_forum WHERE id_notification = ? AND id_utilisateur = ?');
    $stmt->execute([$id_notification, $id_utilisateur]);
}

echo json_encode(['succes' => true]);