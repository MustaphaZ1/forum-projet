<?php require_once __DIR__ . '/header.php'; ?>

<h1 class="mb-4">Gestion des sujets</h1>

<?php
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    csrf_verifier();
    $id_sujet = (int)$_POST['id_sujet'];
    
    // La suppression du sujet supprimera tous les messages liés (ON DELETE CASCADE)
    $stmt = $pdo->prepare('DELETE FROM sujets WHERE id_sujet = ?');
    $stmt->execute([$id_sujet]);
    $success = 'Sujet et tous ses messages ont été supprimés.';
}
if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success) . '</div>';
?>

<div class="table-responsive">
    <table class="table table-bordered table-hover bg-white">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Titre</th>
                <th>Catégorie</th>
                <th>Auteur</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = 'SELECT sujets.*, utilisateurs.pseudo, categories.nom AS nom_categorie 
                    FROM sujets 
                    JOIN utilisateurs ON sujets.id_utilisateur = utilisateurs.id_utilisateur 
                    JOIN categories ON sujets.id_categorie = categories.id_categorie 
                    ORDER BY sujets.date_creation DESC';
            $sujets = $pdo->query($sql)->fetchAll();
            
            foreach ($sujets as $s): ?>
                <tr>
                    <td><?= $s['id_sujet'] ?></td>
                    <td>
                        <a href="../public/sujet.php?id_sujet=<?= $s['id_sujet'] ?>" target="_blank">
                            <?= htmlspecialchars($s['titre']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($s['nom_categorie']) ?></td>
                    <td><?= htmlspecialchars($s['pseudo']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($s['date_creation'])) ?></td>
                    <td>
                        <!-- Bouton Modifier -->
                        <a href="modifier_sujet.php?id_sujet=<?= $s['id_sujet'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                        
                        <!-- Bouton Supprimer -->
                        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce sujet et TOUS ses messages ?');">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="id_sujet" value="<?= $s['id_sujet'] ?>">
                            <button type="submit" name="supprimer" class="btn btn-sm btn-danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div></body></html>