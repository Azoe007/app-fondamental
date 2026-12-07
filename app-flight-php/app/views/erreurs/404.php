<?php
// Page 404 traduite. La langue est lue sans rien supposer : si elle est illisible (base en panne…), français.
try {
    $langue = function_exists('langue_courante') ? langue_courante() : 'fr';
} catch (\Throwable) {
    $langue = 'fr';
}
$textes = [
    'fr' => ['titre' => 'Page introuvable', 'h1' => 'Page introuvable', 'texte' => 'L\'adresse demandée n\'existe pas ou n\'existe plus.', 'accueil' => 'Retour à l\'accueil', 'catalogue' => 'Voir le catalogue'],
    'en' => ['titre' => 'Page not found', 'h1' => 'Page not found', 'texte' => 'The requested address does not exist or no longer exists.', 'accueil' => 'Back to home', 'catalogue' => 'Browse the catalogue'],
];
$textes = $textes[$langue] ?? $textes['fr'];
$h = static fn (string $texte): string => htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $h($langue) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= $h($textes['titre']) ?> — <?= $langue === 'en' ? 'Library' : 'Bibliothèque' ?></title>
    <!-- Comme layout.php : thème choisi appliqué avant l'affichage, mêmes polices -->
    <script src="/assets/js/theme.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400..700;1,6..72,400&family=Hanken+Grotesk:wght@400..700&display=swap">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <main class="principal">
        <h1><?= $h($textes['h1']) ?></h1>
        <p><?= $h($textes['texte']) ?></p>
        <p><a href="/"><?= $h($textes['accueil']) ?></a> · <a href="/livres"><?= $h($textes['catalogue']) ?></a></p>
    </main>
</body>
</html>
