<?php

declare(strict_types=1);

namespace app\services;

use app\models\EmpruntModel;
use app\models\LivreModel;
use DateTimeImmutable;
use PDO;

/**
 * Chiffres des tableaux de bord (T-01) — Tahina.
 *
 * - Chiffres clés : calculés à chaque ouverture avec EmpruntModel::compter (I-12) et LivreModel::compter
 *   (le WHERE du catalogue) : ce sont exactement les fonctions des listes vers lesquelles ils mènent,
 *   donc les totaux sont toujours identiques. Aucune requête de comptage n'est réécrite ici.
 * - Agrégats (emprunts par mois, top catégories) : plus coûteux, gardés 10 min en cache dans
 *   app/log/cache/, avec leur date de calcul affichée sous chaque graphique.
 */
class Stats
{
    public const DUREE_CACHE = 600;
    public const JOURS_PAR_DEFAUT = 30;
    public const MOIS_MAX = 36;
    public const JOURS_ALERTE_RETARD = 7;

    private EmpruntModel $emprunts;
    private LivreModel $livres;
    private string $dossierCache;

    public function __construct(private PDO $db, ?string $dossierCache = null)
    {
        $this->emprunts = new EmpruntModel($db);
        $this->livres = new LivreModel($db);
        $this->dossierCache = $dossierCache ?? __DIR__ . '/../log/cache';
    }

    /**
     * Période ?du=&au= (AAAA-MM-JJ). Par défaut : les 30 derniers jours.
     * Dates invalides → valeur par défaut ; du > au → inversées ; au plus 36 mois.
     *
     * @return array{du: string, au: string}
     */
    public static function periode(mixed $du, mixed $au): array
    {
        $aujourdHui = new DateTimeImmutable('today');
        $fin = self::date($au) ?? $aujourdHui;
        $debut = self::date($du) ?? $fin->modify('-' . (self::JOURS_PAR_DEFAUT - 1) . ' days');
        if ($debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }
        $limite = $fin->modify('-' . self::MOIS_MAX . ' months')->modify('+1 day');
        if ($debut < $limite) {
            $debut = $limite;
        }

        return ['du' => $debut->format('Y-m-d'), 'au' => $fin->format('Y-m-d')];
    }

    private static function date(mixed $valeur): ?DateTimeImmutable
    {
        if (!is_string($valeur) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur ? $date : null;
    }

    /**
     * Les 3 chiffres du tableau de bord admin, chacun avec les filtres de la liste où il mène.
     *
     * @return array{en_cours: int, en_retard: int, disponibles: int, demandes_nouvelles: int, demandes_comptoir: int, calcule_le: string}
     */
    public function chiffresCles(): array
    {
        return [
            'en_cours' => $this->emprunts->compter(['statut' => 'en_cours']),
            'en_retard' => $this->emprunts->compter(['statut' => 'en_retard']),
            'disponibles' => $this->livres->compter(self::filtresLivresDisponibles()),
            // Mêmes fonctions que les onglets de /admin/demandes : le chiffre et la liste sont toujours égaux
            'demandes_nouvelles' => (new \app\models\DemandeModel($this->db))->compter(['file' => 'nouvelles']),
            'demandes_comptoir' => (new \app\models\DemandeModel($this->db))->compter(['file' => 'comptoir']),
            'calcule_le' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /** Filtres du catalogue pour « livres disponibles » : /livres?statut=publie&dispo=1 vu par l'admin. */
    public static function filtresLivresDisponibles(): array
    {
        return ['statut' => 'publie', 'dispo' => true, 'lecteur' => ['role' => 'admin', 'id' => null]];
    }

    /**
     * Retards de plus de 7 jours (alerte du tableau de bord admin) : les plus anciens d'abord.
     * Calculé par la base (EmpruntModel::nonRendusAvant : non rendus dont le retour prévu est avant le seuil).
     *
     * @return array{nombre: int, exemples: array}
     */
    public function retardsAnciens(int $nbExemples = 5): array
    {
        $anciens = $this->emprunts->nonRendusAvant(gmdate('Y-m-d H:i:s', time() - self::JOURS_ALERTE_RETARD * 86400));

        return ['nombre' => count($anciens), 'exemples' => array_slice($anciens, 0, $nbExemples)];
    }

    /** Filtres du catalogue pour l'alerte de stock bas : /livres?statut=publie&dispo=0 vu par l'admin. */
    public static function filtresStockBas(): array
    {
        return ['statut' => 'publie', 'epuise' => true, 'lecteur' => ['role' => 'admin', 'id' => null]];
    }

    /**
     * Alerte de stock bas : livres publiés dont AUCUN exemplaire n'est sur l'étagère
     * (tous empruntés ou mis de côté pour une demande). Seuil fixe : 0 disponible.
     * Compté par la base avec le WHERE du catalogue : le lien de l'alerte affiche exactement ces livres.
     *
     * @return array{nombre: int, exemples: array}
     */
    public function stockBas(int $nbExemples = 5): array
    {
        $filtres = self::filtresStockBas();

        return [
            'nombre' => $this->livres->compter($filtres),
            'exemples' => $this->livres->filtrer($filtres, 'titre', 'asc', $nbExemples, 0),
        ];
    }

    /**
     * Emprunts par mois et top 5 des catégories sur la période, mis en cache 10 min.
     *
     * @return array{par_mois: array<array{mois: string, total: int}>, categories: array<array{categorie: string, total: int}>, calcule_le: string}
     */
    public function agregats(string $du, string $au): array
    {
        $fichier = $this->dossierCache . '/stats_' . $du . '_' . $au . '.json';
        if (is_file($fichier) && filemtime($fichier) > time() - self::DUREE_CACHE) {
            $donnees = json_decode((string) file_get_contents($fichier), true);
            if (is_array($donnees)) {
                return $donnees;
            }
        }

        $donnees = [
            'par_mois' => $this->empruntsParMois($du, $au),
            'categories' => $this->topCategories($du, $au, 5),
            'calcule_le' => gmdate('Y-m-d H:i:s'),
        ];
        if (!is_dir($this->dossierCache)) {
            @mkdir($this->dossierCache, 0775, true);
        }
        @file_put_contents($fichier, json_encode($donnees), LOCK_EX);

        return $donnees;
    }

    /**
     * Un comptage EmpruntModel::compter par mois de la période (au plus 36) : mêmes règles que la liste des emprunts.
     */
    private function empruntsParMois(string $du, string $au): array
    {
        $mois = [];
        $debutMois = new DateTimeImmutable(substr($du, 0, 7) . '-01');
        $fin = new DateTimeImmutable($au);
        while ($debutMois <= $fin) {
            $finMois = $debutMois->modify('last day of this month');
            $mois[] = [
                'mois' => $debutMois->format('Y-m'),
                'total' => $this->emprunts->compter([
                    'du' => max($du, $debutMois->format('Y-m-d')),
                    'au' => min($au, $finMois->format('Y-m-d')),
                ]),
            ];
            $debutMois = $debutMois->modify('first day of next month');
        }

        return $mois;
    }

    /**
     * Catégories les plus empruntées sur la période (emprunts commencés entre du et au, comme EmpruntModel).
     */
    private function topCategories(string $du, string $au, int $nombre): array
    {
        $requete = $this->db->prepare(
            'SELECT c.nom AS categorie, COUNT(*) AS total
             FROM emprunt e
             JOIN livre l ON l.id = e.livre_id
             JOIN categorie c ON c.id = l.categorie_id
             WHERE e.emprunte_le >= :du AND e.emprunte_le <= :au
             GROUP BY c.id, c.nom
             ORDER BY total DESC, c.nom
             LIMIT :nombre'
        );
        $requete->bindValue('du', borne_jour_utc($du));
        $requete->bindValue('au', borne_jour_utc($au, true));
        $requete->bindValue('nombre', $nombre, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            fn (array $ligne) => ['categorie' => $ligne['categorie'], 'total' => (int) $ligne['total']],
            $requete->fetchAll()
        );
    }

    /**
     * Tableau de bord lecteur : emprunts en cours (retards compris), retards, prochain retour.
     *
     * @return array{en_cours: array, nb_en_cours: int, nb_en_retard: int, prochain_retour: ?array, calcule_le: string}
     */
    public function lecteur(int $id): array
    {
        $filtres = ['utilisateur_id' => $id, 'statut' => 'en_cours'];
        $nbEnCours = $this->emprunts->compter($filtres);
        $enCours = $this->emprunts->filtrer($filtres, new Paginator($nbEnCours, max(1, $nbEnCours), 1));
        usort($enCours, fn (array $a, array $b) => strcmp($a['retour_prevu_le'], $b['retour_prevu_le']));

        return [
            'en_cours' => $enCours,
            'nb_en_cours' => $nbEnCours,
            'nb_en_retard' => $this->emprunts->compter(['utilisateur_id' => $id, 'statut' => 'en_retard']),
            'prochain_retour' => $enCours[0] ?? null,
            'calcule_le' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /**
     * Tableau de bord auteur : ses livres publiés / brouillons (WHERE du catalogue) et les emprunts de ses livres.
     *
     * @return array{publies: int, brouillons: int, emprunts_en_cours: int, emprunts_total: int, derniers_emprunts: array, calcule_le: string}
     */
    public function auteur(int $id): array
    {
        $lecteur = ['role' => 'auteur', 'id' => $id];
        $nbEmprunts = $this->emprunts->compter(['auteur_id' => $id]);

        return [
            'publies' => $this->livres->compter(['auteur' => $id, 'statut' => 'publie', 'lecteur' => $lecteur]),
            'brouillons' => $this->livres->compter(['auteur' => $id, 'statut' => 'brouillon', 'lecteur' => $lecteur]),
            'emprunts_en_cours' => $this->emprunts->compter(['auteur_id' => $id, 'statut' => 'en_cours']),
            'emprunts_total' => $nbEmprunts,
            'derniers_emprunts' => $this->emprunts->filtrer(['auteur_id' => $id], new Paginator($nbEmprunts, 5, 1)),
            'calcule_le' => gmdate('Y-m-d H:i:s'),
        ];
    }
}
