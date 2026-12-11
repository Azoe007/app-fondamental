-- Demandes « nouvelles » : la bibliothèque doit voir au premier coup d'œil celles qu'elle n'a pas encore ouvertes.
-- vue_le = première fois que l'admin a ouvert la demande (ou l'a fait avancer). NULL = pas encore vue.
ALTER TABLE demande ADD COLUMN vue_le TEXT;

-- Les demandes déjà traitées (prêtes, retirées, annulées) comptent comme vues
UPDATE demande SET vue_le = maj_le WHERE statut IN ('prete', 'retiree', 'annulee');
