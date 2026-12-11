-- Demandes d'emprunt (panier) : un lecteur sélectionne plusieurs livres, envoie sa demande,
-- la bibliothèque la prépare puis remet les livres à l'accueil.
-- Correspond aux entités Order / OrderLine du cahier des charges, avec un historique des statuts (niveau 3).

-- La demande (« commande ») : une par passage à l'accueil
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
    maj_le         TEXT    NOT NULL DEFAULT (datetime('now')),
    CHECK (statut = 'panier' OR envoyee_le IS NOT NULL)
);

-- Un seul panier ouvert par lecteur (index partiel : ne concerne que les lignes au statut 'panier')
CREATE UNIQUE INDEX idx_demande_un_panier ON demande (utilisateur_id) WHERE statut = 'panier';
CREATE INDEX idx_demande_statut ON demande (statut, envoyee_le);

-- Les lignes (« OrderLine ») : un livre par ligne, un exemplaire par livre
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

CREATE INDEX idx_demande_ligne_livre ON demande_ligne (livre_id);

-- Historique des changements de statut : qui, quand, de quel statut vers quel statut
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

CREATE INDEX idx_demande_historique ON demande_historique (demande_id, cree_le);
