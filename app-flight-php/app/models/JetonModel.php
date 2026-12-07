<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Jetons à usage unique envoyés par e-mail (A-04 vérification, A-05 mot de passe oublié, P-03 changement d'e-mail).
 *
 * Le jeton en clair n'existe que dans le lien de l'e-mail : en base, on ne garde que son hash (sha256).
 * Si la base fuit, les liens ne sont pas utilisables. Chaque jeton expire et ne sert qu'une fois.
 */
class JetonModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Crée un jeton et renvoie sa valeur EN CLAIR (à mettre dans le lien).
     * Les jetons encore valables du même type pour ce compte sont invalidés : seul le dernier lien marche.
     */
    public function creer(int $utilisateurId, string $type, int $dureeSecondes, ?string $donnee = null): string
    {
        $jeton = bin2hex(random_bytes(32)); // 64 caractères impossibles à deviner
        $maintenant = gmdate('Y-m-d H:i:s');

        $invalider = $this->db->prepare(
            'UPDATE jeton SET utilise_le = :maintenant
             WHERE utilisateur_id = :id AND type = :type AND utilise_le IS NULL'
        );
        $invalider->execute(['maintenant' => $maintenant, 'id' => $utilisateurId, 'type' => $type]);

        $requete = $this->db->prepare(
            'INSERT INTO jeton (utilisateur_id, type, token_hash, donnee, expire_le, cree_le)
             VALUES (:id, :type, :hash, :donnee, :expire, :cree)'
        );
        $requete->execute([
            'id' => $utilisateurId,
            'type' => $type,
            'hash' => hash('sha256', $jeton),
            'donnee' => $donnee,
            'expire' => gmdate('Y-m-d H:i:s', time() + $dureeSecondes),
            'cree' => $maintenant,
        ]);

        return $jeton;
    }

    /**
     * Le jeton est-il utilisable (bon type, pas utilisé, pas expiré) ? Ne le consomme pas :
     * sert à afficher un formulaire avant que l'utilisateur ne l'envoie (A-05).
     */
    public function estValide(string $jeton, string $type): bool
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*) FROM jeton
             WHERE token_hash = :hash AND type = :type AND utilise_le IS NULL AND expire_le > :maintenant'
        );
        $requete->execute(['hash' => hash('sha256', $jeton), 'type' => $type, 'maintenant' => gmdate('Y-m-d H:i:s')]);

        return (int) $requete->fetchColumn() === 1;
    }

    /**
     * Utilise un jeton : s'il est du bon type, pas encore utilisé et pas expiré, il est marqué utilisé
     * et sa ligne est renvoyée (utilisateur_id, donnee…). Sinon null.
     */
    public function consommer(string $jeton, string $type): ?array
    {
        $maintenant = gmdate('Y-m-d H:i:s');
        $requete = $this->db->prepare(
            'SELECT * FROM jeton
             WHERE token_hash = :hash AND type = :type AND utilise_le IS NULL AND expire_le > :maintenant'
        );
        $requete->execute(['hash' => hash('sha256', $jeton), 'type' => $type, 'maintenant' => $maintenant]);
        $ligne = $requete->fetch();
        if ($ligne === false) {
            return null;
        }

        // « AND utilise_le IS NULL » : si deux clics arrivent en même temps, un seul réussit
        $utiliser = $this->db->prepare('UPDATE jeton SET utilise_le = :maintenant WHERE id = :id AND utilise_le IS NULL');
        $utiliser->execute(['maintenant' => $maintenant, 'id' => $ligne['id']]);

        return $utiliser->rowCount() === 1 ? $ligne : null;
    }

    /**
     * Nombre de jetons de ce type créés pour ce compte ces dernières minutes (limite des renvois).
     */
    public function compterRecents(int $utilisateurId, string $type, int $minutes): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*) FROM jeton WHERE utilisateur_id = :id AND type = :type AND cree_le >= :depuis'
        );
        $requete->execute([
            'id' => $utilisateurId,
            'type' => $type,
            'depuis' => gmdate('Y-m-d H:i:s', time() - $minutes * 60),
        ]);

        return (int) $requete->fetchColumn();
    }
}
