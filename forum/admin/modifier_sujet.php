<?php require_once __DIR__ . '/header.php'; ?>

<?php
$erreur = '';
$success = '';

$id_sujet = $_GET['id_sujet'] ?? null;
if (!$id_sujet || !ctype_digit((string)$id_sujet)) {
    die('ID de sujet invalide.');
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $titre = trim($_POST['titre'] ?? '');
    $id_categorie = (int)($_POST['id_categorie'] ?? 0);

    if ($titre === '') {
        $erreur = 'Le titre ne peut pas être vide.';
    } else {
        $stmt = $pdo->prepare('UPDATE sujets SET titre = ?, id_categorie = ? WHERE id_sujet = ?');
        $stmt->execute([$titre, $id_categorie, $id_sujet]);
        $success = 'Sujet modifié avec succès.';
    }
}

// Récupération des données actuelles du sujet
$stmt = $pdo->prepare('SELECT * FROM sujets WHERE id_sujet = ?');
$stmt->execute([$id_sujet]);
$sujet = $stmt->fetch();

if (!$sujet) {
    die('Sujet introuvable.');
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Modifier le sujet #<?= $sujet['id_sujet'] ?></h1>
    <a href="sujets.php" class="btn btn-secondary">Retour aux sujets</a>
</div>

<?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post">
            <?= csrf_champ() ?>
            <div class="mb-3">
                <label class="form-label">Titre du sujet</label>
                <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($sujet['titre']) ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Catégorie</label>
                <select name="id_categorie" class="form-select" required>
                    <?php
                    $categories = $pdo->query('SELECT * FROM categories ORDER BY nom ASC')->fetchAll();
                    foreach ($categories as $cat):
                    ?>
                        <option value="<?= $cat['id_categorie'] ?>" <?= $cat['id_categorie'] == $sujet['id_categorie'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </form>
    </div>
</div>
</div></body></html>