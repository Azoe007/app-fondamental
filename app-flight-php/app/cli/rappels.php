<?php

/*
 * Rappels d'emprunts (R-01) : à lancer une fois par jour (cron), ou à la main pour tester.
 *
 *   php app/cli/rappels.php
 *
 * - retour prévu dans moins de 2 jours → notification « Rappel »
 * - retour prévu dépassé               → notification « En retard »
 * Le texte contient le titre et la date : si la même notification existe déjà, elle n'est pas recréée.
 * Relancer le script le même jour ne prévient donc personne deux fois.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Script à lancer en ligne de commande.\n");
}

use app\models\EmpruntModel;
use app\models\NotificationModel;
use app\services\Notifier;

// Même démarrage que public/index.php, sans lancer le routeur : config, base, vues, Notifier.
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php';
$app = Flight::app();
$config = require __DIR__ . $ds . '..' . $ds . 'config' . $ds . 'config.php';
require __DIR__ . $ds . '..' . $ds . 'config' . $ds . 'services.php';

// En ligne de commande il n'y a pas de session (services.php ne l'ouvre pas) : une session vide suffit,
// personne n'est connecté et t() / date_courte() utilisent la langue de la config (changée pour chaque lecteur).
$sessionVide = new class {
    public function get(string $cle, mixed $defaut = null): mixed
    {
        return $defaut;
    }
};
Flight::map('session', fn () => $sessionVide);

const JOURS_AVANT = 2;

$db = Flight::db();
$emprunts = new EmpruntModel($db);
$notifications = new NotificationModel($db);

$maintenant = gmdate('Y-m-d H:i:s');
$envoyees = 0;
$dejaFaites = 0;

foreach ($emprunts->nonRendusAvant(gmdate('Y-m-d H:i:s', strtotime('+' . JOURS_AVANT . ' days'))) as $emprunt) {
    // Le message (et l'e-mail) dans la langue du lecteur, pas dans celle du serveur
    Flight::set('config', ['langue' => $emprunt['langue']] + $config);

    $cle = $emprunt['retour_prevu_le'] < $maintenant ? 'notifications.retard' : 'notifications.rappel';
    $message = t($cle, ['titre' => $emprunt['livre_titre'], 'date' => date_courte($emprunt['retour_prevu_le'])]);

    if ($notifications->existe((int) $emprunt['utilisateur_id'], $message)) {
        $dejaFaites++;
        continue;
    }
    Notifier::envoyer((int) $emprunt['utilisateur_id'], $message, '/mes-emprunts');
    $envoyees++;
}

echo "Rappels : $envoyees envoyé(s), $dejaFaites déjà envoyé(s) auparavant.\n";
