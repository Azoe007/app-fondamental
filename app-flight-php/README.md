# Bibliothèque — version Flight PHP

Application web de gestion d'une bibliothèque : catalogue de livres, emprunts, comptes et tableau de bord.
Stack : PHP 8.2+ · Flight 3 sur le modèle `v5-flight` du cours (vues PHP, Tracy) · SQLite.

- Métier et règles : [README racine](../README.md)
- Structure du projet et contrats : [docs/app-flight-php/contrats.md](../docs/app-flight-php/contrats.md)
- Tâches : [docs/app-flight-php/todo.md](../docs/app-flight-php/todo.md)
- Contrôle final : [docs/app-flight-php/verification.md](../docs/app-flight-php/verification.md)

---

## 1. Prérequis

| Outil | Version | Vérifier avec |
|---|---|---|
| PHP | 8.2 ou plus | `php -v` |
| Composer | 2.x | `composer --version` |

Extensions PHP nécessaires (vérifier avec `php -m`) :

| Extension | Utilisée pour |
|---|---|
| `pdo_sqlite` | la base de données |
| `mbstring` | les textes accentués (validation, e-mails) |
| `openssl` | l'envoi d'e-mails en SMTP (TLS) |
| `fileinfo`, `json`, `session`, `ctype`, `filter`, `hash` | Flight et ses plugins (en général déjà présentes) |

Sous Debian / Ubuntu : `sudo apt install php-cli php-sqlite3 php-mbstring composer`.

## 2. Dépendances (installées par Composer)

| Paquet | Rôle |
|---|---|
| `flightphp/core` ^3.19 | le framework : routes, requêtes, vues |
| `flightphp/session` ^0.3 | les sessions (stockées dans `app/log/sessions/`) |
| `tracy/tracy` ^2.12 et `flightphp/tracy-extensions` | la barre de débogage et les pages d'erreur détaillées en mode `dev` |
| `phpmailer/phpmailer` ^7.5 | l'envoi des e-mails (vérification d'adresse, mot de passe oublié, notifications) |

Côté navigateur, [Chart.js](https://www.chartjs.org/) 4.4.1 (licence MIT) est fourni dans le dépôt
(`public/assets/js/vendor/chart.umd.min.js`) : les graphiques du tableau de bord marchent sans connexion
Internet. Les polices (Newsreader, Hanken Grotesk) viennent de Google Fonts : hors ligne, le navigateur
utilise une police de remplacement.

## 3. Installation et lancement

Toutes les commandes se lancent depuis le dossier `app-flight-php/`.

```bash
# 1. Installer les dépendances
composer install

# 2. Créer la configuration locale (fichier ignoré par Git)
cp app/config/config_sample.php app/config/config.php

# 3. Créer la base SQLite avec les données de démonstration
php database/reset.php

# 4. Lancer le serveur
php -S localhost:8000 -t public
```

Puis ouvrir <http://localhost:8000>.

## 4. Comptes de démonstration

Créés par `php database/reset.php`. **Mot de passe pour tous les comptes : `Biblio123!`**

| E-mail | Rôle | Remarque |
|---|---|---|
| `admin@biblio.test` | admin (bibliothécaire) | accès à tout : catégories, emprunts, utilisateurs, corbeille, journal |
| `auteur1@biblio.test` | auteur | crée des livres, ne modifie que les siens |
| `auteur2@biblio.test` | auteur | pour tester qu'un auteur ne peut pas modifier les livres d'un autre (403) |
| `lecteur1@biblio.test` | lecteur | emprunte des livres (3 au maximum) |
| `lecteur2@biblio.test` | lecteur | pour tester qu'un lecteur ne voit pas les emprunts d'un autre |
| `lecteur3@biblio.test` | lecteur | e-mail **non vérifié** : ne peut pas emprunter |

Le jeu de données contient aussi 8 catégories, des livres (dont des brouillons et des livres dans la
corbeille) et des emprunts rendus, en cours et en retard.

## 5. Base de données

| Commande | Effet |
|---|---|
| `php database/reset.php` | supprime la base et la recrée : schéma (`database/init.sql`) + migrations (`database/migrations/*.sql`) + données de démo (`database/seed.php`) |
| `php database/migrate.php` | met à jour une base **existante** sans perdre ses données : applique les migrations pas encore passées (`--statut` pour voir lesquelles) |
| `php database/export_sql.php` | régénère `database/schema.sql` (schéma complet) et `database/seed.sql` (données de démo) à partir de la base ; à relancer après `reset.php` quand une migration est ajoutée |
| `php database/reset.php --vide` | base neuve, sans aucune donnée |
| `php database/reset.php --livres=100000` | base de démo avec 100 000 livres (test de performance) |

La base est le fichier `database/data.sqlite` (ignoré par Git). Arrêter le serveur avant un `reset`
si la suppression échoue.

## 6. E-mails

Réglés dans la section `mail` de `app/config/config.php` :

- `'transport' => 'fichier'` (par défaut) : aucun e-mail n'est envoyé. Chaque e-mail est écrit dans
  `app/log/mails/`. On l'ouvre pour cliquer sur le lien (vérification d'adresse, mot de passe oublié…).
- `'transport' => 'smtp'` : vrai envoi. Pour Gmail : `smtp.gmail.com`, port `587`, `tls`, votre adresse
  en `utilisateur` et un **mot de passe d'application** (16 caractères) en `mot_de_passe`.
  Ne jamais mettre ce mot de passe dans `config_sample.php` : uniquement dans `config.php`.

Les liens des e-mails sont construits avec `'url'` (par défaut `http://localhost:8000`) : le changer si
le serveur tourne sur un autre port.

## 7. Scripts utiles

| Commande | Rôle |
|---|---|
| `php app/cli/rappels.php` | envoie les rappels de retour (J-2) et les avis de retard, sans doublon. À lancer une fois par jour |
| `php app/cli/audit_routes.php` | vérifie automatiquement les droits sur toutes les routes, pour les 4 profils (serveur lancé) |
| `php app/cli/test_validator.php` | tests du validateur de formulaires |

## 8. Mode développement / production

Dans `app/config/config.php`, `'mode' => 'dev'` affiche la barre Tracy et le détail des erreurs.
Mettre `'mode' => 'prod'` pour une démonstration : les erreurs affichent alors seulement les pages
403 / 404 / 500 de l'application, sans détail technique.

## 9. Problèmes fréquents

| Symptôme | Solution |
|---|---|
| `could not find driver` | l'extension `pdo_sqlite` manque : l'installer (`php-sqlite3`) |
| Erreur à l'envoi d'un e-mail | `config.php` trop ancien : recopier les sections `mail`, `url` et `langue` depuis `config_sample.php` |
| « Impossible de supprimer data.sqlite » | arrêter le serveur PHP, puis relancer `php database/reset.php` |
| Graphiques absents sur le tableau de bord | JavaScript désactivé ou `public/assets/js/vendor/chart.umd.min.js` manquant : le tableau de données s'affiche à la place |
| `no such table: demande` ou `preference_utilisateur` | base créée avant les migrations : `php database/migrate.php` (garde les données) |

## 10. Fonctions non terminées et limites connues

| Point | État | Commentaire |
|---|---|---|
| Répétition complète de la démonstration | à faire | parcours testés un par un, pas encore joués d'un bout à l'autre à deux |
| Test par une personne extérieure | à faire | prévu sur le parcours « emprunter des livres » |
| Maquettes de l'interface | à faire | la charte et les composants sont décrits dans `docs/app-flight-php/design.md`, captures d'écran hors dépôt |
| `schema.sql` / `seed.sql` | fait | `database/schema.sql` et `database/seed.sql` sont générés par `php database/export_sql.php` ; la source reste `init.sql` + migrations + `seed.php` |
| Retrait partiel d'une demande | non prévu | une demande est remise en entier ; un livre absent se traite en annulant puis en refaisant une demande |
| Rappels d'emprunt | manuel | `php app/cli/rappels.php` doit être lancé chaque jour (pas de tâche planifiée installée) |
| Perte de connexion | partiel | détection hors ligne, envoi bloqué, saisie gardée et bouton « Réessayer » ; pas de mode hors ligne complet (les pages ne s'ouvrent pas sans réseau) |
| Corbeille | volontaire | jamais vidée automatiquement : la suppression définitive reste une décision de l'admin, journalisée |
| Envoi d'e-mails | dépend de la configuration | par défaut écrits dans `app/log/mails/` ; vrai envoi seulement avec un compte SMTP dans `config.php` |
