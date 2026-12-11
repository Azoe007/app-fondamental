<?php

/*
 * Audit des routes (Z-01, réutilisé en V-01) : chaque route est appelée avec 4 profils
 * (visiteur, lecteur, auteur, admin) et le résultat est comparé à ce qui est attendu.
 *
 *   1. php database/reset.php                 (base de test propre, comptes …@biblio.test / Biblio123!)
 *   2. php -S localhost:8000 -t public         (dans un autre terminal)
 *   3. php app/cli/audit_routes.php [http://localhost:8000]
 *
 * Les POST « autorisés » visent un id qui n'existe pas (999999) : un rôle autorisé passe les middlewares
 * et reçoit 404 du contrôleur, un rôle refusé reçoit 403 ou la redirection vers /connexion.
 * Ainsi l'audit ne modifie aucune donnée.
 */

declare(strict_types=1);

require __DIR__ . '/../../database/base.php';

const MOT_DE_PASSE = 'Biblio123!';
const INEXISTANT = 999999;

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$db = base_ouvrir();

// --- Comptes de test : un par rôle, choisis selon leur rôle RÉEL en base -------
$comptes = ['visiteur' => null];
foreach (['lecteur', 'auteur', 'admin'] as $role) {
    $requete = $db->prepare(
        "SELECT id, email FROM utilisateur
         WHERE role = :role AND actif = 1 AND supprime_le IS NULL AND email_verifie_le IS NOT NULL
           AND email LIKE '%@biblio.test' ORDER BY id LIMIT 1"
    );
    $requete->execute(['role' => $role]);
    $compte = $requete->fetch();
    $requete->closeCursor();
    if ($compte === false) {
        fwrite(STDERR, "Aucun compte « $role » de test : lancez d'abord php database/reset.php\n");
        exit(1);
    }
    $comptes[$role] = $compte;
}
$idAuteur = (int) $comptes['auteur']['id'];

// --- Livres de test --------------------------------------------------------------
$un = fn (string $sql, array $p = []) => (function () use ($db, $sql, $p) {
    $r = $db->prepare($sql);
    $r->execute($p);
    $valeur = $r->fetchColumn();
    $r->closeCursor();
    return $valeur;
})();
$livrePublie = $un("SELECT id FROM livre WHERE statut = 'publie' AND supprime_le IS NULL LIMIT 1");
$livreAuteur = $un('SELECT id FROM livre WHERE auteur_id = :a AND supprime_le IS NULL LIMIT 1', ['a' => $idAuteur]);
$livreAutre = $un("SELECT id FROM livre WHERE auteur_id != :a AND statut = 'publie' AND supprime_le IS NULL LIMIT 1", ['a' => $idAuteur]);
$brouillonAutre = $un("SELECT id FROM livre WHERE auteur_id != :a AND statut = 'brouillon' AND supprime_le IS NULL LIMIT 1", ['a' => $idAuteur]);
// Demande d'un AUTRE lecteur que celui de l'audit : il ne doit pas pouvoir l'ouvrir.
// Déjà retirée ou annulée : l'admin qui tente de l'annuler est refusé, l'audit ne modifie rien.
$demandeAutre = $un(
    "SELECT id FROM demande WHERE utilisateur_id != :l AND statut IN ('retiree', 'annulee') ORDER BY id LIMIT 1",
    ['l' => (int) $comptes['lecteur']['id']]
);
foreach (compact('livrePublie', 'livreAuteur', 'livreAutre', 'brouillonAutre', 'demandeAutre') as $nom => $id) {
    if ($id === false) {
        fwrite(STDERR, "Donnée de test manquante ($nom) : lancez php database/reset.php\n");
        exit(1);
    }
}
$i = INEXISTANT;

// Débloque les comptes de test (limite de tentatives), puis FERME la base :
// une lecture SQLite restée ouverte empêcherait le serveur d'écrire (sessions, tentatives) et le bloquerait.
foreach ($comptes as $compte) {
    if ($compte !== null) {
        $db->prepare('DELETE FROM tentative_connexion WHERE email = :e')->execute(['e' => $compte['email']]);
    }
}
unset($requete);
$db = null;

// --- Ce qui est attendu ------------------------------------------------------------
// ok = 200 · connexion = redirigé vers /connexion · accueil = redirigé vers / · interdit = 403
// introuvable = 404 · redirige = 303 (action acceptée, redirection)
// Colonnes : visiteur, lecteur, auteur, admin
$cas = [
    ['GET', '/', 'ok', 'ok', 'ok', 'ok'],
    ['GET', '/livres', 'ok', 'ok', 'ok', 'ok'],
    ['GET', '/livres/recherche?q=le', 'ok', 'ok', 'ok', 'ok'],
    ['GET', "/livres/$livrePublie", 'ok', 'ok', 'ok', 'ok'],
    ['GET', "/livres/$brouillonAutre", 'introuvable', 'introuvable', 'introuvable', 'ok'],
    ['GET', "/livres/$i", 'introuvable', 'introuvable', 'introuvable', 'introuvable'],
    ['GET', '/inscription', 'ok', 'accueil', 'accueil', 'accueil'],
    ['GET', '/connexion', 'ok', 'accueil', 'accueil', 'accueil'],
    ['GET', '/mot-de-passe-oublie', 'ok', 'accueil', 'accueil', 'accueil'],
    ['GET', '/tableau-de-bord', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/livres/nouveau', 'connexion', 'interdit', 'ok', 'ok'],
    ['GET', "/livres/$livreAuteur/modifier", 'connexion', 'interdit', 'ok', 'ok'],
    ['GET', "/livres/$livreAutre/modifier", 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', "/livres/$livreAutre/supprimer", 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/utilisateurs', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/utilisateurs/1', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/corbeille', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/journal', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/journal?entite=livre&q=biblio', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/journal?action=connexion_echouee&du=2026-01-01&au=2026-12-31', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/panier', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/mes-demandes', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', "/demandes/$demandeAutre", 'connexion', 'introuvable', 'introuvable', 'ok'],
    ['GET', "/demandes/$i", 'connexion', 'introuvable', 'introuvable', 'introuvable'],
    ['GET', '/admin/demandes', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/demandes?statut=envoyee&q=biblio&du=2026-01-01&tri=lecteur&ordre=asc', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/mes-emprunts', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/profil', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/parametres', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/notifications', 'connexion', 'ok', 'ok', 'ok'],
    ['GET', '/admin/emprunts', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/emprunts?statut=en_retard&q=biblio', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/categories', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/categories/1/modifier', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', '/admin/categories/1/supprimer', 'connexion', 'interdit', 'interdit', 'ok'],
    ['GET', "/admin/categories/$i/modifier", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/panier/ajouter/$i", 'connexion', 'introuvable', 'introuvable', 'introuvable'],
    ['POST', "/panier/lignes/$i/retirer", 'connexion', 'introuvable', 'introuvable', 'introuvable'],
    ['POST', '/panier/envoyer', 'connexion', 'redirige', 'redirige', 'redirige'],
    ['POST', "/demandes/$i/annuler", 'connexion', 'introuvable', 'introuvable', 'introuvable'],
    ['POST', "/demandes/$demandeAutre/annuler", 'connexion', 'introuvable', 'introuvable', 'redirige'],
    ['POST', "/admin/demandes/$i/preparer", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/demandes/$i/remettre", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', '/livres', 'connexion', 'interdit', 'redirige', 'redirige'],
    ['POST', "/livres/$i", 'connexion', 'interdit', 'introuvable', 'introuvable'],
    ['POST', "/livres/$i/supprimer", 'connexion', 'interdit', 'introuvable', 'introuvable'],
    ['POST', "/admin/utilisateurs/$i/role", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/utilisateurs/$i/actif", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/corbeille/$i/restaurer", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/corbeille/$i/supprimer", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/emprunts/$i/retour", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', '/admin/categories', 'connexion', 'interdit', 'interdit', 'redirige'],
    ['POST', "/admin/categories/$i", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', "/admin/categories/$i/supprimer", 'connexion', 'interdit', 'interdit', 'introuvable'],
    ['POST', '/verifier-email/renvoyer', 'connexion', 'accueil', 'accueil', 'accueil'],
    ['POST', '/profil', 'connexion', 'redirige', 'redirige', 'redirige'],
    ['POST', '/profil/mot-de-passe', 'connexion', 'redirige', 'redirige', 'redirige'],
    ['POST', '/profil/email', 'connexion', 'redirige', 'redirige', 'redirige'],
    ['POST', '/parametres', 'connexion', 'redirige', 'redirige', 'redirige'],
    ['POST', "/notifications/$i/lu", 'connexion', 'introuvable', 'introuvable', 'introuvable'],
    ['POST', '/notifications/tout-lu', 'connexion', 'redirige', 'redirige', 'redirige'],
    // toujours en dernier : déconnecte le profil
    ['POST', '/deconnexion', 'connexion', 'accueil', 'accueil', 'accueil'],
];

// Complète une chaîne à droite jusqu'à $largeur caractères (mb_str_pad n'existe qu'à partir de PHP 8.3)
function colonne(string $texte, int $largeur): string
{
    return $texte . str_repeat(' ', max(0, $largeur - mb_strlen($texte)));
}

// --- Petit client HTTP (une session = un fichier de cookies) ------------------------
function appeler(string $methode, string $url, string $cookies, array $donnees = []): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => $cookies,
        CURLOPT_COOKIEJAR => $cookies,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($methode === 'POST') {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($donnees));
    }
    $reponse = curl_exec($curl);
    if ($reponse === false) {
        fwrite(STDERR, "Serveur injoignable ($url : " . curl_error($curl) . ") : lancez php -S localhost:8000 -t public\n");
        exit(1);
    }
    $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $location = curl_getinfo($curl, CURLINFO_REDIRECT_URL) ?: '';
    $tailleEntetes = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    curl_close($curl);

    return [$code, $location, substr($reponse, $tailleEntetes)];
}

function jetonCsrf(string $base, string $cookies): string
{
    foreach (['/connexion', '/'] as $page) {
        [, , $html] = appeler('GET', $base . $page, $cookies);
        if (preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $html, $m) === 1) {
            return $m[1];
        }
    }

    return '';
}

function resultat(int $code, string $location, string $base): string
{
    $chemin = $location === '' ? '' : (parse_url($location, PHP_URL_PATH) ?: '/');

    return match (true) {
        $code === 200 => 'ok',
        $code === 403 => 'interdit',
        $code === 404 => 'introuvable',
        in_array($code, [301, 302, 303], true) && $chemin === '/connexion' => 'connexion',
        in_array($code, [301, 302, 303], true) && $chemin === '/' => 'accueil',
        in_array($code, [301, 302, 303], true) => 'redirige',
        default => "HTTP $code",
    };
}

// --- Audit -----------------------------------------------------------------------------
$profils = array_keys($comptes);
$sessions = [];
foreach ($comptes as $profil => $compte) {
    $sessions[$profil] = tempnam(sys_get_temp_dir(), 'audit_');
    if ($compte !== null) {
        [$code, $location] = appeler('POST', "$base/connexion", $sessions[$profil], [
            '_csrf' => jetonCsrf($base, $sessions[$profil]),
            'email' => $compte['email'],
            'mot_de_passe' => MOT_DE_PASSE,
        ]);
        if (resultat($code, $location, $base) === 'connexion') {
            fwrite(STDERR, "Connexion impossible pour {$compte['email']} (mot de passe changé ?) : php database/reset.php\n");
            exit(1);
        }
    }
}

printf("Audit des routes sur %s\nComptes : lecteur %s, auteur %s, admin %s\n\n", $base,
    $comptes['lecteur']['email'], $comptes['auteur']['email'], $comptes['admin']['email']);
echo colonne('Méth.', 7) . colonne('Route', 39);
foreach ($profils as $profil) {
    echo colonne($profil, 16);
}
echo "\n";

$erreurs = 0;
foreach ($cas as $unCas) {
    [$methode, $chemin] = $unCas;
    $attendus = array_slice($unCas, 2); // visiteur, lecteur, auteur, admin
    $ligne = colonne($methode, 7) . colonne($chemin, 39);
    foreach ($profils as $n => $profil) {
        $donnees = $methode === 'POST' ? ['_csrf' => jetonCsrf($base, $sessions[$profil])] : [];
        [$code, $location] = appeler($methode, $base . $chemin, $sessions[$profil], $donnees);
        $obtenu = resultat($code, $location, $base);
        $ok = $obtenu === $attendus[$n];
        $erreurs += $ok ? 0 : 1;
        $ligne .= colonne(($ok ? '✔ ' : '✖ ') . ($ok ? $obtenu : "{$obtenu} (attendu : {$attendus[$n]})"), 16);
    }
    echo $ligne, "\n";
}

// Sans jeton CSRF, tout POST est refusé
[$code] = appeler('POST', "$base/livres", $sessions['admin']);
$csrfOk = $code === 403;
$erreurs += $csrfOk ? 0 : 1;
printf("\nPOST sans jeton CSRF (admin) : %s (HTTP %d)\n", $csrfOk ? '✔ refusé' : '✖ ACCEPTÉ', $code);

echo $erreurs === 0 ? "\n✔ Toutes les routes sont conformes.\n" : "\n✖ $erreurs écart(s) à corriger.\n";

foreach ($sessions as $fichier) {
    unlink($fichier);
}
exit($erreurs === 0 ? 0 : 1);
