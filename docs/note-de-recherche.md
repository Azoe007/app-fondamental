# Note de recherche — Bibliothèque (app-fondamental)

Une réponse courte par piste du cahier des charges, avec ce qu'on en a fait dans le projet et les sources consultées.
Contexte choisi : une bibliothèque (client = lecteur, produit = livre, commande = demande d'emprunt).

---

## 1. Fonctionnalités

### Authentification

**Comment stocker un mot de passe en sécurité ?**
Jamais en clair ni avec un simple hachage rapide (MD5, SHA-1) : on utilise un algorithme lent et salé, fait exprès
pour résister aux essais en masse (Argon2id, bcrypt). En PHP, `password_hash()` choisit l'algorithme et le sel tout seul,
et `password_verify()` compare. Chez nous : `password_hash(..., PASSWORD_DEFAULT)` (bcrypt), et une vérification faite
même quand le compte n'existe pas, pour que la réponse prenne le même temps.
Sources : [OWASP — Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html) ·
[php.net — password_hash](https://www.php.net/manual/fr/function.password-hash.php)

**Session ou jeton : quelle différence ?**
Avec une session, le serveur garde l'état (qui est connecté) et le navigateur n'a qu'un identifiant dans un cookie ;
on peut la couper côté serveur à tout moment. Avec un jeton autoporté (JWT), toutes les infos sont dans le jeton signé,
le serveur ne garde rien, mais on ne peut pas facilement l'annuler avant son expiration. Pour une application web
classique rendue par le serveur comme la nôtre, la session est plus simple et plus sûre : cookie `HttpOnly`,
`SameSite=Lax`, nouvel identifiant à la connexion, et `session_version` pour déconnecter les autres appareils.
Sources : [OWASP — Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) ·
[RFC 7519 — JSON Web Token](https://www.rfc-editor.org/rfc/rfc7519)

### Autorisation

**Authentification et autorisation : quelle différence ?**
L'authentification répond à « qui es-tu ? » (connexion), l'autorisation à « as-tu le droit de faire ça ? » (rôle,
propriétaire de la donnée). On peut être bien connecté et quand même ne pas avoir le droit : chez nous un lecteur
connecté reçoit 403 sur `/admin/demandes`.
Source : [OWASP — Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

**Où vérifier les droits ?**
Toujours côté serveur, sur chaque route, et pas seulement en cachant un bouton : quelqu'un peut taper l'adresse ou
envoyer le formulaire à la main. Chez nous : des middlewares (connecté, rôle) sur les groupes de routes, puis `Policy`
dans le contrôleur pour les règles fines (auteur du livre, lecteur de la demande). Un script (`audit_routes.php`)
appelle chaque route avec les 4 profils pour le vérifier.
Source : [OWASP Top 10 — A01 Broken Access Control](https://owasp.org/Top10/A01_2021-Broken_Access_Control/)

### Navigation

**Que désigne une route ?**
C'est l'association entre une méthode HTTP et une adresse (par exemple `GET /livres/12`) et le code qui y répond.
Une route peut avoir des paramètres (`@id:[0-9]+`) et des middlewares. Une adresse par écran permet de partager un lien
et de revenir en arrière sans perdre le contexte.
Source : [Flight PHP — Routing](https://docs.flightphp.com/learn/routing)

**Comment traiter une adresse inexistante ?**
Répondre avec le code HTTP 404 et une vraie page qui explique et propose de repartir (accueil, catalogue), dans le même
style que le site, sans détail technique. Chez nous : `notFound` de Flight et `abort(404)` dans les contrôleurs.
Source : [MDN — 404 Not Found](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404)

### Liste

**Pagination côté client ou côté serveur ?**
Côté client, on charge tout puis on découpe dans le navigateur : simple, mais lent dès qu'il y a beaucoup de lignes.
Côté serveur, la base ne renvoie qu'une page (`LIMIT … OFFSET …`) et le nombre total : c'est ce qu'on a fait,
le catalogue reste rapide même avec 100 000 livres.
Source : [SQLite — clause LIMIT/OFFSET](https://www.sqlite.org/lang_select.html#the_limit_clause)

**Comment trier et filtrer sans tout charger ?**
On fait faire le travail à la base : `WHERE` avec des paramètres préparés pour les filtres, `ORDER BY` sur une colonne
choisie dans une liste autorisée (jamais la valeur brute de l'URL), et des index sur les colonnes triées et filtrées.
Les filtres restent dans l'adresse (formulaire en GET).
Source : [SQLite — Query Planning (index)](https://www.sqlite.org/queryplanner.html)

### Détail

**En quoi consiste le problème N+1 ?**
On fait une requête pour la liste, puis une requête de plus pour chaque ligne (par exemple une par livre d'une demande) :
avec 50 lignes, 51 requêtes. La solution est de récupérer les données liées en une fois avec des jointures. Chez nous,
la fiche d'une demande charge tous ses livres, leur catégorie, leur auteur et l'emprunt lié en une seule requête.
Source : [Rails Guides — Eager Loading Associations (N+1)](https://guides.rubyonrails.org/active_record_querying.html#eager-loading-associations)

**Comment réagir à un identifiant inexistant ?**
Répondre 404, sans dire si l'élément existe ailleurs. On répond aussi 404 (et pas 403) quand l'élément existe mais
appartient à quelqu'un d'autre, pour ne pas révéler son existence : c'est le cas pour la demande d'un autre lecteur.
Source : [RFC 9110 — 404 Not Found](https://www.rfc-editor.org/rfc/rfc9110#name-404-not-found)

### Formulaire

**Où valider les données ?**
Côté serveur obligatoirement, parce que le navigateur peut être contourné ; côté client seulement en plus, pour le
confort (attributs `required`, `maxlength`). On ne garde que les champs attendus (liste autorisée) : un champ « role »
ajouté à la main dans le formulaire du profil est ignoré.
Source : [OWASP — Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html)

**Comment éviter le double envoi ?**
Plusieurs barrières : le bouton se désactive au premier clic, le serveur redirige après chaque POST (PRG) pour que le
rafraîchissement ne renvoie rien, et les actions vérifient « déjà fait » (livre déjà dans la sélection, demande déjà
remise : le `UPDATE … WHERE statut = ancien` ne change rien la deuxième fois).
Source : [Wikipédia — Post/Redirect/Get](https://fr.wikipedia.org/wiki/Post-redirect-get)

### Suppression

**Suppression logique ou définitive ?**
La suppression logique remplit une date (`supprime_le`) au lieu d'effacer : on peut annuler, restaurer et garder
l'historique. La définitive efface vraiment la ligne. Chez nous : logique pour tout le monde (corbeille), définitive
réservée à l'admin et refusée si le livre a un historique d'emprunts ou de demandes.
Source : [SQLite — Foreign Key Support (actions ON DELETE)](https://www.sqlite.org/foreignkeys.html)

**Que devient une donnée liée ?**
On choisit pour chaque lien : bloquer (`RESTRICT` : une catégorie avec des livres ne se supprime pas), supprimer avec
(`CASCADE` : les lignes d'une demande, les jetons d'un compte), ou garder sans le lien (`SET NULL` : le journal garde
l'action même si le compte disparaît). Il faut aussi activer `PRAGMA foreign_keys = ON` dans SQLite.
Source : [SQLite — Foreign Key Support](https://www.sqlite.org/foreignkeys.html)

### Tableau de bord

**Quels indicateurs pour ce métier ?**
Pour une bibliothèque : emprunts en cours, retards, livres disponibles, livres sans aucun exemplaire libre (stock bas),
emprunts par mois et catégories les plus empruntées. La norme ISO 11620 liste des indicateurs de performance des
bibliothèques du même type (taux de rotation, disponibilité des documents).
Source : [ISO 11620 — Indicateurs de performance des bibliothèques](https://www.iso.org/standard/56755.html)

**Quel graphique pour quelle donnée ?**
Une évolution dans le temps : barres ou courbe ; une comparaison entre catégories : barres horizontales triées ;
une part d'un tout : rarement un camembert, plutôt des barres. On a choisi des barres partant de zéro, avec le tableau
des valeurs en secours si le graphique ne charge pas.
Source : [Financial Times — Visual Vocabulary](https://github.com/Financial-Times/chart-doctor/tree/main/visual-vocabulary)

### Profil et paramètres

**Quelles modifications demandent une vérification supplémentaire ?**
Celles qui permettent de prendre le contrôle du compte : changer le mot de passe (on demande l'ancien) et changer
l'adresse e-mail (mot de passe + lien envoyé à la NOUVELLE adresse, l'ancienne reste active jusqu'au clic et reçoit
une information). Le rôle ne se change jamais depuis le profil.
Source : [OWASP — Authentication Cheat Sheet (re-authentication)](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)

### Retour utilisateur

**Quels états prévoir pour chaque écran ?**
Au minimum : chargement, liste vide (avec une consigne pour en sortir), erreur, succès, et pour les formulaires :
erreur par champ. On ajoute aussi la perte de connexion (bandeau, saisie gardée, bouton « Réessayer »).
Source : [Nielsen Norman Group — Empty States](https://www.nngroup.com/articles/empty-state-interface-design/)

**Comment présenter une erreur sans détail technique ?**
Dire ce qui s'est passé et quoi faire ensuite, en langage simple, près du champ concerné ; jamais de trace ni de
requête SQL. Le détail va dans les journaux du serveur (Tracy en mode production).
Sources : [Nielsen Norman Group — Error Message Guidelines](https://www.nngroup.com/articles/error-message-guidelines/) ·
[OWASP — Error Handling Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html)

---

## 2. Design d'interface

**Que désigne un persona ?**
Un portrait fictif mais basé sur de vrais besoins d'un type d'utilisateur (ses buts, ses contraintes). Le nôtre :
une étudiante qui veut savoir vite si un livre est disponible et le réserver depuis son téléphone, et un bibliothécaire
qui prépare les demandes à l'accueil.
Source : [Nielsen Norman Group — Personas](https://www.nngroup.com/articles/persona/)

**Que désigne un parcours utilisateur ?**
La suite d'étapes qu'une personne suit pour atteindre un but, avec ce qu'elle fait et ressent à chaque étape.
Notre parcours principal : chercher un livre → l'ajouter à la sélection → envoyer la demande → être prévenu → retirer.
Source : [Nielsen Norman Group — Journey Mapping 101](https://www.nngroup.com/articles/journey-mapping-101/)

**Comment organiser un menu ?**
Peu d'entrées, regroupées par sujet, avec des libellés clairs et la page en cours signalée. Chez nous : navigation
principale, groupe « Administration » visible seulement par l'admin, et le compte en bas de la colonne.
Source : [Nielsen Norman Group — Menu Design Checklist](https://www.nngroup.com/articles/menu-design/)

**Que montre un tri par cartes ?**
On donne des cartes (une par contenu) à des utilisateurs qui les regroupent et nomment les groupes : ça montre comment
ils rangent l'information dans leur tête, et donc comment structurer le menu.
Source : [Nielsen Norman Group — Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/)

**Que contient une charte graphique ?**
Le logo et ses règles d'usage, les couleurs (principale, accent, états), les polices et leur hiérarchie, les espacements,
les icônes et le ton des messages. La nôtre est dans `docs/app-flight-php/design.md` (« charbon et laiton »).
Source : [Wikipédia — Charte graphique](https://fr.wikipedia.org/wiki/Charte_graphique)

**Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ?**
Une grille de colonnes pour aligner, une échelle d'espacements multiples d'une même base (souvent 4 ou 8 px), et une
échelle de tailles de texte limitée (titres, texte, petit texte) pour que l'importance se voie. On a repris cette
logique avec des variables CSS (`--esp-1` à `--esp-6`, tailles de texte).
Source : [Material Design 3 — Layout et espacements](https://m3.material.io/foundations/layout/understanding-layout/spacing)

**Quel contraste minimal recommandé ?**
WCAG 2.2 niveau AA : 4,5:1 pour le texte normal, 3:1 pour le grand texte et pour les éléments d'interface
(bordures de champs, icônes). On a vérifié nos couleurs dans les deux thèmes.
Source : [W3C — WCAG 2.2, critère 1.4.3 Contraste minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)

**Quelle taille pour une zone tactile ?**
WCAG 2.2 demande au moins 24 × 24 px CSS (niveau AA) et recommande 44 × 44 px (niveau AAA). Nos boutons et champs
font 44 px de haut.
Source : [W3C — WCAG 2.2, critère 2.5.8 Taille de la cible (minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)

**Que désigne un design system ?**
L'ensemble des règles et des composants réutilisables (couleurs, boutons, champs, tableaux, messages) documentés, pour
que toutes les pages se ressemblent et qu'on ne réinvente rien. Chez nous : `app.css` + le guide `design.md`.
Source : [Nielsen Norman Group — Design Systems 101](https://www.nngroup.com/articles/design-systems-101/)

**Quels états faut-il dessiner pour un composant ?**
Normal, survol, focus (visible au clavier), actif/appuyé, désactivé, et selon le cas : chargement, erreur, succès,
sélectionné. Chez nous par exemple : le bouton d'envoi désactivé après le premier clic, le focus visible partout.
Source : [Material Design 3 — States](https://m3.material.io/foundations/interaction/states/overview)

**Quels outils de maquette existent ?**
Papier et crayon pour aller vite, puis des outils comme Figma ou Penpot (libre) pour des maquettes cliquables.
On peut aussi prototyper directement en HTML/CSS quand le design system existe déjà.
Sources : [Figma](https://www.figma.com/) · [Penpot](https://penpot.app/)

**Comment mener un test avec peu d'utilisateurs ?**
Environ 5 personnes suffisent à trouver la plupart des problèmes : on leur donne une tâche réelle (« empruntez deux
livres »), on les laisse faire sans aider, on note où elles bloquent, on corrige, puis on refait un petit test.
Source : [Nielsen Norman Group — Why You Only Need to Test with 5 Users](https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/)

---

## Points laissés ouverts

- Le test avec des personnes extérieures au binôme n'a pas encore été fait.
- Les maquettes n'ont pas été dessinées à part : le design a été fait directement en CSS à partir de la charte.
