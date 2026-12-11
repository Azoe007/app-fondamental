<?php

// Teste chaque règle du Validator (cas valide et invalide).
// Lancer depuis app-flight-php/ : php app/cli/test_validator.php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use app\services\Validator;

Flight::path(__DIR__ . '/../..'); // pour trouver les classes de app/

// Les messages viennent des fichiers de langue (t()) : langue française, personne de connecté
Flight::set('config', ['langue' => 'fr']);
$sessionVide = new class {
    public function get(string $cle, mixed $defaut = null): mixed
    {
        return $defaut;
    }
};
Flight::map('session', fn () => $sessionVide);

// Base temporaire en mémoire pour les règles unique / existe
Flight::register('db', PDO::class, ['sqlite::memory:'], function (PDO $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, email TEXT)');
    $db->exec("INSERT INTO utilisateur (id, email) VALUES (5, 'pris@biblio.test')");
});

// [description, données, règles, champ attendu en erreur (null = aucune erreur)]
$tests = [
    ['requis : rempli', ['nom' => 'Ayman'], ['nom' => 'requis'], null],
    ['requis : vide', ['nom' => ''], ['nom' => 'requis'], 'nom'],
    ['requis : espaces seulement', ['nom' => '   '], ['nom' => 'requis'], 'nom'],
    ['requis : absent', [], ['nom' => 'requis'], 'nom'],
    ['facultatif vide accepté', ['tel' => ''], ['tel' => 'entier'], null],
    ['email : valide', ['e' => 'a@b.fr'], ['e' => 'email'], null],
    ['email : invalide', ['e' => 'a@'], ['e' => 'email'], 'e'],
    ['min:8 : 8 caractères', ['m' => 'abcdefgh'], ['m' => 'min:8'], null],
    ['min:8 : 7 caractères', ['m' => 'abcdefg'], ['m' => 'min:8'], 'm'],
    ['min compte les accents comme 1 caractère', ['m' => 'éééé'], ['m' => 'min:4'], null],
    ['max:5 : trop long', ['m' => 'abcdef'], ['m' => 'max:5'], 'm'],
    ['entier : 42', ['n' => '42'], ['n' => 'entier'], null],
    ['entier : 4.2', ['n' => '4.2'], ['n' => 'entier'], 'n'],
    ['entre:1,10 : 10', ['n' => '10'], ['n' => 'entre:1,10'], null],
    ['entre:1,10 : 11', ['n' => '11'], ['n' => 'entre:1,10'], 'n'],
    ['in : valeur autorisée', ['r' => 'auteur'], ['r' => 'in:lecteur,auteur'], null],
    ['in : valeur interdite', ['r' => 'admin'], ['r' => 'in:lecteur,auteur'], 'r'],
    ['confirme : identiques', ['p' => 'secret12', 'p_confirmation' => 'secret12'], ['p' => 'confirme'], null],
    ['confirme : différents', ['p' => 'secret12', 'p_confirmation' => 'secret13'], ['p' => 'confirme'], 'p'],
    ['isbn : ISBN-13 valide', ['i' => '978-2-07-036822-8'], ['i' => 'isbn'], null],
    ['isbn : ISBN-10 valide avec X', ['i' => '080442957X'], ['i' => 'isbn'], null],
    ['isbn : mauvaise clé', ['i' => '9782070368229'], ['i' => 'isbn'], 'i'],
    ['unique : nouvel e-mail', ['e' => 'libre@biblio.test'], ['e' => 'unique:utilisateur,email'], null],
    ['unique : e-mail déjà pris', ['e' => 'pris@biblio.test'], ['e' => 'unique:utilisateur,email'], 'e'],
    ['unique : son propre e-mail (id ignoré)', ['e' => 'pris@biblio.test'], ['e' => 'unique:utilisateur,email,5'], null],
    ['existe : id présent', ['u' => '5'], ['u' => 'existe:utilisateur,id'], null],
    ['existe : id absent', ['u' => '6'], ['u' => 'existe:utilisateur,id'], 'u'],
    ['plusieurs règles : la première qui échoue', ['e' => 'x'], ['e' => 'requis|email|min:3'], 'e'],
];

$reussis = 0;
$echoues = 0;
foreach ($tests as [$description, $donnees, $regles, $attendu]) {
    $erreurs = Validator::valider($donnees, $regles);
    $obtenu = array_key_first($erreurs);
    if ($obtenu === $attendu) {
        $reussis++;
        echo "✔ $description\n";
    } else {
        $echoues++;
        echo "✖ $description (attendu : " . var_export($attendu, true) . ', obtenu : ' . var_export($obtenu, true) . ")\n";
    }
}

// filtrer : le champ « role » ajouté à la main doit disparaître
$filtre = Validator::filtrer(['nom' => 'A', 'role' => 'admin'], ['nom', 'prenom']);
if ($filtre === ['nom' => 'A']) {
    $reussis++;
    echo "✔ filtrer : supprime les champs non autorisés\n";
} else {
    $echoues++;
    echo "✖ filtrer : supprime les champs non autorisés\n";
}

// Exemple de message
echo "\nExemple de message : " . Validator::valider(['mdp' => 'abc'], ['mdp' => 'min:8'], ['mdp' => 'mot de passe'])['mdp'] . "\n";
echo "\n$reussis réussis, $echoues échoués\n";
exit($echoues === 0 ? 0 : 1);
