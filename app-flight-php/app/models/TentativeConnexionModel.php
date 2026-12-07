<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Limite des tentatives de connexion (A-03) : contre les attaques « par force brute »
 * (essayer des milliers de mots de passe). Réutilisée pour « mot de passe oublié » (A-05).
 */
class TentativeConnexionModel
{
    public const MAX_TENTATIVES = 5;
    public const FENETRE_MINUTES = 15;

    public function __construct(private PDO $db)
    {
    }

    /**
     * Enregistre un échec pour cet e-mail et cette adresse IP.
     */
    public function ajouter(string $email, string $ip): void
    {
        $requete = $this->db->prepare('INSERT INTO tentative_connexion (email, ip, cree_le) VALUES (:email, :ip, :cree)');
        $requete->execute(['email' => $email, 'ip' => $ip, 'cree' => gmdate('Y-m-d H:i:s')]);
    }

    /**
     * Nombre de minutes à attendre avant de pouvoir réessayer, ou 0 si ce n'est pas bloqué.
     * Bloqué = au moins MAX_TENTATIVES échecs dans la fenêtre, pour cet e-mail OU pour cette IP.
     */
    public function minutesDeBlocage(string $email, string $ip): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*) AS nombre, MIN(cree_le) AS premiere
             FROM tentative_connexion
             WHERE (email = :email OR ip = :ip) AND cree_le >= :depuis'
        );
        $requete->execute([
            'email' => $email,
            'ip' => $ip,
            'depuis' => gmdate('Y-m-d H:i:s', time() - self::FENETRE_MINUTES * 60),
        ]);
        $resultat = $requete->fetch();

        if ((int) $resultat['nombre'] < self::MAX_TENTATIVES) {
            return 0;
        }

        // Le blocage se lève quand la plus ancienne tentative de la fenêtre sort des 15 minutes
        $finBlocage = strtotime($resultat['premiere'] . ' UTC') + self::FENETRE_MINUTES * 60;

        return max(1, (int) ceil(($finBlocage - time()) / 60));
    }

    /**
     * Efface les échecs de cet e-mail (après une connexion réussie).
     */
    public function effacer(string $email): void
    {
        $requete = $this->db->prepare('DELETE FROM tentative_connexion WHERE email = :email');
        $requete->execute(['email' => $email]);
    }
}
