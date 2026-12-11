# Todo — Bibliothèque · Flight PHP

> Stack : **PHP 8.2+**, **Flight 3** sur le **modèle `v5-flight` du cours** (vues PHP, Tracy), **SQLite** (PDO), Chart.js (CDN).
> Métier : [README racine](../../README.md) · Contrats et structure : [contrats.md](contrats.md) · Contrôle final : [verification.md](verification.md) · Règles : [docs/README.md](../README.md) · Git : [git-workflow.md](../git-workflow.md)

## 0. Comment ce plan est construit

**1. On répartit des heures, pas des tâches.** Chaque tâche est estimée en trois points (méthode PERT) :
O = tout se passe bien, M = le plus probable, P = galères (bugs, doc à relire, cas oubliés).
**Estimation = (O + 4M + P) / 6.** Elle tient compte des fichiers touchés, des lignes à écrire et du risque d'erreurs (détails en §4).

| | Socle | Fonctionnalités | Vérification & livraison | **Total** | Fourchette probable |
|---|---|---|---|---|---|
| **Ayman** | 14,2 h | 42,6 h | 11,0 h | **≈ 68 h** | 63 – 73 h |
| **Tahina** | 13,4 h | 42,8 h | 13,7 h | **≈ 70 h** | 64 – 76 h |
| *Claude (design)* | *UI-01* | | *UI-02* | *hors total* | |

Hypothèse : heures de travail concentré, en connaissant PHP, SQL et le modèle Flight du cours.
**Étalonnage** : notez le temps réel dans la colonne « Réel ». Après 3 tâches chacun, calculez *réel ÷ estimé* et
appliquez ce coefficient au reste. Si l'écart entre vous deux dépasse 8 h, on rééquilibre en déplaçant une tâche marquée ⇄.

**2. On ne s'attend pas.** Le projet est découpé en **deux files indépendantes** :
- **File Ayman — Comptes & emprunts** : authentification, droits, emprunts, catégories, profil, paramètres, notifications.
- **File Tahina — Catalogue & pilotage** : navigation, catalogue, fiche, formulaire livre, suppression, utilisateurs (admin), tableau de bord.

Les seules dépendances entre vous deux sont dans le **socle** (phase 0). Tout ce que l'autre utilise est
défini dans [contrats.md](contrats.md), et livré au besoin sous forme de **bouchon** (une version simplifiée qui respecte la signature).
Après le socle, **aucune tâche de ta file ne dépend d'une tâche de la file de l'autre** : tu enchaînes.

**3. On commite directement sur `dev`** (pas de Pull Requests) : *pull* avant de commencer, *push* avant de partir, et
on ne touche qu'à **ses** fichiers ([contrats.md §3](contrats.md#3-qui-possède-quel-fichier)). Détails dans [git-workflow.md](../git-workflow.md).

**4. Quand tu termines une tâche, prends dans cet ordre :**
1. L'autre a poussé une tâche 🟦 ? Regarde ses commits dans *History* (≤ 30 min) et signale ce qui cloche.
2. La tâche suivante de **ta** file dont les dépendances sont ✅.
3. Sinon une vérification `V-Bx` disponible pour toi.
4. Sinon une **tâche tampon** de ta file (§3).

**Légende** : ⬜ À faire · 🟨 En cours · 🟦 À vérifier (poussée, l'autre peut regarder) · ✅ Fait · ⛔ Bloqué · 🔑 débloque l'autre : à faire en priorité · ⇄ peut changer de file pour rééquilibrer

---

## 1. Tableau de suivi

> Le statut et le temps réel se changent **uniquement ici**. Les dépendances **en gras** sont chez l'autre personne.

### Phase 0 — Socle (les seules dépendances croisées du projet)

| ID | Tâche | Qui | Dépend de | Estim. (O–P) | Risque | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| I-01 | Conventions Git + validation de [contrats.md](contrats.md) | Les deux | — | 1,1 h (0,5–2) | faible | ✅ | | Ayman ✅|
| I-02 🔑 | Squelette (modèle `v5-flight`) : relire, commiter, pousser | Ayman | I-01 | 1,1 h (0,5–2) | faible | 🟦 | | poussé (5c05f35, 0c87af8) ; ✅ quand Tahina a lancé l'appli |
| I-10 🔑 | Contrats : Auth (bouchon), middlewares, Policy, Notifier (bouchon) | Ayman | I-02 | 2,1 h (1–3,5) | moyen | 🟦 | | poussé (5ffb5c9) |
| I-07 🔑 | Session, Flash, CSRF, ancienne saisie | Ayman | I-02 | 3,3 h (2–6) | moyen | 🟦 | | poussé (289024e) ; session via le plugin `flightphp/session` (44323fc) |
| I-09 🔑 | Validateur | Ayman | I-02 | 2,8 h (1,5–5) | moyen | 🟦 | | poussé (46ec1c0) ; tests : `php app/cli/test_validator.php` |
| I-06 🔑 | Pages 403 / 404 / 500, `abort()` | Ayman | I-02 | 1,7 h (1–3) | faible | 🟦 | | poussé (a9aaa37) ; vues dans `app/views/erreurs/` |
| I-12 🔑 | Requêtes d'emprunts partagées (`EmpruntModel`) | Ayman | **I-03** | 2,1 h (1–3,5) | moyen | 🟦 | | poussé (c3e15eb) ; seed : 2 en retard ✔ |
| I-03 🔑 | Schéma (`init.sql`) + données de test (`seed.php`) | Tahina | **I-02** | 5,3 h (3–9) | élevé | 🟦 | | poussé (62f139f) ; `php database/reset.php` (comptes : mot de passe `Biblio123!`) |
| I-04 | Réinitialisation de la base (`reset.php`) | Tahina | I-03 | 1,1 h (0,5–2) | faible | 🟦 | | poussé (cf52b2b) ; `--livres=N` et `--vide` acceptés |
| I-05 🔑 | Layout, `e()`, `t()`, `render_page()` | Tahina | **I-02** | 2,2 h (1,5–4) | faible | 🟦 | | poussé (04b4d73) ; Ayman : ajouter `'langue' => 'fr'` dans `config_sample.php` |
| I-08 🔑 | Service Journal | Tahina | I-03 | 1,6 h (1–2,5) | faible | 🟦 | | poussé (272a3c6) |
| I-11 🔑 | Pagination | Tahina | I-05 | 2,1 h (1–3,5) | moyen | 🟦 | | poussé (6fe02e9) ; `url_avec()` dans `helpers/vue.php` pour garder les paramètres |
| UI-01 | Design : CSS de base + guide des classes | Claude | **I-05**, **I-07** | — | — | 🟨 | | v1 commitée (c7adea7) ; 3ᵉ passe en cours : header ordonné, élégance, bascule clair / sombre (`theme.js`) |

### File Ayman — Comptes & emprunts

| ID | Tâche | Dépend de | Estim. (O–P) | Risque | Besoins | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| A-01 | Inscription | **I-03**, I-07, I-09 | 2,6 h (1,5–4) | faible | 1 · 6 | 🟦 | | poussé (a1ee956) |
| A-02 | Connexion, déconnexion, session (vraie `Auth`) | A-01, I-10 | 3,3 h (2–6) | moyen | 1 | 🟦 | | poussé (ff1fb53) ; `dev_user` retiré, comptes du seed `Biblio123!` |
| A-03 | Limite de tentatives | A-02 | 1,7 h (1–3) | faible | 1 | 🟦 | | 5 échecs / 15 min par e-mail ou IP |
| A-04 | Mailer (dev) + vérification de l'e-mail | A-01 | 4,2 h (2,5–7) | élevé | 1 | 🟦 | | commité dans c7adea7 (avec UI-01) ; PHPMailer + SMTP Gmail testé ; `JetonModel` réutilisable (A-05, P-03) ; bandeau ajouté dans `layout.php` |
| A-05 | Mot de passe oublié | A-03, A-04 | 3,2 h (2–5) | moyen | 1 | 🟦 | | testé avec le vrai Gmail ; `estValide` / `consommer`, `session_version + 1` (déconnexion partout) |
| Z-01 | Middlewares finalisés + protection de toutes les routes | A-02 | 2,2 h (1–4) | moyen | 2 | 🟦 | | audit automatique `php app/cli/audit_routes.php` : 27 routes × 4 profils conformes |
| E-01 | Emprunter un livre | I-10, I-12, **I-08** | 3,3 h (2–6) | moyen | 2 · 6 | 🟦 | | transaction, limite de 3, double clic bloqué côté serveur, 404 ; notification à l'auteur |
| E-02 | Mes emprunts | E-01, **I-11** | 2,2 h (1,5–3,5) | faible | 2 · 4 | 🟦 | | en cours + historique paginé, uniquement les siens |
| E-03 | Emprunts (admin) : liste, retours, retards | I-12, **I-11**, **I-08** | 3,8 h (2,5–6) | moyen | 4 · 8 | 🟦 | | même total que le tableau de bord (2 retards) ; `?statut=`, `?q=` des liens de Tahina |
| C-01 | Catégories (admin) | I-09, **I-08** | 2,6 h (1,5–4) | faible | 6 · 7 | 🟦 | | suppression refusée si des livres y sont (corbeille comprise) ; doublons refusés sans tenir compte de la casse |
| P-01 | Informations personnelles | A-02, I-09 | 1,6 h (1–2,5) | faible | 9 | 🟦 | | `role=admin` / `email=` ajoutés à la main ignorés |
| P-02 | Changement de mot de passe | P-01 | 1,7 h (1–3) | faible | 9 | 🟦 | | ancien obligatoire ; autres appareils déconnectés, on reste connecté ici |
| P-03 | Changement d'e-mail | P-02, A-04 | 2,2 h (1,5–4) | moyen | 9 | 🟦 | | lien à la nouvelle adresse, info à l'ancienne ; adresse inchangée avant le clic |
| P-04 | Paramètres : langue, éléments par page, notifications | P-01 | 3,2 h (2–5) | moyen | 9 | 🟦 | | en base, effet immédiat (catalogue, Mes emprunts, langue) |
| R-01 | Notifications in-app (vrai `Notifier`) | P-04, A-04, I-12 | 4,8 h (3–8) | élevé | 10 | 🟦 | | compteur dans le menu, e-mail si activé, rappels J-2 et retards par `php app/cli/rappels.php` (sans doublon) |
| M-01 | Migrations : `database/migrations/*.sql`, table `migration`, `php database/migrate.php`, pris en compte par `reset.php` et la base créée au premier lancement | — | 1,5 h | moyen | — | 🟦 | | une migration n'est appliquée qu'une fois, chacune dans sa transaction |
| J-01 | Journal : connexions échouées / bloquées, filtre par date sur `/admin/journal`, actions des demandes | M-01 | 1,5 h | moyen | 3 · 10 | 🟦 | | jamais le mot de passe ni l'e-mail tapé s'il ne correspond à aucun compte |
| CMD-01 | Demandes d'emprunt (panier) : sélection, envoi, préparation, remise (un emprunt par livre), annulation ; fiche-bordereau avec historique des statuts ; listes lecteur et admin (filtres, tri, pagination) | M-01, E-03 | 6 h | élevé | 4 · 5 · 6 | 🟦 | | limite portée à 5 livres engagés ; exemplaires mis de côté dès l'envoi |
| UI-03 | Design des pages de demandes (sélection, fiche, listes) et du filtre par date du journal | CMD-01 | — | — | — | 🟨 | | agent design |
| FIX-09 | Demandes : boutons dans la liste admin, compteur du menu, chiffre du tableau de bord | CMD-01 | — | — | — | 🟦 | | l'admin ne savait pas où aller pour valider |
| FIX-10 | Heure de Madagascar à l'affichage ; files de travail en onglets (Nouvelles, À préparer, Au comptoir, Terminées) ; demandes « nouvelles » non consultées mises en avant (migration 003) ; noms d'états et de boutons du point de vue de chacun ; onglets sur les emprunts | FIX-09 | — | — | — | 🟦 | | retour d'Ayman en test |

### File Tahina — Catalogue & pilotage

| ID | Tâche | Dépend de | Estim. (O–P) | Risque | Besoins | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|---|
| N-01 | Accueil, menu selon le rôle, fil d'Ariane | I-05, **I-10** | 3,2 h (2–5) | moyen | 2 · 3 | 🟦 | | commité (1b25181) |
| L-01 | Catalogue : pagination, tri, recherche, filtres | I-04, I-11, N-01 | 6,5 h (4–11) | élevé | 4 | 🟦 | | commité (d79ec90) ; une seule fonction `LivreModel::conditions()` pour le COUNT et la liste |
| D-01 | Fiche livre | L-01, I-08, **I-06**, **I-10** | 3,2 h (2–5) | moyen | 5 | 🟦 | | commité (d79ec90, 04f3a87) ; emprunts en cours du lecteur via `EmpruntModel::compter` (limite de 3) |
| L-02 | Recherche instantanée avec délai | L-01 | 3,8 h (2–7) | élevé | 4 · 10 | 🟦 | | commité (d79ec90) ; `public/assets/js/recherche.js` |
| F-01 | Formulaire livre (créer / modifier) | D-01, **I-07**, **I-09** | 5,3 h (3–9) | élevé | 6 | 🟦 | | commité (d79ec90) |
| S-01 | Suppression d'un livre | D-01, **I-07** | 2,2 h (1,5–4) | faible | 7 | 🟦 | | commité (d79ec90) ; « Annuler » proposé une fois sur le catalogue après la suppression |
| S-02 | Corbeille : restaurer, supprimer définitivement | S-01 | 3,2 h (2–5) | moyen | 7 | 🟦 | | commité (72a6a01) |
| U-01 | Utilisateurs (admin) : liste, fiche, rôle, désactivation | I-11, **I-09**, **I-10** | 4,8 h (3–8) | moyen | 2 · 4 | 🟦 | | ⇄ ; commité (82d4bce, 04f3a87) ; emprunts sur la fiche via `EmpruntModel` |
| T-01 | Service de statistiques + cache daté | **I-12** | 3,7 h (2–6) | moyen | 8 | 🟦 | | commité (2e1c9b5) ; `app/services/Stats.php`, cache dans `app/log/cache/` |
| T-02 | Tableau de bord admin | T-01 | 4,3 h (3–7) | moyen | 8 | 🟦 | | commité (c5240d2) ; les liens vers `/admin/emprunts` attendent E-03 |
| T-03 | Tableaux de bord lecteur & auteur | T-01 | 2,6 h (1,5–4) | faible | 8 | 🟦 | | ⇄ ; commité (c5240d2) ; le lien « Mes emprunts » attend E-02 |

### Phase finale — Vérification croisée & livraison

Chaque vérification devient disponible **dès que les tâches du besoin sont ✅**, sans attendre la fin du projet.

| ID | Tâche | Qui | Dépend de | Estim. | Statut | Réel | Notes |
|---|---|---|---|---|---|---|---|
| V-B1 | Vérifier besoin 1 · Authentification | Tahina | A-01…A-05 | 0,8 h | ✅ | | 07/12 ; FIX-01, FIX-05 |
| V-B2 | Vérifier besoin 2 · Autorisation | Tahina | Z-01, E-02 | 0,8 h | ✅ | | 07/12 |
| V-B9 | Vérifier besoin 9 · Profil et paramètres | Tahina | P-01…P-04 | 0,8 h | ✅ | | 07/12 ; FIX-03 |
| V-B10 | Vérifier besoin 10 · Retour utilisateur | Tahina | R-01, L-02 | 0,8 h | ✅ | | 07/12 ; 1 case à voir au navigateur (V-03) |
| V-SEC | Vérifier la sécurité transverse | Tahina | file Ayman terminée | 0,9 h | ✅ | | 07/12 ; 8/8 |
| V-B3 | Vérifier besoin 3 · Navigation | Ayman | N-01 | 0,8 h | ✅ | | 07/12 |
| V-B4 | Vérifier besoin 4 · Liste | Ayman | L-01, L-02, U-01 | 0,8 h | ✅ | | 07/12 ; 2 cases à voir au navigateur (V-03) |
| V-B5 | Vérifier besoin 5 · Détail | Ayman | D-01 | 0,8 h | ✅ | | 07/12 |
| V-B6 | Vérifier besoin 6 · Formulaire | Ayman | F-01 | 0,8 h | ✅ | | 07/12 ; FIX-04 |
| V-B7 | Vérifier besoin 7 · Suppression | Ayman | S-01, S-02 | 0,8 h | ✅ | | 07/12 |
| V-B8 | Vérifier besoin 8 · Tableau de bord | Ayman | T-02, T-03 | 0,7 h | ✅ | | 07/12 ; rendu des graphiques à voir au navigateur (V-03) |
| V-01a | Audit des routes de la file Tahina | Ayman | file Tahina terminée | 3,2 h (2–5) | ✅ | | 07/12 ; script + parcours de tous les liens : aucune 404 ; FIX-02 |
| V-01t | Audit des routes de la file Ayman | Tahina | file Ayman terminée | 3,2 h (2–5) | ✅ | | 07/12 ; script conforme sur toutes les routes |
| V-02 | Test avec 100 000 livres | Tahina | L-02, D-01, T-02 | 2,4 h (1,5–5) | ✅ | | 07/12 ; tout < 0,4 s (catalogue 0,06 s, page 2 500 0,39 s, recherche 0,2 s, tableau de bord 0,05 s) ; aucun index à ajouter |
| UI-02 | Design : passe finale sur toutes les pages | Claude | les deux files terminées | — | 🟦 | | |
| V-03 | Test accessibilité & responsive | Tahina | UI-02 | 2,0 h (1–3) | ✅ | | 07/12 ; Playwright 320 / 375 / 1280 px, clair / sombre, axe-core : 0 violation WCAG AA ; FIX-06, FIX-07 |
| V-05 | README d'installation + comptes de test | Ayman | file Ayman terminée | 1,1 h (0,5–2) | 🟦 | | fait par Tahina (ad62d11) |
| V-06 | Répétition de la démo | Les deux | tout le reste | 2,0 h (1–3) | ⬜ | | |

### Corrections

Toute anomalie trouvée en vérification → une ligne ici. On l'estime aussi, et elle va à la personne qui possède le fichier ([contrats.md §3](contrats.md#3-qui-possède-quel-fichier)).

| ID | Problème | Trouvé dans | Qui | Estim. | Statut | Réel |
|---|---|---|---|---|---|---|
| FIX-01 | `app/config/config.php` local obsolète : pas de `mail`, `url`, `langue`, et `dev_user` encore présent → tout envoi d'e-mail plante. Chacun recopie les sections manquantes depuis `config_sample.php` (fichier hors Git). Tahina : fait | V-B1 | Les deux | 0,2 h | 🟨 | |
| FIX-02 | `app/cli/audit_routes.php` utilise `mb_str_pad()` (PHP 8.3+) alors que le projet vise PHP 8.2 : erreur fatale. Remplacé par une petite fonction `colonne()` — poussé (773988e) | V-01a / V-01t | Ayman | 0,2 h | 🟦 | |
| FIX-03 | Pages 403 / 404 / 500 écrites en dur en français : restaient en français avec la langue `en`. Textes FR / EN dans chaque page, langue lue sans risque (français si la base est en panne) — poussé (d9b4e81) | V-B9 | Ayman | 0,5 h | 🟦 | |
| FIX-04 | Double envoi du formulaire livre bloqué seulement par le JavaScript : deux POST identiques créaient deux livres. Côté serveur, un envoi identique dans les 30 s renvoie vers le livre déjà créé — poussé (0196732) | V-B6 | Tahina | 0,5 h | 🟦 | |
| FIX-05 | L'inscription répondait « adresse déjà utilisée » : révèle qu'un compte existe. Même réponse qu'une inscription réussie, et le titulaire reçoit un e-mail (`emails/compte_existant.php`) — poussé (5a88ae6) | V-B1 | Ayman | 0,8 h | 🟦 | |
| FIX-06 | Tableau de bord à 375 px : la page défilait en largeur (`.tableau { width: 100% }` l'emportait sur `.visuellement-cache`, le tableau caché sous chaque graphique faisait toute la largeur). Graphiques en bleu Chart.js par défaut, sans les couleurs `--c-graphique-*` du thème ni le mode sombre. `.visuellement-cache` en `!important` ; `tableau-de-bord.js` lit les variables CSS et recolore au changement de thème — poussé (190f7c9) | V-03 | Claude | 0,3 h | 🟦 | |
| FIX-07 | Formulaire livre renvoyé avec des erreurs : le récapitulatif (`role="alert"`, `tabindex="-1"`) n'a pas le focus, qui reste sur la page. Au clavier, il faut retraverser tout le menu pour atteindre les erreurs. Donner le focus à `.recapitulatif-erreurs` au chargement (même chose pour l'inscription). `formulaire.js` donne le focus au récapitulatif sur toute page qui en a un ; `tabindex="-1"` ajouté à l'inscription — corrigé | V-03 | Tahina | 20 min | 🟦 | |
| FIX-08 | Tableau de bord hors ligne : Chart.js chargé depuis un CDN, donc sans Internet aucun graphique et un cadre vide au-dessus du tableau. Chart.js 4.4.1 copié dans `public/assets/js/vendor/` ; si le script manque, le cadre est masqué et le tableau de données s'affiche | démo | Tahina | 0,2 h | 🟦 | |

---

## 2. Déroulé type

```mermaid
flowchart LR
  subgraph S[Phase 0 · Socle]
    direction LR
    I01[I-01] --> I02[I-02 Ayman · squelette] --> I10[I-10] & I07[I-07] & I09[I-09] & I06[I-06]
    I02 --> I03[I-03 Tahina · schéma] --> I04[I-04] & I08[I-08] & I12[I-12 Ayman]
    I02 --> I05[I-05] --> I11[I-11]
  end
  S --> FA[File Ayman<br/>A-01 → … → R-01]
  S --> FT[File Tahina<br/>N-01 → … → T-03]
  FA & FT --> V[Vérifications croisées<br/>V-Bx au fil de l'eau]
  V --> FIN[Audit · UI-02 · Démo]
```

Ordre conseillé pour se débloquer mutuellement au plus vite :

| | Ayman | Tahina |
|---|---|---|
| 1 | I-01 | I-01 |
| 2 | **I-02** (≈ 1 h) — commiter et pousser le squelette **en premier** : Tahina en a besoin | en attendant : brouillon du schéma SQL (tâche tampon) |
| 3 | **I-06**, **I-10**, **I-07**, **I-09** (I-06 d'abord : les autres utilisent `abort()`) | **I-03** (long) — attendu par Ayman pour I-12 et A-01 |
| 4 | I-12 | I-05, I-08, I-04, I-11 |
| 5 | A-01 → A-02 → A-03 → A-04 → A-05 → Z-01 | N-01 → L-01 → D-01 → L-02 |
| 6 | E-01 → E-02 → E-03 → C-01 | F-01 → S-01 → S-02 → U-01 |
| 7 | P-01 → P-02 → P-03 → P-04 → R-01 | T-01 → T-02 → T-03 |
| 8 | V-B3…V-B8, V-01a, V-05 | V-B1, V-B2, V-B9, V-B10, V-SEC, V-01t, V-02, V-03 |

## 3. Tâches tampon (quand tu attends vraiment quelque chose)

Ce sont des choses utiles qui ne dépendent de personne. Elles ne sont pas dans les totaux, car elles avancent du travail déjà compté.

| Ayman | Tahina |
|---|---|
| Écrire les clés `fr`/`en` de ses modules (`app/lang`) | Écrire et tester le schéma et les requêtes du catalogue / des stats directement dans `sqlite3` (avance I-03, L-01, T-01) |
| Préparer les commandes `curl` des tests de droits (avance V-01a) | Générer et chronométrer le seed de 100 000 livres (avance V-02) |
| Rédiger le README d'installation au fur et à mesure (avance V-05) | Maquetter en HTML brut les vues catalogue/fiche avec les classes de `design.md` |
| Relire une section de [verification.md](verification.md) et préparer les tests de ses besoins | Idem |

---

## 4. Détail des tâches

Format : **Fichiers** · **Lignes** à écrire (environ) · **Risque** (où ça peut casser). Puis les sous-étapes, le critère « Fini quand » et les pièges du cours couverts.

### Phase 0 — Socle

#### I-01 · Conventions Git + contrats — *Les deux* · 1,1 h
Fichiers 0 · Lignes 0 · Risque faible
- [ ] Lire le [README](../../README.md), ce fichier, [contrats.md](contrats.md) et [git-workflow.md](../git-workflow.md) ; proposer les changements à l'autre par message
- [ ] Mise en place Git : `dev` branche par défaut sur GitHub, on commite sur `dev`, commits `[flight] ID: message`

**Fini quand** : les deux ont écrit `✔` dans la colonne Notes de I-01 (accord sur `contrats.md`), pas besoin d'être connectés en même temps.

#### I-02 🔑 · Squelette (modèle `v5-flight`) — *Ayman* · 1,1 h
Fichiers ~16 (déjà préparés) · Lignes 0 à écrire · Risque faible : oublier un fichier ou commiter `vendor/` / `config.php`
Le squelette a été copié du modèle `v5-flight` et vidé de la partie « formations » (structure : [contrats.md §0](contrats.md#0-la-base--le-modèle-v5-flight)).
- [x] Relire chaque fichier (`bootstrap.php`, `config_sample.php`, `services.php`, `routes.php`, `composer.json`, `.gitignore`) et comprendre son rôle
- [x] `composer install` + `cp app/config/config_sample.php app/config/config.php` + `php -S localhost:8000 -t public` → la page « Bibliothèque » s'affiche avec la barre Tracy
- [x] Vérifier que GitHub Desktop ne propose **ni** `vendor/` **ni** `config.php` **ni** `database/data.sqlite`
- [ ] Commit `[flight] I-02: squelette Flight (modèle v5-flight)` + push + message à Tahina avec les 3 commandes d'installation

**Fini quand** : Tahina lance l'appli sur sa machine avec ces 3 commandes.
**Pièges** : secret écrit dans le code (la config locale reste hors de Git).

#### I-10 🔑 · Contrats Auth / middlewares / Policy / Notifier — *Ayman* · 2,1 h
Fichiers ~5 · Lignes ~150 · Risque moyen : API des middlewares de Flight
- [x] `config_sample.php` : ajouter `'dev_user' => [...]` et `'session' => ['inactivite' => 1800, 'duree_max' => 28800]` dans le tableau renvoyé
- [x] `app/services/Auth.php` **bouchon** : renvoie `config['dev_user']` ; toutes les méthodes de [contrats.md](contrats.md)
- [x] `app/middlewares/ConnecteMiddleware.php` (sinon redirection `/connexion`) et `RoleMiddleware.php` (sinon 403), méthode `before()`, basés sur `Auth`
- [x] `app/services/Policy.php` **réelle** : admin = tout ; auteur = ses livres (`auteur_id`) ; brouillon visible seulement par son auteur et l'admin ; `peutEmprunter` renvoie la raison du refus
- [x] `app/services/Notifier.php` **bouchon** : écrit dans le log

**Fini quand** : en changeant `dev_user.role` dans `config.php`, une route de test protégée par `RoleMiddleware` laisse passer ou renvoie 403.

#### I-07 🔑 · Session, Flash, CSRF, ancienne saisie — *Ayman* · 3,3 h
Fichiers ~5 · Lignes ~170 · Risque moyen : ordre démarrage de session / filtres / redirections
- [x] Dans `services.php` : session via le plugin `flightphp/session` (`$app->session()`, fichiers dans `app/log/sessions/`), cookie `HttpOnly` + mode strict (plugin) + `SameSite=Lax`
- [x] `app/services/Flash.php` + `views/partials/flash.php` : une seule fois, **icône + texte**, `role="alert"`, bouton fermer
- [x] CSRF : jeton `random_bytes(32)` en session, `csrf_field()` (dans `helpers/formulaire.php`), vérification `hash_equals` sur **tout** POST (`$app->before('start', …)`) → 403 sinon
- [x] `old()`, `erreur()`, `avec_erreurs()` dans `helpers/formulaire.php`
- [x] Exemple PRG commenté (POST → redirection → GET) à copier pour toutes les actions

**Fini quand** : un POST sans jeton est refusé ; un flash s'affiche après une redirection.
**Pièges** : aucun retour après une action, couleur seule, message qui disparaît trop vite, saisie perdue, double envoi.

#### I-09 🔑 · Validateur — *Ayman* · 2,8 h
Fichiers 1–2 · Lignes ~180 · Risque moyen : beaucoup de règles et de cas limites (vide, espaces, types)
- [x] `app/services/Validator.php` : `valider($data, $regles)` avec `requis`, `email`, `min:n`, `max:n`, `entier`, `entre:a,b`, `in:a,b,c`, `confirme`, `isbn`, `unique:table,colonne[,idIgnore]`, `existe:table,colonne`
- [x] Messages d'erreur **précis** et traduits (`t('validation.min', ['champ' => …, 'n' => …])`)
- [x] `Validator::filtrer($data, $champsAutorises)` : liste blanche anti « mass assignment »
- [x] Petit script `php app/cli/test_validator.php` qui vérifie chaque règle (cas valide et invalide)

**Fini quand** : le script de test passe pour toutes les règles.
**Pièges** : message d'erreur vague, validation côté client seulement.

#### I-06 🔑 · Pages d'erreur + `abort()` — *Ayman* · 1,7 h
Fichiers ~4 · Lignes ~80 · Risque faible
- [x] `$app->map('notFound', …)` → `views/erreurs/404.php` (liens accueil et catalogue), code 404
- [x] `abort(403|404)` dans `helpers/formulaire.php` ; vue 403 « Accès refusé »
- [x] Erreur 500 : en dev, Tracy montre le détail ; en prod, `Debugger::$errorTemplate` pointe vers `views/erreurs/500.php` (message générique), le détail part dans `app/log/`
- [x] Clé `'mode' => 'dev'|'prod'` dans `config_sample.php`, utilisée par `Debugger::enable(...)` dans `services.php` pour tester le mode prod en local

**Fini quand** : `/nimporte-quoi` → 404 propre ; une exception volontaire en mode prod → page 500 propre + détail dans `app/log/`.
**Pièges** : erreur technique affichée telle quelle, visiteur perdu sur une adresse inexistante.

#### I-12 🔑 · Requêtes d'emprunts partagées — *Ayman* · 2,1 h
Fichiers 1 · Lignes ~120 · Risque moyen : dates en SQLite, combinaisons de filtres
- [x] `app/models/EmpruntModel.php` : `filtrer($filtres, $paginator)` et `compter($filtres)` avec les filtres de [contrats.md](contrats.md) ; **une seule fonction** construit le `WHERE`, utilisée par les deux
- [x] `en_retard` = `rendu_le IS NULL AND retour_prevu_le < now`
- [x] Testées sur les données du seed (qui contient des retards)

**Fini quand** : `compter(['statut' => 'en_retard'])` = le nombre de retards du seed.
**Pièges** : totaux différents de ceux des listes (c'est **la** source unique).

#### I-03 🔑 · Schéma + données de test — *Tahina* · 5,3 h
Fichiers 2 · Lignes ~350 (SQL ~120, seed ~230) · Risque élevé : contraintes SQLite, clés étrangères, génération de volume
- [x] `database/init.sql` : les 8 tables du [README §3](../../README.md#3-le-modèle-de-données), FK (`ON DELETE RESTRICT` sur `emprunt.livre_id`), `UNIQUE`, `CHECK` sur `role`/`statut`, `supprime_le`. Il est exécuté **automatiquement** par `services.php` quand `data.sqlite` n'existe pas
- [x] Index : `livre(titre)`, `livre(categorie_id)`, `livre(auteur_id)`, `emprunt(utilisateur_id)`, `emprunt(livre_id, rendu_le)`, `tentative_connexion(email, cree_le)`
- [x] `database/seed.php` (lancé en ligne de commande) : 1 admin, 2 auteurs, 3 lecteurs (mots de passe **hashés**), 8 catégories, ~50 livres (dont des brouillons), des emprunts dont 2 en retard
- [x] Option `--livres=100000` (insertion dans une transaction, sinon c'est très lent)

**Fini quand** : supprimer `data.sqlite`, recharger la page puis lancer le seed fonctionne sans erreur ; `PRAGMA foreign_key_check` vide ; mots de passe en `$2y$…`.
**Pièges** : mot de passe en clair, données orphelines.

#### I-04 · Réinitialisation de la base — *Tahina* · 1,1 h
Fichiers 1 · Lignes ~40 · Risque faible
- [x] `php database/reset.php` : supprime `data.sqlite`, la recrée depuis `init.sql` puis `migrations/*.sql`, lance le seed

**Fini quand** : une base propre se refait en une commande sur la machine d'Ayman.

#### I-05 🔑 · Layout + helpers de vue — *Tahina* · 2,2 h
Fichiers ~6 · Lignes ~150 · Risque faible
- [x] `views/layout.php` : HTML sémantique, `<meta viewport>`, lien `assets/css/app.css` (rempli par Claude), zones menu / fil d'Ariane / `partials/flash.php` / contenu / pied
- [x] Dans `app/helpers/vue.php` : `e()`, `t()` (fichiers `app/lang/{fr,en}/{module}.php`), `render_page()` (`$app->render($vue, $data, 'contenu')` puis `$app->render('layout', …)`)
- [x] Partiels vides : `menu.php`, `fil_ariane.php`, `pagination.php`, `etat_vide.php` ; `app/config/menu.php` (entrées par rôle)
- [x] La page d'accueil provisoire passe par `render_page()`

**Fini quand** : l'accueil utilise le layout ; changer la langue dans la config change un texte.
**Pièges** : XSS par oubli d'échappement.

#### I-08 🔑 · Journal — *Tahina* · 1,6 h
Fichiers 1 · Lignes ~60 · Risque faible
- [x] `app/services/Journal.php` : `log()` (utilisateur via `Auth::id()`, date, détails en JSON) et `pour()`

**Fini quand** : un appel crée une ligne lisible dans `journal`.

#### I-11 🔑 · Pagination — *Tahina* · 2,1 h
Fichiers 2 · Lignes ~90 · Risque moyen : conserver tous les paramètres de l'URL, cas limites (page 0, page > max)
- [x] `app/services/Paginator.php` : `depuisRequete($total, $parPage)` lit `?page=`, borne entre 1 et `pages`, calcule `offset`
- [x] `partials/pagination.php` : précédent / numéros / suivant, **garde `q`, filtres, tri** dans les liens, affiche « X résultats »

**Fini quand** : `?page=9999` affiche la dernière page, `?page=-1` la première.
**Pièges** : filtres perdus, tout charger d'un coup.

### File Ayman — Comptes & emprunts

Routes de cette file : dans **les sections Ayman** de `app/config/routes.php`.

#### A-01 · Inscription — 2,6 h
Fichiers ~4 · Lignes ~150 · Risque faible
- [x] `GET/POST /inscription` → `AuthController` ; `UtilisateurModel` ; vue `auth/inscription.php`
- [x] Champs : nom, prénom, e-mail, mot de passe, confirmation (rien de plus)
- [x] `Validator` : requis, email, unique, `min:8`, confirme ; `Validator::filtrer` (aucun `role` lu)
- [x] `password_hash($mdp, PASSWORD_DEFAULT)` ; rôle forcé à `lecteur`
- [x] Succès → redirection + flash ; erreur → saisie conservée (sauf mots de passe)

**Fini quand** : compte créé avec hash, erreurs par champ.
**Pièges** : mot de passe en clair, rôle envoyé par le client, validation côté client seulement.

#### A-02 · Connexion, déconnexion, session — 3,3 h
Fichiers ~4 · Lignes ~170 · Risque moyen : régénération de session, redirection vers la page demandée
- [x] Vraie `Auth` : remplace le bouchon **sans changer les signatures** ; recharge l'utilisateur en base à chaque requête
- [x] `password_verify()` ; `$app->session()->regenerate(true)` ; message unique « E-mail ou mot de passe incorrect » (aussi pour un compte désactivé)
- [x] Expiration : 30 min d'inactivité **et** 8 h max ; colonne `session_version` pour pouvoir invalider toutes les sessions d'un compte
- [x] `POST /deconnexion` avec CSRF ; retour sur la page demandée (si URL interne)

**Fini quand** : connexion / déconnexion OK, session inactive expirée.
**Pièges** : jeton sans expiration, erreur trop précise.

#### A-03 · Limite de tentatives — 1,7 h
Fichiers 2 · Lignes ~70 · Risque faible
- [x] Échec → ligne `tentative_connexion` ; ≥ 5 échecs en 15 min (e-mail **ou** IP) → refus « Trop de tentatives, réessayez dans X min »
- [x] Méthode réutilisable par A-05 ; succès → purge

**Fini quand** : le 6ᵉ essai est bloqué, déblocage après 15 min.
**Pièges** : aucune limite de tentatives.

#### A-04 · Mailer (dev) + vérification de l'e-mail — 4,2 h
Fichiers ~6 · Lignes ~220 · Risque élevé : jetons (génération, hash, expiration), premier service d'envoi
- [x] `app/services/Mailer.php` : `envoyer()` avec **PHPMailer** via le **SMTP de Gmail** (choix de l'équipe) ; identifiants (adresse + mot de passe d'application) **seulement dans `config.php`** ; clé `'url'` dans `config_sample.php` pour les liens. Pour tester sans fausses adresses : alias `prenom+test@gmail.com`
- [x] `JetonModel` réutilisable (A-05, P-03) : `bin2hex(random_bytes(32))` dans le lien, **seul le hash** `sha256` en base, `expire_le`, `utilise_le`
- [x] `GET /verifier-email/@token` (24 h, usage unique) ; lien expiré → message + « Renvoyer le lien » ; bandeau tant que non vérifié

**Fini quand** : le lien du fichier e-mail valide le compte une seule fois.
**Pièges** : jeton sans expiration.

#### A-05 · Mot de passe oublié — 3,2 h
Fichiers ~4 · Lignes ~160 · Risque moyen
- [x] Demande : **toujours** « Si un compte existe, un e-mail a été envoyé » ; limitée par A-03
- [x] Jeton `reset_mdp` 1 h, usage unique, anciens jetons invalidés ; nouveau mot de passe → `session_version + 1`

**Fini quand** : parcours complet OK, lien inutilisable après usage ou après 1 h.
**Pièges** : erreur trop précise, jeton sans expiration.

#### Z-01 · Middlewares finalisés + protection des routes — 2,2 h
Fichiers ~3 + relecture de **tout** `routes.php` · Lignes ~100 · Risque moyen : oublier une route
- [x] Toutes les routes non publiques sont dans un `$router->group(...)` avec leurs middlewares ; une route publique porte le commentaire `// public`
- [x] Remplir la colonne « attendu » de l'[audit des routes](verification.md#audit-des-routes-tâche-v-01) pour **toutes** les routes existantes et prévues

**Fini quand** : un lecteur sur `/admin/…` → 403 ; un visiteur → `/connexion`.
**Pièges** : contrôle uniquement côté interface, route d'API oubliée, rôle envoyé par le client.

#### E-01 · Emprunter un livre — 3,3 h
Fichiers ~3 · Lignes ~130 · Risque moyen : transaction, double clic, règles cumulées
- [x] `POST /livres/@id/emprunter` → `EmpruntController` (le formulaire est déjà dans la fiche de Tahina, selon le contrat)
- [x] Dans **une transaction** : `Policy::peutEmprunter`, exemplaire disponible, < 3 en cours ; `retour_prevu_le = +14 j`
- [x] `Journal::log('emprunter')`, `Notifier::envoyer()` à l'auteur du livre, flash avec la date de retour

**Fini quand** : deux clics rapides = un emprunt ; les limites tiennent même en forgeant la requête.
**Pièges** : contrôle uniquement côté interface, double envoi.

#### E-02 · Mes emprunts — 2,2 h
Fichiers 2 · Lignes ~90 · Risque faible
- [x] `/mes-emprunts` via `EmpruntModel::filtrer(['utilisateur_id' => Auth::id()])` : en cours (badge « En retard » en **texte**), historique paginé
- [x] État vide + lien vers le catalogue

**Fini quand** : un lecteur ne voit jamais les emprunts d'un autre.
**Pièges** : accès aux données d'autrui, liste vide sans message.

#### E-03 · Emprunts (admin) — 3,8 h
Fichiers ~3 · Lignes ~180 · Risque moyen
- [x] `/admin/emprunts` : filtres en cours / en retard / rendus, recherche lecteur ou livre, pagination, état dans l'URL
- [x] `POST /admin/emprunts/@id/retour` : `rendu_le`, journal, flash

**Fini quand** : le nombre « en retard » de cette liste = celui du tableau de bord (même fonction I-12).
**Pièges** : totaux différents de ceux des listes.

#### C-01 · Catégories (admin) — 2,6 h
Fichiers ~4 · Lignes ~150 · Risque faible
- [x] `/admin/categories` : liste avec nombre de livres, ajout, renommage (nom unique)
- [x] Suppression avec confirmation, **refusée** si des livres y sont rattachés (dire combien)

**Fini quand** : impossible de laisser un livre sans catégorie.
**Pièges** : données liées orphelines, aucune confirmation.

#### P-01 · Informations personnelles — 1,6 h
Fichiers ~3 · Lignes ~80 · Risque faible
- [x] `/profil` : nom, prénom modifiables ; e-mail et rôle en lecture seule ; `Validator::filtrer(['nom','prenom'])`

**Fini quand** : envoyer `role=admin` à la main ne change rien.
**Pièges** : rôle modifiable depuis le profil.

#### P-02 · Changement de mot de passe — 1,7 h
Fichiers 2 · Lignes ~70 · Risque faible
- [x] Ancien mot de passe **obligatoire** ; mêmes règles qu'à l'inscription ; `session_version + 1` puis régénérer sa propre session ; `Notifier`

**Fini quand** : avec un mauvais ancien mot de passe, rien ne change.
**Pièges** : mot de passe changé sans vérifier l'ancien.

#### P-03 · Changement d'e-mail — 2,2 h
Fichiers ~3 · Lignes ~100 · Risque moyen
- [x] Nouvel e-mail + mot de passe actuel → jeton `changement_email` envoyé à la **nouvelle** adresse ; information envoyée à l'**ancienne**
- [x] L'e-mail ne change qu'au clic sur le lien

**Pièges** : e-mail modifié sans vérification.

#### P-04 · Paramètres — 3,2 h
Fichiers ~4 · Lignes ~150 · Risque moyen : appliquer la langue partout, rechargement en session
- [x] `/parametres` : langue, éléments par page (10/20/50), notifications e-mail ; **une seule page**, lien vers `/profil`
- [x] Stockés en base, chargés en session à la connexion ; `t()` utilise la langue de l'utilisateur

**Fini quand** : préférences conservées après déconnexion ou changement de navigateur.
**Pièges** : préférences perdues à la déconnexion, paramètres éparpillés.

#### R-01 · Notifications in-app — 4,8 h
Fichiers ~6 · Lignes ~250 · Risque élevé : déclencheurs multiples, commande CLI, préférence e-mail
- [ ] Vrai `Notifier` (même signature) : table `notification` + e-mail si `notif_email`
- [ ] Cloche avec compteur dans l'en-tête (partiel fourni à Tahina pour le layout) ; `/notifications` paginée ; marquer lu / tout lu
- [ ] `php app/cli/rappels.php` : rappel à J-2 et retards (via `EmpruntModel`), sans doublon

**Fini quand** : un emprunt en retard génère une seule notification au lecteur.

### File Tahina — Catalogue & pilotage

Routes de cette file : dans **les sections Tahina** de `app/config/routes.php`.

#### N-01 · Accueil, menu, fil d'Ariane — 3,2 h
Fichiers ~5 · Lignes ~160 · Risque moyen
- [x] `AccueilController` remplace la route provisoire `/` ; accueil : présentation, recherche rapide, derniers livres
- [x] Menu selon `Auth::role()` (tester avec `dev_user`) : visiteur / lecteur / auteur / admin, avec les URLs du contrat, élément actif `aria-current="page"`
- [x] Fil d'Ariane sur toutes les pages sauf l'accueil ; toute page à **3 clics max**

**Fini quand** : les 4 rôles voient chacun leur menu.
**Pièges** : même menu pour tous les rôles, trop de niveaux, aucun retour arrière.

#### L-01 · Catalogue — 6,5 h
Fichiers ~4 · Lignes ~300 · Risque élevé : construction du SQL dynamique, combinaisons de filtres, cohérence `COUNT`/résultats
- [x] `GET /livres?q=&categorie=&dispo=&tri=&ordre=&page=` → `LivreController` / `LivreModel` : **tout l'état dans l'URL**
- [x] **Une** fonction construit le `WHERE` (utilisée pour `COUNT(*)` **et** pour la page) ; `LIMIT/OFFSET` via `Paginator`
- [x] Tri côté serveur, colonnes en liste blanche, indicateur ▲▼
- [x] Recherche titre / auteur / ISBN (`LIKE` paramétré) ; filtres catégorie + disponible ; bouton Réinitialiser
- [x] Une seule requête avec `JOIN` (catégorie, auteur, disponibilité) ; brouillons et supprimés exclus du public
- [x] État vide explicite ; classes de `design.md` (tableau / cartes)

**Fini quand** : tri, recherche, filtres et pagination se combinent ; F5 et retour gardent l'état.
**Pièges** : tout charger d'un coup, tri limité à la page courante, liste vide sans message, filtres perdus au retour.

#### D-01 · Fiche livre — 3,2 h
Fichiers ~3 · Lignes ~160 · Risque moyen
- [x] `GET /livres/@id:[0-9]+` : infos, catégorie, auteur, disponibilité ; nombre de requêtes **fixe** (visible dans l'onglet base de données de Tracy)
- [x] Historique (`Journal::pour`) pour l'admin et l'auteur du livre
- [x] Boutons selon `Policy` : formulaire `POST /livres/@id/emprunter`, Modifier, Supprimer
- [x] Inconnu / supprimé / brouillon d'un autre → `abort(404)` ; « Retour à la liste » avec les filtres d'origine

**Fini quand** : l'URL d'une fiche fonctionne dans une fenêtre privée.
**Pièges** : identifiant inexistant non géré, N+1, données sensibles exposées, actions visibles sans droit, lien impossible à partager.

#### L-02 · Recherche instantanée — 3,8 h
Fichiers ~3 · Lignes ~130 · Risque élevé : JavaScript asynchrone (requêtes qui se croisent, annulation, délai max)
- [x] `public/assets/js/recherche.js` : debounce **300 ms**, 2 caractères minimum, `AbortController`, délai max **8 s** puis message d'erreur
- [x] `GET /livres/recherche?q=` renvoie le fragment HTML de la liste ; `history.replaceState` met à jour l'URL
- [x] Sans JavaScript, L-01 fonctionne toujours

**Fini quand** : taper « harry » rapidement envoie une seule requête.
**Pièges** : recherche à chaque frappe sans délai, chargement sans fin.

#### F-01 · Formulaire livre — 5,3 h
Fichiers ~4 · Lignes ~280 · Risque élevé : beaucoup de champs et de règles, différences admin / auteur, création et édition dans la même vue
- [x] `GET /livres/nouveau` (déclarée **avant** `/livres/@id`), `POST /livres`, `GET /livres/@id/modifier`, `POST /livres/@id`
- [x] Règles `Validator` : titre requis, ISBN valide et unique (`idIgnore` en édition), année ≤ année courante, exemplaires ≥ 1 (défaut 1), catégorie existante, statut (défaut brouillon)
- [x] `Validator::filtrer` ; auteur : `auteur_id` **forcé** à soi ; admin : choix de l'auteur
- [x] Sections (Informations · Classement · Exemplaires) ; erreurs par champ + récapitulatif ; saisie conservée
- [x] Bouton désactivé au clic + PRG ; Annuler → fiche ou liste ; `Journal::log` avec les champs modifiés

**Fini quand** : double clic = un seul livre ; un auteur ne peut pas modifier le livre d'un autre.
**Pièges** : validation côté client seulement, message vague, double envoi, saisie perdue, trop de champs d'un coup.

#### S-01 · Suppression d'un livre — 2,2 h
Fichiers ~3 · Lignes ~100 · Risque faible
- [x] `GET /livres/@id/supprimer` = confirmation (titre, conséquences) ; `POST` pour confirmer
- [x] `Policy::peutSupprimerLivre` ; refus si emprunts en cours ; `supprime_le = now` ; journal ; flash avec « Annuler »

**Fini quand** : le livre disparaît du catalogue mais reste en base.
**Pièges** : aucune confirmation, suppression sans contrôle de droit.

#### S-02 · Corbeille — 3,2 h
Fichiers ~3 · Lignes ~160 · Risque moyen : transaction, contraintes de clés étrangères
- [x] `/admin/corbeille` : qui, quand ; Restaurer ; Supprimer définitivement (seconde confirmation)
- [x] Définitif refusé si historique d'emprunts ; sinon `DELETE` en transaction ; journal conservé

**Fini quand** : un livre supprimé par erreur se restaure à l'identique.
**Pièges** : restauration impossible, cascade mal maîtrisée, données orphelines.

#### U-01 · Utilisateurs (admin) — 4,8 h
Fichiers ~5 · Lignes ~250 · Risque moyen
- [x] `/admin/utilisateurs` : liste paginée, recherche, filtre par rôle (requêtes dans `UtilisateurAdminModel`)
- [x] Fiche : infos, emprunts (`EmpruntModel`), livres si auteur
- [x] Changer le rôle, désactiver / réactiver (journalisés) ; un admin ne peut pas retirer son propre rôle admin

**Fini quand** : passer un lecteur en auteur change son menu dès sa requête suivante.
**Pièges** : rôle modifiable par n'importe qui, trop de rôles.

#### T-01 · Statistiques + cache — 3,7 h
Fichiers ~2 · Lignes ~170 · Risque moyen
- [x] `app/services/Stats.php` : chiffres clés via `EmpruntModel::compter` et la fonction `WHERE` du catalogue (**aucune requête dupliquée**)
- [x] Agrégats (emprunts par mois, top catégories) en cache 10 min dans `app/log/cache/` avec la **date de calcul** ; période `?du=&au=` (défaut 30 jours)

**Pièges** : calculs lourds à chaque ouverture, totaux différents de ceux des listes.

#### T-02 · Tableau de bord admin — 4,3 h
Fichiers ~3 · Lignes ~200 · Risque moyen : Chart.js, période
- [x] 3 chiffres clés (en cours · en retard · livres disponibles), chacun **cliquable** vers la liste filtrée
- [x] Barres « emprunts par mois » + barres horizontales « top 5 catégories »
- [x] « Données au … — source : … » sous chaque bloc ; alertes retards > 7 j ; raccourcis

**Fini quand** : chaque chiffre mène à une liste avec exactement le même total.
**Pièges** : trop d'indicateurs, chiffres sans date ni source, graphique inadapté.

#### T-03 · Tableaux de bord lecteur & auteur — 2,6 h
Fichiers 2 · Lignes ~120 · Risque faible
- [x] Lecteur : emprunts en cours, prochain retour, retards ; auteur : livres publiés / brouillons, emprunts de ses livres (`auteur_id`)

**Fini quand** : chaque rôle arrive sur un tableau de bord utile après la connexion.

### Phase finale

#### V-Bx · Vérifier un besoin — *l'autre personne* · ~0,8 h chacun
- [ ] Remplir la section du besoin dans [verification.md](verification.md) (tests concrets indiqués)
- [ ] Chaque ❌ → ligne `FIX-xx` attribuée au propriétaire du fichier

#### V-01a / V-01t · Audit des routes — 3,2 h chacun
- [ ] Tester chaque route de la file de l'autre avec visiteur, lecteur, auteur, admin (`curl` avec cookie ou navigateur)

#### V-02 · 100 000 livres — *Tahina* · 2,4 h
- [ ] `php database/seed.php --livres=100000` ; catalogue, recherche, tri, fiche, tableau de bord < 1 s en local ; sinon index (`EXPLAIN QUERY PLAN`)

#### V-03 · Accessibilité & responsive — *Tahina* · 2,0 h
- [ ] Clavier, labels, contrastes, pas que la couleur ; 375 px. Problème de style → FIX pour Claude, de HTML → pour le propriétaire

#### V-05 · README d'installation — *Ayman* · 1,1 h
- [ ] `app-flight-php/README.md` : prérequis (PHP 8.2+, `pdo_sqlite`, Composer), installation, seed, lancement, comptes de test, où lire les e-mails (`app/log/mails/`)

#### V-06 · Démo — *Les deux* · 2,0 h
- [ ] Scénario : visiteur → inscription → vérification → emprunt → l'auteur publie → l'admin gère le retour, la corbeille, le tableau de bord
- [ ] Réponses aux 10 questions « Pour échanger » (dans [verification.md](verification.md))

#### UI-01 / UI-02 · Design — *Claude*
- UI-01 : `public/assets/css/app.css` (variables, composants : boutons, formulaires, tableaux / cartes, pagination, badges, flash, état vide, erreurs, cloche, tuiles de chiffres) + `design.md` (classes et exemples HTML). Responsive, contrastes AA, focus visible.
- UI-02 : passe d'harmonisation sur toutes les pages, couleurs des graphiques, styles notés comme manquants.
