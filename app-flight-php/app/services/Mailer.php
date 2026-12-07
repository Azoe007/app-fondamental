<?php

declare(strict_types=1);

namespace app\services;

use Flight;
use PHPMailer\PHPMailer\Exception as ExceptionMail;
use PHPMailer\PHPMailer\PHPMailer;
use Tracy\Debugger;

/**
 * Envoi des e-mails (A-04), avec PHPMailer. Seule classe du projet qui sait envoyer un e-mail.
 * Réglages dans config['mail'] : 'fichier' (écrit dans app/log/mails/) ou 'smtp' (vrai envoi, ex. Gmail).
 */
class Mailer
{
    /**
     * Envoie un e-mail HTML (une version texte est générée automatiquement).
     *
     * @return bool false si l'envoi a échoué (le détail est écrit dans app/log/mails.log) : l'appelant
     *              affiche un message, mais l'application ne plante pas.
     */
    public static function envoyer(string $destinataire, string $sujet, string $html): bool
    {
        $config = Flight::get('config')['mail'];

        if ($config['transport'] === 'fichier') {
            return self::ecrireFichier($destinataire, $sujet, $html);
        }

        $mail = new PHPMailer(true); // true : les erreurs deviennent des exceptions
        try {
            $mail->isSMTP();
            $mail->Host = $config['hote'];
            $mail->Port = (int) $config['port'];
            $mail->SMTPSecure = $config['securite'];        // 'tls' = STARTTLS sur le port 587
            $mail->SMTPAutoTLS = $config['securite'] !== '';
            $mail->SMTPAuth = $config['utilisateur'] !== '';
            $mail->Username = $config['utilisateur'];
            $mail->Password = $config['mot_de_passe'];
            $mail->Timeout = 10;                             // pas d'attente sans fin si le serveur ne répond pas
            $mail->CharSet = PHPMailer::CHARSET_UTF8;        // accents corrects

            $mail->setFrom($config['expediteur'] ?: $config['utilisateur'], $config['nom_expediteur']);
            $mail->addAddress($destinataire);
            $mail->Subject = $sujet;
            $mail->msgHTML($html);                           // corps HTML + version texte (AltBody)

            $mail->send();

            return true;
        } catch (ExceptionMail $e) {
            Debugger::log("Échec d'envoi à $destinataire ($sujet) : " . $mail->ErrorInfo, 'mails');

            return false;
        }
    }

    /**
     * Mode 'fichier' : l'e-mail est enregistré dans app/log/mails/ au lieu d'être envoyé.
     */
    private static function ecrireFichier(string $destinataire, string $sujet, string $html): bool
    {
        $dossier = __DIR__ . '/../log/mails';
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true)) {
            return false;
        }
        // suffixe aléatoire : deux e-mails à la même adresse dans la même seconde ne s'écrasent pas
        $nom = gmdate('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '_', $destinataire) . '-' . bin2hex(random_bytes(3)) . '.html';
        $entete = '<!-- À : ' . htmlspecialchars($destinataire) . ' | Sujet : ' . htmlspecialchars($sujet) . " -->\n";

        return file_put_contents($dossier . '/' . $nom, $entete . $html) !== false;
    }
}
