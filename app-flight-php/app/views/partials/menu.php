<?php
/**
 * Menu selon le rôle (I-05, complété en N-01). Entrées dans app/config/menu.php.
 * L'entrée active (préfixe d'URL le plus long) reçoit aria-current="page".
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
?>
<?php foreach ($zones as $zone => $libelleZone): ?>
    <?php $liens = array_filter($entrees, fn (array $entree) => $entree['zone'] === $zone); ?>
    <?php if ($liens !== [] || ($zone === 'compte' && Auth::check())): ?>
        <nav class="menu menu-<?= $zone ?>" aria-label="<?= e($libelleZone) ?>">
            <ul>
                <?php foreach ($liens as $entree): ?>
                    <li>
                        <a href="<?= e($entree['url']) ?>"<?= $entree['url'] === $urlActive ? ' aria-current="page"' : '' ?>>
                            <?= e(t($entree['libelle'])) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <?php if ($zone === 'compte' && Auth::check()): ?>
                    <li class="menu-utilisateur">
                        <?= e(t('commun.connecte_en_tant_que', [
                            'nom' => Auth::user()['prenom'] ?? '',
                            'role' => t('commun.role.' . $role),
                        ])) ?>
                    </li>
                    <li>
                        <form method="post" action="/deconnexion" class="menu-deconnexion">
                            <?= csrf_field() ?>
                            <button type="submit"><?= e(t('commun.menu.deconnexion')) ?></button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endforeach; ?>
