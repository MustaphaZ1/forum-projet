<?php
$pageTitle = 'Connexion';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
$erreur='';
$estAjax = !empty($_POST['ajax']);
if ($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verifier();
    $email=strtolower(trim($_POST['email']??''));
    $mot_de_passe=$_POST['mot_de_passe']??'';
    if ($email === ''|| $mot_de_passe ===''){
        $erreur='Tous les champs sont obligatoires.';
    } else {
        $pdo=getPDO();
        $stmt=$pdo->prepare('SELECT id_utilisateur, pseudo, mot_de_passe, email_confirme, cle_privee_chiffree_e2e, iv_cle_privee_e2e, sel_derivation_e2e, tentatives_connexion, connexion_bloquee_jusqua FROM utilisateurs WHERE email=?');
        $stmt->execute([$email]);
        $utilisateur=$stmt->fetch();

        // Hash factice pour égaliser le timing quand l'email n'existe pas.
        // C'est un hash bcrypt d'une chaîne aléatoire — il ne correspond à aucun compte réel.
        $hashFactice = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

        // password_verify est TOUJOURS exécuté (timing constant),
        // avec le vrai hash si le compte existe, un hash bidon sinon.
        $mdpOK = $utilisateur
            ? password_verify($mot_de_passe, $utilisateur['mot_de_passe'])
            : password_verify($mot_de_passe, $hashFactice);

        $estBloque = $utilisateur
            && $utilisateur['connexion_bloquee_jusqua']
            && strtotime($utilisateur['connexion_bloquee_jusqua']) > time();

        if ($utilisateur && $mdpOK && !$estBloque && !$utilisateur['email_confirme']) {
            // Mot de passe correct, mais email non confirmé.
            // Message clair OK ici : l'utilisateur a prouvé son identité.
            $erreur = 'Merci de confirmer ton email avant de te connecter';
        } elseif ($utilisateur && $mdpOK && !$estBloque) {
            // Succès
            $pdo->prepare('UPDATE utilisateurs SET tentatives_connexion=0, connexion_bloquee_jusqua=NULL WHERE id_utilisateur=?')
                ->execute([$utilisateur['id_utilisateur']]);
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['id_utilisateur']=$utilisateur['id_utilisateur'];
            $_SESSION['pseudo']=$utilisateur['pseudo'];
            if ($estAjax){
                header('Content-Type: application/json');
                echo json_encode([
                    'succes' => true,
                    'cle_privee_chiffree' => $utilisateur['cle_privee_chiffree_e2e'],
                    'iv_cle_privee' => $utilisateur['iv_cle_privee_e2e'],
                    'sel_derivation' => $utilisateur['sel_derivation_e2e'],
                ]);
                exit;
            }
            header('Location: index.php');
            exit;
        } else {
            // Échec : mauvais mot de passe, email inexistant, ou compte bloqué.
            // On incrémente le compteur seulement si le compte existe ET n'est pas déjà bloqué
            // (sinon un attaquant pourrait prolonger indéfiniment le blocage en spammant).
            if ($utilisateur && !$estBloque) {
                $tentatives = (int)$utilisateur['tentatives_connexion'] + 1;
                $blocage = null;
                if ($tentatives >= 3) {
                    $blocage = date('Y-m-d H:i:s', time() + 200);
                    $tentatives = 0;
                }
                $pdo->prepare('UPDATE utilisateurs SET tentatives_connexion=?, connexion_bloquee_jusqua=? WHERE id_utilisateur=?')
                    ->execute([$tentatives, $blocage, $utilisateur['id_utilisateur']]);
            }
            // Message UNIQUE — pas de distinction entre les cas
            $erreur = 'Email ou mot de passe incorrect. Si tu as fait plusieurs tentatives, patiente quelques minutes avant de réessayer.';
        }
    }

    if ($estAjax){
        header('Content-Type: application/json');
        echo json_encode(['succes'=>false, 'erreur'=>$erreur]);
        exit;
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
    <main>
    <h1 class="mb-4">Connexion</h1>
    <?php if($erreur):?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif;?>
    <form action="" method="post" id="form-connexion">
        <?= csrf_champ() ?>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" id="email" class="form-control" required placeholder="Entrez votre email">
        </div>
        <div class="mb-3">
            <label for="mot_de_passe" class="form-label">Mot de passe</label>
            <input type="password" name="mot_de_passe" id="mot_de_passe" class="form-control" placeholder="Entrez votre mot de passe" required>
        </div>
        <button type="submit" class="btn btn-primary">Se connecter</button>
    </form>
    </main>
<script>
document.getElementById('form-connexion').addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const motDePasse = document.getElementById('mot_de_passe').value;
    const csrfToken = document.querySelector('#form-connexion [name=csrf_token]').value;
    const donnees = new FormData();
    donnees.append('email', email);
    donnees.append('mot_de_passe', motDePasse);
    donnees.append('csrf_token', csrfToken);
    donnees.append('ajax', '1');
    
    try {
        const reponse = await fetch('connexion.php', { method: 'POST', body: donnees });
        const resultat = await reponse.json();
        
        if (resultat.succes) {
            if (resultat.cle_privee_chiffree) {
                // On isole le déverrouillage dans son propre try/catch
                try {
                    await deverrouillerClePrivee(
                        motDePasse,
                        resultat.cle_privee_chiffree,
                        resultat.iv_cle_privee,
                        resultat.sel_derivation
                    );
                } catch (err) {
                    // Si ça plante (ex: navigation privée), on l'affiche dans la console
                    // mais on ne bloque PAS la connexion.
                    console.warn("Chiffrement E2E indisponible sur cet appareil :", err);
                }
            }
            // On redirige toujours, même si le déverrouillage E2E a échoué
            window.location.href = 'index.php';
        } else {
            alert(resultat.erreur || 'Erreur de connexion');
        }
    } catch (err) {
        // Ce catch ne s'exécute plus que pour de VRAIES erreurs réseau/serveur
        console.error('Erreur:', err);
        alert('Erreur de connexion au serveur.');
    }
});
</script>
<script src="js/crypto_e2e.js"></script>