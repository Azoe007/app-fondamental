<?php
/**
 * Menu selon le rôle (I-05, complété en N-01). Entrées dans app/config/menu.php.
 * L'entrée active (préfixe d'URL le plus long) reçoit aria-current="page".
 *
 * Disposition (UI-01) : colonne latérale. En haut la navigation principale, puis le groupe Administration,
 * et en bas le compte (nom, liens, déconnexion) ou les liens Connexion / Inscription pour un visiteur.
 */

use app\services\Auth;

$role = Auth::role() ?? 'visiteur';
$entrees = array_filter(
    require __DIR__ . '/../../config/menu.php',
    fn (array $entree) => in_array($role, $entree['roles'], true)
);

$chemin = chemin_courant();
$urlActive = null;
foreach ($entrees as $entree) {
    $url = $entree['url'];
    $correspond = $url === '/' ? $chemin === '/' : ($chemin === $url || str_starts_with($chemin, $url . '/'));
    if ($correspond && ($urlActive === null || strlen($url) > strlen($urlActive))) {
        $urlActive = $url;
    }
}

$zones = [
    'principal' => t('commun.menu_principal'),
    'admin' => t('commun.menu_admin'),
    'compte' => t('commun.menu_compte'),
];
$liens = [];
foreach (array_keys($zones) as $zone) {
    $liens[$zone] = array_filter($entrees, fn (array $entree) => $entree['zone'] === $zone);
}
?>
<?php if ($liens['principal'] !== []): ?>
    <nav class="nav-groupe nav-principale" aria-label="<?= e($zones['principal']) ?>">
        <ul>
            <?php foreach ($liens['principal'] as $entree): ?>
                <li>
                    <a href="<?= e($entree['url']) ?>"<?= $entree['url'] === $urlActive ? ' aria-current="page"' : '' ?>><?= e(t($entree['libelle'])) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php if ($liens['admin'] !== []): ?>
    <nav class="nav-groupe nav-admin" aria-labelledby="titre-nav-admin">
        <p class="nav-titre" id="titre-nav-admin"><?= e($zones['admin']) ?></p>
        <ul>
            <?php foreach ($liens['admin'] as $entree): ?>
                <li>
                    <a href="<?= e($entree['url']) ?>"<?= $entree['url'] === $urlActive ? ' aria-current="page"' : '' ?>><?= e(t($entree['libelle'])) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>

<div class="nav-pied">
    <?php if (Auth::check()): ?>
        <nav class="nav-groupe nav-compte" aria-labelledby="titre-nav-compte">
            <p class="nav-titre" id="titre-nav-compte"><?= e($zones['compte']) ?></p>
            <p class="menu-utilisateur">
                <?= e(t('commun.connecte_en_tant_que', [
                    'nom' => Auth::user()['prenom'] ?? '',
                    'role' => t('commun.role.' . $role),
                ])) ?>
            </p>
            <ul>
                <?php $nonLues = \app\services\Notifier::nonLues(); ?>
                <?php foreach ($liens['compte'] as $entree): ?>
                    <li>
                        <a href="<?= e($entree['url']) ?>"<?= $entree['url'] === $urlActive ? ' aria-current="page"' : '' ?><?= $entree['url'] === '/notifications' ? ' class="cloche"' : '' ?>><?= e(t($entree['libelle'])) ?><?php if ($entree['url'] === '/notifications' && $nonLues > 0): ?> <span class="cloche-compteur"><?= $nonLues ?><span class="visuellement-cache"> <?= e(t('notifications.non_lues')) ?></span></span><?php endif; ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="/deconnexion" class="menu-deconnexion">
                <?= csrf_field() ?>
                <button type="submit"><?= e(t('commun.menu.deconnexion')) ?></button>
            </form>
        </nav>
    <?php elseif ($liens['compte'] !== []): ?>
        <nav class="nav-groupe nav-visiteur" aria-label="<?= e($zones['compte']) ?>">
            <ul>
                <?php foreach ($liens['compte'] as $entree): ?>
                    <li>
                        <a href="<?= e($entree['url']) ?>"<?= $entree['url'] === $urlActive ? ' aria-current="page"' : '' ?>><?= e(t($entree['libelle'])) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
