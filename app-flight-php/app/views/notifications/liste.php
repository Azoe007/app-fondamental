<?php
/**
 * Notifications (R-01) de l'utilisateur connecté.
 *
 * @var array                   $notifications
 * @var \app\services\Paginator $paginator
 * @var int                     $nonLues
 */
?>
<?php if ($nonLues > 0): ?>
    <form method="post" action="/notifications/tout-lu" class="actions form-anti-double">
        <?= csrf_field() ?>
        <p><?= e(t('notifications.resume', ['n' => $nonLues])) ?></p>
        <button type="submit" class="bouton bouton-secondaire"><?= e(t('notifications.tout_lu')) ?></button>
    </form>
<?php endif; ?>

<?php if ($notifications === []): ?>
    <?php Flight::render('partials/etat_vide', ['titre' => t('notifications.vide'), 'texte' => t('notifications.vide_aide')]); ?>
<?php else: ?>
    <ul class="liste-notifications">
        <?php foreach ($notifications as $notification): ?>
            <li class="notification<?= $notification['lu_le'] === null ? ' notification-non-lue' : '' ?>">
                <?php if ($notification['lu_le'] === null): ?>
                    <span class="badge badge-attention"><?= e(t('notifications.nouvelle')) ?></span>
                <?php endif; ?>
                <p class="notification-message"><?= e($notification['message']) ?></p>
                <p class="aide"><?= e(date_courte($notification['cree_le'], true)) ?></p>
                <?php if ($notification['lu_le'] === null || $notification['lien'] !== null): ?>
                    <form method="post" action="/notifications/<?= (int) $notification['id'] ?>/lu">
                        <?= csrf_field() ?>
                        <button type="submit" class="bouton bouton-secondaire">
                            <?= e(t($notification['lien'] !== null ? 'notifications.ouvrir' : 'notifications.marquer_lu')) ?>
                        </button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php Flight::render('partials/pagination', ['paginator' => $paginator]); ?>
<?php endif; ?>
