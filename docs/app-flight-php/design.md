# Design — guide des classes (UI-01)

Une seule feuille de style : `app-flight-php/public/assets/css/app.css`, chargée par `layout.php`.
**Dans les vues : aucun CSS, aucun `style=""`.** On utilise les classes ci-dessous. S'il en manque une, la noter dans la colonne Notes de UI-02 (todo) plutôt que d'écrire du CSS.

L'identité reprend celle de l'appli mobile « Librairie » (`app-librairie/docs/context/`), adaptée au web :
papier légèrement verdi (jamais crème), encre presque noire, **un seul accent** (toile vert bouteille),
**Literata** pour la voix « livre » (titres de page, titres de livres), **Instrument Sans** pour l'interface.
Thème clair et thème sombre automatiques (préférence du système).

Règles qui en découlent :
- la couleur n'est **jamais seule** à porter une information (badge = texte, erreur = icône + texte, page courante = soulignement + graisse) ;
- pas d'emoji dans l'interface, pas de MAJUSCULES forcées, pas de dégradés ni d'ombres décoratives ;
- une seule action principale par écran (`.bouton`), les autres en `.bouton-secondaire` ;
- textes : vouvoiement, verbes exacts (« Ajouter le livre », « Enregistrer »), pas « Valider » ou « Soumettre ».

---

## 1. Tokens (variables CSS, dans `:root`)

| Rôle | Variable | Clair | Sombre |
|---|---|---|---|
| Fond de page | `--c-papier` | `#F3F4F1` | `#0E1312` |
| Surface (champs, tableaux, cartes) | `--c-surface` | `#FFFFFF` | `#161D1B` |
| Texte | `--c-encre` | `#1A2120` | `#E3E9E5` |
| Texte secondaire | `--c-attenue` | `#5C6863` | `#9AA6A0` |
| Filets, séparateurs | `--c-filet` | `#D8DDD9` | `#2A3431` |
| Bordure des champs | `--c-bordure-champ` | `#7A8580` | `#66726D` |
| Accent (boutons, liens, focus) | `--c-primaire` | `#1F5C4D` | `#8BCDB6` |
| États | `--c-succes*`, `--c-attention*`, `--c-danger*`, `--c-info*` | voir `app.css` | voir `app.css` |
| Toiles de reliure (couvertures seulement) | `--c-toile-1` … `--c-toile-7` | | |

| Typo | Variable | Valeur |
|---|---|---|
| Titres, titres de livres | `--police-titre` | Literata, repli Georgia / serif |
| Interface | `--police-texte` | Instrument Sans, repli system-ui |
| Tailles | `--texte-xs` … `--texte-2xl` | 12 · 14 · 16 · 20 · 26 · 36 px |

| Autres | Variable | Valeur |
|---|---|---|
| Espacements | `--esp-1` … `--esp-7` | 4 · 8 · 12 · 16 · 24 · 32 · 48 px |
| Rayons | `--rayon-controle`, `--rayon-livre`, `--rayon-pilule` | 8 px · `2px 6px 6px 2px` (dos de livre) · 999 px |
| Cible tactile minimale | `--cible` | 44 px |
| Largeur de page / de texte | `--largeur-page`, `--largeur-texte` | 72 rem · 65 ch |

Les polices viennent de Google Fonts (`@import` en tête du fichier). Hors connexion, les replis système s'affichent : rien ne casse.

## 2. Mise en page (déjà en place dans `layout.php` et `partials/`)

| Classe / élément | Rôle |
|---|---|
| `.lien-evitement` | « Aller au contenu », visible seulement au clavier |
| `.entete`, `.entete-logo` | barre du haut ; logo en Literata |
| `.menu .menu-principal`, `.menu-admin`, `.menu-compte` | les trois zones du menu ; la zone admin passe sur une 2ᵉ ligne séparée par un pointillé |
| `a[aria-current="page"]` dans `.menu` | page courante : soulignée + en gras |
| `.menu-utilisateur`, `.menu-deconnexion` | « Connecté : … » et le bouton de déconnexion (formulaire POST) |
| `.fil-ariane` | Accueil › … › page courante (`aria-current="page"`) |
| `.principal` | zone de contenu, largeur max 72 rem |
| `.pied` | pied de page |
| `.visuellement-cache` | masqué à l'écran, lu par les lecteurs d'écran (légendes de tableaux, compléments de boutons) |

Sous 640 px : chaque zone de menu devient une ligne qui défile horizontalement, « Connecté : … » est masqué, les titres passent à 26 px.

## 3. Boutons

```html
<button type="submit" class="bouton">Enregistrer</button>
<a href="/livres" class="bouton bouton-secondaire">Annuler</a>
<a href="/livres/12/supprimer" class="bouton bouton-danger">Supprimer</a>
```

| Classe | Quand |
|---|---|
| `.bouton` (ou `.bouton-principal`) | **l'**action principale de l'écran |
| `.bouton-secondaire` | actions secondaires (Annuler, Réinitialiser, Restaurer) |
| `.bouton-danger` | action destructrice (supprimer, désactiver) — toujours après une confirmation |
| `disabled` / `aria-disabled="true"` | grisé, curseur interdit |
| chargement | automatique : `formulaire.js` met `aria-busy="true"` sur un `form.form-anti-double` → le bouton d'envoi affiche un indicateur. Pour un autre cas : `.bouton-chargement` |
| `.actions` | conteneur d'une rangée de boutons (passe à la ligne ; pleine largeur sur mobile) |
| `.lien-retour` | « ‹ Retour à la liste » |

## 4. Formulaires

```html
<div class="recapitulatif-erreurs" role="alert">…liste de liens vers les champs…</div>
<form method="post" class="formulaire form-anti-double">
  <fieldset>
    <legend>Informations</legend>
    <div class="champ">
      <label for="titre">Titre</label>
      <input id="titre" name="titre" aria-invalid="true" aria-describedby="erreur-titre">
      <p class="aide">200 caractères maximum.</p>
      <p class="erreur-champ" id="erreur-titre">Le champ « Titre » est obligatoire.</p>
    </div>
    <div class="champ champ-case"><input type="checkbox" id="dispo"><label for="dispo">Disponibles uniquement</label></div>
  </fieldset>
  <div class="actions">…</div>
</form>
```

| Classe | Rôle |
|---|---|
| `.formulaire` | formulaire principal (largeur max 40 rem) |
| `.champ` | un libellé + son champ (+ aide + erreur), empilés |
| `.champ-case` | case à cocher ou bouton radio + libellé sur une ligne |
| `.aide` / `.champ-aide` | texte d'aide (les deux noms marchent) |
| `.erreur-champ` / `.champ-erreur` | message d'erreur sous le champ, avec un « ! » (les deux noms marchent) |
| `[aria-invalid="true"]` | bordure rouge épaisse sur le champ (à mettre **en plus** du message) |
| `fieldset` + `legend` | section du formulaire (cadre, titre en Literata) ; un `fieldset.champ` imbriqué (groupe de radios) reste sans cadre |
| `.recapitulatif-erreurs` | encadré en haut, liens vers les champs |
| `.filtres` | barre de filtres d'une liste (grille qui s'adapte) |
| `.formulaire-ligne` | petit formulaire sur une ligne (libellé + select + bouton) |
| `.recherche-rapide` | champ de recherche + bouton (accueil) |
| `.recherche-etat`, `.recherche-erreur` | message de la recherche instantanée (géré par `recherche.js`) |

## 5. Messages

| Classe | Rôle | Exemple |
|---|---|---|
| `.flash` + `.flash-succes` / `.flash-erreur` / `.flash-info` | message après une action (partiel `flash.php`) : icône + libellé + texte + bouton fermer | déjà en place |
| `.alerte` + `.alerte-info` / `.alerte-attention` / `.alerte-erreur` | message fixe dans la page (le texte dit l'état) | `<p class="alerte alerte-attention" role="status">Ce livre est dans la corbeille…</p>` |
| `.etat-vide`, `.etat-vide-titre`, `.etat-vide-texte` | liste vide (partiel `etat_vide.php`) | déjà en place |
| `.annulation` | bandeau « Livre supprimé — Annuler » | déjà en place |
| `.consequences` | liste des conséquences avant une confirmation | déjà en place |

## 6. Badges

```html
<span class="badge badge-succes">2 / 3 disponibles</span>
<span class="badge badge-retard">En retard</span>
```

| Classe | Usage | Distinction sans couleur |
|---|---|---|
| `.badge-succes` / `.badge-publie` | disponible, actif, publié | le texte |
| `.badge-attention` | indisponible, e-mail non vérifié, désactivé | le texte |
| `.badge-retard` / `.badge-danger` | emprunt en retard | le texte |
| `.badge-brouillon` | brouillon | texte + **bordure en pointillés** |
| `.badge-info` / `.badge-role` | rôle, information neutre | le texte |

Le texte du badge doit **toujours** dire l'état (« En retard », pas une simple pastille).

## 7. Tableaux

```html
<div class="tableau-conteneur">
  <table class="tableau tableau-cartes">
    <caption class="visuellement-cache">Catalogue</caption>
    <thead><tr><th scope="col" aria-sort="ascending"><a class="tri tri-actif" href="…">Titre <span aria-hidden="true">▲</span></a></th>…</tr></thead>
    <tbody><tr><td data-label="Titre"><a href="/livres/3">…</a></td>…</tr></tbody>
  </table>
</div>
```

| Classe | Rôle |
|---|---|
| `.tableau-conteneur` | cadre, défilement horizontal si besoin |
| `.tableau` | tableau à filets fins ; la 1ʳᵉ colonne (lien) est en Literata |
| `.tableau-cartes` | **sous 640 px, chaque ligne devient une carte** ; chaque `td` doit avoir `data-label="…"` (libellé affiché à gauche) ; la 1ʳᵉ cellule sert de titre de carte |
| `.tri`, `.tri-actif` | en-tête triable ; indicateur `▲` `▼` (actif) ou `↕` (inactif) dans un `<span aria-hidden>` ; `aria-sort` sur le `th` |

## 8. Pagination (partiel `pagination.php`, déjà en place)

`.pagination-zone`, `.pagination-resume`, `.pagination` ; page courante `[aria-current="page"]` (pleine), lien inactif `[aria-disabled="true"]`. Chaque lien fait au moins 44 × 44 px.

## 9. Contenus

| Classe | Rôle |
|---|---|
| `.introduction` | phrase d'accroche sous le titre (plus grande, atténuée) |
| `.fiche` | fiche d'un livre : infos à gauche, résumé à droite (≥ 860 px) |
| `.fiche-infos` (`<dl>`) | fiche de catalogue libellé → valeur, filets fins, chiffres alignés |
| `.fiche-resume` | résumé (interligne 1,6) |
| `.historique`, `.historique-liste` | historique d'un élément (dates atténuées) |
| `.cartes` + `.carte`, `.carte-titre`, `.carte-texte` | grille de livres ; chaque carte reçoit **automatiquement une couverture en toile** (couleur selon la position) — le motif signature, réservé aux livres |
| `.chiffres` | chiffres tabulaires (années, ISBN, totaux) |

## 10. Classes prêtes pour la suite (pas encore utilisées)

**Tableau de bord (T-02, T-03)** — chiffres clés :

```html
<div class="tuiles">
  <a class="tuile" href="/admin/emprunts?statut=en_cours">
    <span class="tuile-libelle">Emprunts en cours</span>
    <span class="tuile-valeur">4</span>
    <span class="tuile-source">Données au 07/12/2026 14:30 — source : emprunts</span>
  </a>
  <a class="tuile tuile-alerte" href="/admin/emprunts?statut=en_retard">…</a>
</div>
```

`.tuile-alerte` met la valeur en rouge : à n'utiliser **que** si le libellé dit déjà le problème (« En retard »).

**Cloche de notifications (R-01)** :

```html
<a class="cloche" href="/notifications">Notifications
  <span class="cloche-compteur">3<span class="visuellement-cache"> non lues</span></span>
</a>
```

L'icône de cloche est dessinée par le CSS ; le compteur n'est affiché que s'il y a des non lues.

## 11. Accessibilité — contrastes calculés (WCAG 2.1, seuil AA : 4,5:1 texte, 3:1 éléments graphiques)

| Paire | Clair | Sombre |
|---|---|---|
| Texte sur papier | 14,8:1 | 15,2:1 |
| Texte sur surface | 16,4:1 | 13,9:1 |
| Texte secondaire sur papier | 5,3:1 | 7,4:1 |
| Texte secondaire sur surface | 5,8:1 | 6,8:1 |
| Lien / accent sur papier | 7,1:1 | 10,3:1 |
| Texte du bouton principal | 7,8:1 | 10,3:1 |
| Texte du bouton danger | 6,5:1 | 7,9:1 |
| Badge / flash succès | 6,8:1 | 9,1:1 |
| Badge / alerte attention | 7,0:1 | 8,8:1 |
| Badge / flash danger | 7,3:1 | 8,0:1 |
| Badge brouillon / info | 8,1:1 | 8,8:1 |
| Bordure des champs sur surface (≥ 3:1) | 3,8:1 | 3,4:1 |

Autres règles appliquées : focus clavier visible partout (`:focus-visible`, contour 2 px), cibles ≥ 44 px (boutons, liens de menu et de pagination, cases), `prefers-reduced-motion` respecté (animations coupées), styles d'impression (menus et boutons masqués).

## 12. Suggestions pour les vues

Le CSS couvre les vues actuelles sans modification. Ces ajouts amélioreraient le rendu ou la cohérence (à faire par le propriétaire du fichier) :

| Fichier | Propriétaire | Suggestion |
|---|---|---|
| `app/views/erreurs/403.php`, `404.php`, `500.php` | Ayman | ces pages sont autonomes et **ne chargent pas** `app.css` : ajouter `<meta name="viewport" content="width=device-width, initial-scale=1">` et `<link rel="stylesheet" href="/assets/css/app.css">` dans le `<head>`, et `class="principal"` sur le `<main>`. (La page 500 affichée par Tracy en production n'a pas besoin de plus : le lien suffit.) |
| `app/views/auth/inscription.php` | Ayman | les messages d'erreur utilisent `champ-erreur`, ceux de Tahina `erreur-champ`, et l'aide `champ-aide` / `aide` : les deux noms sont stylés, mais choisir un seul nom de chaque à l'avenir (`erreur-champ` et `aide`, majoritaires). |
| `app/views/auth/inscription.php`, `connexion.php` | Ayman | ajouter `form-anti-double` sur le `<form>` : indicateur de chargement et anti double envoi gratuits (comme les formulaires de Tahina). |
| `app/views/livres/_resultats.php` | Tahina | le badge « brouillon » est dans la cellule titre : OK. Pour un emprunt en retard (E-02, E-03), utiliser `badge badge-retard`. |
| `app/views/admin/utilisateurs/liste.php` et `fiche.php` | Tahina | afficher le rôle dans un badge : `<span class="badge badge-role">…</span>`. |
| `app/views/test_formulaire.php` | Ayman | vue de test de l'étape I-07 restée dans le dépôt : à supprimer. |
| `app/views/partials/flash.php` | Ayman | les icônes ✔ ✖ ℹ sont des caractères texte ; le CSS force leur affichage en texte (`font-variant-emoji: text`), mais certains systèmes anciens peuvent encore les montrer en emoji. Rien à faire pour l'instant. |
