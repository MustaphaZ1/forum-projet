<?php require_once __DIR__ . '/header.php'; ?>

<h1 class="mb-4">Tableau de bord</h1>

<?php
// Récupération des statistiques
$nb_users = $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
$nb_sujets = $pdo->query('SELECT COUNT(*) FROM sujets')->fetchColumn();
$nb_messages = $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
?>

<div class="row">
    <div class="col-md-4">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <h5 class="card-title">Utilisateurs</h5>
                <p class="card-text display-4"><?= $nb_users ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success mb-3">
            <div class="card-body">
                <h5 class="card-title">Sujets</h5>
                <p class="card-text display-4"><?= $nb_sujets ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <h5 class="card-title">Messages</h5>
                <p class="card-text display-4"><?= $nb_messages ?></p>
            </div>
        </div>
    </div>
</div>

</div></body></html>