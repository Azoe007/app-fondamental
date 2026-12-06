<?php
/**
 * Fil d'Ariane (I-05). Pas affiché sur l'accueil (filAriane vide).
 *
 * @var array $filAriane ['Libellé' => url|null, ...] ; url null = page courante
 */
if (empty($filAriane)) {
    return;
}
$dernier = array_key_last($filAriane);
?>
<nav class="fil-ariane" aria-label="<?= e(t('commun.fil_ariane')) ?>">
    <ol>
        <li><a href="/"><?= e(t('commun.menu.accueil')) ?></a></li>
        <?php foreach ($filAriane as $libelle => $url): ?>
            <li>
                <?php if ($url === null || $libelle === $dernier): ?>
                    <span aria-current="page"><?= e($libelle) ?></span>
                <?php else: ?>
                    <a href="<?= e($url) ?>"><?= e($libelle) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
