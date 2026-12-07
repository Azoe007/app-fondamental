<?php
/**
 * Pagination (I-11). Les liens gardent tous les paramètres de l'URL (q, filtres, tri) : seul « page » change.
 *
 *   Flight::render('partials/pagination', ['paginator' => $p]);
 *   Flight::render('partials/pagination', ['paginator' => $p, 'chemin' => '/livres']); // autre chemin que la page courante
 *
 * @var \app\services\Paginator $paginator
 * @var string|null             $chemin
 */
$p = $paginator;
$chemin ??= null;
// page 1 : on retire le paramètre pour garder une URL propre
$lien = fn (int $n): string => url_avec(['page' => $n === 1 ? null : $n], $chemin);
?>
<div class="pagination-zone">
    <p class="pagination-resume" role="status">
        <?= e($p->total === 0
            ? t('commun.pagination.resultats', ['n' => 0])
            : t('commun.pagination.resume', ['debut' => $p->debut(), 'fin' => $p->fin(), 'total' => $p->total])) ?>
    </p>

    <?php if ($p->pages > 1): ?>
        <nav class="pagination" aria-label="<?= e(t('commun.pagination')) ?>">
            <ul>
                <li>
                    <?php if ($p->page > 1): ?>
                        <a href="<?= e($lien($p->page - 1)) ?>" rel="prev">‹ <?= e(t('commun.pagination.precedente')) ?></a>
                    <?php else: ?>
                        <span aria-disabled="true">‹ <?= e(t('commun.pagination.precedente')) ?></span>
                    <?php endif; ?>
                </li>
                <?php foreach ($p->numeros() as $n): ?>
                    <li>
                        <?php if ($n === null): ?>
                            <span aria-hidden="true">…</span>
                        <?php elseif ($n === $p->page): ?>
                            <span aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= e($lien($n)) ?>" aria-label="<?= e(t('commun.pagination.page', ['n' => $n])) ?>"><?= $n ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                <li>
                    <?php if ($p->page < $p->pages): ?>
                        <a href="<?= e($lien($p->page + 1)) ?>" rel="next"><?= e(t('commun.pagination.suivante')) ?> ›</a>
                    <?php else: ?>
                        <span aria-disabled="true"><?= e(t('commun.pagination.suivante')) ?> ›</span>
                    <?php endif; ?>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
