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


$id_utilisateur = (int)$_SESSION['id_utilisateur'];
$id_message = (int)($_POST['id_message'] ?? 0);

if ($id_message <= 0) {
    echo json_encode(['succes' => false, 'erreur' => 'Message invalide']);
    exit;
}

$pdo = getPDO();

// On vérifie si l'utilisateur a déjà réagi à ce message
$stmt = $pdo->prepare('SELECT id_reaction FROM reactions WHERE id_utilisateur=? AND id_message=?');
$stmt->execute([$id_utilisateur, $id_message]);
$deja_reagi = $stmt->fetch();

if ($deja_reagi) {
    // Déjà liké -> on retire le like
    $pdo->prepare('DELETE FROM reactions WHERE id_reaction=?')->execute([$deja_reagi['id_reaction']]);
    $action = 'retire';
} else {
    // Pas encore liké -> on ajoute le like
    $pdo->prepare('INSERT INTO reactions (id_utilisateur, id_message) VALUES (?, ?)')
        ->execute([$id_utilisateur, $id_message]);
    $action = 'ajoute';
}

// On compte le nouveau total de likes pour ce message
$stmt = $pdo->prepare('SELECT COUNT(*) FROM reactions WHERE id_message=?');
$stmt->execute([$id_message]);
$total = $stmt->fetchColumn();

echo json_encode(['succes' => true, 'action' => $action, 'total' => $total]);