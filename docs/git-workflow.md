# Travailler avec Git — commits sur `dev`

Valable pour **toutes les versions** du projet (Flight PHP, Vue, …). Explications avec **GitHub Desktop** ;
les commandes équivalentes en terminal sont à la fin.

> Choix de l'équipe : **pas de Pull Requests pour l'instant**. On commite directement sur `dev`.
> Ce qui évite de se marcher dessus : chacun ne modifie que **ses fichiers** (tableau de propriété dans `docs/app-<version>/contrats.md`).

---

## 1. Les branches du dépôt

```
main   ← stable : ce qu'on montre (démo, rendu). Reçoit dev seulement aux jalons (§5).
 └─ dev   ← branche de travail commune : tout le monde y commite.
```

Une seule paire `main` / `dev` pour tout le dépôt. Chaque version vit dans son propre dossier (`app-flight-php/`, `app-vue-js/`…), donc les versions ne se gênent pas.

## 2. Les noms

| Quoi | Format | Exemple |
|---|---|---|
| Commit | `[<version>] <ID>: <ce qui a été fait>` | `[flight] A-01: validation serveur du formulaire` |
| Commit de correction | `[<version>] FIX-<n>: …` | `[flight] FIX-03: tri du catalogue sur toute la table` |
| Commit de documentation | `[docs] …` | `[docs] todo de la version Vue` |
| Tag de version terminée | `<version>-v<n>.<n>` | `flight-v1.0` |

Le préfixe `[flight]` et l'ID de la tâche permettent de retrouver dans l'historique **quelle tâche a changé quoi**.

## 3. Une séance de travail (GitHub Desktop)

| # | Étape | Dans GitHub Desktop |
|---|---|---|
| 1 | **Récupérer le travail de l'autre** (toujours en premier) | *Current Branch* : `dev` → **Fetch origin** → **Pull origin** |
| 2 | Travailler | modifier **tes** fichiers ; la tâche passe en 🟨 dans la todo |
| 3 | Commiter souvent | onglet *Changes* : coche seulement les fichiers de l'étape, *Summary* `[flight] A-01: …` → **Commit to dev** |
| 4 | Envoyer | **Push origin** au moins à la fin de chaque séance, et dès qu'une tâche 🔑 est finie |
| 5 | Prévenir | message à l'autre : « A-01 poussée » ; la tâche passe en 🟦 dans la todo |

**Règles d'or**
- **Pull avant de commencer, push avant de partir.** Plus on attend, plus le risque de conflit grandit.
- **Ne pousse jamais du code qui ne démarre pas** : `dev` doit toujours se lancer. Avant de pousser, vérifie au moins que la page d'accueil s'affiche.
- **Vérifie la liste *Changes* avant chaque commit** : jamais de `config.php`, `vendor/`, `database/data.sqlite` ni de fichiers de `app/log/`. Si tu en vois un, le `.gitignore` est mal réglé : ne commite pas.
- **`app/config/routes.php` est partagé** : écris seulement dans **ta** section.
- Un commit = un petit pas cohérent. Évite les commits fourre-tout « avancement ».

**Relire le travail de l'autre** (remplace la relecture de PR) : onglet **History** → clique sur un commit pour voir ses fichiers et ses lignes modifiées. Une remarque → message à l'autre, ou une ligne `FIX-xx` dans la todo.

## 4. Situations courantes

### Desktop affiche « Pull origin » au lieu de « Push origin » / push refusé
L'autre a poussé entre-temps. Fais **Pull origin** : Git fusionne son travail avec le tien. Puis **Push origin**.

### Conflit après un Pull
Vous avez modifié les mêmes lignes. Desktop liste les fichiers en conflit → *Open in editor* → garde la bonne version entre les marqueurs `<<<<<<<` et `>>>>>>>` → enregistre → **Continue merge** → **Push origin**.
Si le fichier appartient à l'autre (voir `contrats.md`), demande-lui avant de trancher.
Les fichiers les plus exposés sont `todo.md` et `routes.php` : ne modifie que **tes** lignes et **ta** section.

### J'ai commité un fichier qu'il ne fallait pas (pas encore poussé)
*History* → clic droit sur le commit → **Undo commit**. Les modifications reviennent dans *Changes* : décoche le fichier fautif et recommite.

### J'ai oublié des fichiers dans le dernier commit (pas encore poussé)
Coche-les, puis coche **Amend last commit** sous le résumé.

### J'ai poussé quelque chose de cassé
Ne réécris pas l'historique : corrige, puis fais un nouveau commit `[flight] <ID>: correction …` et pousse-le tout de suite.

### « Discard changes »
Les modifications non commitées sont **perdues** (Desktop les met à la corbeille du système). À utiliser seulement en connaissance de cause.

### Changer de branche avec des modifications en cours
Desktop demande s'il faut les **emporter** ou les **laisser** sur l'ancienne branche (*stash*). Comme on travaille toujours sur `dev`, ça ne devrait arriver qu'aux jalons (§5) : commite ou annule d'abord.

## 5. Jalons : `dev` → `main`

On fusionne `dev` dans `main` seulement quand une étape importante de la todo est terminée :

| Jalon | Condition |
|---|---|
| 1 | Socle terminé (toutes les `I-xx` ✅) |
| 2 | Les deux files de fonctionnalités terminées |
| 3 | Vérifications et corrections finies (avant la démo) → puis **tag** `flight-v1.0` |

Avant chaque jalon : l'application s'installe et se lance depuis zéro sur la machine des **deux**.

Dans GitHub Desktop (avec *Changes* vide) :
1. *Current Branch* : `main` → **Pull origin**.
2. **Branch → Merge into current branch…** → choisir **`dev`** → **Create a merge commit**.
3. **Push origin**.
4. Revenir sur `dev` pour continuer à travailler.

Tag (jalon 3) : *History* → clic droit sur le commit de fusion dans `main` → **Create Tag…** → `flight-v1.0` → **Push origin**.

## 6. Nouvelle version (nouveau langage)

1. Sur `dev` à jour, créer `app-vue-js/` et `docs/app-vue-js/` (todo, contrats, vérification ; voir `docs/context/todo-contra-contaxt.md`) ; ajouter la ligne dans le tableau des versions du `README.md`.
2. Commit `[docs] initialisation de la version Vue`, puis même fonctionnement, avec le préfixe `[vue]`.
3. Les anciennes versions restent intactes ; une correction tardive sur Flight → commit `[flight] FIX-…`.

## 7. Équivalent en ligne de commande

```bash
git switch dev && git pull                         # 1. récupérer le travail de l'autre
git status                                         # vérifier ce qui a changé
git add app-flight-php/app/controllers/AuthController.php   # 3. ajouter seulement les fichiers voulus
git commit -m "[flight] A-01: contrôleur d'inscription"
git push                                           # 4. envoyer
git log --oneline -10                              # voir les derniers commits

# Jalon : dev → main
git switch main && git pull && git merge --no-ff dev && git push
git tag flight-v1.0 && git push origin flight-v1.0
git switch dev
```

## Plus tard : revenir aux Pull Requests

Si l'équipe veut ajouter des PR plus tard : une branche courte par lot de tâches, créée depuis `dev` (`flight/<lot>`), puis une PR vers `dev`. Le reste du fonctionnement (commits, jalons, tags) ne change pas.
