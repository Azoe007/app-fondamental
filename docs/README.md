# Documentation

| Dossier | Contenu |
|---|---|
| [git-workflow.md](git-workflow.md) | Branches `main` / `dev` / tâches, PR, jalons, nouvelles versions — avec GitHub Desktop |
| [context/](context/) | [todo-contra-contaxt.md](context/todo-contra-contaxt.md) — méthode à donner à une IA pour reproduire todo, contrats et vérification |
| [app-flight-php/](app-flight-php/) | [todo.md](app-flight-php/todo.md) · [contrats.md](app-flight-php/contrats.md) · [verification.md](app-flight-php/verification.md) · `design.md` (créé par Claude en UI-01) |

Le métier commun à toutes les versions est dans le [README racine](../README.md).

---

## Utiliser la todo

Chaque tâche a un **ID** (`A-02`), un **responsable**, des **dépendances**, une **estimation en heures**
(PERT, voir §0 de la todo), un **statut**, une colonne **Réel** et un critère **« Fini quand »**.
Le travail est découpé en **deux files indépendantes** : après le socle, personne n'attend l'autre.

### Statuts

| Statut | Sens |
|---|---|
| ⬜ À faire | Pas commencé |
| 🟨 En cours | Quelqu'un travaille dessus (branche ouverte) |
| 🟦 En revue | PR ouverte, l'autre relit |
| ✅ Fait | Fusionné dans `dev` **et** le critère « Fini quand » est rempli |
| ⛔ Bloqué | Attend autre chose (écrire la raison dans la colonne Notes) |

Le statut se met à jour **uniquement dans le tableau de suivi** en haut de `todo.md` (une seule source,
pas de doublon qui se contredit). Les sections de détail contiennent les sous-étapes à cocher `- [x]`.

### Règles

1. **On ne commence une tâche que si toutes ses dépendances sont ✅.** Sinon : l'ordre de choix du §0 de la todo (relecture → tâche suivante → vérification → tâche tampon).
2. Une tâche = une branche `<version>/<id>-<slug>` créée depuis `dev` (ex : `flight/a-02-connexion`) = une PR vers `dev`. Petites PR, fusionnées vite. Tout est expliqué dans [git-workflow.md](git-workflow.md).
3. Message de commit : `[flight] A-02: connexion et déconnexion`.
4. **La relecture ne bloque pas.** Tu continues sur ta tâche suivante, en partant de ta branche si la PR n'est pas encore mergée.
   Sans relecture au bout de **24 h**, tu peux merger toi-même si ton « Fini quand » est vérifié ; les remarques arrivent ensuite sous forme de `FIX-xx`.
   **Seule exception** : une modification de [contrats.md](app-flight-php/contrats.md) attend l'accord de l'autre.
5. Les tâches 🔑 (elles débloquent l'autre) passent avant tout le reste.
6. On ne touche qu'à **ses fichiers** (tableau de propriété dans `contrats.md`) ; sinon petite PR séparée + message à l'autre.
7. On note le **temps réel** de chaque tâche ; après 3 tâches chacun, on recalcule le reste (coefficient réel ÷ estimé).
8. Le **design / CSS** est confié à **Claude** (tâches `UI-xx`) : on le lui demande quand les dépendances sont ✅, et on relit sa PR. Dans les vues : pas de CSS, seulement les classes du guide `design.md`.
9. Dès qu'un besoin est terminé, la personne qui **ne l'a pas codé** le vérifie (tâches `V-Bx`) dans `verification.md`.

## Utiliser la vérification

`verification.md` est la grille de contrôle finale : pour chaque besoin, les éléments typiques à
trouver et les pièges à ne pas avoir, chacun avec **un test concret à faire**. Résultat : ✅ OK, ❌ KO
(ouvrir une tâche de correction), ➖ non applicable (justifier).
