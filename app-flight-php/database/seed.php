<?php

declare(strict_types=1);

/*
 * Données de test (I-03).
 *
 *   php database/seed.php                    → 6 comptes, 8 catégories, 50 livres, emprunts (dont 2 en retard)
 *   php database/seed.php --livres=100000    → idem, complété jusqu'à 100 000 livres (test de volume)
 *
 * La base doit être vide : pour repartir de zéro, utiliser php database/reset.php.
 * Les données sont toujours les mêmes d'un lancement à l'autre (générateur aléatoire initialisé).
 */

require __DIR__ . DIRECTORY_SEPARATOR . 'base.php';

const MOT_DE_PASSE_TEST = 'Biblio123!';
const NB_LIVRES_MIN = 50;
const DUREE_EMPRUNT_JOURS = 14;
const JOUR = 86400;

// --- Arguments ---------------------------------------------------------------
$nbLivres = NB_LIVRES_MIN;
foreach (array_slice($argv, 1) as $argument) {
    if (preg_match('/^--livres=(\d+)$/', $argument, $m) === 1) {
        $nbLivres = max(NB_LIVRES_MIN, (int) $m[1]);
    } else {
        fwrite(STDERR, "Argument inconnu : $argument\nUsage : php database/seed.php [--livres=N]\n");
        exit(1);
    }
}

$db = base_ouvrir();

if ((int) $db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn() > 0) {
    fwrite(STDERR, "La base contient déjà des données. Pour repartir de zéro : php database/reset.php\n");
    exit(1);
}

mt_srand(42);
$debut = microtime(true);
$maintenant = time();

$db->beginTransaction();
try {
    // --- Utilisateurs ----------------------------------------------------------
    // L'admin a l'id 1 : c'est l'utilisateur du bouchon Auth (dev_user dans config.php).
    $comptes = [
        ['admin',   'Rakoto',       'Hery',   'admin@biblio.test',    true],
        ['auteur',  'Rasoanaivo',   'Mialy',  'auteur1@biblio.test',  true],
        ['auteur',  'Andriamanana', 'Tiana',  'auteur2@biblio.test',  true],
        ['lecteur', 'Randria',      'Fara',   'lecteur1@biblio.test', true],
        ['lecteur', 'Rabe',         'Nirina', 'lecteur2@biblio.test', true],
        ['lecteur', 'Razafy',       'Lova',   'lecteur3@biblio.test', false], // e-mail non vérifié : ne peut pas emprunter
    ];
    $insertUtilisateur = $db->prepare(
        'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe_hash, role, email_verifie_le, cree_le, maj_le)
         VALUES (:nom, :prenom, :email, :hash, :role, :verifie, :cree, :cree)'
    );
    $ids = ['admin' => [], 'auteur' => [], 'lecteur' => []];
    $lecteursVerifies = [];
    foreach ($comptes as $i => [$role, $nom, $prenom, $email, $verifie]) {
        $cree = base_date($maintenant - (400 - $i) * JOUR);
        $insertUtilisateur->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'hash' => password_hash(MOT_DE_PASSE_TEST, PASSWORD_DEFAULT),
            'role' => $role,
            'verifie' => $verifie ? $cree : null,
            'cree' => $cree,
        ]);
        $id = (int) $db->lastInsertId();
        $ids[$role][] = $id;
        if ($role === 'lecteur' && $verifie) {
            $lecteursVerifies[] = $id;
        }
    }
    $idAdmin = $ids['admin'][0];

    // --- Catégories ------------------------------------------------------------
    $categories = ['Roman', 'Science-fiction', 'Policier', 'Histoire', 'Sciences', 'Informatique', 'Jeunesse', 'Poésie'];
    $insertCategorie = $db->prepare('INSERT INTO categorie (nom) VALUES (:nom)');
    $idsCategories = [];
    foreach ($categories as $nom) {
        $insertCategorie->execute(['nom' => $nom]);
        $idsCategories[] = (int) $db->lastInsertId();
    }

    // --- Livres ----------------------------------------------------------------
    $debuts = ['Le secret', 'La mémoire', "L'ombre", 'Le chant', 'La route', 'Les jardins', 'Le silence', 'La nuit',
        'Le dernier voyage', 'Les enfants', 'La promesse', "L'héritage", 'Le gardien', 'Les lumières', 'La carte'];
    $suites = ['de la rivière', 'du phare', 'des étoiles', "d'Antananarivo", 'du vieux port', 'des montagnes',
        "de l'hiver", 'du désert', 'des oubliés', 'de minuit', 'du code', 'des algorithmes', 'de la forêt',
        'du temps perdu', "de l'océan Indien"];
    $resumes = [
        'Un récit qui suit une famille sur trois générations, entre secrets et réconciliations.',
        "Une plongée dans un futur proche où chaque choix laisse une trace.",
        "Une enquête patiente, menée dans une ville où tout le monde a quelque chose à cacher.",
        "Un regard documenté sur une période charnière, raconté à hauteur d'homme.",
        'Une introduction claire aux grandes idées scientifiques, illustrée par des exemples concrets.',
        'Un guide pratique, des premiers pas aux bonnes pratiques, avec de nombreux exercices.',
        'Une aventure pleine de rebondissements, à lire seul ou à voix haute.',
        "Un recueil de textes courts qui parlent de l'attente, du voyage et du retour.",
    ];

    $insertLivre = $db->prepare(
        'INSERT INTO livre (titre, isbn, resume, annee, nb_exemplaires, categorie_id, auteur_id, statut, cree_le, maj_le, supprime_le)
         VALUES (:titre, :isbn, :resume, :annee, :nb, :categorie, :auteur, :statut, :cree, :cree, :supprime)'
    );
    $insertJournal = $db->prepare(
        'INSERT INTO journal (utilisateur_id, action, entite, entite_id, details, cree_le)
         VALUES (:utilisateur, :action, :entite, :entite_id, :details, :cree)'
    );
    $auteursPossibles = array_merge($ids['auteur'], $ids['auteur'], [$idAdmin]); // 2/5 par auteur, 1/5 admin
    $anneeCourante = (int) gmdate('Y', $maintenant);
    $livresEmpruntables = []; // id => nb_exemplaires (publiés, non supprimés, parmi les 50 premiers)
    $nbBrouillons = 0;
    $nbSupprimes = 0;

    for ($n = 1; $n <= $nbLivres; $n++) {
        $iCategorie = mt_rand(0, count($idsCategories) - 1);
        $titre = $debuts[mt_rand(0, count($debuts) - 1)] . ' ' . $suites[mt_rand(0, count($suites) - 1)];
        $statut = mt_rand(1, 100) <= 15 ? 'brouillon' : 'publie';
        // Quelques livres dans la corbeille (parmi les 50 premiers, jamais empruntés : voir plus bas)
        $supprime = ($n <= NB_LIVRES_MIN && $n % 17 === 0);
        $auteur = $auteursPossibles[mt_rand(0, count($auteursPossibles) - 1)];
        $nbExemplaires = mt_rand(1, 4);
        $cree = $maintenant - mt_rand(30, 700) * JOUR - mt_rand(0, JOUR - 1);

        $insertLivre->execute([
            'titre' => $titre,
            'isbn' => isbn13($n),
            'resume' => $resumes[$iCategorie],
            'annee' => mt_rand(1950, $anneeCourante),
            'nb' => $nbExemplaires,
            'categorie' => $idsCategories[$iCategorie],
            'auteur' => $auteur,
            'statut' => $statut,
            'cree' => base_date($cree),
            'supprime' => $supprime ? base_date($maintenant - mt_rand(1, 20) * JOUR) : null,
        ]);
        $idLivre = (int) $db->lastInsertId();

        if ($statut === 'brouillon') {
            $nbBrouillons++;
        }
        if ($supprime) {
            $nbSupprimes++;
        }

        // Historique et emprunts seulement sur les premiers livres (le volume sert à tester les listes)
        if ($n <= NB_LIVRES_MIN) {
            $insertJournal->execute([
                'utilisateur' => $auteur,
                'action' => 'creer',
                'entite' => 'livre',
                'entite_id' => $idLivre,
                'details' => json_encode(['titre' => $titre], JSON_UNESCAPED_UNICODE),
                'cree' => base_date($cree),
            ]);
            if ($supprime) {
                $insertJournal->execute([
                    'utilisateur' => $idAdmin,
                    'action' => 'supprimer',
                    'entite' => 'livre',
                    'entite_id' => $idLivre,
                    'details' => null,
                    'cree' => base_date($maintenant - JOUR),
                ]);
            } elseif ($statut === 'publie') {
                $livresEmpruntables[$idLivre] = $nbExemplaires;
            }
        }

        if ($n % 10000 === 0) {
            echo "  … $n livres\n";
        }
    }

    // --- Emprunts --------------------------------------------------------------
    $insertEmprunt = $db->prepare(
        'INSERT INTO emprunt (livre_id, utilisateur_id, emprunte_le, retour_prevu_le, rendu_le)
         VALUES (:livre, :utilisateur, :emprunte, :prevu, :rendu)'
    );
    $emprunter = function (int $livre, int $utilisateur, int $emprunteLe, ?int $renduLe) use ($insertEmprunt, $insertJournal, $db): void {
        $insertEmprunt->execute([
            'livre' => $livre,
            'utilisateur' => $utilisateur,
            'emprunte' => base_date($emprunteLe),
            'prevu' => base_date($emprunteLe + DUREE_EMPRUNT_JOURS * JOUR),
            'rendu' => $renduLe === null ? null : base_date($renduLe),
        ]);
        $insertJournal->execute([
            'utilisateur' => $utilisateur,
            'action' => 'emprunter',
            'entite' => 'livre',
            'entite_id' => $livre,
            'details' => json_encode(['emprunt_id' => (int) $db->lastInsertId()]),
            'cree' => base_date($emprunteLe),
        ]);
    };

    $idsEmpruntables = array_keys($livresEmpruntables);

    // Historique : emprunts rendus répartis sur les 12 derniers mois (pour le graphique du tableau de bord)
    $nbRendus = 0;
    for ($i = 0; $i < 80; $i++) {
        $emprunteLe = $maintenant - mt_rand(20, 365) * JOUR - mt_rand(0, JOUR - 1);
        $renduLe = $emprunteLe + mt_rand(2, DUREE_EMPRUNT_JOURS + 4) * JOUR; // certains rendus en retard
        $emprunter(
            $idsEmpruntables[mt_rand(0, count($idsEmpruntables) - 1)],
            $lecteursVerifies[mt_rand(0, count($lecteursVerifies) - 1)],
            $emprunteLe,
            min($renduLe, $maintenant - JOUR)
        );
        $nbRendus++;
    }

    // En cours : 2 par lecteur vérifié (max 3 autorisés), dont exactement 1 en retard chacun → 2 retards.
    // Livres tous différents : on ne dépasse jamais nb_exemplaires.
    $livresEnCours = array_slice($idsEmpruntables, 0, 2 * count($lecteursVerifies));
    $nbEnCours = 0;
    $nbRetards = 0;
    foreach ($lecteursVerifies as $k => $lecteur) {
        // en retard : emprunté il y a 20 jours (retour prévu il y a 6 jours)
        $emprunter($livresEnCours[2 * $k], $lecteur, $maintenant - 20 * JOUR, null);
        $nbRetards++;
        // dans les temps : emprunté il y a 3 jours
        $emprunter($livresEnCours[2 * $k + 1], $lecteur, $maintenant - 3 * JOUR, null);
        $nbEnCours += 2;
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, 'Échec du seed, rien n\'a été enregistré : ' . $e->getMessage() . "\n");
    exit(1);
}

// --- Contrôles -----------------------------------------------------------------
$orphelins = $db->query('PRAGMA foreign_key_check')->fetchAll();
if ($orphelins !== []) {
    fwrite(STDERR, 'Clés étrangères invalides : ' . count($orphelins) . " ligne(s)\n");
    exit(1);
}

$duree = round(microtime(true) - $debut, 1);
echo <<<TXT
Seed terminé en {$duree} s.
  Livres     : $nbLivres (dont $nbBrouillons brouillons, $nbSupprimes dans la corbeille)
  Catégories : 8
  Emprunts   : $nbRendus rendus, $nbEnCours en cours dont $nbRetards en retard

Comptes de test (mot de passe : Biblio123!) :
  admin@biblio.test       admin    (id 1 = dev_user du bouchon Auth)
  auteur1@biblio.test     auteur
  auteur2@biblio.test     auteur
  lecteur1@biblio.test    lecteur
  lecteur2@biblio.test    lecteur
  lecteur3@biblio.test    lecteur  (e-mail non vérifié)

TXT;

/**
 * ISBN-13 valide et unique pour le n-ième livre : 978 + n sur 9 chiffres + clé de contrôle.
 */
function isbn13(int $n): string
{
    $debut = '978' . str_pad((string) $n, 9, '0', STR_PAD_LEFT);
    $somme = 0;
    for ($i = 0; $i < 12; $i++) {
        $somme += (int) $debut[$i] * ($i % 2 === 0 ? 1 : 3);
    }

    return $debut . ((10 - $somme % 10) % 10);
}
