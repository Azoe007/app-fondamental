# Bibliothèque — les besoins fondamentaux d'une application

Projet d'apprentissage (ITUniversity, cours « Les besoins fondamentaux d'une application »)
réalisé en duo par **Ayman** et **Tahina**.

On construit **la même application** plusieurs fois, avec une technologie différente à chaque fois.
Le métier (ce README) ne change pas : seule l'implémentation change. Chaque version doit couvrir les
**10 besoins fondamentaux** du cours et éviter **tous les pièges** listés pour chacun.

| Version | Dossier | Stack | Docs |
|---|---|---|---|
| 1 | [app-flight-php/](app-flight-php/) | Flight PHP 3 (modèle v5-flight du cours) · vues PHP · Tracy · SQLite | [docs/app-flight-php/](docs/app-flight-php/) |
| 2 | `app-…/` | à définir | `docs/app-…/` |

---

## 1. L'application en une phrase

Une bibliothèque en ligne : les **lecteurs** cherchent et empruntent des livres, les **auteurs** publient
et gèrent leurs propres livres, l'**administrateur** (bibliothécaire) gère le catalogue, les emprunts et les
comptes, et suit l'activité sur un tableau de bord.

## 2. Les rôles

On garde **3 rôles seulement** (piège « trop de rôles à maintenir ») + le visiteur non connecté.

| Rôle | Qui | Peut faire |
|---|---|---|
| **Visiteur** | Non connecté | Voir l'accueil, parcourir le catalogue, voir le détail d'un livre publié, s'inscrire, se connecter |
| **Lecteur** | Rôle par défaut à l'inscription | + emprunter (si e-mail vérifié), voir ses emprunts, son tableau de bord, son profil, ses notifications |
| **Auteur** | Attribué par l'admin | + créer des livres, modifier / supprimer **uniquement ses propres livres**, voir les stats de ses livres |
| **Admin** | Bibliothécaire | Tout : tous les livres, catégories, emprunts (retours), utilisateurs (rôles, désactivation), corbeille, journal, tableau de bord global |

Règles d'autorisation (vérifiées **côté serveur**, jamais seulement en masquant un bouton) :

- Le rôle est lu **en base / en session serveur**, jamais depuis un champ envoyé par le client.
- Un auteur qui ouvre `/livres/12/modifier` d'un livre qui n'est pas le sien reçoit **403**.
- Un lecteur ne voit que **ses** emprunts, même en changeant l'id dans l'URL.
- Seul l'admin peut changer un rôle, et jamais depuis la page profil.

## 3. Le modèle de données

```
utilisateur ─┬─< livre (auteur_id)          categorie ─< livre
             ├─< emprunt >── livre
             ├─< demande ─< demande_ligne >── livre   (demande_ligne ── emprunt, au retrait)
             │      └─< demande_historique (changements de statut)
             ├─< notification
             ├─< jeton (vérif e-mail, reset mot de passe)
             └─< journal (qui a fait quoi)
tentative_connexion (anti force brute)
```

| Table | Champs principaux |
|---|---|
| `utilisateur` | id, nom, prenom, email (unique), mot_de_passe_hash, role (`lecteur`/`auteur`/`admin`), email_verifie_le, actif, session_version, langue (`fr`/`en`), par_page, notif_email, cree_le, maj_le, supprime_le |
| `categorie` | id, nom (unique) |
| `livre` | id, titre, isbn (unique), resume, annee, nb_exemplaires, categorie_id, auteur_id, statut (`brouillon`/`publie`), cree_le, maj_le, supprime_le |
| `emprunt` | id, livre_id, utilisateur_id, emprunte_le, retour_prevu_le, rendu_le |
| `demande` | id, utilisateur_id, statut (`panier`/`envoyee`/`prete`/`retiree`/`annulee`), envoyee_le, cree_le, maj_le — un seul `panier` par lecteur |
| `demande_ligne` | id, demande_id, livre_id, emprunt_id (rempli au retrait), ajoute_le — un livre une seule fois par demande |
| `demande_historique` | id, demande_id, ancien_statut, nouveau_statut, utilisateur_id, motif, cree_le |
| `jeton` | id, utilisateur_id, type (`verif_email`/`reset_mdp`/`changement_email`), token_hash, donnee (ex : nouvel e-mail), expire_le, utilise_le |
| `notification` | id, utilisateur_id, message, lien, lu_le, cree_le |
| `journal` | id, utilisateur_id, action (`creer`/`modifier`/`supprimer`/`restaurer`/`emprunter`…), entite, entite_id, details (JSON), cree_le |
| `tentative_connexion` | id, email, ip, cree_le |

Conventions : dates en ISO 8601 (UTC), **suppression logique** via `supprime_le` (NULL = actif),
clés étrangères activées (`PRAGMA foreign_keys = ON` en SQLite).

## 4. Règles métier

1. Un livre a `nb_exemplaires` ; **disponibles = nb_exemplaires − emprunts non rendus − exemplaires mis de côté** (demandes envoyées ou prêtes).
2. Un lecteur peut engager **5 livres** au maximum (emprunts en cours + demandes envoyées ou prêtes + sélection), et doit avoir **vérifié son e-mail**.
   On emprunte par une **demande** (panier) : sélection → envoyée → prête à l'accueil → retirée (un emprunt par livre), ou annulée. Chaque changement de statut est historisé.
3. Durée d'un emprunt : **14 jours**. Au-delà, l'emprunt est **en retard** (alerte tableau de bord + notification).
4. Seuls les livres `publie` et non supprimés sont visibles du public ; un `brouillon` n'est visible que de son auteur et de l'admin.
5. **Suppression d'un livre** = logique (corbeille). Refusée s'il a des emprunts en cours.
   Restauration possible par l'admin. Suppression **définitive** par l'admin uniquement, et refusée si le livre a un historique d'emprunts (on garde l'historique).
6. **Suppression d'une catégorie** refusée tant que des livres y sont rattachés (pas de livres orphelins).
7. Toute action d'écriture importante est **journalisée** (qui, quoi, quand).

## 5. Les 10 besoins fondamentaux appliqués à la bibliothèque

| # | Besoin | Ce que ça donne ici |
|---|---|---|
| 1 | **Authentification** | Inscription, connexion/déconnexion, mot de passe oublié (lien à usage unique, 1 h), session avec expiration, vérification de l'e-mail. Mots de passe avec `password_hash()`, message d'erreur générique, 5 tentatives / 15 min, secrets dans la config hors Git. |
| 2 | **Autorisation** | 3 rôles, middlewares `connecte` / `role(...)` sur **chaque** route, contrôle de propriété (auteur ↔ ses livres, lecteur ↔ ses emprunts). |
| 3 | **Navigation** | Menu selon le rôle, une URL par écran, fil d'Ariane, accueil, page 404 avec lien de retour, état (filtres, page) dans l'URL. |
| 4 | **Liste** | Catalogue paginé **côté SQL**, tri par colonne côté serveur, recherche, filtres (catégorie, disponibilité), message « aucun résultat », filtres conservés au retour. Testé avec 100 000 livres. |
| 5 | **Détail** | Fiche livre : infos, catégorie, auteur, disponibilité, historique (journal), actions selon les droits, retour à la liste filtrée, 404 si id inconnu, une requête avec JOIN (pas de N+1). |
| 6 | **Formulaire** | Créer/modifier un livre, inscription, profil : validation **serveur** (+ client en confort), erreurs précises par champ, saisie conservée, valeurs par défaut, Annuler/Enregistrer, anti double envoi (PRG + bouton désactivé), formulaire en sections. |
| 7 | **Suppression** | Page de confirmation, suppression logique, corbeille, restauration, suppression définitive contrôlée, contrôle des droits, journal. |
| 8 | **Tableau de bord** | Admin : emprunts en cours, en retard, livres disponibles (3 chiffres clés), graphique emprunts par mois, période choisie, alertes retards, raccourcis. Chiffres datés, calculés avec les **mêmes requêtes** que les listes. |
| 9 | **Profil et paramètres** | Infos perso, changement de mot de passe (ancien requis), changement d'e-mail (mot de passe + lien de vérification), langue, éléments par page, notifications, le tout **en base** et sur **une seule page Paramètres**. |
| 10 | **Retour utilisateur** | Messages flash succès/erreur (icône + texte, pas seulement la couleur), indicateur de chargement, états vides, notifications in-app, page d'erreur 500 générique (détail technique dans les logs seulement). |

## 6. Organisation du dépôt

```
app-fondamental/
├── README.md                 ← ce fichier (le métier, commun à toutes les versions)
├── docs/
│   ├── README.md             ← comment utiliser la todo et la vérification
│   ├── git-workflow.md       ← commits sur dev, jalons vers main, avec GitHub Desktop
│   ├── context/              ← méthode à donner à une IA pour refaire todo et contrats
│   └── app-flight-php/
│       ├── todo.md           ← tâches estimées, deux files indépendantes, statuts
│       ├── contrats.md       ← fonctions partagées + qui possède quel fichier
│       ├── verification.md   ← grille de contrôle des 10 besoins + pièges
│       └── design.md         ← classes CSS à utiliser (créé par Claude)
└── app-flight-php/           ← le code de la version Flight PHP
```

Pour une nouvelle version : créer `app-<techno>/` et `docs/app-<techno>/`, copier `todo.md`, `contrats.md` et
`verification.md`, adapter le socle, les détails techniques et **réestimer** avec les temps réels de la version précédente.

## 7. Façon de travailler à deux

- Le détail est dans [docs/README.md](docs/README.md) (statuts, dépendances, revues) et [docs/git-workflow.md](docs/git-workflow.md) (commits sur `dev`, `main` aux jalons).
- Le travail est réparti **en heures estimées** (≈ 70 h chacun) en deux files indépendantes : Ayman « Comptes & emprunts », Tahina « Catalogue & pilotage ».
- Règle d'or : **celui qui n'a pas codé une partie la vérifie** dans `verification.md`.
