<?php
    ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php'; // On charge CSRF ici, avant tout traitement
require_once __DIR__ . '/../includes/mentions.php';

// --- 1. FONCTIONS ---
function trierEnThread(array $messages, ?int $parentId=null, int $profondeur = 0): array {
    $resultat=[];
    foreach ($messages as $message){
        $messageParentId=$message['id_message_1']!== null ? (int)$message['id_message_1']: null;
        if ($messageParentId===$parentId){
            $message['profondeur']=$profondeur;
            $resultat[]=$message;
            $reponses= trierEnThread($messages, (int)$message['id_message'], $profondeur + 1);
            $resultat= array_merge($resultat, $reponses);
        }
    }
    return $resultat;
}

// --- 2. SECURITE ET RECUPERATION DU SUJET ---
$id_sujet=$_GET['id_sujet']??null;
if(!$id_sujet || !ctype_digit((string)$id_sujet)){
    die('Sujet invalide.');
}

$pdo=getPDO();
$stmt=$pdo->prepare('SELECT sujets.*, categories.nom AS nom_categorie FROM sujets JOIN categories ON sujets.id_categorie=categories.id_categorie WHERE sujets.id_sujet=?');
$stmt->execute([$id_sujet]);
$sujet=$stmt->fetch();
if (!$sujet){die('Sujet introuvable.');}

// --- 3. TRAITEMENT DU FORMULAIRE (AVANT LE HEADER !) ---
$erreur='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verifier();
    
    if (!isset($_SESSION['id_utilisateur'])){
        header ('Location: connexion.php');
        exit;
    }

    $contenu=trim($_POST['contenu']??'');
    $id_message_1=$_POST['id_message_1']?? null;
    $id_message_1=($id_message_1 && ctype_digit((string)$id_message_1)) ? $id_message_1 : null;
    
    if ($id_message_1){
        $stmt=$pdo->prepare('SELECT id_message FROM messages WHERE id_message=? AND id_sujet=?');
        $stmt->execute([$id_message_1, $id_sujet]);
        if (!$stmt->fetch()){
            $id_message_1=null;
        }
    }

    $reponse_message = $id_message_1 ? 1 : 0;
    
    if ($contenu===''){
        $erreur='Le message ne peut pas être vide.';
    } else {
               // Enregistre le nouveau message dans la table "messages"
        $stmt=$pdo->prepare('INSERT INTO messages (contenu, id_sujet, id_utilisateur, id_message_1, reponse_message) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$contenu, $id_sujet, $_SESSION['id_utilisateur'], $id_message_1, $reponse_message]);

        // ON RÉCUPÈRE L'ID DU NOUVEAU MESSAGE TOUT DE SUITE ICI
        $id_nouveau_message = $pdo->lastInsertId();

                        // --- LOGIQUE DE NOTIFICATION UNIFIÉE (RÉPONSES + MENTIONS) ---
        try {
            $utilisateurs_notifies = []; // Tableau pour mémoriser qui a été notifié

            // 1. Gestion de la réponse (si on répond à un message spécifique)
            if ($id_message_1) {
                $stmt_parent = $pdo->prepare('SELECT id_utilisateur FROM messages WHERE id_message = ?');
                $stmt_parent->execute([$id_message_1]);
                $auteur_parent = $stmt_parent->fetchColumn();
                
                if ($auteur_parent && $auteur_parent != $_SESSION['id_utilisateur']) {
                    $stmt_notif = $pdo->prepare('INSERT INTO notifications_forum (id_utilisateur, id_message, id_sujet, type) VALUES (?, ?, ?, "reponse")');
                    $stmt_notif->execute([$auteur_parent, $id_nouveau_message, $id_sujet]);
                    $utilisateurs_notifies[] = $auteur_parent;
                }
            }

            // 2. Gestion des mentions (@pseudo)
            $mentions = extraire_mentions($contenu);
            foreach ($mentions as $pseudo) {
                $stmt_user = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE pseudo = ?');
                $stmt_user->execute([$pseudo]);
                $id_mentionne = $stmt_user->fetchColumn();
                
                if ($id_mentionne && $id_mentionne != $_SESSION['id_utilisateur']) {
                    if (in_array($id_mentionne, $utilisateurs_notifies)) {
                        // NOUVEAU : La personne a déjà été notifiée par la réponse.
                        // On met à jour sa notification existante pour dire "reponse_et_mention"
                        $stmt_update = $pdo->prepare('UPDATE notifications_forum SET type = "reponse_et_mention" WHERE id_utilisateur = ? AND id_message = ?');
                        $stmt_update->execute([$id_mentionne, $id_nouveau_message]);
                    } else {
                        // Nouvelle mention simple
                        $stmt_notif = $pdo->prepare('INSERT INTO notifications_forum (id_utilisateur, id_message, id_sujet, type) VALUES (?, ?, ?, "mention")');
                        $stmt_notif->execute([$id_mentionne, $id_nouveau_message, $id_sujet]);
                        $utilisateurs_notifies[] = $id_mentionne;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Erreur notification : ' . $e->getMessage());
        }
        // --- FIN LOGIQUE DE NOTIFICATION ---

        // Redirection
        header('Location: sujet.php?id_sujet=' . $id_sujet);
        exit; 
    }
}

// --- 4. RECUPERATION DES MESSAGES POUR L'AFFICHAGE ---
$id_utilisateur_actuel = $_SESSION['id_utilisateur'] ?? 0;

$stmt=$pdo->prepare('
    SELECT messages.*, utilisateurs.pseudo, 
           parent.contenu AS parent_contenu, 
           parent_user.pseudo AS parent_pseudo, 
           parent_user.id_utilisateur AS parent_id_utilisateur, /* <-- AJOUTE CETTE LIGNE */
           COUNT(reactions.id_reaction) AS total_likes,
           MAX(CASE WHEN reactions.id_utilisateur = ? THEN 1 ELSE 0 END) AS a_like
    FROM messages 
    JOIN utilisateurs ON messages.id_utilisateur=utilisateurs.id_utilisateur 
    LEFT JOIN messages AS parent ON messages.id_message_1=parent.id_message 
    LEFT JOIN utilisateurs AS parent_user ON parent.id_utilisateur=parent_user.id_utilisateur 
    LEFT JOIN reactions ON messages.id_message = reactions.id_message
    WHERE messages.id_sujet=? 
    GROUP BY messages.id_message
    ORDER BY messages.date_creation ASC
');
$stmt->execute([$id_utilisateur_actuel, $id_sujet]);
$messages=$stmt->fetchAll();
$messages= trierEnThread($messages);

// --- 5. MAINTENANT ON PEUT AFFICHER LE HTML ---
require_once __DIR__ . '/../includes/header.php';
?>

<p><a href="categorie.php?id_categorie=<?= $sujet['id_categorie'] ?>">&larr; Retour à <?= htmlspecialchars($sujet['nom_categorie']) ?></a></p>
<main>
    <h1><?= htmlspecialchars($sujet['titre']) ?></h1>
    
    <?php if(isset($_SESSION['id_utilisateur'])&& $_SESSION['id_utilisateur']===$sujet['id_utilisateur']): ?>
        <form action="supprimer_sujet.php" class="mb-3" onsubmit="return confirm('Supprimer ce sujet et tous ses messages ?')"; method="post">
            <?= csrf_champ() ?>
            <input type="hidden" name="id_sujet" value="<?= $sujet['id_sujet'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer le sujet</button>
        </form>
    <?php endif; ?>

    <!-- BOUCLE DES MESSAGES -->
    <?php foreach ($messages as $message): ?>
        <div class="card mb-3" style="margin-left: <?= $message['profondeur'] * 40 ?>px;">
            <div class="card_body p-3">
                <?php if($message['reponse_message']===1 && !empty($message['parent_pseudo'])): ?>
                    <div class="border-start-ps-2 mb-2 text-muted small">
                        En réponse à 
                        <a href="membre.php?id_utilisateur=<?= $message['parent_id_utilisateur'] ?>" class="fw-bold text-decoration-none">
                            <?= htmlspecialchars($message['parent_pseudo']) ?>
                        </a> 
                        : « <?= htmlspecialchars(mb_strimwidth($message['parent_contenu'],0, 80, '...')) ?> »
                    </div>
                <?php endif; ?>
                
                <p class="card-text"><?= nl2br(formater_mentions($message['contenu'], $pdo)) ?></p>
                
                <small class="text-muted">
                    par <a href="membre.php?id_utilisateur=<?= $message['id_utilisateur'] ?>" class="fw-bold text-decoration-none">
                        <?= htmlspecialchars($message['pseudo']) ?>
                    </a> - <?= date('d/m/Y H:i', strtotime($message['date_creation'])) ?>
                </small>
                
                <div class="d-flex gap-2 mt-2">
                    <!-- Bouton Répondre -->
                    <?php if (isset($_SESSION['pseudo'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-repondre" data-id="<?= $message['id_message'] ?>" data-pseudo="<?= htmlspecialchars($message['pseudo']) ?>">Répondre</button>
                    <?php endif; ?>

                    <!-- Bouton Like -->
                    <?php if (isset($_SESSION['pseudo'])): ?>
                        <button class="btn btn-sm btn-outline-danger btn-like p-1 px-2" data-id="<?= $message['id_message'] ?>">
                            <span class="coeur"><?= $message['a_like'] ? '❤️' : '🤍' ?></span> 
                            <span class="compteur"><?= $message['total_likes'] ?></span>
                        </button>
                    <?php else: ?>
                        <span class="btn btn-sm btn-outline-secondary disabled p-1 px-2">🤍 <?= $message['total_likes'] ?></span>
                    <?php endif; ?>

                    <!-- Boutons Modifier / Supprimer -->
                    <?php if(isset($_SESSION['id_utilisateur']) && $_SESSION['id_utilisateur']===$message['id_utilisateur']): ?>
                        <a href="modifier_message.php?id_message=<?= $message['id_message'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
                        <form action="supprimer_message.php" onsubmit="return confirm('Supprimer ce message ?');" method="post" class="d-inline">
                            <?= csrf_champ() ?> <!-- N'oublie pas le CSRF ici aussi -->
                            <input type="hidden" name="id_message" value="<?= $message['id_message'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- FORMULAIRE DE REPONSE -->
    <?php if (isset($_SESSION['pseudo'])): ?>
        <h5 class="mt-4">Répondre</h5>
        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        
        <div class="alert alert-info d-none" id="reponse-a">
            En réponse à <strong id="reponse-a-pseudo"></strong>
            <button type="button" class="btn btn-sm btn-link" id="annuler-reponse">Annuler</button>
        </div>
        
        <form action="" method="post" id="form-reponse">
            <?= csrf_champ() ?>
            <input type="hidden" name="id_message_1" id="id_message_1" value="">
            <div class="mb-3">
                <textarea name="contenu" id="contenu" class="form-control" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Envoyer</button>
        </form>
    <?php else: ?>
        <p><a href="connexion.php">Connecte-toi</a> pour répondre.</p>
    <?php endif; ?>
</main>

<script>
    // Logique du bouton "Répondre"
    document.querySelectorAll('.btn-repondre').forEach(function (btn) {
        btn.addEventListener('click',function(){
            document.getElementById('id_message_1').value = this.dataset.id;
            document.getElementById('reponse-a-pseudo').textContent = this.dataset.pseudo;
            document.getElementById('reponse-a').classList.remove('d-none');
            document.getElementById('contenu').focus();
        });
    });

    // Annuler la réponse
    document.getElementById('annuler-reponse')?.addEventListener('click', function(){
        document.getElementById('id_message_1').value = '';
        document.getElementById('reponse-a').classList.add('d-none');
    });

    // Gestion des réactions (Like)
    document.addEventListener('click', async (e) => {
        const bouton = e.target.closest('.btn-like');
        if (!bouton) return;

        e.preventDefault();
        const idMessage = bouton.dataset.id;
        const coeur = bouton.querySelector('.coeur');
        const compteur = bouton.querySelector('.compteur');

        coeur.style.transform = 'scale(1.3)';
        setTimeout(() => coeur.style.transform = 'scale(1)', 150);

        const donnees = new FormData();
        donnees.append('id_message', idMessage);
        const csrfInput = document.querySelector('input[name="csrf_token"]');
        if (csrfInput) donnees.append('csrf_token', csrfInput.value);

        try {
            const reponse = await fetch('api_reaction.php', { method: 'POST', body: donnees });
            const resultat = await reponse.json();

            if (resultat.succes) {
                compteur.textContent = resultat.total;
                coeur.textContent = resultat.action === 'ajoute' ? '❤️' : '🤍';
            } else {
                alert(resultat.erreur || 'Erreur lors de la réaction');
            }
        } catch (err) {
            console.error('Erreur réaction :', err);
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php' ?>