<?php require_once __DIR__ . '/header.php'; ?>

<h1 class="mb-4">Gestion des messages</h1>

<?php
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    csrf_verifier();
    $id_message = (int)$_POST['id_message'];
    
    $stmt = $pdo->prepare('DELETE FROM messages WHERE id_message = ?');
    $stmt->execute([$id_message]);
    $success = 'Message supprimé avec succès.';
}
if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success) . '</div>';

// Fonction pour trier les messages par parent (thread)
function trierMessagesAdmin(array $messages, ?int $parentId = null, int $profondeur = 0): array {
    $resultat = [];
    foreach ($messages as $message) {
        $messageParentId = $message['id_message_1'] !== null ? (int)$message['id_message_1'] : null;
        if ($messageParentId === $parentId) {
            $message['profondeur'] = $profondeur;
            $resultat[] = $message;
            $reponses = trierMessagesAdmin($messages, (int)$message['id_message'], $profondeur + 1);
            $resultat = array_merge($resultat, $reponses);
        }
    }
    return $resultat;
}

// 1. On récupère TOUS les sujets (avec le nom de leur catégorie)
$sql_sujets = 'SELECT sujets.*, categories.nom AS nom_categorie 
               FROM sujets 
               JOIN categories ON sujets.id_categorie = categories.id_categorie 
               ORDER BY sujets.date_creation DESC';
$sujets = $pdo->query($sql_sujets)->fetchAll();

// 2. On récupère TOUS les messages avec l'auteur
$sql_messages = 'SELECT messages.*, utilisateurs.pseudo 
                 FROM messages 
                 JOIN utilisateurs ON messages.id_utilisateur = utilisateurs.id_utilisateur 
                 ORDER BY messages.date_creation ASC';
$tous_les_messages = $pdo->query($sql_messages)->fetchAll();

// 3. On regroupe les messages par ID de sujet
$messages_par_sujet = [];
foreach ($tous_les_messages as $m) {
    $messages_par_sujet[$m['id_sujet']][] = $m;
}
?>

<div class="accordion" id="accordionMessages">
    <?php foreach ($sujets as $sujet): 
        $messages_du_sujet = $messages_par_sujet[$sujet['id_sujet']] ?? [];
        
        // Si le sujet n'a aucun message, on passe au suivant
        if (empty($messages_du_sujet)) continue;

        // On trie les messages de ce sujet pour respecter la hiérarchie parent/enfant
        $messages_tries = trierMessagesAdmin($messages_du_sujet);
    ?>
        <!-- ACCORDÉON POUR CHAQUE SUJET -->
        <details class="card mb-3 shadow-sm">
            <summary class="card-header bg-dark text-white" style="cursor: pointer;">
                <strong><?= htmlspecialchars($sujet['titre']) ?></strong> 
                <span class="badge bg-primary ms-2"><?= htmlspecialchars($sujet['nom_categorie']) ?></span>
                <span class="text-muted float-end"><?= count($messages_du_sujet) ?> message(s)</span>
            </summary>
            
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Auteur</th>
                            <th>Contenu</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages_tries as $m): 
                            $est_reponse = ($m['id_message_1'] !== null);
                        ?>
                            <tr>
                                <td><?= $m['id_message'] ?></td>
                                <td><?= htmlspecialchars($m['pseudo']) ?></td>
                                <td>
                                    <?php if ($est_reponse): ?>
                                        <span class="text-muted me-1">↳</span>
                                    <?php endif; ?>
                                    <!-- L'indentation visuelle basée sur la profondeur -->
                                    <span style="padding-left: <?= $m['profondeur'] * 20 ?>px;">
                                        <?php if ($est_reponse): ?>
                                            <span class="badge bg-info text-dark me-1">Réponse</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary me-1">Sujet</span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars(mb_strimwidth($m['contenu'], 0, 60, '...')) ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($m['date_creation'])) ?></td>
                                <td>
                                    <form method="post" onsubmit="return confirm('Supprimer ce message ? (Ses réponses seront aussi supprimées)');">
                                        <?= csrf_champ() ?>
                                        <input type="hidden" name="id_message" value="<?= $m['id_message'] ?>">
                                        <button type="submit" name="supprimer" class="btn btn-sm btn-danger">Suppr.</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endforeach; ?>
</div>

</div></body></html>