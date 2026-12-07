<?php

// Dashboards (admin, reader, author) — Tahina
return [
    'titre' => 'Dashboard',
    'source' => 'Data as of :date — source: :source',
    'source_direct' => 'loans and catalogue, computed when the page opens',
    'source_emprunts_periode' => 'loans started from :du to :au (refreshed every 10 min)',
    'retour_prevu' => 'due on :date',

    'admin.chiffres' => 'Key figures',
    'admin.en_cours' => 'Current loans',
    'admin.en_retard' => 'Overdue loans',
    'admin.disponibles' => 'Available books',
    'admin.alerte_retards' => ':n loan(s) overdue by more than :jours days',
    'admin.voir_retards' => 'See all overdue loans',
    'admin.periode' => 'Period',
    'admin.du' => 'From',
    'admin.au' => 'To',
    'admin.appliquer' => 'Apply',
    'admin.trente_jours' => 'Last 30 days',
    'admin.graphique_mois' => 'Loans per month',
    'admin.graphique_categories' => 'Top 5 borrowed categories',
    'admin.col_mois' => 'Month',
    'admin.col_emprunts' => 'Loans',
    'admin.aucun_emprunt_periode' => 'No loans in this period.',
    'admin.raccourcis' => 'Shortcuts',

    'lecteur.titre' => 'My loans',
    'lecteur.en_cours' => 'Current',
    'lecteur.en_retard' => 'Overdue',
    'lecteur.alerte_retard' => 'You have :n overdue book(s) to return.',
    'lecteur.prochain_retour' => 'Next return:',
    'lecteur.aucun_titre' => 'No current loans',
    'lecteur.aucun_texte' => 'Pick an available book in the catalogue.',
    'lecteur.voir_tout' => 'See all my loans',

    'auteur.titre' => 'My books',
    'auteur.publies' => 'Published',
    'auteur.brouillons' => 'Drafts',
    'auteur.emprunts_en_cours' => 'Copies currently borrowed',
    'auteur.derniers_emprunts' => 'Latest loans of my books (:n in total)',
    'auteur.aucun_emprunt' => 'None of your books has been borrowed yet.',
];
