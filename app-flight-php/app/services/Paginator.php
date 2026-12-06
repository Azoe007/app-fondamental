<?php

declare(strict_types=1);

namespace app\services;

use Flight;

/**
 * Pagination côté SQL (I-11) : on ne charge que la page demandée.
 *
 *   $total = $model->compter($filtres);                       // même WHERE que la liste
 *   $p = Paginator::depuisRequete($total, $parPage);          // lit ?page=
 *   $livres = $model->filtrer($filtres, $p);                  // ... LIMIT :limite OFFSET :offset
 *   Flight::render('partials/pagination', ['paginator' => $p]);
 */
class Paginator
{
    public readonly int $page;
    public readonly int $parPage;
    public readonly int $offset;
    public readonly int $total;
    public readonly int $pages;

    public function __construct(int $total, int $parPage, int $page)
    {
        $this->total = max(0, $total);
        $this->parPage = max(1, $parPage);
        $this->pages = max(1, (int) ceil($this->total / $this->parPage));
        // page hors limites (0, -1, 9999, texte) → ramenée entre 1 et la dernière page
        $this->page = min(max(1, $page), $this->pages);
        $this->offset = ($this->page - 1) * $this->parPage;
    }

    /**
     * Construit la pagination à partir de ?page= dans l'URL.
     */
    public static function depuisRequete(int $total, int $parPage): self
    {
        $page = filter_var(Flight::request()->query->page, FILTER_VALIDATE_INT);

        return new self($total, $parPage, $page === false ? 1 : $page);
    }

    /** Numéro du premier résultat affiché (0 si aucun résultat). */
    public function debut(): int
    {
        return $this->total === 0 ? 0 : $this->offset + 1;
    }

    /** Numéro du dernier résultat affiché. */
    public function fin(): int
    {
        return min($this->offset + $this->parPage, $this->total);
    }

    /**
     * Numéros de page à afficher : la première, la dernière et celles autour de la page courante.
     * null = « … » (pages sautées). Ex. page 10 sur 50 : [1, null, 8, 9, 10, 11, 12, null, 50].
     *
     * @return array<int|null>
     */
    public function numeros(int $autour = 2): array
    {
        $numeros = [];
        $precedent = 0;
        for ($n = 1; $n <= $this->pages; $n++) {
            if ($n === 1 || $n === $this->pages || abs($n - $this->page) <= $autour) {
                if ($n - $precedent > 1) {
                    $numeros[] = null;
                }
                $numeros[] = $n;
                $precedent = $n;
            } elseif ($n < $this->page - $autour) {
                $n = $this->page - $autour - 1; // saute directement près de la page courante
            } else {
                $n = $this->pages - 1;          // saute directement à la dernière page
            }
        }

        return $numeros;
    }
}
