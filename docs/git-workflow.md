# Travailler avec Git — branches, PR, versions

Valable pour **toutes les versions** du projet (Flight PHP, Vue, …). Les explications utilisent **GitHub Desktop** ;
les commandes équivalentes en terminal sont à la fin.

---

## 1. Les branches du dépôt

```
main                              ← stable : ce qu'on montre (démo, rendu)
 └─ dev                           ← branche commune : tout le travail s'y rejoint
     ├─ flight/a-01-inscription   ← une branche courte par tâche
     ├─ flight/l-01-catalogue
     └─ vue/a-01-inscription      ← plus tard, pour la version Vue
```

| Branche | Durée de vie | Qui écrit dedans | Comment |
|---|---|---|---|
| `main` | permanente | personne directement | uniquement par une PR `dev` → `main` à un **jalon** |
| `dev` | permanente | personne directement | uniquement par les PR des tâches |
| `<version>/<id>-<slug>` | le temps d'une tâche | son responsable | créée depuis `dev`, PR vers `dev`, **supprimée après la fusion** |

**Une seule paire `main` / `dev` pour tout le dépôt.** Chaque version vit dans son propre dossier (`app-flight-php/`, `app-vue-js/`…), donc les versions ne se gênent pas. On distingue les versions grâce au **préfixe** des branches.

## 2. Les noms

| Quoi | Format | Exemple |
|---|---|---|
| Branche de tâche | `<version>/<id>-<slug>` (minuscules, tirets) | `flight/a-01-inscription` |
| Branche de correction | `<version>/fix-<n>-<slug>` | `flight/fix-03-tri-catalogue` |
| Branche de documentation | `docs/<slug>` | `docs/todo-vue` |
| Commit | `[<version>] <ID>: <ce qui a été fait>` | `[flight] A-01: validation serveur du formulaire` |
| Titre de PR | `[<version>] <ID> · <titre de la tâche>` | `[flight] A-01 · Inscription` |
| Tag de version terminée | `<version>-v<n>.<n>` | `flight-v1.0` |

Préfixes de version : `flight`, `vue`, … (un par dossier `app-…`).

## 3. Mise en place (une seule fois, par Ayman ou Tahina, dans la tâche I-01)

1. Dans GitHub Desktop, sur `main` : *Current Branch* → **New Branch** → `dev` → **Publish branch**.
2. Sur github.com, dans le dépôt :
   - *Settings → General → Default branch* : choisir **`dev`**. Les PR viseront `dev` par défaut.
   - *Settings → General → Pull Requests* : cocher **Automatically delete head branches**.
   - *Settings → Branches → Add rule* pour `main`, puis une autre pour `dev` : cocher **Require a pull request before merging**, **sans** approbation obligatoire (la relecture ne doit pas bloquer).
3. L'autre personne : *Fetch origin*, puis passer sur `dev`.

## 4. Le cycle d'une tâche (GitHub Desktop)

| # | Étape | Dans GitHub Desktop | Statut dans la todo |
|---|---|---|---|
| 1 | Se mettre à jour | *Current Branch* → `dev` → **Pull origin** | |
| 2 | Créer la branche | *Current Branch* → **New Branch** → `flight/a-01-inscription` → **based on `dev`** → *Create* | ⬜ → 🟨 |
| 3 | Travailler | modifier les fichiers ; en bas à gauche, résumé `[flight] A-01: …` → **Commit to flight/a-01-inscription**. Faire des petits commits souvent | 🟨 |
| 4 | Envoyer | **Publish branch** la première fois, ensuite **Push origin** (au moins à la fin de chaque séance de travail) | 🟨 |
| 5 | Ouvrir la PR | vérifier le « Fini quand » de la tâche → **Create Pull Request** → sur github.com : base **`dev`**, titre `[flight] A-01 · Inscription`, relecteur = l'autre | 🟨 → 🟦 |
| 6 | Continuer | passer à la tâche suivante **sans attendre** (voir §5) | 🟦 |
| 7 | Fusionner | après relecture, ou au bout de **24 h** sans relecture si le « Fini quand » est vérifié : sur github.com **Merge pull request** (« Create a merge commit », **pas** « Squash ») | 🟦 → ✅ |
| 8 | Nettoyer | la branche distante est supprimée automatiquement ; dans Desktop : *Branch* → **Delete…** sur la branche locale, puis `dev` → **Pull origin** | ✅ |

**Relire une PR de l'autre** : sur github.com, onglet *Files changed* ; laisser des commentaires ; *Review changes* → *Approve* ou *Comment*.
Une remarque importante après la fusion → une ligne `FIX-xx` dans la todo.

## 5. Situations courantes

### Ma tâche suivante a besoin de ma tâche pas encore fusionnée
Reste sur `flight/a-01-inscription` → *New Branch* → `flight/a-02-connexion` → **based on `flight/a-01-inscription`**.
Dans la PR de A-02, mets la base **`flight/a-01-inscription`**. Quand A-01 est fusionnée et sa branche supprimée, GitHub bascule tout seul la PR de A-02 vers `dev`.
(Si la tâche suivante n'en dépend pas, pars simplement de `dev`.)

### Je veux récupérer ce que l'autre a fusionné dans `dev`
Sur ta branche : *Branch* → **Update from dev** (ou *Branch* → *Merge into current branch…* → `dev`). À faire au début de chaque séance.

### Conflit
Desktop liste les fichiers en conflit → *Open in editor* → garder la bonne version entre les marqueurs `<<<<<<<` / `>>>>>>>` → enregistrer → **Continue merge**.
Si le fichier appartient à l'autre (voir `docs/app-<version>/contrats.md`), lui demander avant de trancher.

### J'ai commité sur `dev` par erreur (pas encore poussé)
*History* → clic droit sur le commit → **Undo commit**, puis *New Branch* (Desktop propose d'**emporter les modifications** dans la nouvelle branche).

### J'ai oublié des fichiers dans le dernier commit (pas encore poussé)
Les cocher, puis cocher **Amend last commit** sous le résumé.

## 6. Jalons : `dev` → `main`

On fusionne `dev` dans `main` seulement quand une étape importante de la todo est terminée :

| Jalon | Condition | Action |
|---|---|---|
| 1 | Socle terminé (toutes les `I-xx` ✅) | PR `dev` → `main`, titre `[flight] Jalon 1 · Socle` |
| 2 | Les deux files de fonctionnalités terminées | PR `dev` → `main`, `[flight] Jalon 2 · Fonctionnalités` |
| 3 | Vérifications et corrections finies (avant la démo) | PR `dev` → `main`, puis **tag** `flight-v1.0` |

Avant chaque jalon : l'application s'installe et se lance depuis zéro sur la machine des **deux**.
Créer le tag dans Desktop : *History* → clic droit sur le commit de fusion dans `main` → **Create Tag…** → `flight-v1.0` → **Push origin**.

## 7. Nouvelle version (nouveau langage)

1. Depuis `dev` à jour : branche `vue/i-00-initialisation`.
2. Créer `app-vue-js/` et `docs/app-vue-js/` (todo, contrats, vérification ; voir `docs/context/todo-contra-contaxt.md`) ; ajouter la ligne dans le tableau des versions du `README.md`.
3. PR vers `dev`. Ensuite, même cycle que pour Flight, avec le préfixe `vue/`.
4. Les anciennes versions restent intactes ; une correction tardive sur Flight → branche `flight/fix-…`.

## 8. Équivalent en ligne de commande

```bash
git switch dev && git pull                            # 1. se mettre à jour
git switch -c flight/a-01-inscription                 # 2. créer la branche
git add . && git commit -m "[flight] A-01: …"         # 3. travailler
git push -u origin flight/a-01-inscription            # 4. envoyer (puis PR sur github.com)
git merge dev                                         # récupérer dev dans sa branche
git switch dev && git pull                            # 8. après la fusion
git branch -d flight/a-01-inscription && git fetch --prune
git tag flight-v1.0 && git push origin flight-v1.0    # jalon final, sur main
```
