<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

if (!isset($_SESSION['id_utilisateur'])) {
    http_response_code(401);
    echo json_encode(['succes' => false, 'erreur' => 'Non authentifié']);
    exit;
}

$id_utilisateur = (int)$_SESSION['id_utilisateur'];
$pdo = getPDO();

// 1. Compter les notifications non lues
$stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications_forum WHERE id_utilisateur = ? AND lu = 0');
$stmt->execute([$id_utilisateur]);
$total = (int)$stmt->fetchColumn();

// 2. Récupérer les 5 dernières notifications (lues ou non) pour le menu
$sql = 'SELECT n.*, m.contenu AS message_contenu, s.titre AS sujet_titre, u.pseudo AS auteur_pseudo, n.type 
        FROM notifications_forum n
        JOIN messages m ON n.id_message = m.id_message
        JOIN sujets s ON n.id_sujet = s.id_sujet
        JOIN utilisateurs u ON m.id_utilisateur = u.id_utilisateur
        WHERE n.id_utilisateur = ?
        ORDER BY n.date_creation DESC
        LIMIT 5';
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_utilisateur]);
$notifs = $stmt->fetchAll();

// 3. Formater les données pour le JS
$liste = [];
foreach ($notifs as $n) {
    $liste[] = [
        'id' => $n['id_notification'],
        'auteur' => htmlspecialchars($n['auteur_pseudo']),
        'sujet' => htmlspecialchars($n['sujet_titre']),
        'extrait' => htmlspecialchars(mb_strimwidth($n['message_contenu'], 0, 40, '...')),
        'lien' => 'sujet.php?id_sujet=' . $n['id_sujet'] . '#message-' . $n['id_message'],
        'lu' => (bool)$n['lu'],
        'type' => $n['type']
    ];
}

echo json_encode([
    'succes' => true, 
    'non_lues' => $total,
    'notifications' => $liste
]);