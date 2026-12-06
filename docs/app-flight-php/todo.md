# Todo — Bibliothèque · Flight PHP

> Stack : **PHP 8.2+**, **Flight 3** (`flightphp/core`, vues PHP natives), **SQLite** (PDO), Chart.js (CDN).
> Métier : [README racine](../../README.md) · Contrats partagés : [contrats.md](contrats.md) · Contrôle final : [verification.md](verification.md) · Règles : [docs/README.md](../README.md)

## 0. Comment ce plan est construit

**1. On répartit des heures, pas des tâches.** Chaque tâche est estimée en trois points (méthode PERT) :
O = tout se passe bien, M = le plus probable, P = galères (bugs, doc à relire, cas oubliés).
**Estimation = (O + 4M + P) / 6.** Elle tient compte des fichiers touchés, des lignes à écrire et du risque d'erreurs (détails en §4).

| | Socle | Fonctionnalités | Vérification & livraison | **Total** | Fourchette probable |
|---|---|---|---|---|---|
| **Ayman** | 15,8 h | 42,6 h | 11,0 h | **≈ 69 h** | 64 – 75 h |
| **Tahina** | 14,0 h | 42,8 h | 13,7 h | **≈ 71 h** | 65 – 77 h |
| *Claude (design)* | *UI-01* | | *UI-02* | *hors total* | |

Hypothèse : heures de travail concentré, en connaissant PHP et SQL mais en découvrant Flight.
**Étalonnage** : notez le temps réel dans la colonne « Réel ». Après 3 tâches chacun, calculez *réel ÷ estimé* et
appliquez ce coefficient au reste. Si l'écart entre vous deux dépasse 8 h, on rééquilibre en déplaçant une tâche marquée ⇄.

**2. On ne s'attend pas.** Le projet est découpé en **deux files indépendantes** :
- **File Ayman — Comptes & emprunts** : authentification, droits, emprunts, catégories, profil, paramètres, notifications.
- **File Tahina — Catalogue & pilotage** : navigation, catalogue, fiche, formulaire livre, suppression, utilisateurs (admin), tableau de bord.

Les seules dépendances entre vous deux sont dans le **socle** (phase 0). Tout ce que l'autre utilise est
défini dans [contrats.md](contrats.md), et livré au besoin sous forme de **bouchon** (une version simplifiée qui respecte la signature).
Après le socle, **aucune tâche de ta file ne dépend d'une tâche de la file de l'autre** : tu enchaînes.

**3. Quand tu termines une tâche, prends dans cet ordre :**
1. Une PR de l'autre attend ta relecture ? Relis-la (≤ 30 min). La relecture **ne bloque pas** l'autre (voir [docs/README.md](../README.md)).
2. La tâche suivante de **ta** file dont les dépendances sont ✅.
3. Sinon une vérification `V-Bx` disponible pour toi.
4. Sinon une **tâche tampon** de ta file (§3).

**Légende** : ⬜ À faire · 🟨 En cours · 🟦 En revue · ✅ Fait · ⛔ Bloqué · 🔑 débloque l'autre : à faire en priorité · ⇄ peut changer de file pour rééquilibrer

---

## 1. Tableau de suivi

> Le statut et le temps réel se changent **uniquement ici**. Les dépendances **en gras** sont chez l'autre personne.

### Phase 0 — Socle (les seules dépendances croisées du projet)

| ID | Tâche | Qui | Dépend de | Estim. (O–P) | Risque | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| I-01 | Conventions Git + validation de [contrats.md](contrats.md) | Les deux | — | 1,1 h (0,5–2) | faible | ✅ | | Ayman ✅|
| I-02 🔑 | Squelette Flight | Ayman | I-01 | 2,7 h (1–5) | moyen | ⬜ | | |
| I-10 🔑 | Contrats : Auth (bouchon), middlewares, Policy, Notifier (bouchon) | Ayman | I-02 | 2,1 h (1–3,5) | moyen | ⬜ | | |
| I-07 🔑 | Session, Flash, CSRF, ancienne saisie | Ayman | I-02 | 3,3 h (2–6) | moyen | ⬜ | | |
| I-09 🔑 | Validateur | Ayman | I-02 | 2,8 h (1,5–5) | moyen | ⬜ | | |
| I-06 🔑 | Pages 403 / 404 / 500, `abort()`, logs | Ayman | I-02 | 1,7 h (1–3) | faible | ⬜ | | |
| I-12 🔑 | Requêtes d'emprunts partagées (`EmpruntModel`) | Ayman | **I-04** | 2,1 h (1–3,5) | moyen | ⬜ | | |
| I-03 | Schéma SQL + données de test | Tahina | I-01 | 5,3 h (3–9) | élevé | ⬜ | | |
| I-04 🔑 | Connexion BDD + script d'installation | Tahina | **I-02**, I-03 | 1,7 h (1–3) | faible | ⬜ | | |
| I-05 🔑 | Layout HTML, `e()`, `t()`, `render_page()` | Tahina | **I-02** | 2,2 h (1,5–4) | faible | ⬜ | | |
| I-08 🔑 | Service Journal | Tahina | I-04 | 1,6 h (1–2,5) | faible | ⬜ | | |
| I-11 🔑 | Pagination | Tahina | I-04, I-05 | 2,1 h (1–3,5) | moyen | ⬜ | | |
| UI-01 | Design : CSS de base + guide des classes | Claude | **I-05**, **I-07** | — | — | ⬜ | | |

### File Ayman — Comptes & emprunts

| ID | Tâche | Dépend de | Estim. (O–P) | Risque | Besoins | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| A-01 | Inscription | **I-04**, I-07, I-09 | 2,6 h (1,5–4) | faible | 1 · 6 | ⬜ | | |
| A-02 | Connexion, déconnexion, session (vraie `Auth`) | A-01, I-10 | 3,3 h (2–6) | moyen | 1 | ⬜ | | |
| A-03 | Limite de tentatives | A-02 | 1,7 h (1–3) | faible | 1 | ⬜ | | |
| A-04 | Mailer (dev) + vérification de l'e-mail | A-01 | 4,2 h (2,5–7) | élevé | 1 | ⬜ | | |
| A-05 | Mot de passe oublié | A-03, A-04 | 3,2 h (2–5) | moyen | 1 | ⬜ | | |
| Z-01 | Middlewares finalisés + protection de toutes les routes | A-02 | 2,2 h (1–4) | moyen | 2 | ⬜ | | |
| E-01 | Emprunter un livre | I-10, I-12, **I-08** | 3,3 h (2–6) | moyen | 2 · 6 | ⬜ | | |
| E-02 | Mes emprunts | E-01, **I-11** | 2,2 h (1,5–3,5) | faible | 2 · 4 | ⬜ | | ⇄ |
| E-03 | Emprunts (admin) : liste, retours, retards | I-12, **I-11**, **I-08** | 3,8 h (2,5–6) | moyen | 4 · 8 | ⬜ | | |
| C-01 | Catégories (admin) | I-09, **I-08** | 2,6 h (1,5–4) | faible | 6 · 7 | ⬜ | | ⇄ |
| P-01 | Informations personnelles | A-02, I-09 | 1,6 h (1–2,5) | faible | 9 | ⬜ | | |
| P-02 | Changement de mot de passe | P-01 | 1,7 h (1–3) | faible | 9 | ⬜ | | |
| P-03 | Changement d'e-mail | P-02, A-04 | 2,2 h (1,5–4) | moyen | 9 | ⬜ | | |
| P-04 | Paramètres : langue, éléments par page, notifications | P-01 | 3,2 h (2–5) | moyen | 9 | ⬜ | | |
| R-01 | Notifications in-app (vrai `Notifier`) | P-04, A-04, I-12 | 4,8 h (3–8) | élevé | 10 | ⬜ | | |

### File Tahina — Catalogue & pilotage

| ID | Tâche | Dépend de | Estim. (O–P) | Risque | Besoins | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| N-01 | Accueil, menu selon le rôle, fil d'Ariane | I-05, **I-10** | 3,2 h (2–5) | moyen | 2 · 3 | ⬜ | | |
| L-01 | Catalogue : pagination, tri, recherche, filtres | I-11, N-01 | 6,5 h (4–11) | élevé | 4 | ⬜ | | |
| D-01 | Fiche livre | L-01, I-08, **I-06**, **I-10** | 3,2 h (2–5) | moyen | 5 | ⬜ | | |
| L-02 | Recherche instantanée avec délai | L-01 | 3,8 h (2–7) | élevé | 4 · 10 | ⬜ | | |
| F-01 | Formulaire livre (créer / modifier) | D-01, **I-07**, **I-09** | 5,3 h (3–9) | élevé | 6 | ⬜ | | |
| S-01 | Suppression d'un livre | D-01, **I-07** | 2,2 h (1,5–4) | faible | 7 | ⬜ | | |
| S-02 | Corbeille : restaurer, supprimer définitivement | S-01 | 3,2 h (2–5) | moyen | 7 | ⬜ | | |
| U-01 | Utilisateurs (admin) : liste, fiche, rôle, désactivation | I-11, **I-09**, **I-10** | 4,8 h (3–8) | moyen | 2 · 4 | ⬜ | | ⇄ |
| T-01 | Service de statistiques + cache daté | **I-12** | 3,7 h (2–6) | moyen | 8 | ⬜ | | |
| T-02 | Tableau de bord admin | T-01 | 4,3 h (3–7) | moyen | 8 | ⬜ | | |
| T-03 | Tableaux de bord lecteur & auteur | T-01 | 2,6 h (1,5–4) | faible | 8 | ⬜ | | ⇄ |

### Phase finale — Vérification croisée & livraison

Chaque vérification devient disponible **dès que les tâches du besoin sont ✅**, sans attendre la fin du projet.

| ID | Tâche | Qui | Dépend de | Estim. | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|
| V-B1 | Vérifier besoin 1 · Authentification | Tahina | A-01…A-05 | 0,8 h | ⬜ | | |
| V-B2 | Vérifier besoin 2 · Autorisation | Tahina | Z-01, E-02 | 0,8 h | ⬜ | | |
| V-B9 | Vérifier besoin 9 · Profil et paramètres | Tahina | P-01…P-04 | 0,8 h | ⬜ | | |
| V-B10 | Vérifier besoin 10 · Retour utilisateur | Tahina | R-01, L-02 | 0,8 h | ⬜ | | |
| V-SEC | Vérifier la sécurité transverse | Tahina | file Ayman terminée | 0,9 h | ⬜ | | |
| V-B3 | Vérifier besoin 3 · Navigation | Ayman | N-01 | 0,8 h | ⬜ | | |
| V-B4 | Vérifier besoin 4 · Liste | Ayman | L-01, L-02, U-01 | 0,8 h | ⬜ | | |
| V-B5 | Vérifier besoin 5 · Détail | Ayman | D-01 | 0,8 h | ⬜ | | |
| V-B6 | Vérifier besoin 6 · Formulaire | Ayman | F-01 | 0,8 h | ⬜ | | |
| V-B7 | Vérifier besoin 7 · Suppression | Ayman | S-01, S-02 | 0,8 h | ⬜ | | |
| V-B8 | Vérifier besoin 8 · Tableau de bord | Ayman | T-02, T-03 | 0,7 h | ⬜ | | |
| V-01a | Audit des routes de la file Tahina | Ayman | file Tahina terminée | 3,2 h (2–5) | ⬜ | | |
| V-01t | Audit des routes de la file Ayman | Tahina | file Ayman terminée | 3,2 h (2–5) | ⬜ | | |
| V-02 | Test avec 100 000 livres | Tahina | L-02, D-01, T-02 | 2,4 h (1,5–5) | ⬜ | | |
| UI-02 | Design : passe finale sur toutes les pages | Claude | les deux files terminées | — | ⬜ | | |
| V-03 | Test accessibilité & responsive | Tahina | UI-02 | 2,0 h (1–3) | ⬜ | | |
| V-05 | README d'installation + comptes de test | Ayman | file Ayman terminée | 1,1 h (0,5–2) | ⬜ | | |
| V-06 | Répétition de la démo | Les deux | tout le reste | 2,0 h (1–3) | ⬜ | | |

### Corrections

Toute anomalie trouvée en vérification → une ligne ici. On l'estime aussi, et elle va à la personne qui possède le fichier ([contrats.md §3](contrats.md#3-qui-possède-quel-fichier)).

| ID | Problème | Trouvé dans | Qui | Estim. | Statut | Réel |
|---|---|---|---|---|---|---|
| FIX-01 | | | | | ⬜ | |

---

## 2. Déroulé type

```mermaid
flowchart LR
  subgraph S[Phase 0 · Socle]
    direction LR
    I01[I-01] --> I02[I-02 Ayman] --> I10[I-10] & I07[I-07] & I09[I-09] & I06[I-06]
    I01 --> I03[I-03 Tahina] --> I04[I-04]
    I02 --> I04 & I05[I-05]
    I04 --> I08[I-08] & I11[I-11] & I12[I-12 Ayman]
    I05 --> I11
  end
  S --> FA[File Ayman<br/>A-01 → … → R-01]
  S --> FT[File Tahina<br/>N-01 → … → T-03]
  FA & FT --> V[Vérifications croisées<br/>V-Bx au fil de l'eau]
  V --> FIN[Audit · UI-02 · Démo]
```

Ordre conseillé pour se débloquer mutuellement au plus vite :

| | Ayman | Tahina |
|---|---|---|
| 1 | I-01 (ensemble, asynchrone : chacun approuve la PR) | I-01 |
| 2 | **I-02** — attendu par Tahina vers sa 6ᵉ heure | I-03 (long, n'attend personne) |
| 3 | **I-10**, **I-07**, **I-09**, I-06 | **I-04** — attendu par Ayman pour I-12 et A-01 |
| 4 | I-12 | I-05, I-08, I-11 |
| 5 | A-01 → A-02 → A-03 → A-04 → A-05 → Z-01 | N-01 → L-01 → D-01 → L-02 |
| 6 | E-01 → E-02 → E-03 → C-01 | F-01 → S-01 → S-02 → U-01 |
| 7 | P-01 → P-02 → P-03 → P-04 → R-01 | T-01 → T-02 → T-03 |
| 8 | V-B3…V-B8, V-01a, V-05 | V-B1, V-B2, V-B9, V-B10, V-SEC, V-01t, V-02, V-03 |

## 3. Tâches tampon (quand tu attends vraiment quelque chose)

Ce sont des choses utiles qui ne dépendent de personne. Elles ne sont pas dans les totaux, car elles avancent du travail déjà compté.

| Ayman | Tahina |
|---|---|
| Écrire les clés `fr`/`en` de ses modules (`app/lang`) | Écrire et tester les requêtes SQL du catalogue et des stats directement dans `sqlite3` (avance L-01, T-01) |
| Préparer les commandes `curl` des tests de droits (avance V-01a) | Générer et chronométrer le seed de 100 000 livres (avance V-02) |
| Rédiger le README d'installation au fur et à mesure (avance V-05) | Maquetter en HTML brut les vues catalogue/fiche avec les classes de `design.md` |
| Relire une section de [verification.md](verification.md) et préparer les tests de ses besoins | Idem |

---

## 4. Détail des tâches

Format : **Fichiers** · **Lignes** à écrire (environ) · **Risque** (où ça peut casser). Puis les sous-étapes, le critère « Fini quand » et les pièges du cours couverts.

### Phase 0 — Socle

#### I-01 · Conventions Git + contrats — *Les deux* · 1,1 h
Fichiers 0 · Lignes 0 · Risque faible
- [ ] Lire le [README](../../README.md), ce fichier et [contrats.md](contrats.md) ; proposer les changements en commentaire de la PR
- [ ] Mise en place Git selon [git-workflow.md §3](../git-workflow.md#3-mise-en-place-une-seule-fois-par-ayman-ou-tahina-dans-la-tâche-i-01) : branche `dev` par défaut, `main` et `dev` protégées, suppression auto des branches ; branches `flight/<id>-<slug>`, commits `[flight] ID: message`
- [ ] (Optionnel) GitHub Project avec les mêmes statuts

**Fini quand** : les deux ont approuvé la PR qui contient `contrats.md` (pas besoin d'être connectés en même temps).

#### I-02 🔑 · Squelette Flight — *Ayman* · 2,7 h
Fichiers ~9 · Lignes ~120 · Risque moyen : première fois avec Flight, Composer et l'autoload PSR-4
- [ ] `composer require flightphp/core` (pas le skeleton officiel, qui impose Twig) ; autoload `"App\\": "app/"`
- [ ] `public/index.php` (seul point d'entrée) → `app/bootstrap.php` qui charge config, services, puis `app/routes/*.php` (**un fichier de routes par module**, pour éviter les conflits)
- [ ] `app/config/config_sample.php` versionné → `config.php` ignoré par Git (chemin BDD, `app_secret`, durées de session, `mode` dev/prod, `dev_user`)
- [ ] Dossiers vides avec `.gitkeep` : `controllers/ middlewares/ models/ services/ policies/ helpers/ views/ lang/ cli/`, `storage/{logs,mails,cache}/`
- [ ] `.gitignore` : `vendor/`, `app/config/config.php`, `storage/**` (sauf `.gitkeep`)
- [ ] `php -S localhost:8000 -t public` affiche une page de test

**Fini quand** : `clone` + `composer install` + copie de la config + `php -S` fonctionne sur la machine de Tahina.
**Pièges** : secret écrit dans le code.

#### I-10 🔑 · Contrats Auth / middlewares / Policy / Notifier — *Ayman* · 2,1 h
Fichiers ~5 · Lignes ~150 · Risque moyen : API des middlewares de Flight
- [ ] `Auth` **bouchon** : renvoie `config['dev_user']` (id, nom, rôle) ; toutes les méthodes de [contrats.md](contrats.md)
- [ ] `ConnecteMiddleware` (sinon redirection `/connexion`) et `RoleMiddleware(array $roles)` (sinon 403), basés sur `Auth`
- [ ] `Policy` **réelle** : admin = tout ; auteur = ses livres (`auteur_id`) ; brouillon visible seulement par son auteur et l'admin ; `peutEmprunter` renvoie la raison du refus (non vérifié, plus d'exemplaire, limite de 3)
- [ ] `Notifier` **bouchon** : écrit dans `storage/logs/app.log`

**Fini quand** : en changeant `dev_user.role` dans la config, `RoleMiddleware` laisse passer ou renvoie 403.

#### I-07 🔑 · Session, Flash, CSRF, ancienne saisie — *Ayman* · 3,3 h
Fichiers ~5 · Lignes ~170 · Risque moyen : ordre démarrage de session / filtres / redirections
- [ ] Session : cookie `HttpOnly`, `SameSite=Lax`, `session.use_strict_mode=1`
- [ ] `Flash` + `views/partials/flash.php` : une seule fois, **icône + texte**, `role="alert"`, bouton fermer
- [ ] CSRF : jeton `random_bytes(32)` en session, `csrf_field()`, vérification `hash_equals` sur **tout** POST (`Flight::before('start', …)`) → 403 sinon
- [ ] `old()`, `erreur()`, `avec_erreurs()` pour ré-afficher un formulaire avec la saisie et les erreurs
- [ ] Exemple PRG commenté (POST → redirection → GET) à copier pour toutes les actions

**Fini quand** : un POST sans jeton est refusé ; un flash s'affiche après une redirection.
**Pièges** : aucun retour après une action, couleur seule, message qui disparaît trop vite, saisie perdue, double envoi.

#### I-09 🔑 · Validateur — *Ayman* · 2,8 h
Fichiers 1–2 · Lignes ~180 · Risque moyen : beaucoup de règles et de cas limites (vide, espaces, types)
- [ ] `Validator::valider($data, $regles)` avec les règles : `requis`, `email`, `min:n`, `max:n`, `entier`, `entre:a,b`, `in:a,b,c`, `confirme`, `isbn`, `unique:table,colonne[,idIgnore]`, `existe:table,colonne`
- [ ] Messages d'erreur **précis** et traduits (`t('validation.min', ['champ' => …, 'n' => …])`)
- [ ] `Validator::filtrer($data, $champsAutorises)` : liste blanche anti « mass assignment »
- [ ] Petit script `php app/cli/test_validator.php` qui vérifie chaque règle (cas valide et invalide)

**Fini quand** : le script de test passe pour toutes les règles.
**Pièges** : message d'erreur vague, validation côté client seulement.

#### I-06 🔑 · Pages d'erreur + `abort()` + logs — *Ayman* · 1,7 h
Fichiers ~4 · Lignes ~80 · Risque faible
- [ ] `Flight::map('notFound')` → vue 404 (liens accueil et catalogue) ; `Flight::map('error')` → vue 500 **générique**, exception complète dans `storage/logs/app.log`
- [ ] `abort(403|404|500)` réutilisable ; `display_errors` désactivé si `mode = prod`

**Fini quand** : `/nimporte-quoi` → 404 propre ; une exception volontaire → 500 propre + ligne de log.
**Pièges** : erreur technique affichée telle quelle, visiteur perdu sur une adresse inexistante.

#### I-12 🔑 · Requêtes d'emprunts partagées — *Ayman* · 2,1 h
Fichiers 1 · Lignes ~120 · Risque moyen : dates en SQLite, combinaisons de filtres
- [ ] `EmpruntModel::filtrer($filtres, $paginator)` et `compter($filtres)` avec les filtres de [contrats.md](contrats.md) ; **une seule fonction** construit le `WHERE`, utilisée par les deux
- [ ] `en_retard` = `rendu_le IS NULL AND retour_prevu_le < now`
- [ ] Testées sur les données du seed (qui contient des retards)

**Fini quand** : `compter(['statut' => 'en_retard'])` = le nombre de retards du seed.
**Pièges** : totaux différents de ceux des listes (c'est **la** source unique).

#### I-03 · Schéma SQL + données de test — *Tahina* · 5,3 h
Fichiers 2 · Lignes ~350 (SQL ~120, seed ~230) · Risque élevé : contraintes SQLite, clés étrangères, génération de volume
- [ ] `database/schema.sql` : les 8 tables du [README §3](../../README.md#3-le-modèle-de-données), FK (`ON DELETE RESTRICT` sur `emprunt.livre_id`), `UNIQUE`, `CHECK` sur `role`/`statut`, `supprime_le`
- [ ] Index : `livre(titre)`, `livre(categorie_id)`, `livre(auteur_id)`, `emprunt(utilisateur_id)`, `emprunt(livre_id, rendu_le)`, `tentative_connexion(email, cree_le)`
- [ ] `database/seed.php` : 1 admin, 2 auteurs, 3 lecteurs (mots de passe **hashés**), 8 catégories, ~50 livres (dont des brouillons), des emprunts dont 2 en retard
- [ ] Option `--livres=100000` (insertion dans une transaction, sinon c'est très lent)

**Fini quand** : schéma + seed sans erreur ; `PRAGMA foreign_key_check` vide ; mots de passe en `$2y$…`.
**Pièges** : mot de passe en clair, données orphelines.

#### I-04 🔑 · Connexion BDD + installation — *Tahina* · 1,7 h
Fichiers 2 · Lignes ~80 · Risque faible
- [ ] `Database` : PDO SQLite, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `PRAGMA foreign_keys = ON` ; `Flight::register('db', …)`
- [ ] `php database/install.php` : crée la base, applique `schema.sql` puis `migrations/*.sql`, lance le seed

**Fini quand** : une installation neuve se fait en une commande sur la machine d'Ayman.

#### I-05 🔑 · Layout + helpers de vue — *Tahina* · 2,2 h
Fichiers ~6 · Lignes ~150 · Risque faible
- [ ] `views/layout.php` : HTML sémantique, `<meta viewport>`, lien `assets/css/app.css` (rempli par Claude), zones menu / fil d'Ariane / `partials/flash.php` / contenu / pied
- [ ] `e()`, `t()` (fichiers `app/lang/{fr,en}/{module}.php`), `render_page()`
- [ ] Partiels vides : `menu.php`, `fil_ariane.php`, `pagination.php`, `etat_vide.php` ; `app/config/menu.php` (entrées par rôle)

**Fini quand** : la page de test utilise le layout ; changer la langue dans la config change un texte.
**Pièges** : XSS par oubli d'échappement.

#### I-08 🔑 · Journal — *Tahina* · 1,6 h
Fichiers 2 · Lignes ~60 · Risque faible
- [ ] `Journal::log()` (utilisateur via `Auth::id()`, date, détails en JSON) et `Journal::pour()`

**Fini quand** : un appel crée une ligne lisible dans `journal`.

#### I-11 🔑 · Pagination — *Tahina* · 2,1 h
Fichiers 2 · Lignes ~90 · Risque moyen : conserver tous les paramètres de l'URL, cas limites (page 0, page > max)
- [ ] `Paginator::depuisRequete($total, $parPage)` : lit `?page=`, borne entre 1 et `pages`, calcule `offset`
- [ ] `partials/pagination.php` : précédent / numéros / suivant, **garde `q`, filtres, tri** dans les liens, affiche « X résultats »

**Fini quand** : `?page=9999` affiche la dernière page, `?page=-1` la première.
**Pièges** : filtres perdus, tout charger d'un coup.

### File Ayman — Comptes & emprunts

#### A-01 · Inscription — 2,6 h
Fichiers ~4 · Lignes ~150 · Risque faible
- [ ] `GET/POST /inscription` : nom, prénom, e-mail, mot de passe, confirmation (rien de plus)
- [ ] `Validator` : requis, email, unique, `min:8`, confirme ; `Validator::filtrer` (aucun `role` lu)
- [ ] `password_hash($mdp, PASSWORD_DEFAULT)` ; rôle forcé à `lecteur`
- [ ] Succès → redirection + flash ; erreur → saisie conservée (sauf mots de passe)

**Fini quand** : compte créé avec hash, erreurs par champ.
**Pièges** : mot de passe en clair, rôle envoyé par le client, validation côté client seulement.

#### A-02 · Connexion, déconnexion, session — 3,3 h
Fichiers ~4 · Lignes ~170 · Risque moyen : régénération de session, redirection vers la page demandée
- [ ] Vraie `Auth` : remplace le bouchon **sans changer les signatures** ; recharge l'utilisateur en base à chaque requête
- [ ] `password_verify()` ; `session_regenerate_id(true)` ; message unique « E-mail ou mot de passe incorrect » (aussi pour un compte désactivé)
- [ ] Expiration : 30 min d'inactivité **et** 8 h max ; colonne `session_version` pour pouvoir invalider toutes les sessions d'un compte
- [ ] `POST /deconnexion` avec CSRF ; retour sur la page demandée (si URL interne)

**Fini quand** : connexion / déconnexion OK, session inactive expirée.
**Pièges** : jeton sans expiration, erreur trop précise.

#### A-03 · Limite de tentatives — 1,7 h
Fichiers 2 · Lignes ~70 · Risque faible
- [ ] Échec → ligne `tentative_connexion` ; ≥ 5 échecs en 15 min (e-mail **ou** IP) → refus « Trop de tentatives, réessayez dans X min »
- [ ] Méthode réutilisable par A-05 ; succès → purge

**Fini quand** : le 6ᵉ essai est bloqué, déblocage après 15 min.
**Pièges** : aucune limite de tentatives.

#### A-04 · Mailer (dev) + vérification de l'e-mail — 4,2 h
Fichiers ~6 · Lignes ~220 · Risque élevé : jetons (génération, hash, expiration), premier service d'envoi
- [ ] `Mailer::envoyer()` : écrit un `.html` dans `storage/mails/` en dev
- [ ] `JetonModel` réutilisable (A-05, P-03) : `bin2hex(random_bytes(32))` dans le lien, **seul le hash** `sha256` en base, `expire_le`, `utilise_le`
- [ ] `GET /verifier-email/@token` (24 h, usage unique) ; lien expiré → message + « Renvoyer le lien » ; bandeau tant que non vérifié

**Fini quand** : le lien du fichier e-mail valide le compte une seule fois.
**Pièges** : jeton sans expiration.

#### A-05 · Mot de passe oublié — 3,2 h
Fichiers ~4 · Lignes ~160 · Risque moyen
- [ ] Demande : **toujours** « Si un compte existe, un e-mail a été envoyé » ; limitée par A-03
- [ ] Jeton `reset_mdp` 1 h, usage unique, anciens jetons invalidés ; nouveau mot de passe → `session_version + 1`

**Fini quand** : parcours complet OK, lien inutilisable après usage ou après 1 h.
**Pièges** : erreur trop précise, jeton sans expiration.

#### Z-01 · Middlewares finalisés + protection des routes — 2,2 h
Fichiers ~5 + relecture de tous les `routes/*.php` · Lignes ~100 · Risque moyen : oublier une route
- [ ] Tous les groupes de routes ont leurs middlewares ; une route publique porte le commentaire `// public`
- [ ] Remplir la colonne « attendu » de l'[audit des routes](verification.md#audit-des-routes-tâche-v-01) pour **toutes** les routes existantes et prévues

**Fini quand** : un lecteur sur `/admin/…` → 403 ; un visiteur → `/connexion`.
**Pièges** : contrôle uniquement côté interface, route d'API oubliée, rôle envoyé par le client.

#### E-01 · Emprunter un livre — 3,3 h
Fichiers ~3 · Lignes ~130 · Risque moyen : transaction, double clic, règles cumulées
- [ ] `POST /livres/@id/emprunter` (le formulaire est déjà dans la fiche de Tahina, selon le contrat)
- [ ] Dans **une transaction** : `Policy::peutEmprunter`, exemplaire disponible, < 3 en cours ; `retour_prevu_le = +14 j`
- [ ] `Journal::log('emprunter')`, `Notifier::envoyer()` à l'auteur du livre, flash avec la date de retour

**Fini quand** : deux clics rapides = un emprunt ; les limites tiennent même en forgeant la requête.
**Pièges** : contrôle uniquement côté interface, double envoi.

#### E-02 · Mes emprunts — 2,2 h
Fichiers 2 · Lignes ~90 · Risque faible
- [ ] `/mes-emprunts` via `EmpruntModel::filtrer(['utilisateur_id' => Auth::id()])` : en cours (badge « En retard » en **texte**), historique paginé
- [ ] État vide + lien vers le catalogue

**Fini quand** : un lecteur ne voit jamais les emprunts d'un autre.
**Pièges** : accès aux données d'autrui, liste vide sans message.

#### E-03 · Emprunts (admin) — 3,8 h
Fichiers ~3 · Lignes ~180 · Risque moyen
- [ ] `/admin/emprunts` : filtres en cours / en retard / rendus, recherche lecteur ou livre, pagination, état dans l'URL
- [ ] `POST /admin/emprunts/@id/retour` : `rendu_le`, journal, flash

**Fini quand** : le nombre « en retard » de cette liste = celui du tableau de bord (même fonction I-12).
**Pièges** : totaux différents de ceux des listes.

#### C-01 · Catégories (admin) — 2,6 h
Fichiers ~4 · Lignes ~150 · Risque faible
- [ ] `/admin/categories` : liste avec nombre de livres, ajout, renommage (nom unique)
- [ ] Suppression avec confirmation, **refusée** si des livres y sont rattachés (dire combien)

**Fini quand** : impossible de laisser un livre sans catégorie.
**Pièges** : données liées orphelines, aucune confirmation.

#### P-01 · Informations personnelles — 1,6 h
Fichiers ~3 · Lignes ~80 · Risque faible
- [ ] `/profil` : nom, prénom modifiables ; e-mail et rôle en lecture seule ; `Validator::filtrer(['nom','prenom'])`

**Fini quand** : envoyer `role=admin` à la main ne change rien.
**Pièges** : rôle modifiable depuis le profil.

#### P-02 · Changement de mot de passe — 1,7 h
Fichiers 2 · Lignes ~70 · Risque faible
- [ ] Ancien mot de passe **obligatoire** ; mêmes règles qu'à l'inscription ; `session_version + 1` puis régénérer sa propre session ; `Notifier`

**Fini quand** : avec un mauvais ancien mot de passe, rien ne change.
**Pièges** : mot de passe changé sans vérifier l'ancien.

#### P-03 · Changement d'e-mail — 2,2 h
Fichiers ~3 · Lignes ~100 · Risque moyen
- [ ] Nouvel e-mail + mot de passe actuel → jeton `changement_email` envoyé à la **nouvelle** adresse ; information envoyée à l'**ancienne**
- [ ] L'e-mail ne change qu'au clic sur le lien

**Pièges** : e-mail modifié sans vérification.

#### P-04 · Paramètres — 3,2 h
Fichiers ~4 · Lignes ~150 · Risque moyen : appliquer la langue partout, rechargement en session
- [ ] `/parametres` : langue, éléments par page (10/20/50), notifications e-mail ; **une seule page**, lien vers `/profil`
- [ ] Stockés en base, chargés en session à la connexion ; `t()` utilise la langue de l'utilisateur

**Fini quand** : préférences conservées après déconnexion ou changement de navigateur.
**Pièges** : préférences perdues à la déconnexion, paramètres éparpillés.

#### R-01 · Notifications in-app — 4,8 h
Fichiers ~6 · Lignes ~250 · Risque élevé : déclencheurs multiples, commande CLI, préférence e-mail
- [ ] Vrai `Notifier` (même signature) : table `notification` + e-mail si `notif_email`
- [ ] Cloche avec compteur dans l'en-tête (partiel fourni à Tahina pour le layout) ; `/notifications` paginée ; marquer lu / tout lu
- [ ] `php app/cli/rappels.php` : rappel à J-2 et retards (via `EmpruntModel`), sans doublon

**Fini quand** : un emprunt en retard génère une seule notification au lecteur.

### File Tahina — Catalogue & pilotage

#### N-01 · Accueil, menu, fil d'Ariane — 3,2 h
Fichiers ~5 · Lignes ~160 · Risque moyen
- [ ] Accueil : présentation, recherche rapide, derniers livres
- [ ] Menu selon `Auth::role()` (tester avec `dev_user`) : visiteur / lecteur / auteur / admin, avec les URLs du contrat, élément actif `aria-current="page"`
- [ ] Fil d'Ariane sur toutes les pages sauf l'accueil ; toute page à **3 clics max**

**Fini quand** : les 4 rôles voient chacun leur menu.
**Pièges** : même menu pour tous les rôles, trop de niveaux, aucun retour arrière.

#### L-01 · Catalogue — 6,5 h
Fichiers ~4 · Lignes ~300 · Risque élevé : construction du SQL dynamique, combinaisons de filtres, cohérence `COUNT`/résultats
- [ ] `GET /livres?q=&categorie=&dispo=&tri=&ordre=&page=` : **tout l'état dans l'URL**
- [ ] **Une** fonction construit le `WHERE` (utilisée pour `COUNT(*)` **et** pour la page) ; `LIMIT/OFFSET` via `Paginator`
- [ ] Tri côté serveur, colonnes en liste blanche, indicateur ▲▼
- [ ] Recherche titre / auteur / ISBN (`LIKE` paramétré) ; filtres catégorie + disponible ; bouton Réinitialiser
- [ ] Une seule requête avec `JOIN` (catégorie, auteur, disponibilité) ; brouillons et supprimés exclus du public
- [ ] État vide explicite ; classes de `design.md` (tableau / cartes)

**Fini quand** : tri, recherche, filtres et pagination se combinent ; F5 et retour gardent l'état.
**Pièges** : tout charger d'un coup, tri limité à la page courante, liste vide sans message, filtres perdus au retour.

#### D-01 · Fiche livre — 3,2 h
Fichiers ~3 · Lignes ~160 · Risque moyen
- [ ] `GET /livres/@id:[0-9]+` : infos, catégorie, auteur, disponibilité ; nombre de requêtes **fixe**
- [ ] Historique (`Journal::pour`) pour l'admin et l'auteur du livre
- [ ] Boutons selon `Policy` : formulaire `POST /livres/@id/emprunter`, Modifier, Supprimer
- [ ] Inconnu / supprimé / brouillon d'un autre → `abort(404)` ; « Retour à la liste » avec les filtres d'origine

**Fini quand** : l'URL d'une fiche fonctionne dans une fenêtre privée.
**Pièges** : identifiant inexistant non géré, N+1, données sensibles exposées, actions visibles sans droit, lien impossible à partager.

#### L-02 · Recherche instantanée — 3,8 h
Fichiers ~3 · Lignes ~130 · Risque élevé : JavaScript asynchrone (requêtes qui se croisent, annulation, délai max)
- [ ] Debounce **300 ms**, 2 caractères minimum, `AbortController`, délai max **8 s** puis message d'erreur
- [ ] `GET /livres/recherche?q=` renvoie le fragment HTML de la liste ; `history.replaceState` met à jour l'URL
- [ ] Sans JavaScript, L-01 fonctionne toujours

**Fini quand** : taper « harry » rapidement envoie une seule requête.
**Pièges** : recherche à chaque frappe sans délai, chargement sans fin.

#### F-01 · Formulaire livre — 5,3 h
Fichiers ~4 · Lignes ~280 · Risque élevé : beaucoup de champs et de règles, différences admin / auteur, création et édition dans la même vue
- [ ] `GET /livres/nouveau` (déclarée **avant** `/livres/@id`), `POST /livres`, `GET /livres/@id/modifier`, `POST /livres/@id`
- [ ] Règles `Validator` : titre requis, ISBN valide et unique (`idIgnore` en édition), année ≤ année courante, exemplaires ≥ 1 (défaut 1), catégorie existante, statut (défaut brouillon)
- [ ] `Validator::filtrer` ; auteur : `auteur_id` **forcé** à soi ; admin : choix de l'auteur
- [ ] Sections (Informations · Classement · Exemplaires) ; erreurs par champ + récapitulatif ; saisie conservée
- [ ] Bouton désactivé au clic + PRG ; Annuler → fiche ou liste ; `Journal::log` avec les champs modifiés

**Fini quand** : double clic = un seul livre ; un auteur ne peut pas modifier le livre d'un autre.
**Pièges** : validation côté client seulement, message vague, double envoi, saisie perdue, trop de champs d'un coup.

#### S-01 · Suppression d'un livre — 2,2 h
Fichiers ~3 · Lignes ~100 · Risque faible
- [ ] `GET /livres/@id/supprimer` = confirmation (titre, conséquences) ; `POST` pour confirmer
- [ ] `Policy::peutSupprimerLivre` ; refus si emprunts en cours ; `supprime_le = now` ; journal ; flash avec « Annuler »

**Fini quand** : le livre disparaît du catalogue mais reste en base.
**Pièges** : aucune confirmation, suppression sans contrôle de droit.

#### S-02 · Corbeille — 3,2 h
Fichiers ~3 · Lignes ~160 · Risque moyen : transaction, contraintes de clés étrangères
- [ ] `/admin/corbeille` : qui, quand ; Restaurer ; Supprimer définitivement (seconde confirmation)
- [ ] Définitif refusé si historique d'emprunts ; sinon `DELETE` en transaction ; journal conservé

**Fini quand** : un livre supprimé par erreur se restaure à l'identique.
**Pièges** : restauration impossible, cascade mal maîtrisée, données orphelines.

#### U-01 · Utilisateurs (admin) — 4,8 h
Fichiers ~5 · Lignes ~250 · Risque moyen
- [ ] `/admin/utilisateurs` : liste paginée, recherche, filtre par rôle (requêtes dans `UtilisateurAdminModel`)
- [ ] Fiche : infos, emprunts (`EmpruntModel`), livres si auteur
- [ ] Changer le rôle, désactiver / réactiver (journalisés) ; un admin ne peut pas retirer son propre rôle admin

**Fini quand** : passer un lecteur en auteur change son menu dès sa requête suivante.
**Pièges** : rôle modifiable par n'importe qui, trop de rôles.

#### T-01 · Statistiques + cache — 3,7 h
Fichiers ~2 · Lignes ~170 · Risque moyen
- [ ] Chiffres clés via `EmpruntModel::compter` et la fonction `WHERE` du catalogue (**aucune requête dupliquée**)
- [ ] Agrégats (emprunts par mois, top catégories) en cache 10 min dans `storage/cache/` avec la **date de calcul** ; période `?du=&au=` (défaut 30 jours)

**Pièges** : calculs lourds à chaque ouverture, totaux différents de ceux des listes.

#### T-02 · Tableau de bord admin — 4,3 h
Fichiers ~3 · Lignes ~200 · Risque moyen : Chart.js, période
- [ ] 3 chiffres clés (en cours · en retard · livres disponibles), chacun **cliquable** vers la liste filtrée
- [ ] Barres « emprunts par mois » + barres horizontales « top 5 catégories »
- [ ] « Données au … — source : … » sous chaque bloc ; alertes retards > 7 j ; raccourcis

**Fini quand** : chaque chiffre mène à une liste avec exactement le même total.
**Pièges** : trop d'indicateurs, chiffres sans date ni source, graphique inadapté.

#### T-03 · Tableaux de bord lecteur & auteur — 2,6 h
Fichiers 2 · Lignes ~120 · Risque faible
- [ ] Lecteur : emprunts en cours, prochain retour, retards ; auteur : livres publiés / brouillons, emprunts de ses livres (`auteur_id`)

**Fini quand** : chaque rôle arrive sur un tableau de bord utile après la connexion.

### Phase finale

#### V-Bx · Vérifier un besoin — *l'autre personne* · ~0,8 h chacun
- [ ] Remplir la section du besoin dans [verification.md](verification.md) (tests concrets indiqués)
- [ ] Chaque ❌ → ligne `FIX-xx` attribuée au propriétaire du fichier

#### V-01a / V-01t · Audit des routes — 3,2 h chacun
- [ ] Tester chaque route de la file de l'autre avec visiteur, lecteur, auteur, admin (`curl` avec cookie ou navigateur)

#### V-02 · 100 000 livres — *Tahina* · 2,4 h
- [ ] Seed 100 000 ; catalogue, recherche, tri, fiche, tableau de bord < 1 s en local ; sinon index (`EXPLAIN QUERY PLAN`)

#### V-03 · Accessibilité & responsive — *Tahina* · 2,0 h
- [ ] Clavier, labels, contrastes, pas que la couleur ; 375 px. Problème de style → FIX pour Claude, de HTML → pour le propriétaire

#### V-05 · README d'installation — *Ayman* · 1,1 h
- [ ] `app-flight-php/README.md` : prérequis (PHP 8.2+, `pdo_sqlite`, Composer), installation, lancement, comptes de test, où lire les e-mails

#### V-06 · Démo — *Les deux* · 2,0 h
- [ ] Scénario : visiteur → inscription → vérification → emprunt → l'auteur publie → l'admin gère le retour, la corbeille, le tableau de bord
- [ ] Réponses aux 10 questions « Pour échanger » (dans [verification.md](verification.md))

#### UI-01 / UI-02 · Design — *Claude*
- UI-01 : `public/assets/css/app.css` (variables, composants : boutons, formulaires, tableaux / cartes, pagination, badges, flash, état vide, erreurs, cloche, tuiles de chiffres) + `design.md` (classes et exemples HTML). Responsive, contrastes AA, focus visible.
- UI-02 : passe d'harmonisation sur toutes les pages, couleurs des graphiques, styles notés comme manquants.
