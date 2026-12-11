<?php
require_once __DIR__ . '/csrf.php';
$pages_messagerie = [
    'messages_prives.php',
    'conversation.php',
    'acces_messagerie.php',
    'definir_codes_messagerie.php',
    'nouveau_message_prive.php',
    'supprimer_message_prive.php',
    'conversation_e2e.php',
];
$page_actuelle = basename($_SERVER['SCRIPT_NAME']);
if (!in_array($page_actuelle, $pages_messagerie, true)) {
    unset($_SESSION['messagerie_deverrouillee']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Forum'; ?></title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="/forum/public/css/bootstrap.min.css">
    <link rel="stylesheet" href="/forum/public/assets/theme.css">
    <link rel="manifest" id="manifest-placeholder" href="#">

    <script>
        // On récupère l'adresse de base du site (ex: https://forum-resu.infinityfree.me)
        const baseUrl = window.location.origin;

        const manifest = {
            "name": "Forum-Resu", 
            "short_name": "Forum", 
            "description": "Le forum",
            "start_url": baseUrl + "/forum/public/index.php", // URL ABSOLUE
            "display": "standalone",
            "background_color": "#121212", 
            "theme_color": "#212529",
            "icons": [
                {"src": baseUrl + "/forum/public/assets/icon-192x192.png", "sizes": "192x192", "type": "image/png"}, // URL ABSOLUE
                {"src": baseUrl + "/forum/public/assets/icon-512x512.png", "sizes": "512x512", "type": "image/png"}  // URL ABSOLUE
            ]
        };

        const stringManifest = JSON.stringify(manifest);
        const blob = new Blob([stringManifest], {type: 'application/json'});
        const manifestURL = URL.createObjectURL(blob);
        document.querySelector('#manifest-placeholder').setAttribute('href', manifestURL);
    </script>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <img src="/favicon.png" alt="logo" class="me-2">
    			<a class="navbar-brand" href="/index.php" id="titre">
                  FORUM
                </a>
                <div class="ms-auto d-flex flex-nowrap align-items-center justify-content-end gap-2">
                    <?php if (isset($_SESSION['pseudo'])): ?>
                    <!-- Menu déroulant Notifications -->
                    <div class="position-relative me-3" id="notif-container">
                        <button id="btn-notifications" class="btn btn-link text-decoration-none position-relative p-0" style="font-size: 1.2rem; color: inherit;">
                            🔔
                            <span id="badge-notifications-forum" class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" hidden>0</span>
                        </button>

                        <!-- Le menu déroulant -->
                        <div id="menu-notifications" class="notif-menu" style="display: none;">
                            <div class="notif-header p-2 border-bottom fw-bold text-center" style="font-size: 0.9rem;">Notifications</div>
                            <div id="liste-notifications" style="max-height: 350px; overflow-y: auto;">
                                <div class="p-3 text-center text-muted" style="font-size: 0.8rem;">Chargement...</div>
                            </div>
                        </div>
                    </div>
                        <a href="/forum/public/acces_messagerie.php" class="text-decoration-none position-relative">🔒 📩
        <span id="badge-messagerie" class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" hidden>0</span>
    </a>
            <!-- Affiche le pseudo de l'utilisateur connecté (manière sécurisée anti-XSS)-->
                <p class="text-end mb-0 d-none d-md-inline">Connecté en tant que <a href="/forum/public/profil.php"><?= htmlspecialchars($_SESSION['pseudo']) ?></a></p>
                <p class="text-end mb-0 d-inline d-md-none"><a href="/forum/public/profil.php"><?= htmlspecialchars($_SESSION['pseudo']) ?></a></p>
                <a href="/forum/public/deconnexion.php" id="lien-deconnexion" class="text-danger text-decoration-none ms-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" class="mb-1">
                        <path d="M5.146 5.146a.5.5 0 0 1 .708.708 3.5 3.5 0 1 0 4.288-.001.5.5 0 1 1 .61-.792 4.5 4.5 0 1 1-5.606.001z"/>
                        <path d="M7.5 1v7a.5.5 0 0 0 1 0V1a.5.5 0 0 0-1 0z"/>
                    </svg>
                    <span class="d-none d-md-inline">Se déconnecter</span>
                </a>
            <!-- Si l'utilisateur n'est pas connecté-->
                <?php else : ?>
                    <p class="mb-0">
                        <a href="/forum/public/connexion.php">Se connecter</a> |
                        <a href="/forum/public/inscription.php">S'inscrire</a>
                    </p>
            <?php endif; ?>
                    <button class="btn btn-secondary" id="theme-toggle">🌙
                    </button>
                </div>
            </div>
        </nav>
    </header>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/forum/public/sw.js')
                    .then(registration => {
                        console.log('Service Worker enregistré avec succès ! Portée :', registration.scope);
                    })
                    .catch(err => {
                        console.log('Échec de l\'enregistrement du Service Worker :', err);
                    });
            });
        }
    </script>
    <div class="container mt-4">
<?php if (isset($_SESSION['pseudo'])): ?>
<script>
async function majBadgeMessages(){
    try {
        const reponse=await fetch('/forum/public/api_notifications.php', {cache: 'no-store'});
        if (!reponse.ok) return;
        const data=await reponse.json();
        const badge=document.getElementById('badge-messagerie');
        if (!badge || !data.succes) return;
        badge.textContent=data.messages_non_lus > 99 ? '99+' : data.messages_non_lus;
        badge.hidden=data.messages_non_lus===0;
    } catch (err) {}
}
    
// GESTION DU MENU DÉROULANT DES NOTIFICATIONS
async function majBadgeNotificationsForum(){
    try {
        const reponse = await fetch('/forum/public/api_notifications_forum.php', {cache: 'no-store'});
        if (!reponse.ok) return;
        const data = await reponse.json();
        
        const badge = document.getElementById('badge-notifications-forum');
        const listeDiv = document.getElementById('liste-notifications');
        
        if (!badge || !data.succes) return;
        
        badge.textContent = data.non_lues > 99 ? '99+' : data.non_lues;
        badge.hidden = data.non_lues === 0;

        if (data.notifications.length === 0) {
            listeDiv.innerHTML = '<div class="p-3 text-center text-muted" style="font-size: 0.8rem;">Aucune notification.</div>';
        } else {
                listeDiv.innerHTML = data.notifications.map(n => {
                // On ajoute la classe "non-lu" si la notif n'a pas été lue
                const classeLu = n.lu ? '' : 'non-lu';
                let actionTexte = 'a répondu dans';
                if (n.type === 'mention') actionTexte = 't\'a mentionné dans';
                if (n.type === 'reponse_et_mention') actionTexte = 'a répondu et t\'a mentionné dans';
                if (n.type === 'like') actionTexte = 'a aimé ton message dans';
                return `
                <a href="${n.lien}" data-id="${n.id}" class="notif-item ${classeLu}">
                    <div style="font-size: 0.85rem; margin-bottom: 4px;"><strong>${n.auteur}</strong> ${actionTexte} <strong>${n.sujet}</strong>.</div>
                    <div class="text-muted" style="font-size: 0.75rem;">« ${n.extrait} »</div>
                </a>
                `;
            }).join('');
        }
    } catch (err) {
        console.error('Erreur notif:', err);
    }
}

// Ouvrir / Fermer le menu au clic sur la cloche
document.getElementById('btn-notifications')?.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation(); // Empêche la fermeture immédiate
    const menu = document.getElementById('menu-notifications');
    
    if (menu.style.display === 'none') {
        menu.style.display = 'block';
        majBadgeNotificationsForum(); // On rafraichit à l'ouverture
    } else {
        menu.style.display = 'none';
    }
});

// Fermer le menu si on clique n'importe où ailleurs sur la page
document.addEventListener('click', (e) => {
    const container = document.getElementById('notif-container');
    const menu = document.getElementById('menu-notifications');
    if (container && menu && !container.contains(e.target)) {
        menu.style.display = 'none';
    }
});
// Intercepter le clic sur une notification
document.getElementById('liste-notifications')?.addEventListener('click', async (e) => {
    const lien = e.target.closest('.notif-item');
    if (!lien) return;

    e.preventDefault(); // On empêche la redirection immédiate
    const idNotif = lien.dataset.id;
    const urlDestination = lien.getAttribute('href');

    // 1. Animation visuelle (on fait disparaître l'élément)
    lien.style.opacity = '0.5';
    lien.style.transition = 'opacity 0.2s';

    // 2. Requête au serveur pour marquer comme lu
    try {
        const donnees = new FormData();
        donnees.append('id_notification', idNotif);
        await fetch('/forum/public/api_lire_notification.php', { method: 'POST', body: donnees });
        
        // 3. Mise à jour du badge
        const badge = document.getElementById('badge-notifications-forum');
        if (badge) {
            let count = parseInt(badge.textContent) - 1;
            if (count <= 0) {
                badge.hidden = true;
                badge.textContent = '0';
            } else {
                badge.textContent = count;
            }
        }
        
        // 4. On fait disparaître la notification de la liste
        lien.remove(); // Supprime physiquement l'élément du DOM
        
        // Si la liste est vide, on affiche un message
        const listeDiv = document.getElementById('liste-notifications');
        if (listeDiv && listeDiv.querySelectorAll('.notif-item').length === 0) {
            listeDiv.innerHTML = '<div class="p-3 text-center text-muted" style="font-size: 0.8rem;">Aucune notification.</div>';
        }
        
        // 5. On redirige l'utilisateur vers le sujet
        window.location.href = urlDestination;
        
    } catch (err) {
        console.error('Erreur:', err);
        // En cas d'erreur, on redirige quand même pour ne pas bloquer l'utilisateur
        window.location.href = urlDestination;
    }
});

// Lancement automatique
majBadgeNotificationsForum();
setInterval(majBadgeNotificationsForum, 30000);
    
majBadgeMessages();
setInterval(majBadgeMessages, 30000);
document.addEventListener('visibilitychange', ()=>{ if (!document.hidden) majBadgeMessages(); });
</script>
<?php endif; ?>