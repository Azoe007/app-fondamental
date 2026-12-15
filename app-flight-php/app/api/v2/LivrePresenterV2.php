<?php

namespace app\api\v2;

class LivrePresenterV2
{
    /** Même forme pour un élément de la liste et pour un livre seul (qui a en plus son résumé). */
    public static function presenter(array $livre): array
    {
        $v2 = [
            'id'            => (int) $livre['id'],
            'titre'         => $livre['titre'],
            'isbn'          => $livre['isbn'],
            'annee'         => $livre['annee'] === null ? null : (int) $livre['annee'],
            'statut'        => $livre['statut'],
            'exemplaires'   => [
                'total'       => (int) $livre['nb_exemplaires'],
                'disponibles' => (int) $livre['disponibles'],
            ],
            'categorie_id'  => (int) $livre['categorie_id'],
            'categorie'     => $livre['categorie'],
            'auteur_id'     => (int) $livre['auteur_id'],
            'auteur_nom'    => $livre['auteur_nom'],
            'date_creation' => $livre['cree_le'],
        ];
        // Le résumé n'est lu que pour un livre seul (LivreModel::trouver), pas dans la liste
        if (array_key_exists('resume', $livre)) {
            $v2['resume'] = $livre['resume'];
        }

        return $v2;
    }
}
