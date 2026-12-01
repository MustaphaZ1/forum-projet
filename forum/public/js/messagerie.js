// INITIALISATION DES VARIABLES GLOBALES
// RECUPERE L'ID DE L'INTERLOCUTEUR DANS L'URL
const idInterlocuteur= new URLSearchParams(window.location.search).get('id_utilisateur');
// SELECTIONNE LE CONTENEUR HTML OU LES MESSAGES VONT S'AFFICHER
const zoneMessages= document.getElementById('zone-messages');
// INITIALISE LA VARIABLE POUR STOCKER L'ID UTILISATEUR CONNECTE
let idUtilisateurConnecte=null;
// FONCTION : MARQUER COMME LU
async function marquerCommeLu() {
    if (document.hidden) return; // Si l'onglet est en arrière-plan, on ne fait rien
    try {
        const donnees = new FormData();
        donnees.append('marquer_lu', '1');
        donnees.append('id_interlocuteur', idInterlocuteur);
        donnees.append('csrf_token', CSRF_TOKEN);
        
        const reponse = await fetch('recuperer_message.php?id_interlocuteur=' + idInterlocuteur, { method: 'POST', body: donnees });
        const resultat = await reponse.json();
        
        // Si des messages ont été marqués lus, on met à jour le badge global
        if (resultat.marques > 0 && typeof majBadgeMessages === 'function') {
            majBadgeMessages();
        }
    } catch (err) {
        console.error('Erreur marquage lu :', err);
    }
}
// FONCTION D'AFFICHAGE DES MESSAGES
function afficherMessages(messages){
    messages.forEach(message => {
        const alignement= message.est_moi ? 'justify-content-end' : 'justify-content-start';
        const classeMessage= message.est_moi ? 'message-envoye' : 'message-recu';
        const div= document.createElement('div');
        div.className= `d-flex mb-3 ${alignement}`;
        
        // J'ai aussi appliqué la correction du point 8 ici (plus de color:white inline)
        div.innerHTML= `<div class="card ${classeMessage}" style="max-width: 70%;"><div class="card-body"><p class="card-text mb-2">${nl2br(message.contenu)}</p><small>${formaterDate(message.date_envoi)}</small><form method="post" action="supprimer_message_prive.php" class="mt-1"><input type="hidden" name="id_message_prive" value="${message.id_message_prive}"><input type="hidden" name="id_interlocuteur" value="${idInterlocuteur}"><input type="hidden" name="csrf_token" value="${CSRF_TOKEN}"><button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0">Supprimer&nbsp;<span class="emoji-fix">\u{1F5D1}</span></button></form></div></div>`;
        
        zoneMessages.appendChild(div);
    });
    
    // On scrolle automatiquement vers le bas pour voir le nouveau message
    zoneMessages.scrollTop = zoneMessages.scrollHeight;
}
// FONCTION DE SECURITE
function escapeHtml(texte){
    const div= document.createElement('div');
    div.textContent=texte; // TRANSFORME LES CARACTERES SPECIAUX EN ENTITES HTML SURES (CONTRE FAILLE XSS)
    return div.innerHTML;
}
// FONCTION POUR LES SAUTS DE LIGNE
function nl2br(texte){
    return escapeHtml(texte).replace(/\n/g, '<br>');
}
// FONCTION DE FORMATAGE DES DATES
function formaterDate(dateSql){
    // CONVERTIT LA DATE SQL (FORMAT STANDARD) EN OBJET DATE JS
    const date= new Date(dateSql.replace(' ', 'T'));
    const jour= String(date.getDate()).padStart(2, '0'); // FORMATE LE JOUR SUR 2 CHIFFRES
    const mois= String(date.getMonth() + 1).padStart(2, '0'); // FORMATE LE MOIS SUR 2 CHIFFRES
    const annee= date.getFullYear(); // RECUPERE L'ANNEE SUR 4 CHIFFRES
    const heures= String(date.getHours()).padStart(2, '0'); // FORMATE LES HEURES SUR 2 CHIFFRES
    const minutes= String(date.getMinutes()).padStart(2, '0'); // FORMATE LES MINUTES SUR 2 CHIFFRES
    // RETOURNE LA DATE AU FORMAT JJ/MM/AAAA HH:MM UTILISATION DE ``
    return `${jour} / ${mois} / ${annee} ${heures}:${minutes}`;
}
// ENVOI D'UN NOUVEAU MSG EN AJAX
const formEnvoi= document.getElementById('form-envoi-message'); // SELECTIONNE LE FORMULAIRE D'ENVOI
if (formEnvoi){
    formEnvoi.addEventListener('submit', (e)=>{
        e.preventDefault(); // EMPECHE LE RECHARGEMENT CLASSIQUE DE LA PAGE LORS DE L'ENVOI
        const champTexte= document.getElementById('contenu-message');
        const contenu= champTexte.value.trim(); // RECUPERE LE TEXTE ET SUPPRIME LES ESPACES SUPERFLUS
        if (contenu==='') return; // SI LE MSG EST VIDE ON ARRETE L'EXECUTION
        const donnees= new FormData(); // CREE UN OBJET FORMDATA POUR ENVOYER LES DONNEES EN POST
        donnees.append('contenu', contenu);
        donnees.append('ajax', '1'); // INDIQUE AU SERVEUR QU'IL S'AGIT D'UNE REQUETE AJAX
        donnees.append('csrf_token', CSRF_TOKEN);
        // ENVOI LES DONNEES AU SCRIPT PHP DE LA CONVERSATION
        fetch('conversation.php?id_utilisateur=' + idInterlocuteur, {
            method: 'POST', body: donnees
        })
        .then(response=>response.json()) // CONVERTIT LA REPONSE DU SERVEUR EN JSON
        .then(resultat=>{
            console.log('Resultat recu :', resultat);
            if (resultat.succes){
                champTexte.value= ''; // VIDE LE CHAMP DE SAISIE SI L'ENVOI A REUSSI
                chargerMessages(); // RECHARGE LA LISTE DES MESSAGES POUR AFFICHER LE NOUVEAU
            } else {
                alert(resultat.erreur || 'Erreur lors de l\'envoi du message'); // AFFICHE UNE ERREUR EN CAS DE PROBLEME
            }
        })
        .catch(erreur=>console.error('Erreur envoi message :',erreur)); // GERE LES ERREURS RESEAU
    });
}
// Envoi avec la touche Entrée (Maj+Entrée pour un saut de ligne)
const champMessage = document.getElementById('contenu-message');
if (champMessage && formEnvoi) {
    champMessage.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault(); // Empêche le retour à la ligne
            // Déclenche l'événement submit que tu as déjà codé plus haut
            formEnvoi.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });
}
// SUPPRESSION D'UN MSG EN AJAX
zoneMessages.addEventListener('submit', (e)=>{
    const form= e.target;
    // VERIFIE SI LE FORMULAIRE SOUMIS CORRESPOND A CELUI DE LA SUPPRESSION D'UN MSG PRIVE
    if (form.matches('form[action="supprimer_message_prive.php"]')){
        e.preventDefault(); // EMPECHE LE RECHARGEMENT DE LA PAGE
        // DEMANDE UNE CONFIRMATION A L'UTILISATEUR AVANT DE SUPPRIMER
        if (!confirm('Supprimer ce message (uniquement pour vous) ?')) return;
        const donnees= new FormData(form); // RECUPERE LES DONNEES DU FORMULAIRE DE SUPPRESSION
        donnees.append('ajax', '1'); // INDIQUE QUE C'EST UNE REQUETE AJAX
        // ENVOI LA REQUETE DE SUPPRESSION AU SCRIPT PHP DEDIE
        fetch('supprimer_message_prive.php', {
            method: 'POST', body: donnees
        })
        // 1. On récupère d'abord la réponse sous forme de texte brut
        .then(response => response.text()) 
        .then(texte => {
            try {
                const resultat = JSON.parse(texte); 
                if (resultat.succes){
                    // On retire directement la bulle de l'écran
                    form.closest('.d-flex').remove(); 
                } else {
                    alert(resultat.erreur || 'Erreur lors de la suppression');
                }
            } catch (err) {
                console.error("Le PHP n'a pas renvoyé du JSON ! Contenu reçu :", texte);
                alert("Erreur technique serveur. Regardez la console (F12).");
            }
        })
        .catch(erreur => console.error('Erreur réseau :', erreur));
    }
});
// FONCTION DE CHARGEMENT DES MSG VIA AJAX
let dernierIdAffiche = 0; // Variable globale
function chargerMessages(){
    fetch(`recuperer_message.php?id_interlocuteur=${idInterlocuteur}&depuis_id=${dernierIdAffiche}`)
    .then(response => response.json()) // Plus besoin de lire le header X-Messages-Marques
    .then(messages => {
        if (messages.length > 0) {
            if (dernierIdAffiche === 0) {
                zoneMessages.innerHTML = ''; 
            }
            messages.forEach(m => { dernierIdAffiche = Math.max(dernierIdAffiche, m.id_message_prive); });
            afficherMessages(messages);
            
            // NOUVEAU : On marque comme lu en POST juste après avoir affiché les nouveaux messages
            marquerCommeLu();
        } else if (dernierIdAffiche === 0) {
            zoneMessages.innerHTML = '<div class="alert alert-secondary">Aucun message dans cette conversation</div>';
        }
    })
    .catch(erreur => console.error('Erreur de chargement des message :', erreur));
}
// APPELS INITIAUX ET AUTOMATIQUES
chargerMessages(); // CHARGE LES MSG IMMEDIATEMENT AU CHARGEMENT DE LA PAGE
setInterval(chargerMessages, 2800); // ACTUALISE AUTOMATIQUEMENT LES MESSAGES TOUTES LES 2,8S POUR SIMULER LE TEMPS REEL
document.addEventListener('visibilitychange', () => { 
    if (!document.hidden) {
        chargerMessages(); 
        marquerCommeLu(); // On marque aussi comme lu quand on revient sur l'onglet
    }
});