# Design — Bibliothèque (UI-01)

Une seule feuille de style : `app-flight-php/public/assets/css/app.css`, chargée par `layout.php`, plus un petit script `public/assets/js/theme.js` (thème clair / sombre, bouton « Menu » sur petit écran).
**Dans les vues : aucun CSS, aucun `style=""`.** On utilise les classes ci-dessous ; s'il en manque une, la noter dans la colonne Notes de UI-02 (todo).

Captures de référence (clair / sombre, 1280 / 375 px) : `../app-fondamental-captures-design/` (hors du dépôt).

---

## 1. Intentions de design

**Le client.** Une bibliothèque de prêt : des **lecteurs** qui cherchent et empruntent, des **auteurs** qui publient, un **bibliothécaire** (admin) qui gère le fonds, les retours et les comptes. Projet présenté à un enseignant : l'interface doit être sérieuse, belle et crédible comme un vrai outil.

**Ce que l'équipe demande** (retours d'Ayman, ici et sur l'appli mobile « Librairie ») :

| Demande | Où elle a été exprimée |
|---|---|
| « la meilleure des meilleurs css / design possible », qui ne fasse pas « IA type design » | conversation de l'appli mobile, 03/12 |
| un design **adapté au thème** : « un design peut être beau, s'il n'est pas adapté au thème il n'est pas bon » | idem |
| **pas d'emojis**, « utilise des icônes » | idem (et mémoire `design-rules` du projet mobile) |
| un vrai mode clair **et** sombre | idem, et ici |
| rien de **brouillon** : ordonné, posé, élégant ; savoir où regarder | ici, passes 2 et 3 |
| un en-tête lisible : la barre horizontale chargée (passes 1 à 3) est refusée | ici |
| ni la « toile + filet doré + étagère » (passes 1–2), ni le « presque blanc + bleu encre » (passe 3) | ici |

**La direction : « charbon et laiton ».** On s'inspire d'une salle de bibliothèque ancienne : reliures sombres, lettres dorées sur le dos, lampes de laiton, papier pierre. Trois décisions la portent :

1. **Toute la navigation dans une colonne latérale sombre** (la « reliure »), avec une icône par destination, groupée en *navigation*, *Administration* et *Mon compte* (en bas). C'est le schéma des applications de gestion soignées (Linear, Arc, Readwise Reader) : on sait toujours où l'on est, et l'en-tête n'est plus jamais surchargé. Sur petit écran, la colonne devient une barre en haut avec un bouton « Menu ».
2. **Le laiton comme seule touche de couleur de l'appli** : la plaque du logo, l'icône de la page courante, les liens et le bouton principal en sombre. En clair, le bouton principal est à l'encre pleine, les liens en bronze. Les couleurs vives sont réservées aux états (disponible, retard, erreur).
3. **Le contenu rangé dans des panneaux nets** sur un papier pierre : tableau, filtres, chiffres clés, graphiques et notice d'un livre ont chacun leur panneau (fond blanc, filet fin, rayon de 10 px). Ailleurs, pas de boîte : titres et texte restent sur le papier. UI-05 : les formulaires ont rejoint les panneaux (un formulaire seul, chaque section d'un long formulaire, chaque formulaire du profil), pour qu'ils ne flottent plus seuls sur une page large.

**Typographie.** [Newsreader](https://productiontype.com/family/newsreader) (Production Type, commandée par Google pour la lecture longue à l'écran, avec tailles optiques) pour les titres, les titres de livres et le résumé ; [Hanken Grotesk](https://fonts.google.com/specimen/Hanken+Grotesk) pour l'interface. Newsreader évite les serifs devenus des clichés (Playfair, Cormorant, Fraunces, Instrument Serif) ; Hanken Grotesk est nette et un peu chaleureuse, distincte d'Inter.

**Icônes.** Une seule famille dessinée pour l'appli (contour 1,75 px, coins arrondis, grille de 24), dans `app.css` sous forme de variables `--icone-*` appliquées en masque (elles prennent la couleur du texte, donc marchent dans les deux thèmes). Elles remplacent aussi les glyphes ✔ ✖ ℹ ⚠ écrits dans les vues.

**Ce qui évite l'effet « fait par une IA ».**

| Signe typique | Ici |
|---|---|
| dégradé violet / bleu, accent indigo, néon sur noir | aucun dégradé ; laiton et bronze, couleurs de matière |
| crème + serif + terracotta | papier pierre gris chaud (`#F5F3EE`), encre, laiton ; pas d'orange |
| cartes à ombre partout, grand arrondi uniforme | panneaux seulement pour ranger des données ; ombre quasi nulle (aucune en sombre) |
| pilules, barres colorées sur le bord des cartes | étiquettes à 4 px de rayon ; la page courante = fond plus clair + icône laiton |
| emojis, petites étiquettes en MAJUSCULES | icônes dessinées ; aucune majuscule forcée |
| héro centré, tout centré | tout s'aligne à gauche sur la colonne de contenu ; une page commence par son titre |
| chiffres clés en tuiles colorées | un panneau unique divisé par des filets, le libellé au-dessus du nombre |

### Sources consultées

- Goûts de l'équipe : conversation Claude du projet `application-mobile-firebase-vue-typescript-ionic-27-nov` (03/12/2026, message sur le design de l'appli « Librairie »), `app-librairie/docs/context/01-principes-design.md` et `02-identite-librairie.md`.
- Navigation latérale : [Linear — How we redesigned the Linear UI](https://linear.app/now/how-we-redesigned-the-linear-ui) (« les éléments d'orientation doivent s'effacer »), [Linear — Navigating Linear](https://linear.app/enablement/guides/navigating-linear), [GitLab Pajamas — Navigation sidebar](https://design.gitlab.com/usability/navigation-sidebar), [SaaS UI — navigation patterns](https://www.saasui.design/blog/saas-navigation-ux-patterns) (colonne latérale quand les destinations sont nombreuses et groupées), [Apple HIG — Sidebars](https://developer.apple.com/design/human-interface-guidelines/sidebars).
- Applications de lecture et de bibliothèque : [Readwise Reader — analyse du design](https://blakecrosley.com/guides/design/readwise-reader), [Literal](https://literal.club/vs/storygraph), [State Library of NSW — Designing our new catalogue](https://www.sl.nsw.gov.au/node/191696) (le design ne doit pas distraire des collections), [National Library of Australia — refonte primée 2025](https://good-design.org/projects/national-library-of-australia-website-redesign-and-development/).
- Identités d'éditeurs : [Folio Society](https://madegooddesigns.com/folio-society-brand-guidelines/) (toile sombre et dorure), [Fitzcarraldo Editions](https://www.fontsinuse.com/uses/50700/fitzcarraldo-editions-book-series) (une seule typo, une couleur qui a un sens), [Penguin Clothbound Classics](https://www.penguin.co.uk/discover/articles/clothbound-classics-little-history-making-of).
- Typographie : [Newsreader — Production Type](https://www.productiontype.com/news/new_fonts_from_production_type_newsreader), [Pimp my Type — Newsreader](https://pimpmytype.com/font/newsreader/) (à associer à une grotesque nette pour l'interface).
- Mode sombre : [Toptal — Dark mode UI design](https://www.toptal.com/designers/ui/dark-mode-ui-design-tips), [Inkbot — Dark mode best practices](https://inkbotdesign.com/dark-mode/) (pas de noir pur, gris chauds étagés, texte cassé, accents dorés), [web.dev — prefers-color-scheme](https://web.dev/articles/prefers-color-scheme) (suivre le système, script bloquant contre le flash).
- Éviter le style générique : [Anti AI slop ban list](https://github.com/Laith0003/ux-skill/wiki/Anti-AI-slop-ban-list), [Impeccable — anti-patterns](https://www.mintlify.com/pbakaus/impeccable/concepts/anti-patterns).
- Contrastes : [WCAG 2.1 — 1.4.3](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html), [1.4.11](https://www.w3.org/WAI/WCAG21/Understanding/non-text-contrast.html).

---

## 2. Jetons (variables CSS)

Valeurs claires dans `:root` ; valeurs sombres écrites deux fois (mêmes valeurs) : `@media (prefers-color-scheme: dark) { :root:not([data-theme='light']) }` et `:root[data-theme='dark']`. **Toute nouvelle couleur s'ajoute aux trois endroits.**

| Rôle | Variable | Clair | Sombre |
|---|---|---|---|
| Fond (papier pierre) | `--c-fond` | `#F5F3EE` | `#171614` |
| Panneaux, champs | `--c-surface` | `#FFFFFF` | `#201E1B` |
| Survol, en-tête de tableau | `--c-survol` | `#F0EDE6` | `#27251F` |
| Texte | `--c-encre` | `#1D1B18` | `#ECE7DE` |
| Texte secondaire | `--c-attenue` | `#625C53` | `#A79F93` |
| Filets | `--c-filet` / `--c-filet-fort` | `#E5E1D8` / `#D3CEC3` | `#2E2B26` / `#3B3832` |
| Bordure des champs | `--c-bordure-champ` | `#8C857A` | `#7A7368` |
| Liens, focus | `--c-lien`, `--c-focus` | `#8A5A14` (bronze) | `#D9B46E` (laiton) |
| Bouton principal | `--c-bouton` / `--c-sur-bouton` | `#1D1B18` / `#FFFFFF` | `#D9B46E` / `#171614` |
| Colonne latérale | `--c-colonne`, `-texte`, `-attenue`, `-survol`, `-actif`, `-filet`, `-titre` | `#1A1815` … | `#0F0E0C` … |
| Laiton (logo, page courante) | `--c-laiton` | `#CFA75A` | `#D9B46E` |
| États | `--c-succes-*`, `--c-attention-*`, `--c-danger-*`, `--c-info-*`, `--c-neutre-*` | voir `app.css` | voir `app.css` |
| Graphiques | `--c-graphique` (= `-1`, bronze/laiton), `-2`, `-3`, `--c-graphique-grille`, `--c-graphique-texte` | | |
| Icônes | `--icone-accueil`, `--icone-livres`, … `--icone-attention`, `--icone-vide` ; UI-03 : `--icone-selection` (panier à anses), `--icone-demandes` (porte-bloc), `--icone-courrier` (bac de courrier) | | |

| Typo | Variable | Valeur |
|---|---|---|
| Titres, titres de livres, résumé | `--police-titre` | Newsreader (500), repli Iowan / Georgia |
| Interface | `--police-texte` | Hanken Grotesk, repli système |
| Tailles | `--texte-xs` … `--texte-2xl` | 13 · 15 · 16 · 20 · 26 · 36 px (h1 : 40 px avant UI-05 ; 30 px sous 640 px) |

| Autres | Variable | Valeur |
|---|---|---|
| Espacements | `--esp-1` … `--esp-8` | 4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 px |
| Grille | `--largeur-colonne`, `--largeur-contenu`, `--marge-page` | 16,5 rem (15 rem sous 1 280 px, UI-05) · 110 rem · 56 px (40 / 24 / 16 selon l'écran) |
| Rayons | `--rayon`, `--rayon-panneau` | 6 px (contrôles) · 10 px (panneaux) |
| Cible tactile | `--cible` | 44 px |

---

## 3. Colonne latérale et thème

```
≥ 1024 px                                   < 1024 px
┌──────────────┬───────────────────────┐    ┌──────────────────────────────┐
│ ▣ Bibliothèque ☾│ Accueil / Catalogue │    │ ▣ Bibliothèque     ☾  ☰ Menu │
│ ⌂ Accueil      │ Catalogue            │    ├──────────────────────────────┤
│ ▤ Catalogue    │ ┌ filtres ─────────┐ │    │ (Menu ouvert : la même       │
│ …              │ └──────────────────┘ │    │  colonne, sous la barre)     │
│ Administration │ ┌ tableau ─────────┐ │    │ Accueil / Catalogue          │
│ ▭ Catégories   │ │ …                │ │    │ Catalogue                    │
│ …              │ └──────────────────┘ │    │ …                            │
│ ───────────    │                      │
│ Mon compte     │                      │
│ Connecté : …   │                      │
│ ⇥ Déconnexion  │                      │
└──────────────┴───────────────────────┘
```

| Classe | Rôle |
|---|---|
| `.entete` | la colonne latérale (fixe, toute la hauteur) ; barre en haut sous 1024 px |
| `.entete-barre` | le nom, le bouton de thème, le bouton « Menu » (petit écran) |
| `.entete-logo`, `.entete-logo-marque` | le nom en Newsreader, précédé d'une plaque de laiton avec un livre ouvert |
| `.entete-panneau` | les groupes de navigation |
| `.nav-groupe`, `.nav-titre` | un groupe et son titre (« Administration », « Mon compte ») |
| `.nav-principale`, `.nav-admin` | navigation principale, administration (admin seulement) |
| `.nav-pied` | poussé en bas : `.nav-compte` (« Connecté : … », liens, `.menu-deconnexion`) ou `.nav-visiteur` (Connexion, Inscription encadrée de laiton) |
| `a[aria-current="page"]` | page courante : fond plus clair, texte blanc en gras, icône laiton |
| `.bascule-theme`, `.bouton-menu` | bouton de thème (lune / soleil) ; bouton « Menu » (petit écran) |

Chaque lien reçoit son icône d'après son URL (`.entete-panneau a[href='/livres']` → `--icone-livres`, etc.) : **ajouter une entrée dans `config/menu.php` = ajouter une ligne dans la liste des icônes de `app.css`**, sinon le lien prend l'icône « livre » par défaut.

### `theme.js`

1. Ajoute la classe `js` sur `<html>` (le CSS ne replie le menu mobile que si JavaScript tourne ; sans JS, la navigation reste visible).
2. Sans choix enregistré, le thème suit le système. Le bouton pose `data-theme="dark"` ou `"light"` sur `<html>` et l'enregistre dans `localStorage` (clé `bibliotheque-theme`). Chargé **sans `defer`, avant `app.css`** : pas de flash du mauvais thème.
3. Le libellé du bouton annonce l'action (« Passer au thème sombre »), mis à jour à chaque bascule et si le système change.
4. Bouton « Menu » : `aria-expanded` + classe `entete-ouverte` ; Échap referme et rend le focus au bouton.

---

## 4. Changements de balisage (fichiers de Tahina)

La logique PHP n'a pas changé : mêmes données, mêmes conditions de rôle, mêmes URL, `csrf_field()` toujours dans le formulaire de déconnexion, textes via `t()`.

**`app/views/layout.php`**

| Avant (avant UI-01 passe 3) | Après |
|---|---|
| — | `<meta name="color-scheme" content="light dark">` |
| — | `<script src="/assets/js/theme.js"></script>` **sans `defer`, avant la feuille de style** |
| — | 2 `preconnect` + la feuille Google Fonts (Newsreader, Hanken Grotesk) |
| `header.entete` > logo + menu | `header.entete` > `div.entete-barre` (logo avec `span.entete-logo-marque`, bouton de thème, bouton Menu) + `div.entete-panneau#entete-panneau` (le menu) |
| — | `<button class="bascule-theme" hidden aria-label="…" data-libelle-sombre="…" data-libelle-clair="…">` (textes `commun.theme.*`) |
| — | `<button class="bouton-menu" hidden aria-expanded="false" aria-controls="entete-panneau">` + texte `commun.navigation.menu` |

**`app/views/partials/menu.php`** — même calcul des entrées et de l'entrée active ; les liens de chaque zone sont préparés dans `$liens['principal' | 'admin' | 'compte']`, puis :

| Avant | Après |
|---|---|
| `nav.menu.menu-principal` | `nav.nav-groupe.nav-principale` (même `aria-label`) |
| `nav.menu.menu-admin` | `nav.nav-groupe.nav-admin` avec un titre visible `p.nav-titre#titre-nav-admin` (« Administration ») relié par `aria-labelledby` |
| `nav.menu.menu-compte` (connecté) : liens, `li.menu-utilisateur`, `li` > formulaire | `div.nav-pied` > `nav.nav-groupe.nav-compte` : titre `p.nav-titre#titre-nav-compte` (« Mon compte »), `p.menu-utilisateur`, liste des liens, `form.menu-deconnexion` (même action, `csrf_field()`, même bouton) |
| `nav.menu.menu-compte` (visiteur) | `div.nav-pied` > `nav.nav-groupe.nav-visiteur` (Connexion, Inscription ; même `aria-label`) |

**`app/lang/fr/commun.php` et `en/commun.php`** — clés ajoutées : `navigation.menu` (« Menu »), `theme.basculer`, `theme.vers_sombre`, `theme.vers_clair`.

---

## 5. Mise en page

| Classe | Rôle |
|---|---|
| `.lien-evitement` | « Aller au contenu », visible au clavier |
| `.fil-ariane` | fil d'Ariane discret au-dessus du titre |
| `.principal`, `.pied` | contenu (110 rem max, donc toute la largeur disponible jusqu'à ~2 100 px d'écran, aligné à gauche à côté de la colonne), pied |
| `.introduction` | chapeau sous le titre, en Newsreader 22 px |
| `.lien-retour` | « ‹ Retour à la liste » |
| `.visuellement-cache` | masqué à l'écran, lu par les lecteurs d'écran |
| panneau (automatique) | `.tableau-conteneur`, `.filtres`, `.chiffres-cles`, `.graphique`, `.fiche-infos`, chaque `.carte`, `.liste-notifications`, `.etat-vide` reçoivent fond blanc, filet et rayon de 10 px ; un `.tableau` posé sans `.tableau-conteneur` devient lui-même un panneau (UI-02) |

**Règles de largeur.** La colonne de contenu remplit l'espace à droite de la colonne latérale (plafond `--largeur-contenu` = 110 rem / 1 760 px, marges `--marge-page` comprises en plus) : tableaux, cartes, chiffres clés, barre de filtres, messages et pied s'étirent. Ce qui ne doit pas s'étirer garde sa propre mesure :
- texte courant (`p`, chapeau, `.aide`, note de source) : `--largeur-lecture` (66 ch) ;
- formulaires seuls (`.formulaire`, `.recapitulatif-erreurs`) et fiche d'informations (`.fiche-infos`) : 38 rem ; recherche rapide : 40 rem ;
- champs de la barre de filtres : 26 rem max chacun (la barre grandit, pas les champs) ;
- grille `.cartes` : colonnes de 18 rem min, 22 rem min à partir de 1 600 px d'écran (4 colonnes à 1 920 px au lieu de 5 étroites).

**Rythme vertical (UI-02).** Une `.fiche-infos` seule (profil, fiche utilisateur) garde 32 px sous elle avant le formulaire ou la section suivante (0 dans `.fiche`, où la grille espace). Une `.aide` posée seule (enfant direct de `.principal`, d'une `section` ou d'un `form`) prend la marge d'un paragraphe (16 px) ; dans un `.champ` elle reste collée au champ.

## 6. Boutons

| Classe | Usage |
|---|---|
| `.bouton` (ou `.bouton-principal`) | action principale : encre pleine (clair), laiton (sombre) ; **une seule par zone** |
| `.bouton-secondaire` | autres actions : fond blanc, filet |
| `.bouton-danger` | supprimer : contour rouge ; **plein** quand c'est l'envoi d'un formulaire de confirmation |
| `.actions` | rangée de boutons (pleine largeur sur mobile) |
| `form[aria-busy="true"]` | envoi en cours (posé par `formulaire.js`) : indicateur tournant dans le bouton |

## 7. Formulaires

```html
<div class="recapitulatif-erreurs" role="alert">…liens vers les champs…</div>
<form method="post" class="formulaire form-anti-double">
  <p class="aide">Les champs marqués d'une * sont obligatoires.</p>
  <fieldset>
    <legend>Informations</legend>
    <div class="champ">
      <label for="titre">Titre *</label>
      <input id="titre" name="titre" aria-invalid="true" aria-describedby="erreur-titre">
      <p class="erreur-champ" id="erreur-titre">Le champ « Titre » est obligatoire.</p>
    </div>
  </fieldset>
  <div class="actions">…</div>
</form>
```

| Classe | Rôle |
|---|---|
| `.formulaire` | formulaire principal (38 rem max) |
| `.champ`, `.champ-case` | libellé + champ ; case + libellé sur une ligne (une `.champ-aide` dans `.champ-case` passe dessous, alignée sur le libellé) |
| `.aide` (ou `.champ-aide`) | aide sous le champ |
| `.erreur-champ` (ou `.champ-erreur`) | erreur sous le champ : icône + texte rouge en gras |
| `[aria-invalid="true"]` | bordure rouge de 2 px |
| `fieldset` + `legend` | section : titre en Newsreader sur un filet |
| `.recapitulatif-erreurs` | encadré rouge pâle avec icône, en haut |
| `.filtres` | panneau-barre d'outils au-dessus d'une liste |
| `.formulaire-ligne`, `.recherche-rapide` | petit formulaire sur une ligne ; s'il contient des `.champ` (catégories), le bouton s'aligne sur le bas du champ |
| `.recherche-etat`, `.recherche-erreur` | message de la recherche instantanée |

## 8. Messages

| Classe | Rôle |
|---|---|
| `.flash` + `.flash-succes` / `-erreur` / `-info` | panneau blanc : icône d'état, libellé coloré, texte, fermer (le glyphe de la vue est remplacé par l'icône) |
| `.alerte` + `.alerte-info` / `-attention` / `-erreur` / `-succes` | fond teinté + icône d'état à gauche (un `<span aria-hidden>` ⚠ en tête est masqué) ; `-succes` : « Paramètres enregistrés » |
| `.bandeau-verification` | « Confirmez votre adresse e-mail » : texte et bouton sur une ligne |
| `.alerte.hors-ligne` (+ `.hors-ligne-texte`), `.alerte.saisie-recuperee` | perte de connexion (`partials/hors_ligne.php`, UI-04) : l'alerte « attention » habituelle, texte à gauche et « Réessayer l'envoi » (bouton secondaire) à droite, dessous sous 640 px ; « saisie récupérée » = une simple `.alerte-succes`. Cachés par `hidden` tant que `formulaire.js` ne les montre pas ; masqués à l'impression |
| `.etat-vide` (+ `-titre`, `-texte`) | panneau avec l'icône de livre ouvert, message, action ; titre seul (texte vide, pas d'action) : panneau plus bas, sur une ligne |
| `.annulation` | bandeau couleur de la colonne « Livre mis à la corbeille — Annuler » |
| `.consequences` | conséquences listées avant une confirmation |

## 9. Badges

| Classe | Usage | Repère sans couleur |
|---|---|---|
| `.badge-succes` / `.badge-publie` | disponible, actif | le texte |
| `.badge-attention` / `.badge-retard` | indisponible, en retard, e-mail non vérifié | le texte |
| `.badge-danger` | erreur, retard grave | le texte |
| `.badge-brouillon` | brouillon | texte + **contour en tirets** |
| `.badge-neutre` / `.badge-role` | rendu, terminé, rôle | le texte |
| `.badge-demande-<statut>` (UI-03) | statut d'une demande, posé par `demandes/_badge.php` : envoyée = neutre, prête à retirer = attention, retirée = succès, annulée = **contour plein** sans fond, texte atténué | le texte (+ contour pour annulée ; le tiret reste réservé au brouillon) |

## 10. Tableaux

Le tableau vit dans son panneau (`.tableau-conteneur`, ou le tableau lui-même s'il est posé sans conteneur) : en-tête sur fond teinté en petit texte, filets fins, titre du livre en Newsreader (`.titre-livre` donne la même voix à un lien de titre où qu'il soit). Sous 640 px, `.tableau-cartes` transforme chaque ligne en notice (chaque `td` porte `data-label`) : libellé à gauche, valeurs à droite sur une ligne (« Renommer · Supprimer », badge), une `.aide` passe dessous, alignée sur la valeur. `.tri` / `.tri-actif` + `aria-sort` pour les colonnes triables ; `.tableau-donnees` pour les données d'un graphique (chiffres à droite).

## 11. Pagination

`.pagination-zone`, `.pagination-resume`, `.pagination` ; page courante `[aria-current="page"]` en bouton principal, lien inactif `[aria-disabled="true"]`. Cibles de 40 px.

## 12. Livres

| Classe | Rôle |
|---|---|
| `.fiche` (+ `.disposition-detail`, UI-05) | notice et actions en colonne à gauche, résumé et historique à droite (≥ 1 200 px ; empilés dessous) — voir § 16 |
| `.fiche-infos` (`<dl>`) | panneau : libellé atténué → valeur, filets fins |
| `.fiche-resume` | résumé en Newsreader 19 px |
| `.historique-liste` | historique (dates atténuées, filets) |
| `.cartes` + `.carte`, `.carte-titre`, `.carte-texte` | derniers livres (accueil), emprunts en cours (tableau de bord) : une grille de notices séparées de 16 px, **chaque carte est un panneau** (UI-02 : plus de cases vides quand la dernière rangée est incomplète) ; l'état (dernier élément) se range en bas de la carte |

## 13. Tableau de bord

| Classe | Rôle |
|---|---|
| `.chiffres-cles`, `.chiffre-cle` | un panneau divisé par des filets ; libellé au-dessus, nombre en Hanken Grotesk 36 px (sur mobile : une ligne par chiffre, nombre à droite) |
| `.chiffre-cle-attention` | chiffre qui demande une action : nombre et libellé en rouge |
| `.source` | date et source des données |
| `.graphiques`, `.graphique` | un panneau par graphique |
| `.prochain-retour` | phrase mise en avant (Newsreader) |
| `.cloche`, `.cloche-compteur` | lien « Notifications » de la colonne et son compteur de non lues : plaque de laiton, chiffres tabulaires, rangée au bord droit du lien |
| `.liste-notifications`, `.notification`, `.notification-non-lue`, `.notification-message` | un panneau, une ligne par notification (message, date, bouton à droite ; empilés sous 640 px) ; non lue : fond à peine teinté de laiton + badge « Nouvelle » + message en gras (pas de barre colorée sur le bord) |
| `.chiffre-cle` sans lien | même empilement (libellé au-dessus du nombre) que les chiffres cliquables |

**Graphiques (Chart.js).** Le CSS ne peut pas colorer un `<canvas>`. Les couleurs sont dans `--c-graphique` (barres : bronze en clair, laiton en sombre ; `-1` à `-3` pour plusieurs séries), `--c-graphique-grille`, `--c-graphique-texte` ; le script doit les relire au chargement **et à chaque changement de thème** (`data-theme` sur `<html>` ou réglage du système).

## 13 bis. Demandes d'emprunt (UI-03)

Pages : `/panier` (Ma sélection), `/mes-demandes`, `/admin/demandes`, `/demandes/@id` (bordereau). Aucun balisage modifié : tout passe par les classes déjà écrites dans les vues.

**Colonne.** `/panier` → `--icone-selection`, `/mes-demandes` → `--icone-demandes`, `/admin/demandes` → `--icone-courrier`. Le lien « Ma sélection » porte `.cloche` : son compteur `.cloche-compteur` (livres dans la sélection) se range au bord droit comme celui des notifications.

| Classe | Rôle |
|---|---|
| `.chapeau` | chapeau d'une page qui explique un parcours : Newsreader 19 px atténué, 66 ch (plus petit que `.introduction`, le texte est long) |
| `ol.etapes-demande`, `.etape-active` | les 3 étapes : numéro dans un cercle (compteur CSS), filet fin jusqu'à l'étape suivante, sur une ligne (48 rem max) ; empilées sous 640 px. L'étape en cours : numéro **plein** (couleur du bouton principal) + libellé en gras — repérable sans la couleur |
| `.compteur-engages` | aide en chiffres tabulaires (« 5 livre(s) sur 5 : … ») |
| `.envoi-demande` | bouton « Envoyer la demande » et, à côté, son aide ; l'alerte « vérifiez votre e-mail » prend toute la ligne ; bouton pleine largeur sous 640 px |
| `article.bordereau` | la fiche d'une demande. ≥ 1 200 px (UI-05, 1 400 avant) : notice (26 rem) à gauche, alerte d'état puis suivi à droite, livres dessous ; en dessous, tout s'empile dans l'ordre du HTML |
| `.bordereau-entete`, `.bordereau-type` | « Bordereau de demande d'emprunt · n° 3 » en petit texte atténué + badge de statut, sur une ligne sous le titre |
| `.bordereau-message` | l'alerte d'état, 38 rem max (alignée sur la notice) |
| `.bordereau .fiche-infos` | libellés sur 11 rem (8,5 rem sous 640 px) : « Dernière mise à jour » ne touche plus la valeur ; une `.aide` dans un `dd` (e-mail du lecteur) passe sous la valeur |
| `ol.suivi-demande`, `li.suivi-etape.suivi-<statut>` | ligne de temps verticale : pastille de 11 px sur un filet vertical, date (13 px, atténuée) au-dessus, statut en gras + « par … » ; la **dernière** étape (état actuel) a sa pastille pleine, les précédentes sont évidées. Couleur de pastille : envoyée = neutre, prête = attention, retirée = succès, annulée = danger (le texte dit toujours le statut) |
| `.suivi-motif` | motif d'annulation, en Newsreader italique, sous l'étape |
| `.actions-demande` | rangée de boutons (préparer / remettre / imprimer), 32 px sous le bordereau |
| `form.annulation-demande` | zone à part, sous un filet ; le bouton danger reste **en contour** (on est dans une fiche, § 6), même s'il envoie le formulaire |

**Tableaux.** Un en-tête triable écrit comme simple lien (`th[aria-sort] > a`, flèche ▲▼ dans le texte, liste admin) prend la voix de `.tri` : couleur de l'en-tête, pas de soulignement (sauf au survol), colonne triée à l'encre. Sous 640 px, une `.aide` seule dans une cellule (« Pas encore remis ») reste à côté du libellé au lieu de passer à la ligne.

**Filtres avec une période** (`.filtres` qui contient un `input[type=date]` : journal, demandes) : champs de 9 rem de base pour que « du » et « au » restent sur la même rangée dès 1 280 px (le bouton passe dessous si la place manque) ; sous 640 px, les autres champs prennent toute la largeur et les deux dates se partagent une rangée. Le champ date est calé à 44 px (Chromium l'agrandissait de 2 px, les libellés n'étaient plus alignés).

**Impression** (`@media print`, bouton « Imprimer le bordereau » → `impression.js`). Toutes les pages : colonne, pied, fil d'Ariane, filtres, actions, pagination, messages flash, bandeau de vérification et barre Tracy (`[id^='tracy-']`) masqués ; jetons forcés en noir sur blanc quel que soit le thème. Page d'une demande : seuls le `h1` et l'`article.bordereau` s'impriment (alerte d'état et formulaire d'annulation masqués) ; pas de boîtes, des filets noirs au-dessus et au-dessous de la notice et du tableau (un registre), badges en contour noir, pastilles du suivi imprimées (`print-color-adjust: exact`), lignes non coupées entre deux pages ; marges `@page` 16 × 14 mm.

Captures : `../app-fondamental-captures-design/ui03-*` (1 920 et 375 px, clair / sombre ; 1 280 px pour le journal et une demande ; `ui03-demande-3-impression.pdf` et `ui03-demande-4-impression-admin.pdf` ; `ui03-avant-*` = état avant UI-03).

## 13 ter. Hors ligne, alertes du tableau de bord, filtre « Disponibilité » (UI-04)

CSS seul, aucun balisage modifié.

- **`[hidden]` gagne toujours** (règle de base `display: none !important`) : sans elle, une classe qui donne un `display` (`.bouton` en `inline-flex`, `.hors-ligne` en `flex`) faisait réapparaître un élément caché, par exemple le bouton « Réessayer » avant le retour du réseau.
- **Bandeau hors ligne** : voir § 8. Le bouton (36 px) déborde de 4 px dans la marge intérieure pour que l'alerte garde sa hauteur d'une ligne et reste alignée sur l'icône.
- **Deux alertes de suite** (retards puis stock bas, tableau de bord admin) : rien à ajouter, la marge basse de `.alerte` (24 px) les sépare ; chacune garde son fond teinté et son filet, pas de barre sur le bord.
- **Filtre « Disponibilité »** du catalogue : c'est désormais un `select` dans un `.champ` ordinaire ; la règle `.filtres .champ-case` (case « Disponibles uniquement ») est retirée, `.champ-case` ne sert plus que dans les formulaires (statut d'un livre, paramètres). Vérifié à 1 920 px (tout sur une rangée), 1 280 px (4 champs alignés, « Rechercher » sur la rangée suivante, comme avant) et 375 px (empilé).

Captures : `../app-fondamental-captures-design/ui04-*` (tableau de bord admin, catalogue, bandeau hors ligne sur « Ajouter un livre » ; 1 920 et 375 px, clair / sombre).

 (WCAG 2.1 — AA : 4,5:1 texte, 3:1 éléments graphiques)

| Paire | Clair | Sombre |
|---|---|---|
| Texte / fond | 15,49 | 14,68 |
| Texte atténué / fond · / panneau · / survol | 5,96 · 6,61 · 5,66 | 6,91 · 6,35 · 5,85 |
| Lien / fond · / panneau | 5,33 · 5,91 | 9,22 · 8,48 |
| Bouton principal | 17,18 | 9,22 |
| Bouton danger plein | 7,37 | 8,85 |
| Colonne : texte · atténué · page courante | 11,77 · 6,44 · 9,88 | 12,82 · 6,43 · 11,17 |
| Laiton / colonne (icône active, 3:1) | 7,87 | 9,83 |
| Erreur / fond erreur · / panneau | 6,46 · 7,37 | 7,93 · 8,14 |
| Succès · attention · info · neutre (texte / fond) | 5,94 · 6,04 · 7,29 · 8,05 | 8,55 · 9,02 · 8,75 · 9,12 |
| Bordure des champs / panneau (3:1) | 3,65 | 3,55 |
| Badge « Annulée » (atténué / fond) | 5,96 | 6,91 |
| Numéro d'étape actif (bouton principal) · inactif (atténué / panneau) | 17,18 · 6,61 | 9,22 · 6,35 |

## 15. Suggestions pour les vues (à faire par le propriétaire du fichier)

| Fichier | Propriétaire | Suggestion |
|---|---|---|
| `public/assets/js/tableau-de-bord.js` | Tahina | **prioritaire** (toujours à faire après UI-02) : les barres sont dans le bleu clair par défaut de Chart.js, qui jure avec le laiton. Lire les jetons avec `getComputedStyle(document.documentElement).getPropertyValue('--c-graphique').trim()` (barres), `--c-graphique-grille` (`grid.color`, `border.color`), `--c-graphique-texte` (`ticks.color`) en créant le graphique ; garder les graphiques dans un tableau et, sur `MutationObserver` (`attributeFilter: ['data-theme']` sur `<html>`) et sur `matchMedia('(prefers-color-scheme: dark)')` `change`, réaffecter ces couleurs puis `graphique.update()` ; `Chart.defaults.font.family = "'Hanken Grotesk', system-ui, sans-serif"`. Correctif testé dans une copie (rendu laiton en sombre, bronze en clair, bascule en direct). |
| `app/views/erreurs/403.php`, `404.php`, `500.php` | Ayman | **fait en UI-02** : `theme.js`, `meta color-scheme` et polices comme `layout.php`. |
| `app/views/dashboard/utilisateur.php`, `admin/utilisateurs/fiche.php`, `emprunts/admin_liste.php` | Tahina / Ayman | un même statut n'a pas la même étiquette partout : « En cours » est `badge-succes` (vert) dans le tableau de bord et la fiche utilisateur, `badge-neutre` dans « Mes emprunts » et la liste admin ; « Rendu » est `badge-neutre` ici, `badge-succes` là. Proposition : en cours = `badge-neutre`, en retard = `badge-retard`, rendu = `badge-succes`, partout. |
| `app/views/dashboard/admin.php`, `utilisateur.php` | Tahina | les `<span aria-hidden="true">⚠</span>` des alertes peuvent être retirés (l'icône est dessinée par le CSS). |
| `app/views/admin/utilisateurs/liste.php`, `fiche.php` | Tahina | afficher le rôle dans `<span class="badge badge-role">`. |
| `app/views/dashboard/admin.php` (période) | Tahina | envelopper chaque paire libellé + champ dans un `<span>` pour que « Du » / « Au » ne se séparent pas de leur champ sur mobile. |

---

## 16. Disposition des écrans (UI-05)

**Pourquoi.** Retour d'Ayman : il n'aimait pas « la disposition des écrans » ni « l'espace ». Diagnostic sur les captures `layout-avant-*` (31 écrans, 1 920 / 1 366 / 375 px, clair / sombre) :

| Type d'écran | Problème constaté |
|---|---|
| tous | en-tête de page (fil d'Ariane + h1 40 px + marges) ≈ 150 px avant le contenu ; « ‹ Retour à la liste » ajoutait une ligne entière sous le titre |
| fiche (livre, utilisateur, demande) | notice à gauche, résumé flottant, **boutons sous la grille**, historique encore dessous : infos et actions éloignées ; fiche utilisateur entièrement empilée sur 38 rem |
| formulaire | une colonne de 38 rem seule sur le papier (livre : 1 500 px de haut ; profil : 3 formulaires empilés sur 1 800 px), grand vide à côté |
| connexion, inscription | formulaire collé en haut à gauche, rien n'ancre la page |
| tableau de bord | 2 ou 3 chiffres étirés sur 1 600 px (cases de 800 px) ; « Période » et « Raccourcis » = un grand titre pour une seule rangée ; graphiques écrasés (le CSS forçait la largeur et une hauteur maximale sur le canvas de Chart.js) |
| liste | barre de filtres et lignes un peu trop aérées (≈ 52 px) ; catégories : 3 colonnes étirées sur toute la largeur |
| mobile | correct (tableaux en notices) : conservé |

**Le système.** Même identité (couleurs, polices, colonne latérale) ; seules la disposition et l'espace changent. Tout est dans la section « 12 ter » de `app.css`, avec les jetons d'espacement existants. Trois paliers : < 640 px (téléphone), 1 024 px (la colonne latérale apparaît), **1 200 px** (les dispositions à deux colonnes s'ouvrent).

| Type | Règle |
|---|---|
| **En-tête de page** | h1 36 px, marge 24 ; `.principal` commence à 24 px ; fil d'Ariane à 8 px du titre. ≥ 1 024 px, le paragraphe qui ne contient que `.lien-retour` passe **en haut à droite, sur la ligne du fil d'Ariane** (le fil réserve 16 rem à droite). Une section placée juste sous le h1 n'ajoute pas un second blanc. Sections : h2 à 40 px (48 avant). |
| **Fiche** — `.disposition-detail` > `.detail-cote` + `.detail-principal` | ≥ 1 200 px : colonne de 22 rem à gauche (la notice `.fiche-infos`, puis les actions juste dessous : l'action principale sur toute la largeur), contenu à droite (résumé, historique ; emprunts, livres en colonnes, historique). Titres de section des deux colonnes en 20 px ; le premier élément de chaque colonne est aligné en haut. Dessous : empilé dans l'ordre du HTML (notice, actions, puis le reste), la colonne gardant 38 rem. |
| **Bordereau** (CSS seul) | ≥ 1 200 px : notice 26 rem à gauche, alerte d'état puis suivi à droite (rangées `auto auto 1fr` : la hauteur de la notice ne crée pas de trou entre l'alerte et le suivi), livres dessous ; la zone d'annulation tient sur une rangée (motif │ bouton, aide dessous). Les boutons restent sous le bordereau (le HTML les place hors de l'`article`). |
| **Formulaire seul** | enfant direct de `.principal`, sans fieldset : panneau de 40 rem (paramètres, renommer une catégorie…). |
| **Formulaire en sections** (livre) | chaque `fieldset` est un panneau ; sa légende **flotte** (elle devient un enfant ordinaire, donc reste dans le panneau au lieu de couper la bordure). ≥ 1 200 px : grille *Informations* à gauche │ *Classement*, *Exemplaires* et les boutons dans une colonne de 18–24 rem à droite (rangées `auto auto auto 1fr`), 76 rem max — le schéma « contenu + panneau de publication » des éditeurs. |
| **Plusieurs formulaires** — `.grille-sections` (profil) | panneaux côte à côte (`auto-fit`, 24 rem min : 3 colonnes à 1 920, 2 à 1 366, 1 sur téléphone), même hauteur, boutons alignés en bas ; la notice du compte perd sa boîte (déjà dans un panneau). |
| **Connexion, inscription, mot de passe oublié, réinitialisation ; pages d'erreur** | colonne de 30 rem **centrée** dans l'espace de contenu, 64 px sous le haut (≥ 1 024 px), formulaire en panneau, boutons sur toute la largeur. Sélection par `:has(> form[action=…])` : aucune classe dans les vues. |
| **Tableau de bord** | admin : la bande de chiffres reste pleine largeur. Section qui a des chiffres **et** une liste (lecteur, auteur) ≥ 1 200 px : grille, chiffres en colonne de 17 rem à gauche (libellé à gauche, nombre à droite, comme sur mobile), contenu à droite. Section faite d'un titre et d'une seule rangée (*Période*, *Raccourcis*) : une barre d'une ligne (titre 20 px + champs ou boutons). Graphiques : la taille est laissée à Chart.js (`responsive`, 2:1). |
| **Liste** | barre de filtres 16 × 24 px, écarts 12 / 16 ; cellules 10 px en hauteur (≈ 46 px par ligne). Catégories ≥ 1 200 px : formulaire d'ajout en panneau de 20 rem à gauche, tableau à droite. Notifications : résumé à gauche, « Tout marquer comme lu » à droite. Accueil ≥ 1 200 px : recherche et boutons sur une rangée (« Parcourir le catalogue » y prend l'aspect secondaire : une seule action pleine par rangée). |

**Files de travail (demandes, emprunts — balisage de FIX-10).**

| Classe | Rôle |
|---|---|
| `nav.onglets`, `a.onglet`, `[aria-current="page"]` | bande d'onglets de registre : filet en bas (ombre intérieure, pour que la bande puisse défiler), l'onglet courant est une fiche blanche bordée posée dessus, texte à l'encre en gras ; les autres en texte atténué, fond teinté au survol. Cibles de 44 px. Sur téléphone, la bande défile **à l'intérieur d'elle-même** (`overflow-x: auto`), jamais la page. |
| `.onglet-compteur` (+ `-nouveau`, `-alerte`) | compteur en plaque neutre ; « Nouvelles » > 0 : plaque de laiton (comme les compteurs de la colonne) ; « En retard » > 0 : rouge pâle |
| `.aide-onglet` | aide sous la bande, collée à elle |
| `tr.demande-nouvelle` | demande jamais ouverte : fond laiton à 10 %, texte en gras, badge `.badge-nouvelle` — **pas de barre colorée sur le bord** |
| `.badge-nouvelle` | laiton plein, texte encre (7,87:1 clair, 9,03:1 sombre) — le seul badge plein de l'appli, donc repérable sans lire |
| `tr.demande-a-retirer` (Mes demandes) | le lecteur doit passer au comptoir : fond « attention » pâle, texte en gras |

Sur téléphone (`.tableau-cartes`), les libellés des lignes mises en avant restent en graisse normale (seules les valeurs passent en gras).

**Balisage modifié (UI-05, aucune logique, aucun texte).**

| Fichier | Changement |
|---|---|
| `app/views/livres/fiche.php` | `div.fiche` → `div.fiche.disposition-detail` > `div.detail-cote` (la `dl.fiche-infos` + le bloc `.actions`, déplacé dedans avec sa condition) + `div.detail-principal` (la section résumé + la section historique, déplacée dedans avec sa condition). Ordre du HTML : notice, actions, résumé, historique. |
| `app/views/admin/utilisateurs/fiche.php` | ajout de `div.disposition-detail` > `div.detail-cote` (la `dl` + la section « Gestion du compte ») et `div.detail-principal` (emprunts, livres, historique). Rien déplacé. |
| `app/views/profil/index.php` | les trois sections enveloppées dans `div.grille-sections`. |

Les vues des demandes et des emprunts (`demandes/*`, `emprunts/admin_liste.php`) ne sont pas modifiées : tout passe par leurs classes.

**Vérifié** : aucun défilement horizontal aux 31 écrans × 3 largeurs (script de capture : `scrollWidth − innerWidth`), clair et sombre ; focus, cibles et contrastes inchangés (couleurs existantes ; nouvelles paires : texte encre sur laiton 7,87 (clair) · 9,03 (sombre) ; sur fond laiton 10 %, texte atténué 6,15 · 5,22 et lien 5,49 · 6,96 ; lien sur fond « à retirer » 5,38 · 8,01). Captures : `../app-fondamental-captures-design/layout-avant-*` et `layout-apres-*` (1 920, 1 366, 375 px ; clair, sombre).

