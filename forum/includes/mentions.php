<?php
/**
 * Extrait tous les pseudos mentionnés dans un texte.
 * Exemple : "Salut @Admin et @KetoDZ" renvoie ['Admin', 'KetoDZ']
 */
function extraire_mentions(string $texte): array {
    // On cherche tous les mots qui commencent par @, suivis de lettres/chiffres/tirets
    preg_match_all('/@([a-zA-Z0-9_\-]+)/', $texte, $matches);
    // On renvoie le tableau sans doublons (si on mentionne 2 fois la même personne)
    return array_unique($matches[1]);
}

/**
 * Transforme les @pseudo en liens cliquables HTML.
 * Nécessite la connexion PDO pour vérifier si le pseudo existe vraiment en base.
 */
function formater_mentions(string $texte, PDO $pdo): string {
    // 1. On sécurise le texte contre les failles XSS AVANT de faire quoi que ce soit
    $texte_securise = htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
    
    // 2. On utilise une regex pour remplacer les mentions par des liens
    return preg_replace_callback('/@([a-zA-Z0-9_\-]+)/', function($matches) use ($pdo) {
        $pseudo = $matches[1];
        
        // On vérifie dans la base de données si ce pseudo existe
        $stmt = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE pseudo = ?');
        $stmt->execute([$pseudo]);
        $id_utilisateur = $stmt->fetchColumn();
        
        // Si l'utilisateur existe, on crée le lien
        if ($id_utilisateur) {
            return '<a href="membre.php?id_utilisateur=' . $id_utilisateur . '" class="fw-bold text-decoration-none bg-light px-1 rounded" style="color: #0d6efd;">@' . $pseudo . '</a>';
        }
        
        // Si le pseudo n'existe pas, on laisse le texte tel quel
        return $matches[0];
    }, $texte_securise);
}
?>