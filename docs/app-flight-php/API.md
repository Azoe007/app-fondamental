# API REST — Bibliothèque (version Flight PHP)

API JSON des **livres** de la bibliothèque. Elle utilise le même modèle (`LivreModel`) et les mêmes règles
de validation que le site : un livre créé par l'API apparaît tout de suite dans le catalogue, et inversement.

| | |
|---|---|
| Adresse de base | `http://localhost:8000/api/v1` (dépréciée) · `http://localhost:8000/api/v2` (actuelle) |
| Format | JSON en entrée et en sortie (`Content-Type: application/json`) |
| Dates | UTC, format `AAAA-MM-JJ HH:MM:SS` |
| Authentification | aucune (limite assumée pour le TP : toute personne qui connaît l'adresse peut écrire) |
| Visibilité | seuls les livres **publiés** et hors corbeille sont lisibles ; un brouillon répond 404 |

Lancer le serveur : `cd app-flight-php && php database/reset.php && php -S localhost:8000 -t public`.

---

## 1. Les champs d'un livre (corps de POST et PUT, v1 et v2)

`PUT` **remplace** le livre : il faut renvoyer tous les champs obligatoires, comme pour `POST`.

| Champ | Type | Obligatoire | Règle |
|---|---|---|---|
| `titre` | texte | oui | 200 caractères au plus |
| `nb_exemplaires` | entier | oui | entre 1 et 999 ; en modification, pas moins que les exemplaires empruntés ou réservés |
| `categorie_id` | entier | oui | catégorie existante |
| `auteur_id` | entier | oui | compte auteur ou admin existant |
| `statut` | texte | oui | `brouillon` ou `publie` |
| `isbn` | texte | non | ISBN-10 ou ISBN-13 valide, unique (tirets et espaces retirés) |
| `annee` | entier | non | entre 0 et l'année en cours |
| `resume` | texte | non | 5 000 caractères au plus |

Les champs inconnus sont ignorés. Les catégories existantes de la base de démonstration : 1 Roman, 2 Science-fiction,
3 Policier, 4 Histoire, 5 Sciences, 6 Informatique, 7 Jeunesse, 8 Poésie. Auteurs : 1 (admin), 2 et 3.

---

## 2. Version 2 (actuelle)

| Verbe | Adresse | Rôle | Codes de retour |
|---|---|---|---|
| GET | `/api/v2/livres` | liste paginée ; paramètres facultatifs `page` (≥ 1, défaut 1), `limite` (1 à 100, défaut 10), `statut` (`publie`) | 200, 400 |
| GET | `/api/v2/livres/{id}` | un livre (avec son résumé) | 200, 404 |
| POST | `/api/v2/livres` | créer un livre | 201 + en-tête `Location`, 400 |
| PUT | `/api/v2/livres/{id}` | remplacer un livre | 200, 400, 404 |
| DELETE | `/api/v2/livres/{id}` | mettre le livre à la corbeille (restaurable par l'admin sur le site) | 204, 404, 409 |

Toute adresse inconnue sous `/api/v2` répond `404`, un verbe non prévu `405` (avec l'en-tête `Allow`).

### Format des réponses v2

- Succès : `{ "data": … }` ; la liste ajoute `"meta": { "page", "limite", "total" }`.
- Erreur : `{ "erreur": { "code": "…", "message": "…", "champs": { "champ": "message" } } }` — `champs` seulement pour `VALIDATION`.

| `code` | Statut HTTP | Quand |
|---|---|---|
| `VALIDATION` | 400 | champ ou paramètre invalide (détail dans `champs`) |
| `JSON_INVALIDE` | 400 | corps qui n'est pas du JSON |
| `INTROUVABLE` | 404 | livre inexistant, brouillon ou à la corbeille |
| `ROUTE_INTROUVABLE` | 404 | adresse inconnue |
| `VERBE_NON_AUTORISE` | 405 | verbe non prévu sur cette adresse |
| `CONFLIT` | 409 | suppression d'un livre emprunté ou réservé |

### Exemples v2

**Liste paginée et filtrée**
```bash
curl -i "http://localhost:8000/api/v2/livres?page=1&limite=2&statut=publie"
```
```
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8

{"data":[{"id":10,"titre":"L'héritage d'Antananarivo","isbn":"9780000000101","annee":1990,"statut":"publie","exemplaires":{"total":2,"disponibles":1},"categorie_id":4,"categorie":"Histoire","auteur_id":2,"auteur_nom":"Mialy Rasoanaivo","date_creation":"2025-11-30 08:06:27"},{"id":24,"titre":"L'héritage de minuit","isbn":"9780000000248","annee":2016,"statut":"publie","exemplaires":{"total":3,"disponibles":3},"categorie_id":6,"categorie":"Informatique","auteur_id":3,"auteur_nom":"Tiana Andriamanana","date_creation":"2026-09-28 03:10:02"}],"meta":{"page":1,"limite":2,"total":39}}
```

**Paramètre invalide**
```bash
curl -i "http://localhost:8000/api/v2/livres?limite=500"
```
```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Paramètres de la requête invalides","champs":{"limite":"Le champ « limite » doit être compris entre 1 et 100."}}}
```

**Un livre**
```bash
curl -i http://localhost:8000/api/v2/livres/10
```
```
HTTP/1.1 200 OK

{"data":{"id":10,"titre":"L'héritage d'Antananarivo","isbn":"9780000000101","annee":1990,"statut":"publie","exemplaires":{"total":2,"disponibles":1},"categorie_id":4,"categorie":"Histoire","auteur_id":2,"auteur_nom":"Mialy Rasoanaivo","date_creation":"2025-11-30 08:06:27","resume":"Un regard documenté sur une période charnière, raconté à hauteur d'homme."}}
```

**Livre inexistant**
```bash
curl -i http://localhost:8000/api/v2/livres/99999
```
```
HTTP/1.1 404 Not Found

{"erreur":{"code":"INTROUVABLE","message":"Livre introuvable"}}
```

**Création**
```bash
curl -i -X POST http://localhost:8000/api/v2/livres -H "Content-Type: application/json" \
  -d '{"titre":"Contes de Madagascar","nb_exemplaires":2,"categorie_id":7,"auteur_id":2,"statut":"publie","annee":2021}'
```
```
HTTP/1.1 201 Created
Location: /api/v2/livres/51

{"data":{"id":51,"titre":"Contes de Madagascar","isbn":null,"annee":2021,"statut":"publie","exemplaires":{"total":2,"disponibles":2},"categorie_id":7,"categorie":"Jeunesse","auteur_id":2,"auteur_nom":"Mialy Rasoanaivo","date_creation":"2026-12-15 08:43:22","resume":null}}
```

**Création invalide**
```bash
curl -i -X POST http://localhost:8000/api/v2/livres -H "Content-Type: application/json" -d '{"titre":"","nb_exemplaires":0}'
```
```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Certains champs sont invalides","champs":{"titre":"Le champ « Titre » est obligatoire.","nb_exemplaires":"Le champ « Nombre d'exemplaires » doit être compris entre 1 et 999.","categorie_id":"Le champ « Catégorie » est obligatoire.","statut":"Le champ « Statut » est obligatoire.","auteur_id":"Le champ « Auteur » est obligatoire."}}}
```

**Modification**
```bash
curl -i -X PUT http://localhost:8000/api/v2/livres/51 -H "Content-Type: application/json" \
  -d '{"titre":"Contes de Madagascar (2e éd.)","nb_exemplaires":3,"categorie_id":7,"auteur_id":2,"statut":"publie","annee":2021}'
```
```
HTTP/1.1 200 OK

{"data":{"id":51,"titre":"Contes de Madagascar (2e éd.)","isbn":null,"annee":2021,"statut":"publie","exemplaires":{"total":3,"disponibles":3},"categorie_id":7,"categorie":"Jeunesse","auteur_id":2,"auteur_nom":"Mialy Rasoanaivo","date_creation":"2026-12-15 08:43:22","resume":null}}
```

**Suppression (corbeille)**
```bash
curl -i -X DELETE http://localhost:8000/api/v2/livres/51
```
```
HTTP/1.1 204 No Content
```

**Suppression d'un livre emprunté**
```bash
curl -i -X DELETE http://localhost:8000/api/v2/livres/3
```
```
HTTP/1.1 409 Conflict

{"erreur":{"code":"CONFLIT","message":"Livre en cours d'emprunt ou réservé : suppression impossible"}}
```

**Adresse inconnue, verbe non autorisé**
```bash
curl -i http://localhost:8000/api/v2/inconnu
curl -i -X PATCH http://localhost:8000/api/v2/livres
```
```
HTTP/1.1 404 Not Found
{"erreur":{"code":"ROUTE_INTROUVABLE","message":"Route introuvable"}}

HTTP/1.1 405 Method Not Allowed
Allow: POST, OPTIONS
{"erreur":{"code":"VERBE_NON_AUTORISE","message":"Verbe non autorisé sur cette route (autorisés : POST, OPTIONS)"}}
```

---

## 3. Version 1 (dépréciée)

Mêmes adresses sous `/api/v1`, même corps pour POST et PUT. Chaque réponse v1 porte les en-têtes :

```
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

| Verbe | Adresse | Rôle | Codes de retour |
|---|---|---|---|
| GET | `/api/v1/livres` | liste complète, sans pagination | 200 |
| GET | `/api/v1/livres/{id}` | un livre | 200, 404 |
| POST | `/api/v1/livres` | créer un livre | 201 + en-tête `Location`, 400 |
| PUT | `/api/v1/livres/{id}` | remplacer un livre | 200, 400, 404 |
| DELETE | `/api/v1/livres/{id}` | mettre le livre à la corbeille | 204, 404, 409 |

Erreurs v1 : `{ "erreur": "message" }` (un seul texte ; en validation, `champ : message ; champ : message`).

### Exemples v1

```bash
curl -i http://localhost:8000/api/v1/livres
```
```
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json; charset=utf-8

[{"id":10,"titre":"L'héritage d'Antananarivo","isbn":"9780000000101","annee":1990,"nb_exemplaires":2,"statut":"publie","auteur_id":2,"categorie_id":4,"categorie":"Histoire","auteur_nom":"Mialy Rasoanaivo","disponibles":1}, …]
```

```bash
curl -i http://localhost:8000/api/v1/livres/10
```
```
HTTP/1.1 200 OK

{"id":10,"titre":"L'héritage d'Antananarivo","isbn":"9780000000101","resume":"Un regard documenté sur une période charnière, raconté à hauteur d'homme.","annee":1990,"nb_exemplaires":2,"categorie_id":4,"auteur_id":2,"statut":"publie","cree_le":"2025-11-30 08:06:27","maj_le":"2025-11-30 08:06:27","supprime_le":null,"categorie":"Histoire","auteur_nom":"Mialy Rasoanaivo","en_cours":1,"disponibles":1}
```

```bash
curl -i http://localhost:8000/api/v1/livres/99999
```
```
HTTP/1.1 404 Not Found

{"erreur":"Livre introuvable"}
```

```bash
curl -i -X POST http://localhost:8000/api/v1/livres -H "Content-Type: application/json" \
  -d '{"titre":"Le Petit Prince malgache","nb_exemplaires":2,"categorie_id":1,"auteur_id":2,"statut":"publie","annee":2020}'
```
```
HTTP/1.1 201 Created
Location: /api/v1/livres/51

{"id":51,"titre":"Le Petit Prince malgache","isbn":null,"resume":null,"annee":2020,"nb_exemplaires":2,"categorie_id":1,"auteur_id":2,"statut":"publie", …}
```

```bash
curl -i -X POST http://localhost:8000/api/v1/livres -H "Content-Type: application/json" -d '{"titre":"","nb_exemplaires":-5}'
```
```
HTTP/1.1 400 Bad Request

{"erreur":"titre : Le champ « Titre » est obligatoire. ; nb_exemplaires : Le champ « Nombre d'exemplaires » doit être compris entre 1 et 999. ; categorie_id : Le champ « Catégorie » est obligatoire. ; statut : Le champ « Statut » est obligatoire. ; auteur_id : Le champ « Auteur » est obligatoire."}
```

```bash
curl -i -X PUT http://localhost:8000/api/v1/livres/51 -H "Content-Type: application/json" \
  -d '{"titre":"Le Petit Prince (2e édition)","nb_exemplaires":3,"categorie_id":1,"auteur_id":2,"statut":"publie"}'
```
```
HTTP/1.1 200 OK

{"id":51,"titre":"Le Petit Prince (2e édition)", … ,"nb_exemplaires":3, …}
```

```bash
curl -i -X DELETE http://localhost:8000/api/v1/livres/51
```
```
HTTP/1.1 204 No Content
```

```bash
curl -i -X POST http://localhost:8000/api/v1/livres -H "Content-Type: application/json" -d 'pas du json'
curl -i http://localhost:8000/api/v1/inconnu
```
```
HTTP/1.1 400 Bad Request
{"erreur":"Corps JSON invalide"}

HTTP/1.1 404 Not Found
{"erreur":"Route introuvable"}
```

---

## 4. Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` ou `{...}` | `{ "data": [...], "meta": {...} }` ou `{ "data": {...} }` |
| 2 | Nom du champ date | `cree_le` | `date_creation` |
| 3 | Forme du stock | `nb_exemplaires` et `disponibles` séparés | `exemplaires: { "total", "disponibles" }` |
| 4 | Pagination | aucune (toute la liste) | `?page=1&limite=10` + `meta.total` |
| 5 | Filtre | aucun | `?statut=publie` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |
| 7 | En-têtes de dépréciation | `Deprecation`, `Sunset`, `Link` | aucun |

Le corps envoyé en POST / PUT est le même dans les deux versions.

---

## 5. Calendrier

| Date | Étape |
|---|---|
| 15 décembre 2026 | v2 disponible ; v1 **dépréciée** (en-têtes `Deprecation` et `Sunset` sur toutes ses réponses) |
| 30 juin 2027, 23:59:59 GMT | **retrait** de la v1 (`Sunset`) : ses adresses répondront 404 |

---

## 6. Migrer un client de la v1 vers la v2

1. Remplacer `/api/v1/` par `/api/v2/` et lire les résultats dans `data` (au lieu de la racine).
2. Utiliser `meta.total` et `?page=` / `?limite=` au lieu de charger toute la liste.
3. Lire `date_creation` et `exemplaires.total` / `exemplaires.disponibles` à la place de `cree_le`, `nb_exemplaires`, `disponibles`.
4. Tester `erreur.code` (et non le texte) et afficher `erreur.champs` à côté de chaque champ du formulaire.
5. Surveiller l'en-tête `Sunset` des réponses v1 : la migration doit être terminée avant le 30 juin 2027.
