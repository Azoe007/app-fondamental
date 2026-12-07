# Contrats partagés — Flight PHP

**Pourquoi ce fichier ?** Pour qu'aucun de vous deux n'attende l'autre.
Tout ce qui est utilisé par les deux files de travail est défini ici **avant** d'être codé : nom, paramètres,
retour. Celui qui en est responsable le livre pendant le socle (phase 0), parfois sous forme de **bouchon**
(une version simplifiée qui respecte la signature). Quand la vraie version arrive, le code de l'autre ne change pas.

> Ce fichier est validé par les deux dans **I-01**. Toute modification d'un contrat après le socle = accord de l'autre
> (par message) **avant** de pousser : c'est la seule validation bloquante du projet.

---

## 0. La base : le modèle `v5-flight`

Le projet part du squelette utilisé en cours (`architecture-web/v5-flight`), vidé de la partie « formations » :

```
app-flight-php/
├── composer.json             autoload "classmap" + "files" (les deux fichiers de helpers)
├── public/index.php          seul point d'entrée → app/config/bootstrap.php
├── public/.htaccess          réécriture Apache vers index.php
├── app/config/
│   ├── bootstrap.php         autoload, config, $app = Flight::app(), services.php, routes.php, $app->start()
│   ├── config_sample.php     modèle versionné → config.php (copie locale, ignorée par Git)
│   ├── services.php          Tracy + base SQLite ($app->db()) + JSON UTF-8 + session (plugin) + CSRF
│   └── routes.php            toutes les routes, une section par module
├── app/controllers/          contrôleurs : constructeur (Engine $app)
├── app/models/               modèles : constructeur ($db)
├── app/views/                vues PHP (layout + pages)
├── app/helpers/              vue.php (Tahina), formulaire.php (Ayman) : fonctions globales
├── app/services/             classes transverses : Auth, Flash, Validator, Journal, Paginator…
├── app/middlewares/          ConnecteMiddleware, RoleMiddleware
├── app/log/                  logs Tracy (+ mails/ et cache/ générés) — contenu ignoré
└── database/
    ├── init.sql              schéma : exécuté automatiquement à la création de data.sqlite
    ├── seed.php              données de test
    └── data.sqlite           la base (ignorée par Git)
```

Installation sur une machine : `composer install` → `cp app/config/config_sample.php app/config/config.php` → `php -S localhost:8000 -t public`.
La base est créée au premier accès à `$app->db()` à partir de `init.sql` ; `php database/seed.php` la remplit.

## 1. Services et helpers

| Contrat | Signature | Livré par | Tâche | Pendant le développement |
|---|---|---|---|---|
| Base de données | `$app->db()` : `PdoQueryCapture` en dev (requêtes visibles dans Tracy), `PdoWrapper` en prod — tous deux des PDO | modèle | — | **déjà en place** dans `services.php` |
| Échappement | `e(?string $texte): string` | Tahina | I-05 | réel |
| Traduction | `t(string $cle, array $params = []): string` — clés `module.cle`, fichiers `app/lang/{fr,en}/{module}.php` | Tahina | I-05 | réel ; chacun écrit **fr et en** pour ses propres clés |
| Rendu de page | `render_page(string $vue, array $data, string $titre, array $filAriane = [])` : rend la vue dans `layout.php` | Tahina | I-05 | réel |
| Session | `$app->session()` (ou `Flight::session()`) : `get($cle, $defaut)`, `set($cle, $valeur)`, `delete($cle)`, `regenerate(true)` — plugin **`flightphp/session`**, fichiers dans `app/log/sessions/`. Ne jamais utiliser `$_SESSION` directement | Ayman | I-07 | réel |
| Messages flash | `Flash::succes(string)`, `Flash::erreur(string)`, `Flash::info(string)`, `Flash::recuperer(): array` ; partiel `views/partials/flash.php` à inclure dans le layout : `<?php Flight::render('partials/flash'); ?>` | Ayman | I-07 | réel |
| CSRF | `csrf_field(): string` dans chaque `<form method="post">` ; vérification automatique de tout POST | Ayman | I-07 | réel |
| Ancienne saisie | `old(string $champ, $defaut = '')`, `erreur(string $champ): ?string`, `avec_erreurs(array $erreurs, array $saisie)` | Ayman | I-07 | réel |
| Validation | `Validator::valider(array $data, array $regles): array` (erreurs par champ) ; `Validator::filtrer(array $data, array $champsAutorises): array` | Ayman | I-09 | réel |
| Erreurs HTTP | `abort(int $code)` → page 403 / 404 ; erreur 500 → page générique en prod | Ayman | I-06 | réel |
| Utilisateur connecté | `Auth::user(): ?array`, `Auth::id(): ?int`, `Auth::role(): ?string`, `Auth::check(): bool`, `Auth::est(string ...$roles): bool` ; `Auth::connecter($compte)`, `Auth::deconnecter()` | Ayman | I-10 → A-02 | **bouchon** (`config['dev_user']`) jusqu'à A-02 ; ensuite **réel** : on se connecte avec un compte du seed (`…@biblio.test` / `Biblio123!`), `dev_user` disparaît de la config |
| Middlewares | `new ConnecteMiddleware($app)`, `new RoleMiddleware($app, ['admin'])`, posés sur un `$router->group(...)` ou `->addMiddleware(...)` ; dans `routes.php`, les `use` vont dans le bloc `/* use — Prénom */` de chacun | Ayman | I-10 → Z-01 | logique réelle basée sur `Auth` (marche avec le bouchon) ; finalisés en Z-01 |
| Droits | `Policy::peutVoirLivre(array $livre)`, `peutModifierLivre`, `peutSupprimerLivre`, `peutEmprunter(array $livre, int $empruntsEnCours): true\|string` (raison du refus ; `$livre` contient `statut`, `supprime_le`, `disponibles`), `peutVoirEmprunt(array $emprunt)` | Ayman | I-10 | réel dès le socle |
| Journal | `Journal::log(string $action, string $entite, int $id, array $details = [])`, `Journal::pour(string $entite, int $id, int $limite = 20): array` | Tahina | I-08 | réel |
| Pagination | `Paginator::depuisRequete(int $total, int $parPage): Paginator` (`page`, `parPage`, `offset`, `total`, `pages`) ; partiel `views/partials/pagination.php` qui **conserve les paramètres de l'URL** | Tahina | I-11 | réel |
| Emprunts (lecture) | `$emprunts = new EmpruntModel($app->db());` puis `$emprunts->filtrer(array $filtres, Paginator $p): array` et `$emprunts->compter(array $filtres): int` — filtres : `utilisateur_id`, `livre_id`, `auteur_id`, `statut` (`en_cours` = non rendus, retards compris / `en_retard` / `rendu`), `du`, `au` (`AAAA-MM-JJ`), `q` (titre, nom, prénom, e-mail) ; chaque ligne a un champ `statut` calculé | Ayman | I-12 | réel ; **seule** source des chiffres d'emprunts (listes **et** tableau de bord) |
| Notifications | `Notifier::envoyer(int $userId, string $message, ?string $lien = null): void` | Ayman | I-10 → R-01 | **bouchon** : écrit dans le log ; réel en R-01 |

Les classes de `app/services/` sont dans le namespace `app\services` (ex : `use app\services\Flash;`). Celles qui ont besoin de la base reçoivent `$app` ou `$app->db()`.

## 2. URLs

Les URLs sont figées dès le départ (voir l'[audit des routes](verification.md#audit-des-routes-tâche-v-01)).
On peut donc mettre un lien ou un formulaire vers une page de l'autre **avant qu'elle existe** : il renvoie une 404 jusqu'à ce qu'elle soit faite.
Exemple : le bouton « Emprunter » de la fiche (Tahina, D-01) poste vers `POST /livres/@id/emprunter` (Ayman, E-01).

## 3. Qui possède quel fichier

Une personne = ses fichiers : c'est ce qui évite les conflits, puisqu'on commite tous les deux sur `dev`.
Pour toucher un fichier de l'autre : lui demander d'abord, puis faire un commit séparé.

| Ayman | Tahina | Claude |
|---|---|---|
| `composer.json`, `public/index.php`, `public/.htaccess` | `database/*` (init.sql, seed.php, reset.php, migrations/) | `public/assets/css/*` |
| `app/config/{bootstrap,config_sample,services}.php` | `app/helpers/vue.php` | `docs/app-flight-php/design.md` |
| `app/helpers/formulaire.php` | `app/services/` : Journal, Paginator, Stats | |
| `app/services/` : Auth, Flash, Csrf, Validator, Policy, Mailer, Notifier | `app/models/` : LivreModel, UtilisateurAdminModel | |
| `app/middlewares/*` | `app/controllers/` : Accueil, Livre, Corbeille, UtilisateurAdmin, Dashboard | |
| `app/models/` : Utilisateur, Jeton, Emprunt, Categorie, Notification, TentativeConnexion (+ `Model`) | `app/views/` : `layout.php`, `index.php`, accueil, livres, admin, dashboard, `partials/{menu,fil_ariane,pagination,etat_vide}.php` | |
| `app/controllers/` : Auth, Profil, Parametres, Emprunt, Categorie, Notification (+ `Controller`) | `app/config/menu.php`, `public/assets/js/*` | |
| `app/views/` : auth, profil, parametres, emprunts, categories, notifications, erreurs, `partials/flash.php` | `app/lang/*/{commun,livres,admin,dashboard}.php` | |
| `app/cli/rappels.php`, `app/lang/*/{auth,profil,emprunts,categories,notifications}.php` | | |

**Fichiers partagés** (prévenir l'autre) :
- `app/config/routes.php` : **chacun écrit seulement dans sa section** (les sections sont déjà en place, avec le nom du propriétaire).
- `docs/app-flight-php/todo.md` : chacun ne modifie que **ses** lignes du tableau.
- Après le socle, toute modification du schéma = **nouveau** fichier `database/migrations/NNN_description.sql`, jamais une édition de `init.sql`.

## 4. Règles de code communes

- **Style du cours** : routes `$router->get/post(...)` vers `[Controleur::class, 'methode']` ; contrôleurs avec `__construct(Engine $app)` et `$this->app->db()`, `$this->app->render()`, `$this->app->request()` ; modèles avec `__construct($db)`.
- **Namespaces = dossiers, en minuscules** (`namespace app\controllers;`), nom de classe = nom de fichier en PascalCase (`LivreController.php`). Grâce à `$app->path()` (dans `config.php`), une nouvelle classe est trouvée sans relancer `composer dump-autoload`.
- `declare(strict_types=1);` en haut des nouveaux fichiers PHP ; pas de `?>` final dans les fichiers 100 % PHP.
- Toute donnée affichée passe par `e()`, tout texte affiché par `t()`.
- Aucune variable concaténée dans du SQL : requêtes préparées uniquement.
- Toute action d'écriture : POST + `csrf_field()` + contrôle `Policy`/middleware + `Journal::log` + `Flash` + redirection (PRG).
- Aucun CSS dans les vues : uniquement les classes de `design.md`.
- Ne jamais pousser du code qui ne démarre pas : `dev` doit toujours se lancer.
