<?php

namespace app\api\v1;

class LivrePresenterV1
{
    /**
     * Champs d'un livre dans la liste v1, tels qu'ils étaient à la sortie de la v1.
     * Le SELECT de LivreModel::filtrer() peut gagner des colonnes (cree_le, ajouté pour la v2) :
     * elles ne passent pas dans la liste v1.
     */
    private const CHAMPS_LISTE = [
        'id', 'titre', 'isbn', 'annee', 'nb_exemplaires', 'statut', 'auteur_id', 'categorie_id',
        'categorie', 'auteur_nom', 'disponibles',
    ];

    /** Un livre (GET /livres/{id}, création, modification) : les champs tels que la base les fournit. */
    public static function presenter(array $livre): array
    {
        return $livre;
    }

    /** Un élément de la liste (GET /livres) : seulement les champs du contrat v1, dans le même ordre. */
    public static function presenterListe(array $livre): array
    {
        return array_intersect_key($livre, array_flip(self::CHAMPS_LISTE));
    }
}
