<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Comptes utilisateurs (A-01 et suivantes).
 */
class UtilisateurModel
{
    /**
     * Le compte avec ses préférences (table preference_utilisateur, migration 002).
     * Les clés langue, par_page et notif_email restent les mêmes qu'avant pour tout le reste du code ;
     * un compte sans ligne de préférences reçoit les valeurs par défaut.
     */
    public const SELECT_AVEC_PREFERENCES =
        "SELECT u.*, COALESCE(p.langue, 'fr') AS langue, COALESCE(p.par_page, 20) AS par_page,
                COALESCE(p.notif_email, 1) AS notif_email
         FROM utilisateur u
         LEFT JOIN preference_utilisateur p ON p.utilisateur_id = u.id";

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

        $id = (int) $this->db->lastInsertId();
        // Préférences par défaut (langue, éléments par page, notifications)
        $this->db->prepare('INSERT INTO preference_utilisateur (utilisateur_id) VALUES (:id)')->execute(['id' => $id]);

        return $id;
    }

    /**
     * Compte non supprimé ayant cet e-mail (majuscules ignorées), ou null.
     */
    public function trouverParEmail(string $email): ?array
    {
        $requete = $this->db->prepare(self::SELECT_AVEC_PREFERENCES . ' WHERE u.email = :email AND u.supprime_le IS NULL');
        $requete->execute(['email' => $email]);

        return $requete->fetch() ?: null;
    }

    /**
     * Compte ayant cet e-mail, même supprimé (l'adresse reste prise : index unique), ou null.
     */
    public function trouverParEmailMemeSupprime(string $email): ?array
    {
        $requete = $this->db->prepare(self::SELECT_AVEC_PREFERENCES . ' WHERE u.email = :email');
        $requete->execute(['email' => $email]);

        return $requete->fetch() ?: null;
    }

    /**
     * Compte non supprimé ayant cet id, ou null.
     */
    public function trouverParId(int $id): ?array
    {
        $requete = $this->db->prepare(self::SELECT_AVEC_PREFERENCES . ' WHERE u.id = :id AND u.supprime_le IS NULL');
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

    /** Prénom et nom (P-01). Le rôle et l'e-mail ne passent JAMAIS par ici. */
    public function modifierInfos(int $id, string $prenom, string $nom): void
    {
        $requete = $this->db->prepare('UPDATE utilisateur SET prenom = :prenom, nom = :nom, maj_le = :maj WHERE id = :id');
        $requete->execute(['prenom' => $prenom, 'nom' => $nom, 'maj' => gmdate('Y-m-d H:i:s'), 'id' => $id]);
    }

    /** Nouvelle adresse, déjà vérifiée par le clic sur le lien (P-03). */
    public function changerEmail(int $id, string $email): void
    {
        $maintenant = gmdate('Y-m-d H:i:s');
        $requete = $this->db->prepare(
            'UPDATE utilisateur SET email = :email, email_verifie_le = :maintenant, maj_le = :maintenant WHERE id = :id'
        );
        $requete->execute(['email' => $email, 'maintenant' => $maintenant, 'id' => $id]);
    }

    /**
     * Préférences (P-04), stockées en base dans preference_utilisateur : conservées à la déconnexion
     * et retrouvées sur tous les navigateurs. Crée la ligne si le compte n'en a pas encore (« upsert »).
     */
    public function modifierParametres(int $id, string $langue, int $parPage, bool $notifEmail): void
    {
        $requete = $this->db->prepare(
            'INSERT INTO preference_utilisateur (utilisateur_id, langue, par_page, notif_email, maj_le)
             VALUES (:id, :langue, :par_page, :notif, :maj)
             ON CONFLICT (utilisateur_id) DO UPDATE SET
                langue = excluded.langue, par_page = excluded.par_page,
                notif_email = excluded.notif_email, maj_le = excluded.maj_le'
        );
        $requete->execute([
            'langue' => $langue,
            'par_page' => $parPage,
            'notif' => $notifEmail ? 1 : 0,
            'maj' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }
}
