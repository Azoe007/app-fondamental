-- Généré par php database/export_sql.php le 2026-12-11 07:41 UTC — ne pas modifier à la main.
PRAGMA foreign_keys = ON;

CREATE TABLE utilisateur (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT    NOT NULL,
    prenom            TEXT    NOT NULL,
    email             TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash TEXT    NOT NULL,
    role              TEXT    NOT NULL DEFAULT 'lecteur' CHECK (role IN ('lecteur', 'auteur', 'admin')),
    email_verifie_le  TEXT,
    actif             INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    session_version   INTEGER NOT NULL DEFAULT 1,
    cree_le           TEXT    NOT NULL DEFAULT (datetime('now')),
    maj_le            TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le       TEXT
);

CREATE TABLE categorie (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT    NOT NULL UNIQUE COLLATE NOCASE
);

CREATE TABLE livre (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    titre          TEXT    NOT NULL,
    isbn           TEXT    UNIQUE,
    resume         TEXT,
    annee          INTEGER CHECK (annee IS NULL OR annee BETWEEN 0 AND 9999),
    nb_exemplaires INTEGER NOT NULL DEFAULT 1 CHECK (nb_exemplaires >= 1),
    -- RESTRICT : pas de livre orphelin (règle métier 6 : une catégorie utilisée ne se supprime pas)
    categorie_id   INTEGER NOT NULL REFERENCES categorie (id) ON DELETE RESTRICT,
    auteur_id      INTEGER NOT NULL REFERENCES utilisateur (id) ON DELETE RESTRICT,
    statut         TEXT    NOT NULL DEFAULT 'brouillon' CHECK (statut IN ('brouillon', 'publie')),
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now')),
    maj_le         TEXT    NOT NULL DEFAULT (datetime('now')),
    supprime_le    TEXT
);

CREATE TABLE emprunt (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    -- RESTRICT : un livre avec un historique d'emprunts ne peut pas être supprimé définitivement (règle 5)
    livre_id        INTEGER NOT NULL REFERENCES livre (id) ON DELETE RESTRICT,
    utilisateur_id  INTEGER NOT NULL REFERENCES utilisateur (id) ON DELETE RESTRICT,
    emprunte_le     TEXT    NOT NULL DEFAULT (datetime('now')),
    retour_prevu_le TEXT    NOT NULL,
    rendu_le        TEXT,
    CHECK (retour_prevu_le >= emprunte_le),
    CHECK (rendu_le IS NULL OR rendu_le >= emprunte_le)
);

CREATE TABLE jeton (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL REFERENCES utilisateur (id) ON DELETE CASCADE,
    type           TEXT    NOT NULL CHECK (type IN ('verif_email', 'reset_mdp', 'changement_email')),
    token_hash     TEXT    NOT NULL UNIQUE,
    donnee         TEXT,
    expire_le      TEXT    NOT NULL,
    utilise_le     TEXT,
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE notification (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL REFERENCES utilisateur (id) ON DELETE CASCADE,
    message        TEXT    NOT NULL,
    lien           TEXT,
    lu_le          TEXT,
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE tentative_connexion (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    email   TEXT    NOT NULL COLLATE NOCASE,
    ip      TEXT    NOT NULL,
    cree_le TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE journal (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    -- SET NULL : on garde la trace même si le compte disparaît
    utilisateur_id INTEGER REFERENCES utilisateur (id) ON DELETE SET NULL,
    action         TEXT    NOT NULL,
    entite         TEXT    NOT NULL,
    entite_id      INTEGER,
    details        TEXT CHECK (details IS NULL OR json_valid(details)),
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE migration (
            nom          TEXT PRIMARY KEY,
            appliquee_le TEXT NOT NULL DEFAULT (datetime('now'))
        );

CREATE TABLE demande (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    -- RESTRICT : on garde la trace des demandes d'un compte (les comptes ne sont que désactivés)
    utilisateur_id INTEGER NOT NULL REFERENCES utilisateur (id) ON DELETE RESTRICT,
    -- panier = sélection en cours (brouillon) ; envoyee = transmise à la bibliothèque ;
    -- prete = livres mis de côté à l'accueil ; retiree = livres remis (emprunts créés) ; annulee
    statut         TEXT    NOT NULL DEFAULT 'panier'
                           CHECK (statut IN ('panier', 'envoyee', 'prete', 'retiree', 'annulee')),
    envoyee_le     TEXT,
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now')),
    maj_le         TEXT    NOT NULL DEFAULT (datetime('now')), vue_le TEXT,
    CHECK (statut = 'panier' OR envoyee_le IS NOT NULL)
);

CREATE TABLE demande_ligne (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    demande_id INTEGER NOT NULL REFERENCES demande (id) ON DELETE CASCADE,
    -- RESTRICT : un livre présent dans une demande envoyée ne peut pas être supprimé définitivement
    livre_id   INTEGER NOT NULL REFERENCES livre (id) ON DELETE RESTRICT,
    -- rempli au retrait : l'emprunt créé pour cette ligne
    emprunt_id INTEGER UNIQUE REFERENCES emprunt (id) ON DELETE RESTRICT,
    ajoute_le  TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (demande_id, livre_id)
);

CREATE TABLE demande_historique (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    demande_id     INTEGER NOT NULL REFERENCES demande (id) ON DELETE CASCADE,
    ancien_statut  TEXT,
    nouveau_statut TEXT    NOT NULL,
    -- SET NULL : la ligne d'historique reste même si le compte disparaît
    utilisateur_id INTEGER REFERENCES utilisateur (id) ON DELETE SET NULL,
    motif          TEXT,
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE preference_utilisateur (
    -- clé primaire ET clé étrangère : une seule ligne de préférences par compte
    utilisateur_id INTEGER PRIMARY KEY REFERENCES utilisateur (id) ON DELETE CASCADE,
    langue         TEXT    NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    par_page       INTEGER NOT NULL DEFAULT 20 CHECK (par_page BETWEEN 5 AND 100),
    notif_email    INTEGER NOT NULL DEFAULT 1 CHECK (notif_email IN (0, 1)),
    maj_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_livre_titre     ON livre (titre);

CREATE INDEX idx_livre_categorie ON livre (categorie_id);

CREATE INDEX idx_livre_auteur    ON livre (auteur_id);

CREATE INDEX idx_emprunt_utilisateur ON emprunt (utilisateur_id);

CREATE INDEX idx_emprunt_livre_rendu ON emprunt (livre_id, rendu_le);

CREATE INDEX idx_emprunt_emprunte_le ON emprunt (emprunte_le);

CREATE INDEX idx_jeton_utilisateur ON jeton (utilisateur_id, type);

CREATE INDEX idx_notification_utilisateur ON notification (utilisateur_id, lu_le);

CREATE INDEX idx_tentative_email_date ON tentative_connexion (email, cree_le);

CREATE INDEX idx_journal_entite ON journal (entite, entite_id, cree_le);

CREATE UNIQUE INDEX idx_demande_un_panier ON demande (utilisateur_id) WHERE statut = 'panier';

CREATE INDEX idx_demande_statut ON demande (statut, envoyee_le);

CREATE INDEX idx_demande_ligne_livre ON demande_ligne (livre_id);

CREATE INDEX idx_demande_historique ON demande_historique (demande_id, cree_le);

