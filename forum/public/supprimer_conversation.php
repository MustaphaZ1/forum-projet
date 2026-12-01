<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['id_utilisateur']) || !isset($_SESSION['messagerie_deverrouillee'])){
    header('Location: acces_messagerie.php');
    exit;
}
csrf_verifier(); // POINT 19
$id_interlocuteur=$_POST['id_interlocuteur'] ?? null;
if (!$id_interlocuteur || !ctype_digit((string)$id_interlocuteur)){
    die('Interlocuteur invalide');
}
$id_utilisateur = $_SESSION['id_utilisateur'];
$pdo=getPDO();
$pdo->prepare('UPDATE messages_prives SET suppression_expediteur=1 WHERE id_expediteur=? AND id_destinataire=?')
    ->execute([$id_utilisateur, $id_interlocuteur]);
$pdo->prepare('UPDATE messages_prives SET suppression_destinataire=1 WHERE id_expediteur=? AND id_destinataire=?')
    ->execute([$id_interlocuteur, $id_utilisateur]);
// POINT 20 : Nettoyage définitif de la BDD si les deux ont supprimé
$pdo->prepare('DELETE FROM messages_prives WHERE suppression_expediteur=1 AND suppression_destinataire=1')->execute();
header('Location: messages_prives.php');
exit;