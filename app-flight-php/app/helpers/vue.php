<?php

// Fonctions utilisées dans les vues : e(), t(), render_page() — écrites par Tahina (I-05)

use app\services\Auth;

/**
 * Échappe un texte pour l'afficher dans du HTML (contenu ou attribut). À utiliser sur TOUTE donnée affichée.
 */
function e(mixed $texte): string
{
    return htmlspecialchars((string) ($texte ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Langue de l'interface : celle de l'utilisateur connecté, sinon config['langue'], sinon le français.
 */
function langue_courante(): string
{
    $langue = Auth::user()['langue'] ?? Flight::get('config')['langue'] ?? 'fr';

    return in_array($langue, ['fr', 'en'], true) ? $langue : 'fr';
}

/**
 * Traduction. La clé est « module.cle » : le texte est lu dans app/lang/{langue}/{module}.php.
 * Les paramètres remplacent les « :nom » du texte : t('livres.resultats', ['n' => 3]).
 * Clé absente dans la langue courante → texte français ; absente partout → la clé elle-même (bien visible).
 * Le résultat n'est pas échappé : l'afficher avec e(t(...)) s'il contient des paramètres venant de l'utilisateur.
 */
function t(string $cle, array $params = []): string
{
    [$module, $sousCle] = array_pad(explode('.', $cle, 2), 2, '');

    $texte = traductions(langue_courante(), $module)[$sousCle]
        ?? traductions('fr', $module)[$sousCle]
        ?? $cle;

    if ($params === []) {
        return $texte;
    }
    $remplacements = [];
    foreach ($params as $nom => $valeur) {
        $remplacements[':' . $nom] = (string) $valeur;
    }

    return strtr($texte, $remplacements);
}

/**
 * Charge (une seule fois par requête) le fichier de traductions d'un module.
 */
function traductions(string $langue, string $module): array
{
    static $cache = [];

    if (!isset($cache[$langue][$module])) {
        $fichier = __DIR__ . '/../lang/' . $langue . '/' . $module . '.php';
        $cache[$langue][$module] = preg_match('/^[a-z_]+$/', $module) === 1 && is_file($fichier)
            ? require $fichier
            : [];
    }

    return $cache[$langue][$module];
}

/**
 * Affiche une page complète : la vue $vue est rendue dans layout.php.
 *
 * @param string $vue       chemin de la vue dans app/views, ex. 'livres/liste'
 * @param array  $data      variables passées à la vue
 * @param string $titre     titre de la page (balise <title> et <h1> du layout), déjà traduit
 * @param array  $filAriane étapes après « Accueil », dans l'ordre : ['Catalogue' => '/livres', 'Le titre' => null]
 *                          (url null = page courante). Vide = pas de fil d'Ariane (accueil).
 */
function render_page(string $vue, array $data, string $titre, array $filAriane = []): void
{
    $app = Flight::app();
    $app->render($vue, $data, 'contenu');
    $app->render('layout', [
        'titre' => $titre,
        'filAriane' => $filAriane,
    ]);
}

/**
 * Chemin de la page demandée, sans la chaîne de requête (ex. '/livres').
 */
function chemin_courant(): string
{
    $chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';

    return $chemin === '/' ? '/' : rtrim($chemin, '/');
}

/**
 * URL de la page courante en gardant tous les paramètres de l'URL, sauf ceux modifiés par $changements
 * (valeur null = paramètre retiré). Sert à la pagination, au tri et aux filtres.
 * $chemin remplace le chemin courant (ex. '/livres' quand la liste est servie par /livres/recherche).
 */
function url_avec(array $changements, ?string $chemin = null): string
{
    $parametres = array_merge(Flight::request()->query->getData(), $changements);
    $parametres = array_filter($parametres, fn ($valeur) => $valeur !== null && $valeur !== '');
    $requete = http_build_query($parametres);

    return ($chemin ?? chemin_courant()) . ($requete === '' ? '' : '?' . $requete);
}

/**
 * Date de la base (« AAAA-MM-JJ HH:MM:SS », UTC) au format court de la langue : 07/12/2026 ou 2026-12-07.
 */
/**
 * Borne d'un filtre par jour (« AAAA-MM-JJ », jour de Madagascar) convertie en date de la base (UTC).
 * Ex. le 11/12 à Madagascar commence le 10/12 à 21:00 UTC : sans ça, les actions faites entre 0 h et 3 h
 * seraient rangées dans la mauvaise journée.
 */
function borne_jour_utc(string $jour, bool $fin = false): string
{
    $local = new DateTimeImmutable($jour . ($fin ? ' 23:59:59' : ' 00:00:00'));

    return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function date_courte(?string $date, bool $avecHeure = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $timestamp = strtotime($date . ' UTC');
    if ($timestamp === false) {
        return $date;
    }
    $format = langue_courante() === 'fr' ? 'd/m/Y' : 'Y-m-d';

    return date($format . ($avecHeure ? ' H:i' : ''), $timestamp);
}
