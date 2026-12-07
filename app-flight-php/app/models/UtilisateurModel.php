<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Comptes utilisateurs (A-01 et suivantes).
 */
class UtilisateurModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Crée un compte lecteur et renvoie son id. Le mot de passe est hashé ici : jamais stocké en clair.
     */
    public function creer(string $prenom, string $nom, string $email, string $motDePasse): int
    {
        $requete = $this->db->prepare(
            'INSERT INTO utilisateur (prenom, nom, email, mot_de_passe_hash, role)
             VALUES (:prenom, :nom, :email, :hash, :role)'
        );
        $requete->execute([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $email,
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'role' => 'lecteur', // le rôle ne vient JAMAIS du formulaire
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Compte non supprimé ayant cet e-mail (majuscules ignorées), ou null.
     */
    public function trouverParEmail(string $email): ?array
    {
        $requete = $this->db->prepare('SELECT * FROM utilisateur WHERE email = :email AND supprime_le IS NULL');
        $requete->execute(['email' => $email]);

        return $requete->fetch() ?: null;
    }

    /**
     * Compte non supprimé ayant cet id, ou null.
     */
    public function trouverParId(int $id): ?array
    {
        $requete = $this->db->prepare('SELECT * FROM utilisateur WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(['id' => $id]);

        return $requete->fetch() ?: null;
    }

    /**
     * Marque l'adresse e-mail comme vérifiée (A-04). Sans effet si elle l'est déjà.
     */
    public function marquerEmailVerifie(int $id): void
    {
        $maintenant = gmdate('Y-m-d H:i:s');
        $requete = $this->db->prepare(
            'UPDATE utilisateur SET email_verifie_le = :maintenant, maj_le = :maintenant
             WHERE id = :id AND email_verifie_le IS NULL'
        );
        $requete->execute(['maintenant' => $maintenant, 'id' => $id]);
    }

    /**
     * Nouveau mot de passe (hashé) + session_version augmentée : toutes les sessions ouvertes
     * de ce compte deviennent invalides (vérifié par Auth) — « déconnecter partout » (A-05, P-02).
     */
    public function changerMotDePasse(int $id, string $motDePasse): void
    {
        $requete = $this->db->prepare(
            'UPDATE utilisateur
             SET mot_de_passe_hash = :hash, session_version = session_version + 1, maj_le = :maintenant
             WHERE id = :id'
        );
        $requete->execute([
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'maintenant' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }
}
