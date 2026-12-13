<?php
// Envoi de mails via SMTP, écrit à la main (sans librairie) avec fsockopen.
// Dialogue SMTP : EHLO -> STARTTLS -> EHLO -> AUTH LOGIN -> MAIL FROM -> RCPT TO -> DATA -> QUIT
require_once __DIR__ . '/../config/config.php';

/** Lit la réponse du serveur (elle peut tenir sur plusieurs lignes "250-..."). */
function smtp_lire($socket)
{
    $reponse = '';
    while (($ligne = fgets($socket, 515)) !== false) {
        $reponse .= $ligne;
        if (isset($ligne[3]) && $ligne[3] === ' ') { // "250 " = dernière ligne
            break;
        }
    }
    return $reponse;
}

/**
 * Envoie une commande et vérifie que le code de réponse est celui attendu.
 * Renvoie true si c'est bon, sinon false (et garde l'erreur dans $GLOBALS['smtp_erreur']).
 */
function smtp_commande($socket, $commande, $code_attendu)
{
    if ($commande !== null) {
        fwrite($socket, $commande . "\r\n");
    }
    $reponse = smtp_lire($socket);
    if (substr($reponse, 0, 3) !== (string) $code_attendu) {
        $GLOBALS['smtp_erreur'] = 'attendu ' . $code_attendu . ', reçu ' . trim($reponse);
        return false;
    }
    return true;
}

/** Écrit le mail dans logs/mails.log (quand le SMTP est désactivé ou en panne). */
function mail_journal($destinataire, $sujet, $html, $info = '')
{
    $ligne = '[' . date('Y-m-d H:i:s') . "] A: $destinataire | Sujet: $sujet $info\n"
           . strip_tags(str_replace(['<br>', '</p>'], "\n", $html)) . "\n-----\n";
    @file_put_contents(__DIR__ . '/../logs/mails.log', $ligne, FILE_APPEND);
}

/**
 * Envoie un mail HTML. Renvoie true si le serveur SMTP l'a accepté.
 * Si le SMTP n'est pas configuré, le mail est écrit dans logs/mails.log.
 */
function envoyer_mail($destinataire, $sujet, $html)
{
    global $CONFIG;

    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (empty($CONFIG['smtp_actif'])) {
        mail_journal($destinataire, $sujet, $html, '(SMTP désactivé)');
        return true;
    }

    $socket = @fsockopen($CONFIG['smtp_host'], (int) $CONFIG['smtp_port'], $errno, $errstr, 10);
    if (!$socket) {
        mail_journal($destinataire, $sujet, $html, "(connexion impossible : $errstr)");
        return false;
    }
    stream_set_timeout($socket, 10);

    // En-têtes + corps du mail. Le sujet est encodé en base64 pour les accents.
    $message  = 'From: =?UTF-8?B?' . base64_encode($CONFIG['smtp_nom']) . '?= <' . $CONFIG['smtp_from'] . ">\r\n";
    $message .= 'To: <' . $destinataire . ">\r\n";
    $message .= 'Subject: =?UTF-8?B?' . base64_encode($sujet) . "?=\r\n";
    $message .= 'Date: ' . date('r') . "\r\n";
    $message .= "MIME-Version: 1.0\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($html));
    $message .= "\r\n.";                                    // ligne avec un point = fin du mail

    // Chaque étape doit réussir, sinon on s'arrête (le && s'arrête au premier false).
    $ok = smtp_commande($socket, null, 220)                  // message d'accueil du serveur
       && smtp_commande($socket, 'EHLO localhost', 250)
       && smtp_commande($socket, 'STARTTLS', 220)            // on demande à passer en chiffré
       && stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
       && smtp_commande($socket, 'EHLO localhost', 250)
       && smtp_commande($socket, 'AUTH LOGIN', 334)
       && smtp_commande($socket, base64_encode($CONFIG['smtp_user']), 334)
       && smtp_commande($socket, base64_encode($CONFIG['smtp_pass']), 235)
       && smtp_commande($socket, 'MAIL FROM:<' . $CONFIG['smtp_from'] . '>', 250)
       && smtp_commande($socket, 'RCPT TO:<' . $destinataire . '>', 250)
       && smtp_commande($socket, 'DATA', 354)
       && smtp_commande($socket, $message, 250);

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    if (!$ok) {
        $erreur = $GLOBALS['smtp_erreur'] ?? 'chiffrement TLS impossible';
        error_log('SMTP : ' . $erreur);
        mail_journal($destinataire, $sujet, $html, '(échec : ' . $erreur . ')');
    }
    return $ok;
}

/** Habillage commun des mails. */
function mail_gabarit($titre, $contenu)
{
    global $CONFIG;
    return '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;border:2px solid #ff4f8b;border-radius:12px;padding:20px">'
         . '<h2 style="color:#ff4f8b;margin-top:0">🐛 ' . htmlspecialchars($titre) . '</h2>'
         . $contenu
         . '<p style="color:#888;font-size:12px;margin-top:24px">Adopte un Bug, parce que chaque bug mérite un foyer (et un correctif).<br>'
         . '<a href="' . htmlspecialchars($CONFIG['url_site']) . '">' . htmlspecialchars($CONFIG['url_site']) . '</a></p></div>';
}
