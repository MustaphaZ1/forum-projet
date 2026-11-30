<?php require_once __DIR__ . '/header.php'; ?>

<h1 class="mb-4">Gestion des catégories</h1>

<?php
$erreur = '';
$success = '';
$editer_categorie = null;

// Mode Édition
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id_categorie = ?');
    $stmt->execute([$_GET['edit']]);
    $editer_categorie = $stmt->fetch();
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    // Ajout
    if (isset($_POST['ajouter'])) {
        $nom = trim($_POST['nom'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($nom === '') {
            $erreur = 'Le nom est obligatoire.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (nom, description) VALUES (?, ?)');
            $stmt->execute([$nom, $desc]);
            $success = 'Catégorie ajoutée.';
        }
    }
    
    // Modification
    if (isset($_POST['modifier'])) {
        $id_cat = (int)$_POST['id_categorie'];
        $nom = trim($_POST['nom'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($nom === '') {
            $erreur = 'Le nom est obligatoire.';
        } else {
            $stmt = $pdo->prepare('UPDATE categories SET nom = ?, description = ? WHERE id_categorie = ?');
            $stmt->execute([$nom, $desc, $id_cat]);
            $success = 'Catégorie modifiée.';
            $editer_categorie = null; // Ferme le mode édition
        }
    }
    
    // Suppression
    if (isset($_POST['supprimer'])) {
        $id_cat = (int)$_POST['id_categorie'];
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id_categorie = ?');
        $stmt->execute([$id_cat]);
        $success = 'Catégorie supprimée.';
    }
}

if ($erreur) echo '<div class="alert alert-danger">' . htmlspecialchars($erreur) . '</div>';
if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success) . '</div>';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <?= $editer_categorie ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?>
            </div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_champ() ?>
                    <?php if ($editer_categorie): ?>
                        <input type="hidden" name="id_categorie" value="<?= $editer_categorie['id_categorie'] ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label>Nom</label>
                        <input type="text" name="nom" class="form-control" value="<?= $editer_categorie ? htmlspecialchars($editer_categorie['nom']) : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Description</label>
                        <input type="text" name="description" class="form-control" value="<?= $editer_categorie ? htmlspecialchars($editer_categorie['description']) : '' ?>">
                    </div>
                    
                    <?php if ($editer_categorie): ?>
                        <button type="submit" name="modifier" class="btn btn-warning">Enregistrer</button>
                        <a href="categories.php" class="btn btn-secondary">Annuler</a>
                    <?php else: ?>
                        <button type="submit" name="ajouter" class="btn btn-success">Ajouter</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <table class="table table-bordered bg-white">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $categories = $pdo->query('SELECT * FROM categories ORDER BY ordre ASC, id_categorie ASC')->fetchAll();
                foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= $cat['id_categorie'] ?></td>
                        <td><?= htmlspecialchars($cat['nom']) ?></td>
                        <td><?= htmlspecialchars($cat['description']) ?></td>
                        <td>
                            <a href="categories.php?edit=<?= $cat['id_categorie'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette catégorie et TOUS ses sujets ?');">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id_categorie" value="<?= $cat['id_categorie'] ?>">
                                <button type="submit" name="supprimer" class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div></body></html>