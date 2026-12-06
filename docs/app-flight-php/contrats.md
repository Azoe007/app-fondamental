# Contrats partagés — Flight PHP

**Pourquoi ce fichier ?** Pour qu'aucun de vous deux n'attende l'autre.
Tout ce qui est utilisé par les deux files de travail est défini ici **avant** d'être codé : nom, paramètres,
retour. Celui qui en est responsable le livre pendant le socle (phase 0), parfois sous forme de **bouchon**
(une version simplifiée qui respecte la signature). Quand la vraie version arrive, le code de l'autre ne change pas.

> Ce fichier est validé par les deux dans **I-01**. Toute modification d'un contrat après le socle = PR relue par l'autre
> **avant** merge (c'est la seule relecture bloquante du projet).

---

## 1. Services et helpers

| Contrat | Signature | Livré par | Tâche | Pendant le développement |
|---|---|---|---|---|
| Base de données | `Flight::db(): PDO` | Tahina | I-04 | réel |
| Échappement | `e(?string $texte): string` | Tahina | I-05 | réel |
| Traduction | `t(string $cle, array $params = []): string` — clés `module.cle`, fichiers `app/lang/{fr,en}/{module}.php` | Tahina | I-05 | réel ; chacun écrit **fr et en** pour ses propres clés |
| Rendu de page | `render_page(string $vue, array $data, string $titre, array $filAriane = [])` | Tahina | I-05 | réel |
| Messages flash | `Flash::succes(string)`, `Flash::erreur(string)`, `Flash::info(string)` ; partiel `views/partials/flash.php` | Ayman | I-07 | réel |
| CSRF | `csrf_field(): string` dans chaque `<form method="post">` ; vérification automatique de tout POST | Ayman | I-07 | réel |
| Ancienne saisie | `old(string $champ, $defaut = '')`, `erreur(string $champ): ?string`, `avec_erreurs(array $erreurs, array $saisie)` | Ayman | I-07 | réel |
| Validation | `Validator::valider(array $data, array $regles): array` (tableau d'erreurs par champ) ; `Validator::filtrer(array $data, array $champsAutorises): array` | Ayman | I-09 | réel |
| Erreurs HTTP | `abort(int $code)` → page 403 / 404 / 500 | Ayman | I-06 | réel |
| Utilisateur connecté | `Auth::user(): ?array`, `Auth::id(): ?int`, `Auth::role(): ?string`, `Auth::check(): bool`, `Auth::est(string ...$roles): bool` | Ayman | I-10 → A-02 | **bouchon** : renvoie `config['dev_user']` (changer le rôle dans `config.php` pour tester) ; réel en A-02 |
| Middlewares | `new ConnecteMiddleware()`, `new RoleMiddleware(['admin'])` | Ayman | I-10 → Z-01 | logique réelle basée sur `Auth` (marche avec le bouchon) ; finalisés en Z-01 |
| Droits | `Policy::peutVoirLivre(array $livre)`, `peutModifierLivre`, `peutSupprimerLivre`, `peutEmprunter(array $livre): true\|string` (raison du refus), `peutVoirEmprunt(array $emprunt)` | Ayman | I-10 | réel dès le socle |
| Journal | `Journal::log(string $action, string $entite, int $id, array $details = [])`, `Journal::pour(string $entite, int $id, int $limite = 20): array` | Tahina | I-08 | réel |
| Pagination | `Paginator::depuisRequete(int $total, int $parPage): Paginator` (`page`, `parPage`, `offset`, `total`, `pages`) ; partiel `views/partials/pagination.php` qui **conserve les paramètres de l'URL** | Tahina | I-11 | réel |
| Emprunts (lecture) | `EmpruntModel::filtrer(array $filtres, Paginator $p): array`, `EmpruntModel::compter(array $filtres): int` — filtres : `utilisateur_id`, `livre_id`, `auteur_id`, `statut` (`en_cours`/`en_retard`/`rendu`), `du`, `au` | Ayman | I-12 | réel ; **seule** source des chiffres d'emprunts (listes **et** tableau de bord) |
| Notifications | `Notifier::envoyer(int $userId, string $message, ?string $lien = null): void` | Ayman | I-10 → R-01 | **bouchon** : écrit dans le log ; réel en R-01 |

## 2. URLs

Les URLs sont figées dès le départ (voir l'[audit des routes](verification.md#audit-des-routes-tâche-v-01)).
On peut donc mettre un lien ou un formulaire vers une page de l'autre **avant qu'elle existe** : il renvoie une 404 jusqu'à ce qu'elle soit faite.
Exemple : le bouton « Emprunter » de la fiche (Tahina, D-01) poste vers `POST /livres/@id/emprunter` (Ayman, E-01).

## 3. Qui possède quel fichier

Une personne = ses fichiers. On évite ainsi presque tous les conflits Git.
Pour toucher un fichier de l'autre : petite PR séparée + message à l'autre.

| Ayman | Tahina | Claude |
|---|---|---|
| `public/index.php`, `app/bootstrap.php`, `app/config/*` | `database/*` (schéma, seed, install) | `public/assets/css/*` |
| `services/` : Auth, Flash, Csrf, Validator, Mailer, Notifier | `services/` : Database, Journal, Paginator, Stats | `docs/app-flight-php/design.md` |
| `middlewares/*`, `policies/Policy.php` | `helpers/vue.php` (e, t, render_page) | |
| `models/` : Utilisateur, Jeton, Emprunt, Categorie, Notification, TentativeConnexion | `models/` : Livre, UtilisateurAdmin | |
| `controllers/` : Auth, Profil, Parametres, Emprunt, Categorie, Notification | `controllers/` : Accueil, Livre, Corbeille, UtilisateurAdmin, Dashboard | |
| `routes/` : auth, profil, emprunts, categories, notifications | `routes/` : accueil, livres, admin, dashboard | |
| `views/` : auth, profil, parametres, emprunts, categories, notifications, erreurs, `partials/flash.php` | `views/` : `layout.php`, accueil, livres, admin, dashboard, `partials/{menu,fil_ariane,pagination,etat_vide}.php` | |
| `app/cli/rappels.php` | `public/assets/js/*` | |
| `app/lang/*/{auth,profil,emprunts,categories,notifications}.php` | `app/lang/*/{commun,livres,admin,dashboard}.php` | |

**Fichiers partagés** (petites modifications, prévenir l'autre) : `app/config/menu.php` (Tahina le crée, chacun ajoute ses entrées),
`database/migrations/` (après le socle, toute modification du schéma = **nouveau** fichier `NNN_description.sql`, jamais une édition de `schema.sql`).

## 4. Règles de code communes

- Toute donnée affichée passe par `e()`, tout texte affiché par `t()`.
- Aucune variable concaténée dans du SQL : requêtes préparées uniquement.
- Toute action d'écriture : POST + `csrf_field()` + contrôle `Policy`/middleware + `Journal::log` + `Flash` + redirection (PRG).
- Aucun CSS dans les vues : uniquement les classes de `design.md`.
