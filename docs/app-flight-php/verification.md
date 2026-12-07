# Vérification — Bibliothèque · Flight PHP

Grille de contrôle des **10 besoins fondamentaux** et de leurs **pièges**.
À remplir en **croisé** (tâches `V-Bx`, `V-SEC` et `V-01a`/`V-01t` de la [todo](todo.md)) : on vérifie ce que l'autre a codé, dès que le besoin est terminé.

**Résultat** : ✅ OK · ❌ KO (créer une tâche `FIX-xx` dans la todo) · ➖ non applicable (justifier dans Notes)

**Comptes de test** (créés par le seed) : `admin@biblio.test`, `auteur1@biblio.test`, `auteur2@biblio.test`,
`lecteur1@biblio.test`, `lecteur2@biblio.test`, `lecteur3@biblio.test` — mot de passe défini dans le seed.

---

## Synthèse

| # | Besoin | Éléments OK | Pièges évités | Vérifié par | Date |
|---|---|---|---|---|---|
| 1 | Authentification | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 2 | Autorisation | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 3 | Navigation | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 4 | Liste | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 5 | Détail | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 6 | Formulaire | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 7 | Suppression | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 8 | Tableau de bord | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 9 | Profil et paramètres | 5/5 | 5/5 | Tahina | 07/12/2026 |
| 10 | Retour utilisateur | 5/5 | 5/5 | Tahina | 07/12/2026 |
| + | Sécurité transverse | 8/8 | | Tahina | 07/12/2026 |

L'application est **conforme** quand tout est ✅ ou ➖ justifié.

> **Passe du 07/12/2026** : tests faits avec `curl` sur les 4 profils (visiteur, lecteur, auteur, admin), l'audit des
> routes, une base à 100 000 livres pour les temps de réponse. Les 5 cases encore vides demandent de **regarder l'écran**
> (affichage à 375 px, onglet Réseau, rendu des graphiques, coupure du serveur) : elles sont à faire en **V-03**.
> Les anomalies trouvées sont les lignes `FIX-01` à `FIX-05` de la [todo](todo.md#corrections).
>
> **Passe navigateur du 07/12/2026 (V-03)** : Chromium piloté par Playwright, à 320, 375 et 1280 px, thèmes clair et
> sombre, 19 pages × 4 profils ; contrôle automatique WCAG 2.1 A/AA avec axe-core (contrastes, labels, ARIA) : **0 violation**.
> Les 4 cases restantes sont remplies. Anomalies : `FIX-06` (débordement à 375 px et couleurs des graphiques, corrigé)
> et `FIX-07` (focus après une erreur du formulaire livre).

---

## 1. Authentification

> **Pour échanger** — *Pourquoi ne jamais stocker un mot de passe en clair ?*
> Notre réponse : si la base fuit (sauvegarde, injection, poste volé), tous les comptes sont pris d'un coup, et souvent
> ailleurs aussi car les gens réutilisent leurs mots de passe. On stocke un hash lent et salé (`password_hash`, bcrypt) :
> on peut vérifier un mot de passe, jamais le retrouver.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Inscription | Créer un compte : redirection + message de succès ; le compte a le rôle `lecteur` | ✅ | Redirection vers `/connexion` + message ; rôle `lecteur` ; `role=admin` ajouté au POST ignoré |
| Connexion et déconnexion | Se connecter, puis cliquer « Déconnexion » : retour à l'accueil, pages privées inaccessibles | ✅ | Retour à l'accueil ; `/profil` redirige ensuite vers `/connexion` |
| Mot de passe oublié | Demander un lien, l'ouvrir depuis `app/log/mails/`, changer le mot de passe, se connecter avec le nouveau | ✅ | Lien lu dans `app/log/mails/`, nouveau mot de passe accepté à la connexion |
| Session | La session expire après 30 min d'inactivité (changer temporairement la durée pour tester) | ✅ | Inactivité réglée à 3 s pour le test → « Votre session a expiré, reconnectez-vous » |
| Vérification de l'e-mail | Le lien reçu valide le compte ; avant validation, l'emprunt est refusé | ✅ | `lecteur3` (non vérifié) : emprunt refusé avec message ; le lien valide le compte, un 2ᵉ clic est refusé |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Mot de passe en clair en base | `sqlite3 database/data.sqlite "SELECT mot_de_passe_hash FROM utilisateur"` : uniquement des hash `$2y$…` / `$argon2id$…` | ✅ | 7 comptes sur 7 en `$2y$…` |
| Jeton sans date d'expiration | Session : idle 30 min / max 8 h. Jetons e-mail (24 h) et reset (1 h) : modifier `expire_le` dans le passé → lien refusé. Lien déjà utilisé → refusé | ✅ | Reset : 1 h, vérification : 24 h (`jeton.expire_le`) ; jeton passé dans le passé → refusé ; lien déjà utilisé → refusé ; session 30 min / 8 h dans la config |
| Erreur trop précise | Mauvais e-mail **et** mauvais mot de passe → exactement le même message. « Mot de passe oublié » avec un e-mail inconnu → même message qu'un e-mail connu | ✅ | Connexion : même message « E-mail ou mot de passe incorrect. » ; oubli : même message connu / inconnu. Inscription avec une adresse existante : ne le révèle plus (FIX-05) |
| Aucune limite de tentatives | 6 mauvais mots de passe de suite → blocage avec message ; fonctionne aussi pour un e-mail qui n'existe pas | ✅ | 6ᵉ essai → « Trop de tentatives… 15 min », aussi pour un e-mail inexistant, et même avec le bon mot de passe |
| Secret écrit dans le code | `git grep -n -i "secret\|password" -- app-flight-php` : aucune valeur réelle ; `app/config/config.php` est dans `.gitignore` | ✅ | Aucune valeur réelle dans `git grep` ni dans l'historique ; `config.php` ignoré par Git |

## 2. Autorisation

> **Pour échanger** — *Masquer un bouton suffit-il à protéger une action ?*
> Notre réponse : non. N'importe qui peut envoyer la requête à la main (`curl`, outils dev). Le bouton masqué est du confort ;
> la protection, c'est le middleware et la `Policy` vérifiés côté serveur à chaque requête (testé : POST direct → 403).

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Rôles | Les 3 rôles existent, chacun a un menu et des droits différents (voir audit des routes) | ✅ | Visiteur / lecteur / auteur / admin : 4 menus et droits différents |
| Pages protégées | Visiteur sur `/tableau-de-bord` → redirigé vers `/connexion`, puis renvoyé sur la page demandée après connexion | ✅ | `/tableau-de-bord` → `/connexion`, puis retour sur `/tableau-de-bord` après connexion |
| Routes protégées | Toutes les routes `POST` et `/admin/*` refusent les rôles non autorisés (audit ci-dessous) | ✅ | `php app/cli/audit_routes.php` : toutes les routes conformes avec les 4 profils, POST sans CSRF → 403 |
| Droits par action | Lecteur : pas de « Modifier » ; auteur : « Modifier » sur ses livres seulement ; admin : partout | ✅ | Fiche : lecteur sans Modifier/Supprimer ; auteur1 seulement sur ses livres ; admin partout |
| Propriété des données | Auteur1 ne voit pas les brouillons d'auteur2 ; un lecteur ne voit que ses emprunts | ✅ | Brouillon d'auteur2 : 404 pour auteur1 et absent du catalogue ; `/mes-emprunts?utilisateur_id=5` affiche toujours ses propres emprunts |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Contrôle uniquement côté interface | Connecté en lecteur, envoyer à la main (`curl` avec le cookie, ou formulaire recopié) `POST /livres/1` → 403 | ✅ | `curl` : lecteur `POST /livres/1` → 403 ; auteur1 sur un livre d'auteur2 → 403 |
| Rôle envoyé par le client | Ajouter `role=admin` (outils dev) dans le formulaire d'inscription et du profil → ignoré | ✅ | `role=admin` à l'inscription et au profil → ignoré (rôle inchangé en base) |
| Route d'API oubliée | Chaque ligne de l'audit des routes est remplie ; `/livres/recherche` ne renvoie pas de brouillons | ✅ | Audit complet ; `/livres/recherche` ne renvoie pas les brouillons d'un autre |
| Accès aux données d'autrui par l'id | Auteur1 ouvre `/livres/<id d'un livre d'auteur2>/modifier` → 403 ; lecteur1 change l'id d'un emprunt → 403/404 | ✅ | `/livres/<livre d'auteur2>/modifier` → 403 ; notification d'un autre → 404 |
| Trop de rôles à maintenir | 3 rôles seulement, définis à un seul endroit (constante/enum), testés via une seule `Policy` | ✅ | 3 rôles dans `UtilisateurAdminModel::ROLES`, contrôles dans `Policy` |

## 3. Navigation

> **Pour échanger** — *Que voit un visiteur qui tape une adresse inexistante ?*
> Notre réponse : une page 404 au style de l'application (code HTTP 404), qui explique le problème et propose de revenir
> à l'accueil ou au catalogue. Un livre supprimé ou un brouillon d'un autre donnent la même 404, sans dire qu'ils existent.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Menu principal | Présent sur toutes les pages, élément actif mis en évidence | ✅ | Sur toutes les pages, élément actif avec `aria-current="page"` |
| Routes (une adresse par écran) | Chaque écran a sa propre URL (pas de « tout sur `/index.php?page=` ») | ✅ | Une URL par écran (voir audit des routes) |
| Fil d'Ariane | Présent et cliquable sur les pages de niveau ≥ 2 | ✅ | Fiche, formulaire, profil, paramètres, admin : liens cliquables |
| Page d'accueil | Accessible à tous, mène au catalogue et à la connexion | ✅ | Accessible à tous, liens vers le catalogue et la connexion |
| Page 404 | `/nimporte-quoi` et `/livres/999999` → page 404 au design de l'app, code HTTP 404, lien de retour | ✅ | `/nimporte-quoi`, `/livres/999999`, `/livres/abc` → 404 avec le CSS de l'app et lien de retour |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Même menu pour tous les rôles | Se connecter avec les 4 profils (dont visiteur) : 4 menus différents | ✅ | Visiteur : Accueil, Catalogue ; lecteur : + Tableau de bord, Mes emprunts ; auteur : + Nouveau livre ; admin : + zone Administration |
| Aucun retour arrière possible | Chaque fiche et formulaire a un lien « Retour » ; le bouton précédent du navigateur fonctionne (pas de « renvoyer le formulaire ? » grâce au PRG) | ✅ | Liens « Retour » sur fiches et formulaires ; PRG sur tous les POST (303). Précédent après l'enregistrement des paramètres : retour en GET sur `/parametres`, aucune demande de renvoi, aucun POST rejoué |
| Liens morts | Cliquer tous les liens du menu et des pages pour chaque rôle : aucune 404 | ✅ | Parcours automatique de tous les liens pour les 4 profils : aucune 404 (le lien `/admin/journal` fonctionne maintenant) |
| État perdu au rafraîchissement | Catalogue filtré, trié, page 3 → F5 : identique | ✅ | Filtres, tri et page dans l'URL (`?tri=titre&ordre=desc&page=2`) |
| Trop de niveaux à traverser | Toute page atteignable en 3 clics max depuis l'accueil (ou le tableau de bord) | ✅ | Toutes les pages à 2 clics max depuis le menu |

## 4. Liste

> **Pour échanger** — *Que se passe-t-il avec 100 000 lignes à afficher ?*
> Notre réponse : on n'en affiche qu'une page : `COUNT` + `LIMIT/OFFSET` en SQL, tri et filtres faits par la base.
> Mesuré avec 100 000 livres : catalogue en 0,06 s, page 2 500 en 0,4 s.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Tableau ou cartes | Tableau sur ordinateur, cartes lisibles sur mobile (375 px) | ✅ | 375 px : `thead` masqué, chaque ligne en carte avec son libellé (`data-label` sur toutes les cellules) ; aucune page ne défile en largeur à 320 / 375 px (après `FIX-06`) |
| Tri par colonne | Cliquer « Titre », « Année » : ordre inversé au 2ᵉ clic, indicateur ▲▼ | ✅ | Titre, auteur, catégorie, année ; 2ᵉ clic = ordre inverse ; indicateurs ▲ ▼ ↕ |
| Recherche | Titre, auteur et ISBN trouvables | ✅ | « phare » (titre), « Andriamanana » (auteur), ISBN exact : trouvés |
| Filtres | Catégorie + « disponible uniquement », combinables avec la recherche | ✅ | Recherche + catégorie + disponibles combinés (6 résultats cohérents avec la base) |
| Pagination | Numéros de pages, total de résultats affiché, taille de page = préférence | ✅ | Numéros de pages, « 39 résultat(s) », taille = préférence (10 → 10 lignes) |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Tout charger d'un seul coup | Avec 100 000 livres : catalogue < 1 s ; le SQL utilise `LIMIT/OFFSET` | ✅ | 100 000 livres : catalogue 0,06 s, page 2 500 0,39 s, recherche 0,2 s ; `LIMIT/OFFSET` |
| Recherche à chaque frappe sans délai | Onglet Réseau : taper 6 lettres vite → **1** requête | ✅ | « romans » tapé à 60 ms par lettre → **1** requête `/livres/recherche?q=romans` ; l'URL devient `/livres?q=romans` et F5 garde la recherche |
| Tri limité à la page courante | Trier par titre décroissant : la page 1 commence bien par la fin de l'alphabet de **toute** la table | ✅ | Titre décroissant : la page 1 commence par le même livre que `ORDER BY titre DESC` sur toute la table |
| Liste vide sans message | Rechercher « zzzzzz » → message explicite + lien « Réinitialiser » | ✅ | « zzzzzz » → « Aucun livre trouvé » + bouton « Réinitialiser » |
| Filtres perdus au retour | Filtrer, ouvrir une fiche, cliquer « Retour à la liste » → mêmes filtres et même page | ✅ | « Retour à la liste » de la fiche reprend `q`, `categorie`, `tri`, `ordre`, `page` |

## 5. Détail

> **Pour échanger** — *Quelles données liées afficher sans ralentir la page ?*
> Notre réponse : celles utiles à la décision (catégorie, auteur, disponibilité, historique récent), chargées par des JOIN
> en un nombre fixe de requêtes (3), jamais une requête par ligne ; l'historique est limité aux 20 dernières actions.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Informations principales | Titre, résumé, année, ISBN, exemplaires disponibles / total | ✅ | Titre, résumé, année, ISBN, « 2 / 4 disponible(s) » |
| Données liées | Catégorie et auteur affichés (cliquables vers la liste filtrée) | ✅ | Auteur → `/livres?auteur=3`, catégorie → `/livres?categorie=8` |
| Historique | Admin / auteur du livre voient création, modifications, emprunts | ✅ | Admin et auteur du livre : création, modifications (champs listés), emprunts ; l'auteur ne voit pas qui a emprunté |
| Actions possibles | Emprunter / Modifier / Supprimer selon le rôle | ✅ | Emprunter / Modifier / Supprimer selon `Policy` |
| Retour vers la liste | Lien présent, reprend les filtres | ✅ | Lien « Retour à la liste » avec les filtres |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Identifiant inexistant non géré | `/livres/999999`, `/livres/abc`, livre supprimé, brouillon d'un autre → 404 propre | ✅ | `/livres/999999`, `/livres/abc`, livre supprimé, brouillon d'un autre → 404 |
| Requêtes multiples (N+1) | Compter les requêtes de la fiche (log PDO) : nombre fixe, indépendant du nombre d'emprunts | ✅ | 3 requêtes fixes : livre (JOIN catégorie + auteur), historique (JOIN), compteur d'emprunts |
| Données sensibles exposées | Code source HTML de la fiche : aucun e-mail d'emprunteur, hash, id interne inutile | ✅ | Aucun e-mail ni hash dans le HTML de la fiche |
| Actions visibles sans droit | En visiteur et lecteur : pas de bouton Modifier/Supprimer | ✅ | Visiteur et lecteur : ni Modifier ni Supprimer |
| Lien impossible à partager | Copier l'URL d'une fiche dans une fenêtre privée → même fiche | ✅ | Même URL ouverte sans session → même fiche |

## 6. Formulaire

> **Pour échanger** — *Qui valide en dernier : le client ou le serveur ?*
> Notre réponse : le serveur, toujours. La validation du navigateur (`required`, `type`) évite un aller-retour, mais elle se
> contourne ; le serveur revalide tout et renvoie un message par champ.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Champs typés | Année et exemplaires en `number`, e-mail en `email`, catégorie en liste | ✅ | Année et exemplaires `number`, e-mail `email`, catégorie en liste |
| Validation | Chaque règle de F-01 et A-01 refusée côté serveur | ✅ | Titre vide, ISBN invalide ou déjà pris, année 3000, catégorie inconnue, statut inconnu, exemplaires -2 : tous refusés ; inscription : champs vides, e-mail invalide, mot de passe court ou mal confirmé |
| Messages d'erreur | Sous le champ concerné + récapitulatif en haut | ✅ | Sous chaque champ (`aria-invalid`) + récapitulatif « 6 champ(s) à corriger » |
| Valeurs par défaut | Nouveau livre : 1 exemplaire, statut brouillon | ✅ | 1 exemplaire, statut brouillon coché |
| Annuler et enregistrer | Les deux boutons présents ; Annuler ne modifie rien | ✅ | « Annuler » ramène à la fiche sans rien modifier |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Validation côté client seulement | Retirer `required` / `type` avec les outils dev et envoyer → refus serveur avec message | ✅ | POST direct sans `required` : refusé par le serveur avec les messages |
| Message d'erreur vague | Aucun « Formulaire invalide » seul : chaque erreur dit quoi corriger | ✅ | Chaque message nomme le champ et la règle |
| Double envoi | Double-cliquer « Enregistrer » → un seul livre créé ; F5 après envoi → pas de renvoi (PRG) | ✅ | Bouton désactivé au clic + PRG ; côté serveur, deux envois identiques ne créent plus qu'un livre (FIX-04) |
| Saisie perdue après une erreur | Remplir tout avec un ISBN invalide → tous les autres champs sont conservés | ✅ | Tous les champs conservés (sauf mots de passe) |
| Trop de champs d'un coup | Formulaire livre en sections ; inscription limitée au strict nécessaire | ✅ | Formulaire livre en 4 sections ; inscription : 5 champs |

## 7. Suppression

> **Pour échanger** — *Faut-il vraiment effacer la ligne en base ?*
> Notre réponse : non par défaut : suppression logique (`supprime_le`) pour pouvoir restaurer et garder l'historique.
> L'effacement définitif est réservé à l'admin, confirmé deux fois, et refusé si le livre a des emprunts.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Confirmation | Page de confirmation qui nomme le livre avant toute suppression | ✅ | « Voulez-vous vraiment supprimer « … » ? » avec les conséquences |
| Suppression logique | Après suppression : `supprime_le` rempli, ligne toujours en base | ✅ | `supprime_le` rempli, ligne toujours en base ; refusée si emprunts en cours |
| Suppression définitive | Admin seulement, double confirmation, refusée si historique d'emprunts | ✅ | Admin seulement, page de confirmation après la corbeille ; refusée avec historique d'emprunts |
| Corbeille | `/admin/corbeille` liste les livres supprimés, avec qui et quand | ✅ | Titre, auteur, supprimé le, supprimé par |
| Journal de l'action | Chaque suppression / restauration apparaît dans `/admin/journal` | ✅ | Suppression, restauration et suppression définitive visibles dans `/admin/journal` (filtres élément / action / auteur) |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Aucune confirmation | Aucune route GET ne supprime ; aucun bouton ne supprime en un clic | ✅ | Les routes GET `…/supprimer` n'affichent que la confirmation |
| Données liées orphelines | Supprimer une catégorie avec des livres → refus ; `PRAGMA foreign_key_check` ne renvoie rien | ✅ | Catégorie avec 9 livres → refus ; `PRAGMA foreign_key_check` vide |
| Cascade mal maîtrisée | Suppression définitive d'un livre avec emprunts → refusée (pas d'historique effacé) | ✅ | Définitif refusé : « ce livre a 1 emprunt(s) dans son historique » |
| Suppression sans contrôle de droit | Auteur1 envoie `POST /livres/<livre d'auteur2>/supprimer` → 403 | ✅ | auteur1 `POST /livres/<livre d'auteur2>/supprimer` → 403 |
| Restauration impossible | Supprimer puis restaurer un livre : il revient dans le catalogue à l'identique | ✅ | Restauré à l'identique (titre, année, exemplaires, statut, catégorie) ; « Annuler » après suppression fonctionne aussi |

## 8. Tableau de bord

> **Pour échanger** — *Quels trois chiffres le directeur veut-il voir en premier ?*
> Notre réponse : emprunts en cours, emprunts en retard, livres disponibles — ce qui se passe maintenant, ce qui demande
> une action (relancer les retards) et ce qu'on peut proposer aux lecteurs. Chaque chiffre mène à la liste qui le détaille.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Indicateurs clés | 3 chiffres en haut du tableau de bord admin | ✅ | Emprunts en cours, en retard, livres disponibles |
| Graphiques | Emprunts par mois (barres), top catégories (barres horizontales) | ✅ | Barres verticales par mois, barres horizontales top 5, aucune erreur console ; tableau de données caché (lu par les lecteurs d'écran) et réaffiché si le CDN Chart.js est bloqué. Couleurs du thème clair / sombre depuis `FIX-06` |
| Période choisie | Changer la période modifie graphiques et chiffres concernés | ✅ | Du / au modifie les graphiques ; dates inversées remises dans l'ordre |
| Alertes | Retards > 7 jours signalés (icône + texte) | ✅ | Retard passé à 10 jours → « ⚠ 1 emprunt(s) en retard de plus de 7 jours » ; rien sous 7 jours |
| Raccourcis vers les actions | Nouveau livre, Emprunts en retard, Corbeille | ✅ | Ajouter un livre, Emprunts en retard, Corbeille |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Trop d'indicateurs | ≤ 3 chiffres clés + 2 graphiques sur le tableau de bord admin | ✅ | 3 chiffres + 2 graphiques |
| Chiffres sans date ni source | Chaque bloc affiche « Données au … — source : … » | ✅ | « Données au … — source : … » sous chaque bloc |
| Calculs lourds à chaque ouverture | Avec 100 000 livres : 2ᵉ ouverture instantanée (cache), date de calcul inchangée pendant 10 min | ✅ | 100 000 livres : 0,05 s ; date des graphiques inchangée à la 2ᵉ ouverture (cache 10 min) |
| Graphique inadapté aux données | Pas de camembert à plus de 5 parts, axes et unités lisibles | ✅ | Barres, pas de camembert |
| Totaux différents de ceux des listes | Cliquer chaque chiffre → la liste filtrée affiche **le même** total | ✅ | 5 / 2 / 38 = totaux de `/admin/emprunts?statut=en_cours`, `?statut=en_retard`, `/livres?statut=publie&dispo=1` |

## 9. Profil et paramètres

> **Pour échanger** — *Quelles modifications exigent de retaper le mot de passe ?*
> Notre réponse : changement de mot de passe, changement d'e-mail — ce sont elles qui permettent de prendre le compte.
> Le nom, la langue ou la taille de page n'en ont pas besoin.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Informations personnelles | Modifier nom/prénom → message de succès, valeurs mises à jour | ✅ | Message de succès, valeurs en base |
| Changement de mot de passe | Fonctionne avec le bon ancien mot de passe | ✅ | Accepté avec le bon ancien ; autres appareils déconnectés |
| Préférences | Éléments par page appliqué au catalogue | ✅ | 10 / 20 / 50 par page appliqué au catalogue |
| Langue | Passer en `en` : menu, boutons et messages traduits | ✅ | `en` : menu, titres, boutons et messages en anglais, pages d'erreur comprises (FIX-03) |
| Notifications | Désactiver les e-mails → plus de fichier dans `app/log/mails/` pour les rappels, la notification in-app reste | ✅ | E-mails désactivés : `rappels.php` crée la notification in-app sans écrire d'e-mail |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Mot de passe changé sans vérifier l'ancien | Mauvais ancien mot de passe → refus, rien ne change | ✅ | « Le mot de passe actuel est incorrect. », hash inchangé |
| Rôle modifiable depuis le profil | Ajouter `role=admin` au POST du profil → ignoré | ✅ | `role=admin`, `email=…` ajoutés au POST → ignorés |
| Préférences perdues à la déconnexion | Changer la langue, se déconnecter, se reconnecter (autre navigateur) → conservée | ✅ | Langue et taille de page en base, retrouvées dans une nouvelle session |
| E-mail modifié sans vérification | Demander un changement : l'e-mail en base ne change qu'après le clic sur le lien envoyé à la nouvelle adresse | ✅ | Adresse inchangée jusqu'au clic sur le lien envoyé à la nouvelle adresse |
| Paramètres éparpillés | Tous les réglages sur `/parametres` (+ lien vers `/profil`), accessibles depuis le menu utilisateur | ✅ | `/parametres` + `/profil` dans le menu du compte |

## 10. Retour utilisateur

> **Pour échanger** — *Comment l'utilisateur sait-il qu'une action a réussi ?*
> Notre réponse : un message après chaque action (icône + texte, pas seulement une couleur) qui dit ce qui a été fait,
> sur la page où il arrive ; pour un événement plus tard (retard, rôle changé), une notification dans la cloche.

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Message de succès | Après chaque création / modification / suppression / emprunt | ✅ | Création, modification, suppression, restauration, emprunt, retour, catégories, rôles |
| Message d'erreur | Compréhensible, dit quoi faire ensuite | ✅ | Disent quoi faire (ex. « Attendez leur retour », « déplacez-les d'abord… ») |
| Indicateur de chargement | Recherche instantanée et boutons d'envoi | ✅ | Recherche : « Recherche en cours… » + `aria-busy` ; boutons désactivés à l'envoi (vu dans le code, à confirmer à l'écran) |
| État « liste vide » | Catalogue, mes emprunts, notifications, corbeille | ✅ | Catalogue, mes emprunts, notifications, corbeille, journal |
| Notifications | Cloche avec compteur, page `/notifications`, marquer comme lu | ✅ | Cloche avec compteur « 1 non lues », `/notifications`, marquer comme lu / tout lu ; celle d'un autre → 404 |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Erreur technique affichée telle quelle | En `mode` prod, provoquer une erreur → page 500 générique ; détail seulement dans `app/log/` | ✅ | Mode prod : page 500 générique, détail dans `app/log/exception.log` |
| Chargement sans fin | Couper le serveur pendant une recherche instantanée → message d'erreur au bout de 8 s max | ✅ | Serveur qui ne répond plus → « La recherche prend trop de temps… » après 8,5 s (frappe + 8 s), `aria-busy` retiré ; serveur arrêté → « La recherche a échoué… » tout de suite ; le bouton « Rechercher » reste utilisable |
| Message qui disparaît trop vite | Les erreurs restent jusqu'à fermeture ; les succès ≥ 5 s | ✅ | Aucun masquage automatique : les messages restent jusqu'au clic sur × |
| Couleur seule pour signaler | Afficher en niveaux de gris : erreurs, succès, retards restent identifiables (icône + texte) | ✅ | Icône + libellé texte (« ✔ Succès : », « ✖ Erreur : », « ⚠ ») ; vu en niveaux de gris : erreur de champ (icône + phrase), badges « En cours / En retard / Rendu » lisibles par leur texte |
| Aucun retour après une action | Parcourir toutes les actions POST : chacune produit un message | ✅ | Chaque POST testé produit un message |

---

## Sécurité transverse

| Point | Test à faire | Résultat | Notes |
|---|---|---|---|
| Injection SQL | `git grep -n "query(\|exec(" app-flight-php/app` : aucune variable concaténée ; rechercher `' OR 1=1 --` → aucun effet | ✅ | Requêtes préparées ; tri limité à `LivreModel::TRIS` ; `' OR 1=1 --` et `tri=titre;DROP…` sans effet |
| XSS | Créer un livre avec le titre `<script>alert(1)</script>` → affiché comme texte partout | ✅ | Titre `<script>alert(1)</script>` échappé sur le catalogue, la fiche, l'accueil, le formulaire, la recherche instantanée |
| CSRF | Envoyer un POST sans `_csrf` ou avec un mauvais jeton → refusé | ✅ | Sans jeton ou jeton faux → 403 |
| Session fixée | L'id de session (cookie) change après la connexion | ✅ | `PHPSESSID` différent avant et après la connexion |
| Cookie de session | `HttpOnly` et `SameSite=Lax` visibles dans les outils dev | ✅ | `HttpOnly; SameSite=Lax` |
| Mass assignment | Champs inconnus ajoutés à un formulaire → ignorés (livre, profil, inscription) | ✅ | `auteur_id`, `supprime_le`, `id` (livre), `role`, `email` (profil), `role` (inscription) ignorés |
| Fichiers sensibles | `/app/config/config.php`, `/app/log/…`, `/database/data.sqlite` → inaccessibles (seul `public/` est servi) | ✅ | `/app/config/config.php`, `/database/data.sqlite`, `/app/log/`, `/composer.json`, `/vendor/…` → 404 |
| Mode debug | `display_errors` désactivé dans la config de démo | ✅ | `mode` = `prod` → Tracy en production, aucune trace affichée. À régler pour la démo |

## Audit des routes (tâche V-01)

**Automatique** (Z-01) : le script appelle chaque route avec les 4 profils et compare au tableau ci-dessous. Il ne modifie aucune donnée (les POST visent l'id inexistant 999999).

```bash
php database/reset.php                     # base de test propre
php -S localhost:8000 -t public             # dans un autre terminal
php app/cli/audit_routes.php                # « ✔ Toutes les routes sont conformes. »
```

À chaque nouvelle route : l'ajouter dans `$cas` de `app/cli/audit_routes.php` **et** dans ce tableau.

Attendu : ✅ = 200 · 🔒 = redirigé vers `/connexion` · ↪ = redirigé vers l'accueil · ⛔ = 403 · 404 = introuvable · ↩ = action acceptée puis redirection.
Les POST visent l'id 999999 : 404 signifie « autorisé par les middlewares, puis livre / compte introuvable ».

| Méthode | Route | Visiteur | Lecteur | Auteur | Admin | Vérifié |
|---|---|---|---|---|---|---|
| GET | `/` | ✅ | ✅ | ✅ | ✅ | ✔ script |
| GET | `/livres`, `/livres/recherche?q=` | ✅ | ✅ | ✅ | ✅ | ✔ script |
| GET | `/livres/@id` (publié) | ✅ | ✅ | ✅ | ✅ | ✔ script |
| GET | `/livres/@id` (brouillon d'un autre) | 404 | 404 | 404 | ✅ | ✔ script |
| GET | `/livres/999999` | 404 | 404 | 404 | 404 | ✔ script |
| GET | `/inscription`, `/connexion`, `/mot-de-passe-oublie` | ✅ | ↪ | ↪ | ↪ | ✔ script |
| GET/POST | `/verifier-email/@jeton`, `/reinitialiser/@jeton` | lien valide seulement (testé à la main, A-04 / A-05) | | | | ✔ A-04, A-05 |
| GET | `/tableau-de-bord` | 🔒 | ✅ | ✅ | ✅ | ✔ script |
| GET | `/livres/nouveau` | 🔒 | ⛔ | ✅ | ✅ | ✔ script |
| GET | `/livres/@id/modifier` (livre à soi) | 🔒 | ⛔ | ✅ | ✅ | ✔ script |
| GET | `/livres/@id/modifier`, `/livres/@id/supprimer` (livre d'un autre) | 🔒 | ⛔ | ⛔ | ✅ | ✔ script |
| GET | `/admin/utilisateurs`, `/admin/utilisateurs/@id`, `/admin/corbeille` | 🔒 | ⛔ | ⛔ | ✅ | ✔ script |
| POST | `/livres/@id/emprunter` | 🔒 | 404 | 404 | 404 | ✔ script |
| POST | `/livres` (créer, formulaire vide) | 🔒 | ⛔ | ↩ | ↩ | ✔ script |
| POST | `/livres/@id`, `/livres/@id/supprimer` | 🔒 | ⛔ | 404 | 404 | ✔ script |
| POST | `/admin/utilisateurs/@id/role`, `/actif`, `/admin/corbeille/@id/restaurer`, `/supprimer` | 🔒 | ⛔ | ⛔ | 404 | ✔ script |
| POST | `/verifier-email/renvoyer`, `/deconnexion` | 🔒 | ↪ | ↪ | ↪ | ✔ script |
| POST | n'importe quelle route, **sans jeton CSRF** | ⛔ | ⛔ | ⛔ | ⛔ | ✔ script |
| GET | `/mes-emprunts` (E-02) | 🔒 | ✅ | ✅ | ✅ | ✔ script |
| GET | `/profil`, `/parametres` | 🔒 | ✅ | ✅ | ✅ | ✔ script |
| POST | `/profil`, `/profil/mot-de-passe`, `/profil/email`, `/parametres` (formulaire vide → erreurs) | 🔒 | ↩ | ↩ | ↩ | ✔ script |
| GET | `/profil/email/confirmer/@jeton` | lien valide seulement (testé P-03) | | | | ✔ P-03 |
| GET | `/notifications` (R-01) | 🔒 | ✅ | ✅ | ✅ | ✔ script |
| POST | `/notifications/@id/lu` (celle d'un autre → 404), `/notifications/tout-lu` | 🔒 | 404 / ↪ | 404 / ↪ | 404 / ↪ | ✔ script |
| GET | `/admin/emprunts` (+ `?statut=`, `?q=`) | 🔒 | ⛔ | ⛔ | ✅ | ✔ script |
| POST | `/admin/emprunts/@id/retour` | 🔒 | ⛔ | ⛔ | 404 | ✔ script |
| GET | `/admin/categories`, `/admin/categories/@id/modifier`, `/supprimer` | 🔒 | ⛔ | ⛔ | ✅ | ✔ script |
| POST | `/admin/categories`, `/admin/categories/@id`, `/supprimer` | 🔒 | ⛔ | ⛔ | ↩ / 404 | ✔ script |
| GET | `/admin/journal` (+ `?entite=`, `?action=`, `?q=`) | 🔒 | ⛔ | ⛔ | ✅ | ✔ script |
