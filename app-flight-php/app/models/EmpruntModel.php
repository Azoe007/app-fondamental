<?php

declare(strict_types=1);

namespace app\models;

use app\services\Paginator;
use InvalidArgumentException;
use PDO;

class EmpruntModel {
    public function __construct(private PDO $db) {}

    private function conditions(array $filtres): array {
        $conditions = [];
        $parametres = [];

        foreach (['utilisateur_id' => 'e.utilisateur_id', 'livre_id' => 'e.livre_id', 'auteur_id' => 'l.auteur_id'] as $cle => $colonne) {
            if (isset($filtres[$cle])) {
                $conditions[] = "$colonne = :$cle";
                $parametres[$cle] = (int) $filtres[$cle];
            }
        }

        if (isset($filtres['statut'])) {
            $conditions[] = match ($filtres['statut']) {
                'en_cours' => 'e.rendu_le IS NULL',
                'en_retard' => 'e.rendu_le IS NULL AND e.retour_prevu_le < :maintenant',
                'rendu' => 'e.rendu_le IS NOT NULL',
                default => throw new InvalidArgumentException('Statut d\'emprunt inconnu : ' . $filtres['statut']),
            };
            
            if ($filtres['statut'] === 'en_retard') {
                $parametres['maintenant'] = self::maintenant();
            }
        }

        if (!empty($filtres['du'])) {
            $conditions[] = 'e.emprunte_le >= :du';
            $parametres['du'] = borne_jour_utc($filtres['du']);
        }
        
        if (!empty($filtres['au'])) {
            $conditions[] = 'e.emprunte_le <= :au';
            $parametres['au'] = borne_jour_utc($filtres['au'], true);
        }

        if (!empty($filtres['q'])) {
            $conditions[] = '(l.titre LIKE :q OR u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q)';
            $parametres['q'] = '%' . $filtres['q'] . '%';
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        return [$where, $parametres];
    }

    public function compter(array $filtres): int {
        [$where, $parametres] = $this->conditions($filtres);

        $requete = $this->db->prepare(
            "SELECT COUNT(*)
            FROM emprunt e
            JOIN livre l ON l.id = e.livre_id
            JOIN utilisateur u ON u.id = e.utilisateur_id
            $where
            "
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }


    /**
     * Emprunts de la page demandée, du plus récent au plus ancien.
     * Chaque ligne : id, livre_id, utilisateur_id, emprunte_le, retour_prevu_le, rendu_le,
     * livre_titre, auteur_id, emprunteur (« Prénom Nom »), statut ('en_cours' | 'en_retard' | 'rendu').
     */
    public function filtrer(array $filtres, Paginator $paginator): array
    {
        [$where, $parametres] = $this->conditions($filtres);
        $parametres['maintenant'] = self::maintenant();

        $requete = $this->db->prepare(
            "SELECT e.id, e.livre_id, e.utilisateur_id, e.emprunte_le, e.retour_prevu_le, e.rendu_le,
                    l.titre AS livre_titre, l.auteur_id,
                    u.prenom || ' ' || u.nom AS emprunteur,
                    CASE
                        WHEN e.rendu_le IS NOT NULL THEN 'rendu'
                        WHEN e.retour_prevu_le < :maintenant THEN 'en_retard'
                        ELSE 'en_cours'
                    END AS statut
             FROM emprunt e
             JOIN livre l ON l.id = e.livre_id
             JOIN utilisateur u ON u.id = e.utilisateur_id
             $where
             ORDER BY e.emprunte_le DESC, e.id DESC
             LIMIT :limite OFFSET :offset"
        );
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue($nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $paginator->parPage, PDO::PARAM_INT);
        $requete->bindValue('offset', $paginator->offset, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }


    /**
     * Enregistre un emprunt (E-01) et renvoie son id. Les vérifications (Policy, disponibilité, limite)
     * sont faites AVANT par le contrôleur, dans la même transaction.
     */
    public function creer(int $livreId, int $utilisateurId, string $emprunteLe, string $retourPrevuLe): int
    {
        $requete = $this->db->prepare(
            'INSERT INTO emprunt (livre_id, utilisateur_id, emprunte_le, retour_prevu_le)
             VALUES (:livre, :utilisateur, :emprunte, :retour)'
        );
        $requete->execute([
            'livre' => $livreId,
            'utilisateur' => $utilisateurId,
            'emprunte' => $emprunteLe,
            'retour' => $retourPrevuLe,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Un emprunt avec le titre du livre et le nom de l'emprunteur, ou null.
     */
    public function trouver(int $id): ?array
    {
        $requete = $this->db->prepare(
            "SELECT e.*, l.titre AS livre_titre, u.prenom || ' ' || u.nom AS emprunteur
             FROM emprunt e
             JOIN livre l ON l.id = e.livre_id
             JOIN utilisateur u ON u.id = e.utilisateur_id
             WHERE e.id = :id"
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Enregistre le retour (E-03). false si l'emprunt était déjà rendu (double clic, deux onglets).
     */
    public function marquerRendu(int $id): bool
    {
        $requete = $this->db->prepare('UPDATE emprunt SET rendu_le = :maintenant WHERE id = :id AND rendu_le IS NULL');
        $requete->execute(['maintenant' => self::maintenant(), 'id' => $id]);

        return $requete->rowCount() === 1;
    }

    /**
     * Emprunts non rendus dont le retour est prévu avant $limite (R-01, script des rappels).
     * Chaque ligne : id, utilisateur_id, livre_id, retour_prevu_le, livre_titre, emprunteur, langue (celle du lecteur).
     * Sert aux rappels (app/cli/rappels.php) et à l'alerte des retards du tableau de bord.
     */
    public function nonRendusAvant(string $limite): array
    {
        $requete = $this->db->prepare(
            "SELECT e.id, e.utilisateur_id, e.livre_id, e.retour_prevu_le, l.titre AS livre_titre,
                    u.prenom || ' ' || u.nom AS emprunteur, COALESCE(p.langue, 'fr') AS langue
             FROM emprunt e
             JOIN livre l ON l.id = e.livre_id
             JOIN utilisateur u ON u.id = e.utilisateur_id
             LEFT JOIN preference_utilisateur p ON p.utilisateur_id = e.utilisateur_id
             WHERE e.rendu_le IS NULL AND e.retour_prevu_le < :limite
             ORDER BY e.retour_prevu_le"
        );
        $requete->execute(['limite' => $limite]);

        return $requete->fetchAll();
    }

    /**
     * Date et heure actuelles au format de la base (UTC).
     */
    private static function maintenant(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

}