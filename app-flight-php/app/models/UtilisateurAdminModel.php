<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Requêtes de la gestion des utilisateurs par l'admin (U-01) — Tahina.
 * Jamais de hash de mot de passe ni de jeton dans ce qui est renvoyé.
 *
 * Filtres : q (nom, prénom, e-mail), role (lecteur / auteur / admin), actif ('1' / '0').
 */
class UtilisateurAdminModel
{
    public const ROLES = ['lecteur', 'auteur', 'admin'];

    private const COLONNES = 'u.id, u.nom, u.prenom, u.email, u.role, u.actif, u.email_verifie_le, COALESCE(p.langue, \'fr\') AS langue, u.cree_le, u.maj_le';

    public function __construct(private PDO $db)
    {
    }

    /** @return array{0: string, 1: array} même WHERE pour compter() et filtrer() */
    private function conditions(array $filtres): array
    {
        $where = ['u.supprime_le IS NULL'];
        $params = [];

        $q = trim((string) ($filtres['q'] ?? ''));
        if ($q !== '') {
            $where[] = "((u.prenom || ' ' || u.nom) LIKE :q ESCAPE '\\'
                        OR (u.nom || ' ' || u.prenom) LIKE :q ESCAPE '\\'
                        OR u.email LIKE :q ESCAPE '\\')";
            $params['q'] = '%' . strtr($q, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
        }
        if (in_array($filtres['role'] ?? null, self::ROLES, true)) {
            $where[] = 'u.role = :role';
            $params['role'] = $filtres['role'];
        }
        if (in_array($filtres['actif'] ?? null, ['0', '1'], true)) {
            $where[] = 'u.actif = :actif';
            $params['actif'] = (int) $filtres['actif'];
        }

        return [implode(' AND ', $where), $params];
    }

    public function compter(array $filtres): int
    {
        [$where, $params] = $this->conditions($filtres);
        $requete = $this->db->prepare("SELECT COUNT(*) FROM utilisateur u WHERE $where");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function filtrer(array $filtres, int $limite, int $offset): array
    {
        [$where, $params] = $this->conditions($filtres);
        $requete = $this->db->prepare(
            'SELECT ' . self::COLONNES . ",
                    (SELECT COUNT(*) FROM livre l WHERE l.auteur_id = u.id AND l.supprime_le IS NULL) AS nb_livres
             FROM utilisateur u
             LEFT JOIN preference_utilisateur p ON p.utilisateur_id = u.id
             WHERE $where
             ORDER BY u.nom COLLATE NOCASE, u.prenom COLLATE NOCASE, u.id
             LIMIT :limite OFFSET :offset"
        );
        foreach ($params as $nom => $valeur) {
            $requete->bindValue($nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $limite, PDO::PARAM_INT);
        $requete->bindValue('offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare(
            'SELECT ' . self::COLONNES . ' FROM utilisateur u LEFT JOIN preference_utilisateur p ON p.utilisateur_id = u.id WHERE u.id = :id AND u.supprime_le IS NULL'
        );
        $requete->execute(['id' => $id]);
        $utilisateur = $requete->fetch();

        return $utilisateur === false ? null : $utilisateur;
    }

    public function changerRole(int $id, string $role): void
    {
        $requete = $this->db->prepare('UPDATE utilisateur SET role = :role, maj_le = :maj WHERE id = :id');
        $requete->execute(['role' => $role, 'maj' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    /**
     * Active ou désactive un compte. À la désactivation, session_version augmente :
     * les sessions ouvertes de ce compte ne sont plus valables (vérifié par Auth, A-02).
     */
    public function changerActif(int $id, bool $actif): void
    {
        $requete = $this->db->prepare(
            'UPDATE utilisateur
             SET actif = :actif,
                 session_version = session_version + :increment,
                 maj_le = :maj
             WHERE id = :id'
        );
        $requete->bindValue('actif', $actif ? 1 : 0, PDO::PARAM_INT);
        $requete->bindValue('increment', $actif ? 0 : 1, PDO::PARAM_INT);
        $requete->bindValue('maj', gmdate('Y-m-d H:i:s'));
        $requete->bindValue('id', $id, PDO::PARAM_INT);
        $requete->execute();
    }
}
