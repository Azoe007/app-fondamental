# Modèle de données — version Flight PHP

Schéma de départ : `app-flight-php/database/init.sql`. Changements suivants : `app-flight-php/database/migrations/*.sql`
(appliqués une seule fois, notés dans la table `migration`). GitHub affiche ce schéma directement.

```mermaid
erDiagram
    UTILISATEUR ||--o{ LIVRE : "écrit (auteur_id)"
    CATEGORIE ||--o{ LIVRE : "classe"
    UTILISATEUR ||--o{ EMPRUNT : "emprunte"
    LIVRE ||--o{ EMPRUNT : "est emprunté"
    UTILISATEUR ||--o{ DEMANDE : "envoie"
    DEMANDE ||--|{ DEMANDE_LIGNE : "contient"
    LIVRE ||--o{ DEMANDE_LIGNE : "est demandé"
    DEMANDE_LIGNE |o--o| EMPRUNT : "devient (au retrait)"
    DEMANDE ||--o{ DEMANDE_HISTORIQUE : "trace"
    UTILISATEUR ||--o{ NOTIFICATION : "reçoit"
    UTILISATEUR ||--o{ JETON : "possède"
    UTILISATEUR |o--o{ JOURNAL : "agit"

    UTILISATEUR { int id PK
        text email UK
        text mot_de_passe_hash
        text role "lecteur | auteur | admin"
        text email_verifie_le
        int actif
        text supprime_le }
    CATEGORIE { int id PK
        text nom UK }
    LIVRE { int id PK
        text titre
        text isbn UK
        int nb_exemplaires "CHECK >= 1"
        int categorie_id FK "RESTRICT"
        int auteur_id FK "RESTRICT"
        text statut "brouillon | publie"
        text supprime_le }
    EMPRUNT { int id PK
        int livre_id FK "RESTRICT"
        int utilisateur_id FK "RESTRICT"
        text emprunte_le
        text retour_prevu_le
        text rendu_le }
    DEMANDE { int id PK
        int utilisateur_id FK "RESTRICT"
        text statut "panier | envoyee | prete | retiree | annulee"
        text envoyee_le
        text maj_le }
    DEMANDE_LIGNE { int id PK
        int demande_id FK "CASCADE"
        int livre_id FK "RESTRICT"
        int emprunt_id FK "UNIQUE, RESTRICT"
        text ajoute_le }
    DEMANDE_HISTORIQUE { int id PK
        int demande_id FK "CASCADE"
        text ancien_statut
        text nouveau_statut
        int utilisateur_id FK "SET NULL"
        text motif
        text cree_le }
    NOTIFICATION { int id PK
        int utilisateur_id FK "CASCADE"
        text message
        text lu_le }
    JETON { int id PK
        int utilisateur_id FK "CASCADE"
        text type
        text token_hash UK
        text expire_le
        text utilise_le }
    JOURNAL { int id PK
        int utilisateur_id FK "SET NULL"
        text action
        text entite
        int entite_id
        text details "JSON"
        text cree_le }
```

Correspondance avec le cahier des charges : Customer = lecteur (`utilisateur`), Product = `livre`, Category = `categorie`,
Order = `demande`, OrderLine = `demande_ligne`, AuditLog = `journal`. Le statut d'un emprunt (en cours, en retard, rendu)
n'est pas stocké : il est calculé à partir des dates.

## Statuts d'une demande

| Départ | Suivants possibles | Qui |
|---|---|---|
| `panier` (sélection) | `envoyee` | le lecteur |
| `envoyee` | `prete`, `annulee` | la bibliothèque (admin) ; le lecteur peut annuler |
| `prete` (à l'accueil) | `retiree`, `annulee` | la bibliothèque ; le lecteur peut annuler |
| `retiree` | — (un emprunt a été créé pour chaque livre) | |
| `annulee` | — (les exemplaires redeviennent disponibles) | |

Contrôlé deux fois côté serveur : `DemandeModel::TRANSITIONS` (le `UPDATE … WHERE statut = :ancien` refuse un changement
déjà fait par quelqu'un d'autre) et `Policy::peutChangerStatutDemande` (le rôle).
