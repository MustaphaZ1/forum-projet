<?php
// admin/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

// 1. Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: ../public/connexion.php');
    exit;
}

// 2. Vérifier qu'il est admin
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT est_admin FROM utilisateurs WHERE id_utilisateur = ?');
$stmt->execute([$_SESSION['id_utilisateur']]);
$est_admin = $stmt->fetchColumn();

if (!$est_admin) {
    http_response_code(403);
    die('Accès refusé. Tu n\'es pas administrateur.');
}
?>