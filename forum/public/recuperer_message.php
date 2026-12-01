<?php
date_default_timezone_set('Europe/Paris');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fonctions_messages.php';
require_once __DIR__ . '/../includes/csrf.php';
header('Content-Type: application/json');
if (!isset($_SESSION['id_utilisateur']) || !isset($_SESSION['messagerie_deverrouillee'])){
    http_response_code(401);
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}
$id_utilisateur=(int)$_SESSION['id_utilisateur'];
$id_interlocuteur=$_GET['id_interlocuteur'] ?? null;
if (!$id_interlocuteur || !ctype_digit((string)$id_interlocuteur)){
    http_response_code(400);
    echo json_encode(['erreur' => 'Interlocuteur invalide']);
    exit;
}
$id_interlocuteur=(int)$id_interlocuteur;
$depuis_id = $_GET['depuis_id'] ?? 0;
if (!ctype_digit((string)$depuis_id)) {
    $depuis_id = 0;
}

$pdo=getPDO();
$maintenant=date('Y-m-d H:i:s');

// Marque comme lus les messages reçus, uniquement si l'onglet est visible
$nb_marques = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['marquer_lu'] ?? '') === '1') {
    csrf_verifier();
    $stmt=$pdo->prepare('UPDATE messages_prives SET lu=1, lu_a=?, expire_a=? WHERE id_expediteur=? AND id_destinataire=? AND lu=0');
    $stmt->execute([$maintenant, date('Y-m-d H:i:s', strtotime('+24 hours')), $id_interlocuteur, $id_utilisateur]);
    $nb_marques=$stmt->rowCount();
    header('Content-Type: application/json');
    echo json_encode(['succes' => true, 'marques' => $nb_marques]);
    exit;
}
header('X-Messages-Marques: ' . $nb_marques);

if ($depuis_id > 0) {
    // Rafraîchissement incrémental
    $stmt=$pdo->prepare('SELECT id_message_prive, id_expediteur, id_destinataire, contenu_chiffre, lu, date_envoi FROM messages_prives WHERE ((id_expediteur=? AND id_destinataire=? AND suppression_expediteur=0) OR (id_expediteur=? AND id_destinataire=? AND suppression_destinataire=0)) AND id_message_prive > ? AND (expire_a IS NULL OR expire_a > ?) ORDER BY date_envoi ASC, id_message_prive ASC');
    $stmt->execute([$id_utilisateur, $id_interlocuteur, $id_interlocuteur, $id_utilisateur, $depuis_id, $maintenant]);
} else {
    // Premier chargement : 10 derniers messages
    $stmt=$pdo->prepare('SELECT id_message_prive, id_expediteur, id_destinataire, contenu_chiffre, lu, date_envoi FROM messages_prives WHERE ((id_expediteur=? AND id_destinataire=? AND suppression_expediteur=0) OR (id_expediteur=? AND id_destinataire=? AND suppression_destinataire=0)) AND (expire_a IS NULL OR expire_a > ?) ORDER BY date_envoi ASC, id_message_prive ASC LIMIT 10');
    $stmt->execute([$id_utilisateur, $id_interlocuteur, $id_interlocuteur, $id_utilisateur, $maintenant]);
}

$messages=$stmt->fetchAll();
if ($depuis_id === 0) {
    $messages = array_reverse($messages); // Remet dans l'ordre chronologique
}

$resultat=[];
foreach ($messages as $message){
    try {
        $contenu=dechiffrerMessage($message['contenu_chiffre']);
    } catch (Throwable $e){
        $contenu='[Erreur de déchiffrement]';
    }
    $resultat[]=[
        'id_message_prive' => (int)$message['id_message_prive'], 
        'est_moi' => (int)$message['id_expediteur']===(int)$id_utilisateur, 
        'contenu' => $contenu, 
        'date_envoi' => $message['date_envoi']
    ];
}
echo json_encode($resultat);
exit;