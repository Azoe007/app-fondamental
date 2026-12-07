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
| 1 | Authentification | /5 | /5 | | |
| 2 | Autorisation | /5 | /5 | | |
| 3 | Navigation | /5 | /5 | | |
| 4 | Liste | /5 | /5 | | |
| 5 | Détail | /5 | /5 | | |
| 6 | Formulaire | /5 | /5 | | |
| 7 | Suppression | /5 | /5 | | |
| 8 | Tableau de bord | /5 | /5 | | |
| 9 | Profil et paramètres | /5 | /5 | | |
| 10 | Retour utilisateur | /5 | /5 | | |
| + | Sécurité transverse | /8 | | | |

L'application est **conforme** quand tout est ✅ ou ➖ justifié.

---

## 1. Authentification

> **Pour échanger** — *Pourquoi ne jamais stocker un mot de passe en clair ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Inscription | Créer un compte : redirection + message de succès ; le compte a le rôle `lecteur` | | |
| Connexion et déconnexion | Se connecter, puis cliquer « Déconnexion » : retour à l'accueil, pages privées inaccessibles | | |
| Mot de passe oublié | Demander un lien, l'ouvrir depuis `app/log/mails/`, changer le mot de passe, se connecter avec le nouveau | | |
| Session | La session expire après 30 min d'inactivité (changer temporairement la durée pour tester) | | |
| Vérification de l'e-mail | Le lien reçu valide le compte ; avant validation, l'emprunt est refusé | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Mot de passe en clair en base | `sqlite3 database/data.sqlite "SELECT mot_de_passe_hash FROM utilisateur"` : uniquement des hash `$2y$…` / `$argon2id$…` | | |
| Jeton sans date d'expiration | Session : idle 30 min / max 8 h. Jetons e-mail (24 h) et reset (1 h) : modifier `expire_le` dans le passé → lien refusé. Lien déjà utilisé → refusé | | |
| Erreur trop précise | Mauvais e-mail **et** mauvais mot de passe → exactement le même message. « Mot de passe oublié » avec un e-mail inconnu → même message qu'un e-mail connu | | |
| Aucune limite de tentatives | 6 mauvais mots de passe de suite → blocage avec message ; fonctionne aussi pour un e-mail qui n'existe pas | | |
| Secret écrit dans le code | `git grep -n -i "secret\|password" -- app-flight-php` : aucune valeur réelle ; `app/config/config.php` est dans `.gitignore` | | |

## 2. Autorisation

> **Pour échanger** — *Masquer un bouton suffit-il à protéger une action ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Rôles | Les 3 rôles existent, chacun a un menu et des droits différents (voir audit des routes) | | |
| Pages protégées | Visiteur sur `/tableau-de-bord` → redirigé vers `/connexion`, puis renvoyé sur la page demandée après connexion | | |
| Routes protégées | Toutes les routes `POST` et `/admin/*` refusent les rôles non autorisés (audit ci-dessous) | | |
| Droits par action | Lecteur : pas de « Modifier » ; auteur : « Modifier » sur ses livres seulement ; admin : partout | | |
| Propriété des données | Auteur1 ne voit pas les brouillons d'auteur2 ; un lecteur ne voit que ses emprunts | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Contrôle uniquement côté interface | Connecté en lecteur, envoyer à la main (`curl` avec le cookie, ou formulaire recopié) `POST /livres/1` → 403 | | |
| Rôle envoyé par le client | Ajouter `role=admin` (outils dev) dans le formulaire d'inscription et du profil → ignoré | | |
| Route d'API oubliée | Chaque ligne de l'audit des routes est remplie ; `/livres/recherche` ne renvoie pas de brouillons | | |
| Accès aux données d'autrui par l'id | Auteur1 ouvre `/livres/<id d'un livre d'auteur2>/modifier` → 403 ; lecteur1 change l'id d'un emprunt → 403/404 | | |
| Trop de rôles à maintenir | 3 rôles seulement, définis à un seul endroit (constante/enum), testés via une seule `Policy` | | |

## 3. Navigation

> **Pour échanger** — *Que voit un visiteur qui tape une adresse inexistante ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Menu principal | Présent sur toutes les pages, élément actif mis en évidence | | |
| Routes (une adresse par écran) | Chaque écran a sa propre URL (pas de « tout sur `/index.php?page=` ») | | |
| Fil d'Ariane | Présent et cliquable sur les pages de niveau ≥ 2 | | |
| Page d'accueil | Accessible à tous, mène au catalogue et à la connexion | | |
| Page 404 | `/nimporte-quoi` et `/livres/999999` → page 404 au design de l'app, code HTTP 404, lien de retour | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Même menu pour tous les rôles | Se connecter avec les 4 profils (dont visiteur) : 4 menus différents | | |
| Aucun retour arrière possible | Chaque fiche et formulaire a un lien « Retour » ; le bouton précédent du navigateur fonctionne (pas de « renvoyer le formulaire ? » grâce au PRG) | | |
| Liens morts | Cliquer tous les liens du menu et des pages pour chaque rôle : aucune 404 | | |
| État perdu au rafraîchissement | Catalogue filtré, trié, page 3 → F5 : identique | | |
| Trop de niveaux à traverser | Toute page atteignable en 3 clics max depuis l'accueil (ou le tableau de bord) | | |

## 4. Liste

> **Pour échanger** — *Que se passe-t-il avec 100 000 lignes à afficher ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Tableau ou cartes | Tableau sur ordinateur, cartes lisibles sur mobile (375 px) | | |
| Tri par colonne | Cliquer « Titre », « Année » : ordre inversé au 2ᵉ clic, indicateur ▲▼ | | |
| Recherche | Titre, auteur et ISBN trouvables | | |
| Filtres | Catégorie + « disponible uniquement », combinables avec la recherche | | |
| Pagination | Numéros de pages, total de résultats affiché, taille de page = préférence | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Tout charger d'un seul coup | Avec 100 000 livres : catalogue < 1 s ; le SQL utilise `LIMIT/OFFSET` | | |
| Recherche à chaque frappe sans délai | Onglet Réseau : taper 6 lettres vite → **1** requête | | |
| Tri limité à la page courante | Trier par titre décroissant : la page 1 commence bien par la fin de l'alphabet de **toute** la table | | |
| Liste vide sans message | Rechercher « zzzzzz » → message explicite + lien « Réinitialiser » | | |
| Filtres perdus au retour | Filtrer, ouvrir une fiche, cliquer « Retour à la liste » → mêmes filtres et même page | | |

## 5. Détail

> **Pour échanger** — *Quelles données liées afficher sans ralentir la page ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Informations principales | Titre, résumé, année, ISBN, exemplaires disponibles / total | | |
| Données liées | Catégorie et auteur affichés (cliquables vers la liste filtrée) | | |
| Historique | Admin / auteur du livre voient création, modifications, emprunts | | |
| Actions possibles | Emprunter / Modifier / Supprimer selon le rôle | | |
| Retour vers la liste | Lien présent, reprend les filtres | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Identifiant inexistant non géré | `/livres/999999`, `/livres/abc`, livre supprimé, brouillon d'un autre → 404 propre | | |
| Requêtes multiples (N+1) | Compter les requêtes de la fiche (log PDO) : nombre fixe, indépendant du nombre d'emprunts | | |
| Données sensibles exposées | Code source HTML de la fiche : aucun e-mail d'emprunteur, hash, id interne inutile | | |
| Actions visibles sans droit | En visiteur et lecteur : pas de bouton Modifier/Supprimer | | |
| Lien impossible à partager | Copier l'URL d'une fiche dans une fenêtre privée → même fiche | | |

## 6. Formulaire

> **Pour échanger** — *Qui valide en dernier : le client ou le serveur ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Champs typés | Année et exemplaires en `number`, e-mail en `email`, catégorie en liste | | |
| Validation | Chaque règle de F-01 et A-01 refusée côté serveur | | |
| Messages d'erreur | Sous le champ concerné + récapitulatif en haut | | |
| Valeurs par défaut | Nouveau livre : 1 exemplaire, statut brouillon | | |
| Annuler et enregistrer | Les deux boutons présents ; Annuler ne modifie rien | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Validation côté client seulement | Retirer `required` / `type` avec les outils dev et envoyer → refus serveur avec message | | |
| Message d'erreur vague | Aucun « Formulaire invalide » seul : chaque erreur dit quoi corriger | | |
| Double envoi | Double-cliquer « Enregistrer » → un seul livre créé ; F5 après envoi → pas de renvoi (PRG) | | |
| Saisie perdue après une erreur | Remplir tout avec un ISBN invalide → tous les autres champs sont conservés | | |
| Trop de champs d'un coup | Formulaire livre en sections ; inscription limitée au strict nécessaire | | |

## 7. Suppression

> **Pour échanger** — *Faut-il vraiment effacer la ligne en base ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Confirmation | Page de confirmation qui nomme le livre avant toute suppression | | |
| Suppression logique | Après suppression : `supprime_le` rempli, ligne toujours en base | | |
| Suppression définitive | Admin seulement, double confirmation, refusée si historique d'emprunts | | |
| Corbeille | `/admin/corbeille` liste les livres supprimés, avec qui et quand | | |
| Journal de l'action | Chaque suppression / restauration apparaît dans `/admin/journal` | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Aucune confirmation | Aucune route GET ne supprime ; aucun bouton ne supprime en un clic | | |
| Données liées orphelines | Supprimer une catégorie avec des livres → refus ; `PRAGMA foreign_key_check` ne renvoie rien | | |
| Cascade mal maîtrisée | Suppression définitive d'un livre avec emprunts → refusée (pas d'historique effacé) | | |
| Suppression sans contrôle de droit | Auteur1 envoie `POST /livres/<livre d'auteur2>/supprimer` → 403 | | |
| Restauration impossible | Supprimer puis restaurer un livre : il revient dans le catalogue à l'identique | | |

## 8. Tableau de bord

> **Pour échanger** — *Quels trois chiffres le directeur veut-il voir en premier ?*
> Notre réponse : emprunts en cours, emprunts en retard, livres disponibles — …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Indicateurs clés | 3 chiffres en haut du tableau de bord admin | | |
| Graphiques | Emprunts par mois (barres), top catégories (barres horizontales) | | |
| Période choisie | Changer la période modifie graphiques et chiffres concernés | | |
| Alertes | Retards > 7 jours signalés (icône + texte) | | |
| Raccourcis vers les actions | Nouveau livre, Emprunts en retard, Corbeille | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Trop d'indicateurs | ≤ 3 chiffres clés + 2 graphiques sur le tableau de bord admin | | |
| Chiffres sans date ni source | Chaque bloc affiche « Données au … — source : … » | | |
| Calculs lourds à chaque ouverture | Avec 100 000 livres : 2ᵉ ouverture instantanée (cache), date de calcul inchangée pendant 10 min | | |
| Graphique inadapté aux données | Pas de camembert à plus de 5 parts, axes et unités lisibles | | |
| Totaux différents de ceux des listes | Cliquer chaque chiffre → la liste filtrée affiche **le même** total | | |

## 9. Profil et paramètres

> **Pour échanger** — *Quelles modifications exigent de retaper le mot de passe ?*
> Notre réponse : changement de mot de passe, changement d'e-mail — …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Informations personnelles | Modifier nom/prénom → message de succès, valeurs mises à jour | | |
| Changement de mot de passe | Fonctionne avec le bon ancien mot de passe | | |
| Préférences | Éléments par page appliqué au catalogue | | |
| Langue | Passer en `en` : menu, boutons et messages traduits | | |
| Notifications | Désactiver les e-mails → plus de fichier dans `app/log/mails/` pour les rappels, la notification in-app reste | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Mot de passe changé sans vérifier l'ancien | Mauvais ancien mot de passe → refus, rien ne change | | |
| Rôle modifiable depuis le profil | Ajouter `role=admin` au POST du profil → ignoré | | |
| Préférences perdues à la déconnexion | Changer la langue, se déconnecter, se reconnecter (autre navigateur) → conservée | | |
| E-mail modifié sans vérification | Demander un changement : l'e-mail en base ne change qu'après le clic sur le lien envoyé à la nouvelle adresse | | |
| Paramètres éparpillés | Tous les réglages sur `/parametres` (+ lien vers `/profil`), accessibles depuis le menu utilisateur | | |

## 10. Retour utilisateur

> **Pour échanger** — *Comment l'utilisateur sait-il qu'une action a réussi ?*
> Notre réponse : …

### Éléments typiques

| Élément | Test à faire | Résultat | Notes |
|---|---|---|---|
| Message de succès | Après chaque création / modification / suppression / emprunt | | |
| Message d'erreur | Compréhensible, dit quoi faire ensuite | | |
| Indicateur de chargement | Recherche instantanée et boutons d'envoi | | |
| État « liste vide » | Catalogue, mes emprunts, notifications, corbeille | | |
| Notifications | Cloche avec compteur, page `/notifications`, marquer comme lu | | |

### Pièges

| Piège | Test à faire | Résultat | Notes |
|---|---|---|---|
| Erreur technique affichée telle quelle | En `mode` prod, provoquer une erreur → page 500 générique ; détail seulement dans `app/log/` | | |
| Chargement sans fin | Couper le serveur pendant une recherche instantanée → message d'erreur au bout de 8 s max | | |
| Message qui disparaît trop vite | Les erreurs restent jusqu'à fermeture ; les succès ≥ 5 s | | |
| Couleur seule pour signaler | Afficher en niveaux de gris : erreurs, succès, retards restent identifiables (icône + texte) | | |
| Aucun retour après une action | Parcourir toutes les actions POST : chacune produit un message | | |

---

## Sécurité transverse

| Point | Test à faire | Résultat | Notes |
|---|---|---|---|
| Injection SQL | `git grep -n "query(\|exec(" app-flight-php/app` : aucune variable concaténée ; rechercher `' OR 1=1 --` → aucun effet | | |
| XSS | Créer un livre avec le titre `<script>alert(1)</script>` → affiché comme texte partout | | |
| CSRF | Envoyer un POST sans `_csrf` ou avec un mauvais jeton → refusé | | |
| Session fixée | L'id de session (cookie) change après la connexion | | |
| Cookie de session | `HttpOnly` et `SameSite=Lax` visibles dans les outils dev | | |
| Mass assignment | Champs inconnus ajoutés à un formulaire → ignorés (livre, profil, inscription) | | |
| Fichiers sensibles | `/app/config/config.php`, `/app/log/…`, `/database/data.sqlite` → inaccessibles (seul `public/` est servi) | | |
| Mode debug | `display_errors` désactivé dans la config de démo | | |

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
| GET | `/admin/journal` | 🔒 | ⛔ | ⛔ | ✅ | à venir |
