<?php

declare(strict_types=1);

namespace app\models;

use app\services\Paginator;
use PDO;

/**
 * Notifications in-app (R-01). Chaque requête est limitée à UN utilisateur : on ne lit ni ne modifie
 * jamais les notifications d'un autre.
 */
class NotificationModel
{
    public function __construct(private PDO $db)
    {
    }

    public function creer(int $utilisateurId, string $message, ?string $lien): int
    {
        $requete = $this->db->prepare(
            'INSERT INTO notification (utilisateur_id, message, lien, cree_le) VALUES (:u, :message, :lien, :cree)'
        );
        $requete->execute(['u' => $utilisateurId, 'message' => $message, 'lien' => $lien, 'cree' => gmdate('Y-m-d H:i:s')]);

        return (int) $this->db->lastInsertId();
    }

    /** Même message déjà envoyé à cet utilisateur ? (évite les doublons des rappels) */
    public function existe(int $utilisateurId, string $message): bool
    {
        $requete = $this->db->prepare('SELECT COUNT(*) FROM notification WHERE utilisateur_id = :u AND message = :message');
        $requete->execute(['u' => $utilisateurId, 'message' => $message]);

        return (int) $requete->fetchColumn() > 0;
    }

    public function compter(int $utilisateurId, bool $seulementNonLues = false): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*) FROM notification WHERE utilisateur_id = :u' . ($seulementNonLues ? ' AND lu_le IS NULL' : '')
        );
        $requete->execute(['u' => $utilisateurId]);

        return (int) $requete->fetchColumn();
    }

    /** Une page de notifications, les plus récentes d'abord. */
    public function lister(int $utilisateurId, Paginator $paginator): array
    {
        $requete = $this->db->prepare(
            'SELECT id, message, lien, lu_le, cree_le FROM notification
             WHERE utilisateur_id = :u ORDER BY cree_le DESC, id DESC LIMIT :limite OFFSET :offset'
        );
        $requete->bindValue('u', $utilisateurId, PDO::PARAM_INT);
        $requete->bindValue('limite', $paginator->parPage, PDO::PARAM_INT);
        $requete->bindValue('offset', $paginator->offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    /** Une notification de CET utilisateur, ou null (celle d'un autre est introuvable). */
    public function trouver(int $id, int $utilisateurId): ?array
    {
        $requete = $this->db->prepare('SELECT * FROM notification WHERE id = :id AND utilisateur_id = :u');
        $requete->execute(['id' => $id, 'u' => $utilisateurId]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** Marque UNE notification comme lue, seulement si elle appartient à cet utilisateur. */
    public function marquerLue(int $id, int $utilisateurId): bool
    {
        $requete = $this->db->prepare(
            'UPDATE notification SET lu_le = :maintenant WHERE id = :id AND utilisateur_id = :u AND lu_le IS NULL'
        );
        $requete->execute(['maintenant' => gmdate('Y-m-d H:i:s'), 'id' => $id, 'u' => $utilisateurId]);

        return $requete->rowCount() === 1;
    }

    public function toutMarquerLu(int $utilisateurId): int
    {
        $requete = $this->db->prepare('UPDATE notification SET lu_le = :maintenant WHERE utilisateur_id = :u AND lu_le IS NULL');
        $requete->execute(['maintenant' => gmdate('Y-m-d H:i:s'), 'u' => $utilisateurId]);

        return $requete->rowCount();
    }
}
