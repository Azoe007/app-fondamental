# Reprise de session — état au 11/12/2026 (fin de matinée)

Fichier de passation pour reprendre le travail (Claude ou un humain) sans rien perdre.
À lire avec `docs/context/todo-contra-contaxt.md` (méthode) et `docs/app-flight-php/todo.md` (tâches).

## 1. Où en est le code

- Branche `dev`, tout est commité jusqu'à `4133e56` (FIX-10). **Ayman pousse lui-même** (GitHub Desktop) ; Claude committe sans co-auteur.
- Migrations : `001_demandes_emprunt`, `002_preferences_utilisateur`, `003_demande_vue_par_admin` (dossier `app-flight-php/database/migrations/`).
  Appliquées sur la base de dev d'Ayman. **Tahina doit lancer `php database/migrate.php`** après avoir récupéré les commits.
- Fuseau d'affichage : `Indian/Antananarivo` (dans `config.php` et `config_sample.php`) ; la base reste en UTC ; filtres par jour via `borne_jour_utc()`.
- Fonctionnalités récentes : demandes d'emprunt (panier → envoyée → au comptoir → remise au lecteur / annulée, fiche-bordereau, historique),
  files de travail admin en onglets (`/admin/demandes?file=a_traiter|nouvelles|a_preparer|comptoir|terminees|toutes`),
  demande « Nouvelle » tant qu'aucun admin ne l'a ouverte, onglets des emprunts (`?statut=en_cours|en_retard|rendu|tous`),
  journal (connexions échouées / bloquées, filtre par date), préférences dans `preference_utilisateur`,
  alerte de stock bas, perte de connexion (bandeau, saisie gardée, « Réessayer »), README « limites », note de recherche (`docs/note-de-recherche.md`),
  parcours de vérification (`docs/app-flight-php/parcours-verification.md`).

## 2. Travaux en cours au moment de la coupure (2 agents en arrière-plan)

### Agent de tests (Playwright)
- Dossier `tests-e2e/` à la racine du dépôt (**ignoré par Git**). Point d'étape : `tests-e2e/ETAT.md` (bugs trouvés, reste à faire, commandes).
- Règle : il **ne modifie pas l'application**, il rapporte les bugs ; la session principale les corrige avec Ayman.
- Pour reprendre : relancer un agent avec la consigne « lis `tests-e2e/ETAT.md`, recopie l'appli (rsync sans `database/data.sqlite` ni `app/config/config.php`,
  transport mail `fichier`, `php database/reset.php`), sers-la sur un port libre, termine les tests restants et rends le rapport des bugs ».

### Agent design (UI-05 : disposition des écrans et espacement)
- Ayman n'aime pas la disposition des écrans ni l'utilisation de l'espace : passe sur **tous** les écrans (en-tête de page compact, fiches en deux colonnes,
  formulaires mieux placés, tableaux de bord en grille, listes avec barre d'outils compacte, rythme vertical cohérent).
- Inclut aussi les nouveaux onglets et badges (`.onglets`, `.onglet`, `.onglet-compteur`, `.onglet-compteur-nouveau`, `.onglet-compteur-alerte`,
  `tr.demande-nouvelle`, `.badge-nouvelle`, `tr.demande-a-retirer`) : une demande nouvelle doit se voir au premier coup d'œil.
- Modifications **non commitées** dans `app-flight-php/public/assets/css/app.css` (et éventuellement quelques classes dans des vues, listées dans son rapport).
- Point d'étape : `../app-fondamental-captures-design/ETAT-UI05.md` ; captures `layout-avant-*` / `layout-apres-*` dans `../app-fondamental-captures-design/`.
- Pour reprendre : relancer un agent design avec « lis `ETAT-UI05.md` et `docs/app-flight-php/design.md`, termine UI-05, ne commite pas ».
  Ensuite : relire `git diff`, vérifier l'audit des routes, puis committer `[flight] UI-05: …`.

## 3. Discussion en cours avec Ayman : fiche d'avancement niveau 3 partie 1 (`docs/avancement/`, ignoré par Git)

Questions posées, **pas encore de réponse** :
1. Cocher le prérequis « commandes et lignes avec total recalculé » (une demande = une commande, ses lignes = les livres, total = nombre de livres calculé par la base) ?
2. Générer de vrais `database/schema.sql` et `database/seed.sql` (script d'export après `reset.php`) pour cocher « schema.sql et seed.sql » dans les 3 fiches ?
3. Cocher « les trois fonctions présentables en démonstration » maintenant, ou après les parcours 1, 2 et 8 de `parcours-verification.md` ?
4. Étape 6 « Jalon » : dépend de 2 et 3.
5. Durée de la séance du 11/12 dans le journal de séance (actuellement « … »).

Fiche partie 2 remplie (`docs/avancement/Avancement_binome_niveau3_partie2.md`) ; à mettre à jour après UI-05 et les corrections de tests
(lien du dernier commit, éventuellement « parcours relus sur téléphone » si fait).

## 4. Règles de travail (rappel)

- Ayman et Tahina : Ayman garde sa file ; le design est fait par l'agent design ; les tests navigateur par un agent de tests.
- Toujours demander « à la main ou plugin ? » avant une brique générique. Commits `[flight] ID: …` sur `dev`, sans co-auteur, Ayman pousse.
- Tester sur une **copie** de l'appli dans le scratchpad, jamais sur la base de dev (vérifier que la copie existe avant de lancer quoi que ce soit dedans).
- Fuseau : Madagascar. Comptes de démo `…@biblio.test` / `Biblio123!`.
