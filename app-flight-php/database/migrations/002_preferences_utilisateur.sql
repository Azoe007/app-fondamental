-- Préférences de l'utilisateur (niveau 3, partie 2) : sorties de la table utilisateur
-- vers leur propre table (« UserPreference »), reliée au compte par une clé étrangère.
-- Une ligne par compte au plus ; un compte sans ligne utilise les valeurs par défaut (fr, 20, notifications activées).

CREATE TABLE preference_utilisateur (
    -- clé primaire ET clé étrangère : une seule ligne de préférences par compte
    utilisateur_id INTEGER PRIMARY KEY REFERENCES utilisateur (id) ON DELETE CASCADE,
    langue         TEXT    NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    par_page       INTEGER NOT NULL DEFAULT 20 CHECK (par_page BETWEEN 5 AND 100),
    notif_email    INTEGER NOT NULL DEFAULT 1 CHECK (notif_email IN (0, 1)),
    maj_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- On recopie les préférences déjà choisies : aucune perte pour les comptes existants
INSERT INTO preference_utilisateur (utilisateur_id, langue, par_page, notif_email, maj_le)
SELECT id, langue, par_page, notif_email, maj_le FROM utilisateur;

-- Puis on retire les anciennes colonnes de utilisateur (SQLite 3.35 ou plus)
ALTER TABLE utilisateur DROP COLUMN langue;
ALTER TABLE utilisateur DROP COLUMN par_page;
ALTER TABLE utilisateur DROP COLUMN notif_email;
