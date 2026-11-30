<?php require_once __DIR__ . '/header.php'; ?>

<h1 class="mb-4">Gestion des utilisateurs</h1>

<?php
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    csrf_verifier();
    $id_user = (int)$_POST['id_utilisateur'];
    
    // Empêche l'admin de se supprimer lui-même par accident
    if ($id_user === (int)$_SESSION['id_utilisateur']) {
        $erreur = 'Tu ne peux pas supprimer ton propre compte admin.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id_utilisateur = ?');
        $stmt->execute([$id_user]);
        $success = 'Utilisateur supprimé. (Ses messages/sujets ont été nettoyés par la cascade).';
    }
}
if (isset($erreur)) echo '<div class="alert alert-danger">' . htmlspecialchars($erreur) . '</div>';
if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success) . '</div>';
?>

<table class="table table-bordered bg-white">
    <thead>
        <tr>
            <th>ID</th>
            <th>Pseudo</th>
            <th>Email</th>
            <th>Rôle</th>
            <th>Date d'inscription</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $users = $pdo->query('SELECT * FROM utilisateurs ORDER BY id_utilisateur ASC')->fetchAll();
        foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id_utilisateur'] ?></td>
                <td><?= htmlspecialchars($u['pseudo']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <?php if ($u['est_admin']): ?>
                        <span class="badge bg-danger">Admin</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Membre</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                <td>
                    <?php if ($u['id_utilisateur'] !== $_SESSION['id_utilisateur']): ?>
                        <form method="post" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="id_utilisateur" value="<?= $u['id_utilisateur'] ?>">
                            <button type="submit" name="supprimer" class="btn btn-sm btn-danger">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</div></body></html>