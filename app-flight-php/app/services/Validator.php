<?php

declare(strict_types=1);

namespace app\services;

use Flight;
use InvalidArgumentException;

/**
 * Validation des données envoyées par un formulaire. C'est le serveur qui valide en dernier.
 *
 * Exemple :
 *   $erreurs = Validator::valider($saisie, [
 *       'email' => 'requis|email|unique:utilisateur,email',
 *       'mot_de_passe' => 'requis|min:8|confirme',
 *   ], ['email' => 'adresse e-mail', 'mot_de_passe' => 'mot de passe']);
 */
class Validator
{
    private const MESSAGES = [
        'requis' => 'Le champ « :champ » est obligatoire.',
        'email' => 'Le champ « :champ » doit être une adresse e-mail valide.',
        'min' => 'Le champ « :champ » doit contenir au moins :a caractères.',
        'max' => 'Le champ « :champ » doit contenir au plus :a caractères.',
        'entier' => 'Le champ « :champ » doit être un nombre entier.',
        'entre' => 'Le champ « :champ » doit être compris entre :a et :b.',
        'in' => 'La valeur choisie pour « :champ » n\'est pas autorisée.',
        'confirme' => 'La confirmation du champ « :champ » ne correspond pas.',
        'isbn' => 'Le champ « :champ » doit être un ISBN valide (10 ou 13 chiffres).',
        'unique' => 'Cette valeur de « :champ » est déjà utilisée.',
        'existe' => 'La valeur choisie pour « :champ » n\'existe pas.',
    ];

    /**
     * @param array $data     données reçues, ex. $app->request()->data->getData()
     * @param array $regles   ['champ' => 'regle1|regle2:param', ...]
     * @param array $libelles noms lisibles des champs pour les messages, ex. ['mot_de_passe' => 'mot de passe']
     * @return array          une erreur au plus par champ ; tableau vide = tout est valide
     */
    public static function valider(array $data, array $regles, array $libelles = []): array
    {
        $erreurs = [];

        foreach ($regles as $champ => $texteRegles) {
            $listeRegles = explode('|', $texteRegles);
            $valeur = $data[$champ] ?? null;
            if (is_string($valeur)) {
                $valeur = trim($valeur);
            }
            $libelle = $libelles[$champ] ?? $champ;

            // Champ vide : seule la règle « requis » compte ; un champ facultatif vide est accepté
            if ($valeur === null || $valeur === '') {
                if (in_array('requis', $listeRegles, true)) {
                    $erreurs[$champ] = self::message('requis', $libelle, []);
                }
                continue;
            }

            foreach ($listeRegles as $regle) {
                [$nom, $texteParametres] = array_pad(explode(':', $regle, 2), 2, null);
                $parametres = $texteParametres === null ? [] : explode(',', $texteParametres);

                if (!self::respecte($nom, $valeur, $parametres, $data, $champ)) {
                    $erreurs[$champ] = self::message($nom, $libelle, $parametres);
                    break; // une seule erreur par champ
                }
            }
        }

        return $erreurs;
    }

    /**
     * Garde seulement les champs autorisés (protection contre l'ajout de champs comme « role »).
     */
    public static function filtrer(array $data, array $champsAutorises): array
    {
        return array_intersect_key($data, array_flip($champsAutorises));
    }


    private static function respecte(string $nom, mixed $valeur, array $parametres, array $data, string $champ): bool
    {
        return match ($nom) {
            'requis' => true, // déjà vérifié plus haut
            'email' => filter_var($valeur, FILTER_VALIDATE_EMAIL) !== false,
            'min' => mb_strlen((string) $valeur) >= (int) $parametres[0],
            'max' => mb_strlen((string) $valeur) <= (int) $parametres[0],
            'entier' => filter_var($valeur, FILTER_VALIDATE_INT) !== false,
            'entre' => is_numeric($valeur)
                && (float) $valeur >= (float) $parametres[0]
                && (float) $valeur <= (float) $parametres[1],
            'in' => in_array((string) $valeur, $parametres, true),
            'confirme' => ($data[$champ . '_confirmation'] ?? null) === $data[$champ],
            'isbn' => self::isbnValide((string) $valeur),
            'unique' => !self::existeEnBase($parametres[0], $parametres[1], $valeur, $parametres[2] ?? null),
            'existe' => self::existeEnBase($parametres[0], $parametres[1], $valeur),
            default => throw new InvalidArgumentException("Règle de validation inconnue : $nom"),
        };
    }

    private static function message(string $nom, string $libelle, array $parametres): string
    {
        return strtr(self::MESSAGES[$nom], [
            ':champ' => $libelle,
            ':a' => $parametres[0] ?? '',
            ':b' => $parametres[1] ?? '',
        ]);
    }

    /**
     * ISBN-10 (dernier caractère : chiffre ou X) ou ISBN-13, avec vérification de la clé de contrôle.
     */
    private static function isbnValide(string $isbn): bool
    {
        $isbn = strtoupper(str_replace(['-', ' '], '', $isbn));

        if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
            $somme = 0;
            for ($i = 0; $i < 10; $i++) {
                $chiffre = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
                $somme += $chiffre * (10 - $i);
            }

            return $somme % 11 === 0;
        }

        if (preg_match('/^\d{13}$/', $isbn) === 1) {
            $somme = 0;
            for ($i = 0; $i < 13; $i++) {
                $somme += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }

            return $somme % 10 === 0;
        }

        return false;
    }

    /**
     * Compte les lignes où $colonne = $valeur (en ignorant éventuellement l'id $idIgnore).
     */
    private static function existeEnBase(string $table, string $colonne, mixed $valeur, ?string $idIgnore = null): bool
    {
        // Table et colonne viennent du code, pas de l'utilisateur ; on vérifie quand même leur forme
        // car elles ne peuvent pas passer par un paramètre de requête préparée.
        if (preg_match('/^[a-z_]+$/', $table) !== 1 || preg_match('/^[a-z_]+$/', $colonne) !== 1) {
            throw new InvalidArgumentException("Nom de table ou de colonne invalide : $table.$colonne");
        }

        $sql = "SELECT COUNT(*) FROM $table WHERE $colonne = :valeur";
        $parametres = ['valeur' => $valeur];
        if ($idIgnore !== null) {
            $sql .= ' AND id != :id';
            $parametres['id'] = (int) $idIgnore;
        }

        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }
}