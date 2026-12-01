<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: connexion.php');
    exit;
}
$pdo = getPDO();
$id_utilisateur = $_SESSION['id_utilisateur'];
$erreur = '';
$success = '';
$stmt = $pdo->prepare('SELECT cle_publique_e2e FROM utilisateurs WHERE id_utilisateur=?');
$stmt->execute([$id_utilisateur]);
$deja_active = (bool)$stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $cle_publique = $_POST['cle_publique'] ?? '';
    $cle_privee_chiffree = $_POST['cle_privee_chiffree'] ?? '';
    $iv_cle_privee = $_POST['iv_cle_privee'] ?? '';
    $sel_derivation = $_POST['sel_derivation'] ?? '';
    
    // Vérification du mot de passe
    $stmt = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id_utilisateur=?');
    $stmt->execute([$id_utilisateur]);
    $hash_actuel = $stmt->fetchColumn();

    if (!$hash_actuel || !password_verify($mot_de_passe, $hash_actuel)) {
        $erreur = 'Mot de passe incorrect. Impossible de générer les clés.';
    } elseif ($cle_publique === '' || $cle_privee_chiffree === '' || $iv_cle_privee === '' || $sel_derivation === '') {
        $erreur = 'Données de chiffrement incomplètes.';
    } else {
        $stmt = $pdo->prepare('UPDATE utilisateurs SET cle_publique_e2e=?, cle_privee_chiffree_e2e=?, iv_cle_privee_e2e=?, sel_derivation_e2e=? WHERE id_utilisateur=?');
        $stmt->execute([$cle_publique, $cle_privee_chiffree, $iv_cle_privee, $sel_derivation, $id_utilisateur]);
        $success = 'Chiffrement de bout en bout activé.';
    }

    // Réponse JSON pour l'AJAX
    header('Content-Type: application/json');
    if ($erreur) {
        echo json_encode(['succes' => false, 'erreur' => $erreur]);
    } else {
        echo json_encode(['succes' => true]);
    }
    exit;
}
require_once __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Activer le chiffrement de bout en bout</h1>
       <p class="text-muted">Cette page génère une paire de clés dans ton navigateur. La clé privée est chiffrée avec ton mot de passe avant d'être envoyée — le serveur ne voit jamais ta clé privée en clair.</p>
    <?php if ($deja_active): ?>
        <div class="alert alert-danger">
            <strong>Attention : tu as déjà activé le chiffrement.</strong><br>
            Regénérer tes clés remplacera définitivement les anciennes. Tous les messages chiffrés déjà échangés avec d'autres personnes deviendront <strong>impossibles à déchiffrer pour toujours</strong>, sans aucun moyen de les récupérer. Ne continue que si tu es certain de vouloir faire ça (par exemple après une perte d'accès).
        </div>
    <?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>

    <form id="form-activation" method="post" onsubmit="return false;" data-deja-active="<?= $deja_active ? '1' : '0' ?>">
        <?= csrf_champ() ?>
        <div class="mb-3">
            <label class="form-label">Confirme ton mot de passe</label>
            <input type="password" name="mot_de_passe" id="mot_de_passe" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Générer mes clés</button>
    </form>
    <div id="resultat" class="mt-3"></div>
</main>
<script>
document.getElementById('form-activation').addEventListener('submit', async (e) => {
    e.preventDefault();
    const dejaActive = e.target.dataset.dejaActive === '1';
    if (dejaActive && !confirm('Tu es sur le point de régénérer tes clés. Tous tes anciens messages chiffrés deviendront illisibles pour toujours. Confirmer ?')) {
        return;
    }
    const motDePasse = document.getElementById('mot_de_passe').value;
    const resultatDiv = document.getElementById('resultat');
    resultatDiv.innerHTML = '<div class="alert alert-info">Génération en cours...</div>';
    try {
        const donnees = await activerChiffrementE2E(motDePasse);
        const formData = new FormData();
        formData.append('csrf_token', document.querySelector('[name=csrf_token]').value);
        formData.append('mot_de_passe', motDePasse); // LIGNE AJOUTÉE
        formData.append('cle_publique', donnees.cle_publique);
        formData.append('cle_privee_chiffree', donnees.cle_privee_chiffree);
        formData.append('iv_cle_privee', donnees.iv_cle_privee);
        formData.append('sel_derivation', donnees.sel_derivation);
        
        const reponse = await fetch('activer_chiffrement_e2e.php', { method: 'POST', body: formData });
        const resultat = await reponse.json(); // On lit le JSON
        
        if (resultat.succes) {
            await deverrouillerClePrivee(
                motDePasse,
                donnees.cle_privee_chiffree,
                donnees.iv_cle_privee,
                donnees.sel_derivation
            );
            resultatDiv.innerHTML = '<div class="alert alert-success">Chiffrement activé et prêt à l\'emploi sur cet appareil. Tu peux dès maintenant utiliser la messagerie chiffrée.</div>';
        } else {
            resultatDiv.innerHTML = '<div class="alert alert-danger">Erreur : ' + resultat.erreur + '</div>';
        }
    } catch (err) {
        resultatDiv.innerHTML = '<div class="alert alert-danger">Erreur : ' + err.message + '</div>';
        console.error(err);
    }
});
</script>
<script src="js/crypto_e2e.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php' ?>