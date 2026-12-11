# Parcours de vérification — Bibliothèque (Flight PHP)

À faire à deux, une fois sur **ordinateur** et une fois sur **téléphone** (le même site, ouvert dans le navigateur
du téléphone). Cocher chaque étape ; noter tout ce qui bloque ou surprend dans la colonne « Remarque ».

---

## 0. Avant de commencer

```bash
cd app-flight-php
php database/reset.php          # base neuve : schéma + migrations + données de démo
php -S 0.0.0.0:8000 -t public   # 0.0.0.0 pour pouvoir l'ouvrir depuis le téléphone
```

- **Ordinateur :** http://localhost:8000
- **Téléphone :** même Wi-Fi que l'ordinateur, puis `http://<IP de l'ordinateur>:8000` (IP avec `ip a` ou `hostname -I`).
  Mettre aussi `'url' => 'http://<IP>:8000'` dans `app/config/config.php`, sinon les liens des e-mails pointent vers `localhost`.

**Comptes de démo** (mot de passe : `Biblio123!`) :

| Compte | Rôle | Particularité |
|---|---|---|
| `admin@biblio.test` | admin | voit tout, prépare et remet les demandes |
| `auteur1@biblio.test` | auteur | peut ajouter / modifier ses livres |
| `lecteur1@biblio.test` | lecteur | 2 emprunts en cours, 1 demande envoyée |
| `lecteur2@biblio.test` | lecteur | 1 demande prête à retirer |
| `lecteur3@biblio.test` | lecteur | e-mail **non vérifié** |

**E-mails :** les adresses `@biblio.test` n'existent pas.
- Avec `'transport' => 'fichier'`, chaque e-mail est écrit dans `app/log/mails/` : ouvrir le fichier `.html` et cliquer le lien.
- Avec `'transport' => 'smtp'` (Gmail), utiliser **une vraie adresse à vous** pour les parcours 1 et 2 (inscription avec votre adresse).

---

## 1. Inscription et vérification de l'e-mail

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 1.1 | Visiteur → « Inscription », envoyer le formulaire **vide** | messages d'erreur sous chaque champ, récapitulatif en haut | [ ] | |
| 1.2 | Remplir avec une erreur (mots de passe différents) | erreur sous le champ, le reste de la saisie est conservé | [ ] | |
| 1.3 | Corriger et envoyer | message « vérifiez votre e-mail », redirection vers la connexion | [ ] | |
| 1.4 | Se connecter avec ce compte | bandeau « adresse non vérifiée » avec un bouton pour renvoyer le lien | [ ] | |
| 1.5 | Ouvrir l'e-mail reçu, cliquer le lien | message de succès, le bandeau disparaît | [ ] | |
| 1.6 | Recliquer le même lien | refusé : « lien pas valide ou expiré » | [ ] | |

## 2. Mot de passe oublié

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 2.1 | Déconnecté → « Mot de passe oublié », saisir une adresse **inconnue** | message « si un compte existe… » | [ ] | |
| 2.2 | Saisir l'adresse du compte du parcours 1 | **le même message** ; un e-mail arrive | [ ] | |
| 2.3 | Cliquer le lien, choisir un nouveau mot de passe | succès, retour à la connexion | [ ] | |
| 2.4 | Se connecter avec l'**ancien** mot de passe | refusé | [ ] | |
| 2.5 | Se connecter avec le **nouveau** | connecté | [ ] | |
| 2.6 | Recliquer le lien de l'e-mail | refusé : lien déjà utilisé | [ ] | |

## 3. Demande d'emprunt (la « commande ») et son historique

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 3.1 | `lecteur2` → Catalogue → filtrer par catégorie, trier par titre | liste filtrée et triée, filtres gardés dans l'adresse | [ ] | |
| 3.2 | Ouvrir un livre disponible → « Ajouter à ma sélection » | message de succès ; compteur sur « Ma sélection » dans le menu | [ ] | |
| 3.3 | Ajouter un **deuxième** livre, puis cliquer encore « Ajouter » sur le premier | 2 livres ; le second clic dit « déjà dans votre sélection » | [ ] | |
| 3.4 | « Ma sélection » → « Envoyer la demande » | fiche de la demande, statut **Envoyée** ; la disponibilité des livres baisse | [ ] | |
| 3.5 | Se déconnecter, `admin` → « Demandes d'emprunt » → ouvrir la demande | boutons « Livres prêts à l'accueil » et « Annuler » | [ ] | |
| 3.6 | « Livres prêts à l'accueil » | statut **Prête à retirer** ; le lecteur reçoit une notification | [ ] | |
| 3.7 | « Remettre les livres au lecteur » | statut **Retirée** ; un emprunt par livre, avec date de retour | [ ] | |
| 3.8 | Regarder « Suivi de la demande » | Envoyée → Prête → Retirée, avec la date et qui l'a fait | [ ] | |
| 3.9 | « Imprimer le bordereau » | aperçu propre noir sur blanc, sans menu ni boutons | [ ] | |
| 3.10 | `lecteur1` : taper l'adresse `/demandes/<n° de la demande de lecteur2>` | page introuvable (404) | [ ] | |

## 4. Corbeille et restauration

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 4.1 | `admin` → un livre **non emprunté** → « Supprimer » | page de confirmation, puis message avec « Annuler » | [ ] | |
| 4.2 | Chercher le livre dans le catalogue | il n'apparaît plus | [ ] | |
| 4.3 | Administration → « Corbeille » | le livre y est | [ ] | |
| 4.4 | « Restaurer » | il revient dans le catalogue | [ ] | |
| 4.5 | Essayer de supprimer un livre **en cours d'emprunt** | refusé avec un message clair | [ ] | |

## 5. Tableau de bord et alertes

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 5.1 | `admin` → « Tableau de bord » | chiffres clés, graphiques, alerte « livre(s) sans aucun exemplaire disponible » | [ ] | |
| 5.2 | Cliquer « Voir ces livres dans le catalogue » | catalogue filtré sur « Aucun exemplaire disponible », même nombre que l'alerte | [ ] | |
| 5.3 | Cliquer le chiffre « En retard » | liste des emprunts filtrée sur « En retard », même nombre | [ ] | |
| 5.4 | Changer la période (du / au) | les graphiques changent | [ ] | |

## 6. Langue et préférences

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 6.1 | `lecteur1` → « Paramètres » → langue English, 10 par page | page en anglais, message de succès | [ ] | |
| 6.2 | Se déconnecter, se reconnecter **depuis l'autre appareil** | toujours en anglais, 10 éléments par page | [ ] | |
| 6.3 | Remettre le français | page en français | [ ] | |

## 7. Droits et action interdite

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 7.1 | `lecteur1` : taper `/admin/journal` | page « accès refusé » (403), sans détail technique | [ ] | |
| 7.2 | `auteur1` : modifier un livre **d'un autre auteur** (adresse `/livres/<id>/modifier`) | 403 | [ ] | |
| 7.3 | Visiteur : taper `/mes-emprunts` | renvoyé vers la connexion, puis ramené à la page après connexion | [ ] | |
| 7.4 | `lecteur3` (non vérifié) : ajouter un livre à sa sélection | refusé : « Vérifiez votre adresse e-mail » | [ ] | |

## 8. Journal

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 8.1 | Se tromper 2 fois de mot de passe sur `lecteur1` | message « e-mail ou mot de passe incorrect » | [ ] | |
| 8.2 | `admin` → « Journal » | on retrouve : connexions échouées, demande envoyée / préparée / remise, suppression et restauration du livre | [ ] | |
| 8.3 | Filtrer action = « Connexion échouée », du / au = aujourd'hui | seulement ces lignes ; aucune ne montre un mot de passe | [ ] | |

## 9. Perte de connexion

Sur **ordinateur** : outils du navigateur (F12) → onglet Réseau → « Hors ligne ».
Sur **téléphone** : couper le Wi-Fi et les données juste avant d'envoyer.

| # | Action | Résultat attendu | OK | Remarque |
|---|---|---|---|---|
| 9.1 | Remplir le formulaire de profil (ou un livre), passer hors ligne, envoyer | bandeau « Pas de connexion internet », la saisie reste | [ ] | |
| 9.2 | Remettre le réseau | « La connexion est revenue » + bouton « Réessayer l'envoi » | [ ] | |
| 9.3 | Cliquer « Réessayer l'envoi » | enregistré **une seule fois**, message de succès | [ ] | |

## 10. Spécial téléphone

| # | Point à regarder | OK | Remarque |
|---|---|---|---|
| 10.1 | Le menu s'ouvre et se ferme, on atteint toutes les pages | [ ] | |
| 10.2 | Aucune page ne défile de gauche à droite | [ ] | |
| 10.3 | Les boutons se touchent facilement du doigt | [ ] | |
| 10.4 | Les tableaux (emprunts, demandes) restent lisibles | [ ] | |
| 10.5 | Thème sombre : tout reste lisible | [ ] | |

---

**Fait par :** ……………… **Appareil :** ordinateur / téléphone (modèle : ………) **Date :** ………

**Problèmes trouvés :**

1. …
