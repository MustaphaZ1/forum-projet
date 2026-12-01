<?php
require_once __DIR__ . '/../config/database.php';

// 1. Si on ne précise pas d'ID, on redirige vers son propre profil
if (!isset($_GET['id_utilisateur']) || !ctype_digit((string)$_GET['id_utilisateur'])) {
    if (isset($_SESSION['id_utilisateur'])) {
        header('Location: profil.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$id_profil = (int)$_GET['id_utilisateur'];
$pdo = getPDO();

// Si l'utilisateur demande son propre profil, on le renvoie vers profil.php
if (isset($_SESSION['id_utilisateur']) && $_SESSION['id_utilisateur'] === $id_profil) {
    header('Location: profil.php');
    exit;
}

// 2. Récupérer les infos publiques (PAS D'EMAIL)
$stmt = $pdo->prepare('SELECT pseudo, date_inscription, est_admin FROM utilisateurs WHERE id_utilisateur = ?');
$stmt->execute([$id_profil]);
$utilisateur = $stmt->fetch();

if (!$utilisateur) {
    die('Cet utilisateur n\'existe pas.');
}
$pageTitle = $utilisateur['pseudo'];

// 3. Récupérer les statistiques (avec des requêtes COUNT plus propres que rowCount)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM sujets WHERE id_utilisateur = ?');
$stmt->execute([$id_profil]);
$nb_sujets = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE id_utilisateur = ?');
$stmt->execute([$id_profil]);
$nb_messages = $stmt->fetchColumn();

// 4. Vérifier s'il a activé le chiffrement E2E
$stmt = $pdo->prepare('SELECT cle_publique_e2e FROM utilisateurs WHERE id_utilisateur = ?');
$stmt->execute([$id_profil]);
$a_active_e2e = (bool)$stmt->fetchColumn();
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5" style="max-width: 600px;">
    <p><a href="index.php">&larr; Retour à l'accueil</a></p>
    
    <div class="card shadow-sm border-0">
        <div class="card-body text-center p-5">
            <!-- Avatar par défaut avec la première lettre du pseudo -->
            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px; font-size: 3rem;">
                <?= strtoupper(substr($utilisateur['pseudo'], 0, 1)) ?>
            </div>
            
            <h2 class="mb-1"><?= htmlspecialchars($utilisateur['pseudo']) ?></h2>
            
            <?php if ($utilisateur['est_admin']): ?>
                <span class="badge bg-danger mb-3">Administrateur</span>
            <?php endif; ?>
            
            <p class="text-muted small">
                Membre depuis le <?= date('d/m/Y', strtotime($utilisateur['date_inscription'])) ?>
            </p>

            <div class="row mt-4 mb-4">
                <div class="col-6 border-end">
                    <h4 class="mb-0"><?= $nb_sujets ?></h4>
                    <span class="text-muted small">Sujets créés</span>
                </div>
                <div class="col-6">
                    <h4 class="mb-0"><?= $nb_messages ?></h4>
                    <span class="text-muted small">Messages postés</span>
                </div>
            </div>

            <!-- Boutons d'action -->
            <?php if (isset($_SESSION['id_utilisateur'])): ?>
                <div class="d-grid gap-2">
                    <a href="conversation.php?id_utilisateur=<?= $id_profil ?>" class="btn btn-primary">Envoyer un message privé</a>
                    
                    <?php if ($a_active_e2e): ?>
                        <a href="conversation_e2e.php?id_utilisateur=<?= $id_profil ?>" class="btn btn-outline-success">🔒 Message chiffré (E2E)</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary small mb-0">Connecte-toi pour interagir avec ce membre.</div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php' ?>