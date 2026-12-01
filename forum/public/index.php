<?php
    ini_set('display_errors', 1);
error_reporting(E_ALL);
$pageTitle = 'Accueil';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
$pdo=getPDO();
$stmt=$pdo->query('SELECT * FROM categories ORDER BY ordre DESC');
$categories=$stmt->fetchAll();
?>
        <main>
        <a href="game/Zombie-Web/zombillimited.html" class="btn btn-primary btn-sm mb-3">Call Zombies</a>
        <a href="mini-jeu-snake.php" class="btn btn-primary btn-sm mb-3">Mini-jeu du Serpent</a>
        <a href="mini-jeu-memory.php" class="btn btn-primary btn-sm mb-3">Mini-jeu Memoire</a>
        <a href="mini-jeu-taupe.php" class="btn btn-primary btn-sm mb-3">Mini-jeu des Taupes</a>
        <a href="mini-jeu-pendu.php" class="btn btn-primary btn-sm mb-3">Mini-jeu du Pendu</a>
        <a href="mini-jeu-chifoumi.php" class="btn btn-primary btn-sm mb-3">Mini-jeu Chifoumi</a>
        <a href="mini-jeu-plus_moins.php" class="btn btn-primary btn-sm mb-3">Mini-jeu Plus/Moins</a>
        <?php if (isset($_SESSION['pseudo'])): ?>
            <br>
            <a href="nouvelle_categorie.php" class="btn btn-primary mb-3">Ajouter une nouvelle catégorie</a>
        <?php endif; ?>
        <div class="list-group mt-4">
            <?php foreach($categories as $categorie): ?>
                <a href="categorie.php?id_categorie=<?= $categorie['id_categorie'] ?>"class="list-group-item list-group-item-action">
                    <h5 class="mb-1"><?= htmlspecialchars($categorie['nom']) ?></h5>
                    <p class="mb-1 text-muted"><?= htmlspecialchars($categorie['description']) ?></p>
                </a>
                <?php endforeach; ?>
        </div>
        </main>
<?php require_once __DIR__ . '/../includes/footer.php' ?>