# Contexte IA — comment produire la todo, les contrats et la vérification

> **À qui s'adresse ce fichier** : à toute IA (ou personne) à qui l'on demande de préparer une nouvelle version
> de l'application (`app-<techno>/`) ou de refaire / mettre à jour une todo.
> **Utilisation** : « Lis `docs/context/todo-contra-contaxt.md` et prépare la todo pour `app-<techno>` ».
> Ce fichier suffit : pas besoin du PDF du cours ni de l'historique des conversations.
> Exemple complet déjà réalisé : `docs/app-flight-php/` (todo.md, contrats.md, verification.md).

---

## 1. Le projet en bref

- Dépôt `app-fondamental` : **la même application « Bibliothèque »** réécrite avec plusieurs technologies, une version par dossier : `app-flight-php/`, puis `app-vue-js/`, etc.
- Le métier (rôles, données, règles) est dans le `README.md` racine et **ne change pas** d'une version à l'autre.
- La documentation est globale : `docs/app-<techno>/` pour chaque version, `docs/context/` pour ce fichier.
- Cadre : cours ITUniversity « Les besoins fondamentaux d'une application ». Chaque version doit couvrir les **10 besoins** et éviter **tous les pièges** (§7).
- Équipe : **Ayman** et **Tahina**, en duo. Ils **ne travaillent pas forcément en même temps**.

## 2. Règles pour l'IA (non négociables)

1. **L'IA est un assistant, pas le développeur.** Elle produit la documentation, les plans et les relectures demandés. Elle ne code pas les fonctionnalités et ne crée pas le squelette sans demande explicite. En cas de doute, elle **demande** avant d'agir.
2. **Exception : le design et le CSS sont confiés à l'IA (Claude)**, dans les tâches `UI-xx`. Elle ne les fait que lorsqu'on le lui demande.
3. **Commits** : jamais de ligne `Co-Authored-By` ni de mention de l'IA comme collaborateur. Pas de commit sans demande.
4. Langue de la documentation : **français**, phrases courtes, tableaux et cases à cocher.
5. Pronoms neutres pour les personnes. Pas de suppositions sur qui fait quoi au-delà de ce document.

## 3. Livrables à produire pour une nouvelle version

```
app-<techno>/README.md            ← court : stack + liens vers docs (installation complétée plus tard, tâche V-05)
docs/app-<techno>/todo.md         ← le plan (§4 à §6)
docs/app-<techno>/contrats.md     ← les contrats partagés + propriété des fichiers (§5)
docs/app-<techno>/verification.md ← la grille de contrôle (§7)
docs/app-<techno>/design.md       ← créé plus tard par l'IA en UI-01 (guide des classes CSS)
```
Mettre aussi à jour : le tableau des versions dans `README.md` racine et l'index dans `docs/README.md`.

**Git** (détail dans `docs/git-workflow.md`, à respecter dans la todo et à citer dans la tâche I-01) :
`main` stable ← `dev` commune (branche par défaut). **Pas de Pull Requests** (choix de l'équipe) : chacun commite directement sur `dev` (pull avant, push après), et la propriété des fichiers évite les conflits. La « relecture » = regarder les commits de l'autre (*History*), statut 🟦 « À vérifier ».
Commits `[<version>] ID: message`. `dev` → `main` seulement aux jalons (socle fini, files finies, avant la démo) + tag `<version>-v1.0`.
Une seule paire `main` / `dev` pour tout le dépôt : les versions sont séparées par dossier et par préfixe de commit. L'équipe utilise **GitHub Desktop** : expliquer les manipulations avec ses menus.

**Architecture** : toujours partir du **modèle que l'équipe utilise en cours** pour cette techno (le demander s'il est inconnu), le copier dans `app-<techno>/` en le vidant de son contenu métier, et ne le modifier que là où le travail à deux l'exige. Décrire la structure obtenue en tête de `contrats.md` (§0).
Pour Flight : modèle `architecture-web/v5-flight` (squelette Flight : `public/index.php` → `app/config/bootstrap.php` → `services.php` (Tracy, `$app->db()`) → `routes.php` ; `$app = Flight::app()` ; contrôleurs `__construct(Engine $app)` ; base SQLite `database/data.sqlite` créée depuis `database/init.sql` ; logs `app/log/`). Ajouts pour le duo : `routes.php` découpé en **sections par propriétaire**, deux fichiers de helpers (un par personne) chargés par `composer.json` → `files`.

Avant d'écrire : poser **au maximum 3 questions** si un choix change vraiment le plan (base de données, rendu serveur ou SPA, API). Sinon prendre la valeur par défaut raisonnable et la signaler.

## 4. Méthode de la todo

### 4.1 Principe n°1 — répartir des **heures**, jamais un **nombre de tâches**

Une tâche ne vaut pas une autre. Pour **chaque** tâche, estimer :
- **Fichiers** touchés (nombre approximatif), **Lignes** à écrire (environ), **Risque** (faible / moyen / élevé) avec **où ça peut casser**.
- Trois durées en heures : **O** (tout va bien), **M** (le plus probable), **P** (bugs, documentation à relire, cas oubliés).
- **Estimation = (O + 4M + P) / 6**, écart type ≈ (P − O) / 6. Fourchette totale ≈ total ± 2 × √(somme des variances).
- **Calculer avec un script**, jamais de tête, puis vérifier que les sous-totaux du tableau §0 sont égaux aux sommes des lignes.
- Hypothèse par défaut : heures de travail concentré, pour des étudiants qui connaissent les bases mais découvrent le framework.
- Équilibre visé : écart ≤ ~2 h entre les deux totaux. Les tâches de l'IA (UI-xx) sont **hors total**.
- Colonne **Réel** dans le suivi. Après 3 tâches chacun : coefficient réel ÷ estimé appliqué au reste. Si l'écart dépasse 8 h, on déplace une tâche marquée ⇄.

Repères de calibrage (version Flight PHP) :

| Type de tâche | Lignes | Estimation |
|---|---|---|
| Petit écran CRUD simple, page profil | 70–100 | 1,5–2 h |
| Service technique simple (journal, pagination) | 60–90 | 1,5–2 h |
| Écran avec règles + transaction (emprunter) | ~130 | ~3,3 h |
| Liste complète (tri, recherche, filtres, pagination, URL) | ~300 | ~6,5 h |
| Formulaire riche (création + édition, rôles) | ~280 | ~5,3 h |
| Schéma SQL + seed avec volume | ~350 | ~5,3 h |
| JS asynchrone (debounce, abort, timeout) | ~130 | ~3,8 h (risque élevé) |
| Vérifier un besoin dans la grille | — | ~0,8 h |

### 4.2 Principe n°2 — la fluidité : **personne n'attend l'autre**

1. **Deux files indépendantes** (une par personne), découpées en **tranches verticales** par domaine métier : chaque personne fait route + logique + données + vue de **ses** fonctionnalités.
   Découpage Flight PHP : Ayman « Comptes & emprunts » (auth, droits, emprunts, catégories, profil, paramètres, notifications) ; Tahina « Catalogue & pilotage » (navigation, catalogue, recherche, fiche, formulaire livre, suppression / corbeille, utilisateurs admin, tableau de bord). On peut garder ce découpage ou l'alterner d'une version à l'autre pour que chacun touche à tout : **demander**.
2. **Les dépendances croisées ne sont autorisées que dans le socle** (phase 0). Les tâches du socle attendues par l'autre sont marquées 🔑 et faites en premier. Dans le suivi, les dépendances qui sont chez l'autre sont **en gras**.
3. Tout ce qui est partagé passe par un **contrat** (§5), livré tôt, au besoin sous forme de **bouchon** : même signature, comportement simplifié (ex : `Auth` qui renvoie un utilisateur de test défini dans la config). Quand la vraie version arrive, le code de l'autre ne change pas.
4. **Les URLs sont figées dès le départ** : on peut mettre un lien ou un formulaire vers une page de l'autre avant qu'elle existe.
5. **Propriété des fichiers** : chaque fichier a un seul propriétaire. Un fichier de routes et un fichier de traductions **par module**. Après le socle, tout changement de schéma = **nouveau** fichier de migration numéroté.
6. **Relecture non bloquante** : on pousse sur `dev` dès que le « Fini quand » est vérifié et que l'appli démarre ; l'autre regarde les commits quand il peut, les remarques deviennent des `FIX-xx`. **Seule validation bloquante** : une modification de `contrats.md` (accord par message avant de pousser).
7. **Ordre de choix en fin de tâche** : (1) regarder les commits 🟦 de l'autre (≤ 30 min) → (2) tâche suivante de sa file dont les dépendances sont ✅ → (3) une vérification `V-Bx` disponible → (4) une **tâche tampon** (travail utile, sans dépendance, qui avance du travail déjà compté : requêtes SQL brutes, clés de traduction, scripts de test, README).
8. **Vérification au fil de l'eau** : une tâche `V-Bx` par besoin, faite par **celui qui n'a pas codé** le besoin, disponible dès que ses tâches sont ✅. Audit des routes croisé (`V-01a` / `V-01t`). Seul vrai moment ensemble : la répétition de la démo.
9. Vérifier qu'**aucun cycle** n'existe et que chaque dépendance pointe vers une tâche qui existe ; vérifier le timing du socle (la tâche 🔑 attendue par l'autre doit arriver avant qu'il en ait besoin).

### 4.3 Identifiants et phases

| Préfixe | Contenu |
|---|---|
| `I-xx` | Socle / initialisation (étape « initialisation » de chaque version) |
| `A-` auth · `Z-` autorisation · `N-` navigation · `L-` liste · `D-` détail · `F-` formulaire · `C-` catégories · `S-` suppression · `E-` emprunts · `U-` utilisateurs · `P-` profil · `R-` retour / notifications · `T-` tableau de bord | Fonctionnalités |
| `UI-xx` | Design / CSS (IA) : UI-01 tôt (CSS de base + `design.md`), UI-02 en fin (passe finale) |
| `V-Bx`, `V-SEC`, `V-01a/t`, `V-02…V-06` | Vérification croisée, sécurité, audit des routes, test de charge (100 000 lignes), accessibilité, README d'installation, démo |
| `FIX-xx` | Corrections, estimées elles aussi, données au propriétaire du fichier |

Socle type (à adapter à la techno) : conventions Git + validation des contrats (les deux), squelette, connexion BDD + installation, schéma + seed (avec option volume), layout + helpers de vue (échappement, traduction, rendu), session / flash / CSRF / ancienne saisie, validateur, pages d'erreur, contrats auth / middlewares / policy / notifier, journal, pagination, requêtes partagées pour les chiffres (source unique des listes **et** du tableau de bord).

## 5. Méthode des contrats (`contrats.md`)

Contenu obligatoire :
1. **Pourquoi** (2 lignes) + règle : contrats validés par les deux dans I-01 ; modification ensuite = accord de l'autre avant de pousser.
2. **Tableau des contrats** : `Contrat | Signature | Livré par | Tâche | Pendant le développement (réel / bouchon + comment le bouchon se comporte)`.
3. **URLs figées** (renvoi vers l'audit des routes de `verification.md`) avec un exemple de lien croisé.
4. **Propriété des fichiers** : colonnes Ayman | Tahina | Claude, plus la liste courte des fichiers partagés (menu, migrations).
5. **Règles de code communes** : échappement de toute donnée affichée, traduction de tout texte, requêtes préparées seulement, toute écriture = POST + CSRF + contrôle de droit + journal + message + redirection (PRG), aucun CSS dans les vues.

Adaptation par techno : pour une SPA (Vue, React…) avec API, le contrat principal devient le **contrat d'API** (routes, JSON d'entrée/sortie, codes d'erreur), écrit en premier ; le front travaille sur des **réponses simulées** (mocks) pendant que l'API est codée. Les mêmes règles de propriété et de bouchons s'appliquent.

## 6. Format de `todo.md` (squelette à reproduire)

```markdown
# Todo — Bibliothèque · <Techno>
> Stack · liens Métier / Contrats / Vérification / Règles

## 0. Comment ce plan est construit
1. Heures, pas tâches : formule PERT + tableau Socle | Fonctionnalités | Vérification | Total | Fourchette (par personne, IA hors total) + hypothèse + étalonnage
2. On ne s'attend pas : les deux files, socle seul lieu des dépendances croisées, contrats + bouchons
3. Ordre de choix en fin de tâche
Légende : ⬜ À faire · 🟨 En cours · 🟦 À vérifier · ✅ Fait · ⛔ Bloqué · 🔑 débloque l'autre · ⇄ déplaçable

## 1. Tableau de suivi   ← SEUL endroit où l'on change Statut et Réel
### Phase 0 — Socle        | ID | Tâche | Qui | Dépend de | Estim. (O–P) | Risque | Statut | Réel | Notes |
### File <Personne 1> — <domaine> | ID | Tâche | Dépend de | Estim. (O–P) | Risque | Besoins | Statut | Réel | Notes |
### File <Personne 2> — <domaine> | (mêmes colonnes)
### Phase finale — Vérification croisée & livraison | ID | Tâche | Qui | Dépend de | Estim. | Statut | Réel | Notes |
### Corrections            | ID | Problème | Trouvé dans | Qui | Estim. | Statut | Réel |

## 2. Déroulé type : mermaid (socle détaillé → deux files → vérifications → fin) + tableau « ordre conseillé » à deux colonnes
## 3. Tâches tampon : tableau à deux colonnes
## 4. Détail des tâches
#### <ID> 🔑? · <Titre> — <Qui> · <Estim.> h
Fichiers ~n · Lignes ~n · Risque <niveau> : <où ça peut casser>
- [ ] sous-étapes concrètes (noms de fichiers, fonctions du contrat, règles chiffrées)
**Fini quand** : un test observable, vérifiable par l'autre.
**Pièges** : les pièges du cours (§7) que cette tâche évite.
```

Règles de rédaction : chaque tâche cite les pièges qu'elle couvre ; chaque piège du §7 est couvert par au moins une tâche ; « Fini quand » = un test concret, jamais « c'est codé » ; les valeurs sont chiffrées (14 jours, 5 tentatives / 15 min, 300 ms, 8 s…).

## 7. Les 10 besoins fondamentaux et leurs pièges (référence du cours)

Chaque besoin se traite en 3 temps : présenter + question pour la salle, éléments typiques, pièges.

| # | Besoin · idée | Question « Pour échanger » | Éléments typiques | Pièges à éviter |
|---|---|---|---|---|
| 1 | **Authentification** · savoir qui est devant l'écran | Pourquoi ne jamais stocker un mot de passe en clair ? | Inscription · Connexion et déconnexion · Mot de passe oublié · Session ou jeton (JWT) · Vérification de l'e-mail | Mot de passe en clair en base · Jeton sans date d'expiration · Erreur trop précise (« e-mail inconnu ») · Aucune limite de tentatives · Secret JWT écrit dans le code |
| 2 | **Autorisation** · être connecté ne donne pas tous les droits | Masquer un bouton suffit-il à protéger une action ? | Rôles (admin, utilisateur) · Pages protégées · Routes d'API protégées · Droits par action · Propriété des données | Contrôle uniquement côté interface · Rôle envoyé par le client · Route d'API oubliée · Accès aux données d'autrui par l'id · Trop de rôles à maintenir |
| 3 | **Navigation** · toujours savoir où l'on est et comment repartir | Que voit un visiteur qui tape une adresse inexistante ? | Menu principal · Routes (une adresse par écran) · Fil d'Ariane · Page d'accueil · Page 404 | Même menu pour tous les rôles · Aucun retour arrière possible · Liens morts · État perdu au rafraîchissement · Trop de niveaux à traverser |
| 4 | **Liste** · une liste inutilisable rend l'application inutilisable | Que se passe-t-il avec 100 000 lignes à afficher ? | Tableau ou cartes · Tri par colonne · Recherche · Filtres · Pagination | Tout charger d'un seul coup · Recherche à chaque frappe sans délai · Tri limité à la page courante · Liste vide sans message · Filtres perdus au retour |
| 5 | **Détail** · relier un élément à tout son contexte | Quelles données liées afficher sans ralentir la page ? | Informations principales · Données liées · Historique · Actions possibles · Retour vers la liste | Identifiant inexistant non géré · Requêtes multiples pour une page (N+1) · Données sensibles exposées · Actions visibles sans droit · Lien impossible à partager |
| 6 | **Formulaire** · transformer une intention en données fiables | Qui valide en dernier : le client ou le serveur ? | Champs typés · Validation · Messages d'erreur · Valeurs par défaut · Annuler et enregistrer | Validation côté client seulement · Message d'erreur vague · Double envoi du formulaire · Saisie perdue après une erreur · Trop de champs d'un coup |
| 7 | **Suppression** · l'action la plus difficile à rattraper | Faut-il vraiment effacer la ligne en base ? | Confirmation · Suppression logique · Suppression définitive · Corbeille · Journal de l'action | Aucune confirmation · Données liées orphelines · Cascade mal maîtrisée · Suppression sans contrôle de droit · Restauration impossible |
| 8 | **Tableau de bord** · répondre en un coup d'œil aux questions du métier | Quels trois chiffres le directeur veut-il voir en premier ? | Indicateurs clés · Graphiques · Période choisie · Alertes · Raccourcis vers les actions | Trop d'indicateurs · Chiffres sans date ni source · Calculs lourds à chaque ouverture · Graphique inadapté aux données · Totaux différents de ceux des listes |
| 9 | **Profil et paramètres** · l'utilisateur garde la main sur son compte | Quelles modifications exigent de retaper le mot de passe ? | Informations personnelles · Changement de mot de passe · Préférences · Langue · Notifications | Mot de passe changé sans vérifier l'ancien · Rôle modifiable depuis le profil · Préférences perdues à la déconnexion · E-mail modifié sans vérification · Paramètres éparpillés |
| 10 | **Retour utilisateur** · sans retour, l'utilisateur doute de chaque clic | Comment l'utilisateur sait-il qu'une action a réussi ? | Message de succès · Message d'erreur · Indicateur de chargement · État « liste vide » · Notifications | Erreur technique affichée telle quelle · Chargement sans fin · Message qui disparaît trop vite · Couleur seule pour signaler · Aucun retour après une action |

### Format de `verification.md`
- En-tête : légende ✅ / ❌ (→ `FIX-xx`) / ➖ (justifier), comptes de test, tableau de synthèse (Éléments /5, Pièges /5, Vérifié par, Date).
- Pour chaque besoin : la question « Pour échanger » + « Notre réponse : … », puis deux tableaux `Élément | Test à faire | Résultat | Notes` et `Piège | Test à faire | Résultat | Notes`. **Chaque ligne a un test concret et reproductible** (URL, compte, action, résultat attendu, commande).
- Section **Sécurité transverse** : injection SQL, XSS, CSRF, fixation de session, cookies, mass assignment, fichiers sensibles accessibles, mode debug.
- Section **Audit des routes** : `Méthode | Route | Visiteur | Lecteur | Auteur | Admin | Vérifié`, avec ✅ / 🔒 (redirigé vers la connexion) / ⛔ 403 / 404.

## 8. Contrôle qualité avant de rendre le travail

- [ ] Totaux recalculés par script ; sous-totaux du §0 = sommes des lignes ; écart entre les deux personnes ≤ ~2 h
- [ ] Après le socle, aucune dépendance d'une file vers l'autre ; dépendances croisées du socle **en gras** ; tâches 🔑 identifiées
- [ ] Aucune dépendance vers un ID inexistant, aucun cycle
- [ ] Chaque contrat utilisé par l'autre est dans `contrats.md` avec son mode pendant le développement (réel ou bouchon)
- [ ] Chaque fichier a un propriétaire
- [ ] Les 50 pièges du §7 sont couverts par une tâche **et** par un test dans `verification.md`
- [ ] Liens relatifs entre fichiers valides ; aucune référence à une tâche supprimée (`grep`)
- [ ] Rien n'a été codé ni commité sans demande ; pas de co-auteur IA dans les commits
- [ ] Message final : une ligne « Écrit pour : … », les choix faits par défaut, les questions ouvertes
