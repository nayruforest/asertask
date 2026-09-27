<?php
namespace Src\Services;

class MailService {
    /**
     * Envoie un email de réinitialisation de mot de passe au format HTML soigné.
     *
     * @param string $toEmail Adresse du destinataire
     * @param string $userName Nom de l'utilisateur
     * @param string $resetUrl Lien complet de réinitialisation
     * @param string|null &$errorMessage Message d'erreur détaillé en cas d'échec
     * @return bool
     */
    public static function sendPasswordReset(string $toEmail, string $userName, string $resetUrl, ?string &$errorMessage = null): bool {
    /**
     * Envoie un email générique au format HTML via SMTP ou PHP mail().
     *
     * @param string $toEmail Adresse du destinataire
     * @param string $subject Sujet de l'email
     * @param string $htmlBody Contenu HTML
     * @param string|null &$errorMessage Message d'erreur éventuel
     * @return bool
     */
    public static function sendEmail(string $toEmail, string $subject, string $htmlBody, ?string &$errorMessage = null): bool {
        $fromEmail = defined('MAIL_FROM') ? MAIL_FROM : 'maximechartogne@asertask.adkynet.eu';
        $fromName  = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'ASERTask Support';

        $subject = "Réinitialisation de votre mot de passe - ASERTask";
        $htmlBody = self::renderPasswordResetTemplate($userName, $resetUrl, $fromEmail);

        // Journaliser le lien en local pour faciliter les tests et le débogage
        // Journaliser le mail en local pour faciliter les tests
        $isLocal = (strpos(APP_URL, 'localhost') !== false || strpos(APP_URL, '127.0.0.1') !== false);
        if ($isLocal) {
            error_log("[ASERTask Dev] Lien de réinitialisation pour {$toEmail} : {$resetUrl}");
            error_log("[ASERTask Dev Mail] Vers {$toEmail} | Sujet: {$subject}");
        }

        $driver = defined('MAIL_DRIVER') ? strtolower(MAIL_DRIVER) : 'smtp';
        $hasSmtpPass = defined('SMTP_PASS') && !empty(SMTP_PASS);

        // 1. Si le mode SMTP est activé ou si un mot de passe SMTP est configuré (Recommandé Plesk)
        if ($driver === 'smtp' || $hasSmtpPass) {
            $smtpError = null;
            $smtpSuccess = self::sendViaSmtp($toEmail, $fromEmail, $fromName, $subject, $htmlBody, $smtpError);
            if ($smtpSuccess) {
                return true;
            }

            $errorMessage = "Échec de l'envoi SMTP : " . $smtpError;
            if ($isLocal) {
                $errorMessage .= " (Lien direct de test : " . $resetUrl . ")";
            }
            return false;
        }

        // 2. Sinon, tentative via la fonction native PHP mail()
        $mailError = null;
        $mailSuccess = self::sendViaPhpMail($toEmail, $fromEmail, $fromName, $subject, $htmlBody, $mailError);
        if ($mailSuccess) {
            return true;
        }

        $errorMessage = $mailError ?: "Échec de l'envoi de l'email via mail().";
        if ($isLocal) {
            $errorMessage .= " (Lien direct de test : " . $resetUrl . ")";
        }

        return false;
    }

    /**
     * Envoie un email de réinitialisation de mot de passe au format HTML soigné.
     *
     * @param string $toEmail Adresse du destinataire
     * @param string $userName Nom de l'utilisateur
     * @param string $resetUrl Lien complet de réinitialisation
     * @param string|null &$errorMessage Message d'erreur détaillé en cas d'échec
     * @return bool
     */
    public static function sendPasswordReset(string $toEmail, string $userName, string $resetUrl, ?string &$errorMessage = null): bool {
        $fromEmail = defined('MAIL_FROM') ? MAIL_FROM : 'maximechartogne@asertask.adkynet.eu';
        $subject = "Réinitialisation de votre mot de passe - ASERTask";
        $htmlBody = self::renderPasswordResetTemplate($userName, $resetUrl, $fromEmail);
        return self::sendEmail($toEmail, $subject, $htmlBody, $errorMessage);
    }

    /**
     * Envoie un email de notification lorsqu'une tâche est attribuée à un membre.
     *
     * @param string $toEmail Adresse du destinataire
     * @param string $userName Nom du destinataire
     * @param string $taskTitle Titre de la tâche
     * @param string|null $taskDescription Description de la tâche
     * @param string $dueDate Date d'échéance (YYYY-MM-DD HH:MM:SS)
     * @param string $eventName Titre de l'événement associé
     * @param int $eventId Identifiant de l'événement
     * @param string $assignedByName Nom de la personne qui attribue la tâche
     * @param string|null &$errorMessage Message d'erreur éventuel
     * @return bool
     */
    public static function sendTaskAssigned(
        string $toEmail,
        string $userName,
        string $taskTitle,
        ?string $taskDescription,
        string $dueDate,
        string $eventName,
        int $eventId,
        string $assignedByName,
        ?string &$errorMessage = null
    ): bool {
        $fromEmail = defined('MAIL_FROM') ? MAIL_FROM : 'maximechartogne@asertask.adkynet.eu';
        $subject = "Nouvelle tâche assignée : {$taskTitle} - ASERTask";
        $taskUrl = rtrim(APP_URL, '/') . '/index.php?route=dashboard&event_id=' . $eventId;
        $htmlBody = self::renderTaskAssignedTemplate(
            $userName,
            $taskTitle,
            $taskDescription,
            $dueDate,
            $eventName,
            $assignedByName,
            $taskUrl,
            $fromEmail
        );
        return self::sendEmail($toEmail, $subject, $htmlBody, $errorMessage);
    }

    /**
     * Envoi via la fonction native PHP mail() avec gestion de résilience.
     */
    private static function sendViaPhpMail(string $toEmail, string $fromEmail, string $fromName, string $subject, string $htmlBody, ?string &$error = null): bool {
        $encodedSubject = "=?UTF-8?B?" . base64_encode($subject) . "?=";

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'From: ' . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromEmail),
            'Reply-To: ' . $fromEmail,
            'Return-Path: ' . $fromEmail,
            'X-Mailer: PHP/' . phpversion()
        ];

        // Format standard Unix avec sauts de ligne "\n"
        $headerString = implode("\n", $headers);

        if (function_exists('error_clear_last')) {
            error_clear_last();
        }

        // 1ère tentative : avec le paramètre d'enveloppe -f (compatible Plesk Postfix)
        $cleanFrom = filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ? $fromEmail : 'support@asertask.adkynet.eu';
        $success = @mail($toEmail, $encodedSubject, $htmlBody, $headerString, "-f" . $cleanFrom);

        if ($success) {
            return true;
        }

        // 2ème tentative : sans le 5ème paramètre si le serveur refuse les arguments d'enveloppe
        $success = @mail($toEmail, $encodedSubject, $htmlBody, $headerString);
        if ($success) {
            return true;
        }

        $lastError = error_get_last();
        if ($lastError && !empty($lastError['message'])) {
            $error = $lastError['message'];
        } else {
            $error = "La fonction mail() a retourné false (aucun démon sendmail/postfix actif sur le système).";
        }

        return false;
    }

    /**
     * Client SMTP pur PHP (aucune dépendance requise).
     * Compatible Plesk, cPanel, Docker, Gmail, OVH, etc.
     */
    private static function sendViaSmtp(
        string $toEmail, 
        string $fromEmail, 
        string $fromName, 
        string $subject, 
        string $htmlBody, 
        ?string &$error = null
    ): bool {
        $configHost = defined('SMTP_HOST') ? SMTP_HOST : 'asertask.adkynet.eu';
        $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
        $user = defined('SMTP_USER') ? SMTP_USER : $fromEmail;
        $pass = defined('SMTP_PASS') ? SMTP_PASS : '';
        $secure = defined('SMTP_SECURE') ? strtolower(SMTP_SECURE) : 'tls';

        // Liste des hôtes à tester intelligemment
        $hostsToTry = [$configHost];
        $emailDomain = substr(strrchr($fromEmail, "@"), 1);
        if ($emailDomain) {
            $hostsToTry[] = $emailDomain;
            $hostsToTry[] = 'mail.' . $emailDomain;
            $parts = explode('.', $emailDomain);
            if (count($parts) > 2) {
                $parentDomain = implode('.', array_slice($parts, -2));
                $hostsToTry[] = $parentDomain;
                $hostsToTry[] = 'mail.' . $parentDomain;
            }
        }
        $hostsToTry[] = 'localhost';
        $hostsToTry[] = '127.0.0.1';
        $hostsToTry = array_values(array_unique($hostsToTry));

        $protocol = ($secure === 'ssl') ? 'ssl://' : 'tcp://';
        $timeout = 6;

        // Contexte SSL souple pour éviter les rejets de certificats auto-signés ou hôtes multiples de Plesk
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        $socket = null;
        $connectedHost = null;
        $lastConnectError = '';

        foreach ($hostsToTry as $h) {
            $errno = 0;
            $errstr = '';
            $s = @stream_socket_client($protocol . $h . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
            if ($s) {
                $socket = $s;
                $connectedHost = $h;
                break;
            } else {
                $lastConnectError = "{$h}:{$port} (" . ($errstr ?: 'délai dépassé') . ")";
            }
        }

        if (!$socket) {
            $error = "Connexion impossible au serveur SMTP (hôtes testés : " . implode(', ', $hostsToTry) . ") : " . $lastConnectError;
            return false;
        }

        stream_set_timeout($socket, 10);

        $readResponse = function() use ($socket) {
            $response = '';
            while ($line = fgets($socket, 515)) {
                $response .= $line;
                if (substr($line, 3, 1) === ' ') {
                    break;
                }
            }
            return $response;
        };

        $sendCommand = function(string $cmd, $expectedCode) use ($socket, $readResponse, &$error) {
            fwrite($socket, $cmd . "\r\n");
            $response = $readResponse();
            $code = (int)substr($response, 0, 3);
            $expected = (array)$expectedCode;
            if (!in_array($code, $expected)) {
                $error = "Réponse SMTP inattendue : " . trim($response);
                return false;
            }
            return true;
        };

        // 1. Lire la bannière
        $banner = $readResponse();
        if ((int)substr($banner, 0, 3) !== 220) {
            $error = "Bannière SMTP invalide sur {$connectedHost} : " . trim($banner);
            fclose($socket);
            return false;
        }

        // 2. EHLO
        $clientHost = !empty($_SERVER['HTTP_HOST']) ? preg_replace('/:.*/', '', $_SERVER['HTTP_HOST']) : 'localhost';
        if (!$sendCommand("EHLO " . $clientHost, 250)) {
            fclose($socket);
            return false;
        }

        // 3. STARTTLS si TLS demandé et protocole tcp
        if ($secure === 'tls' && $protocol === 'tcp://') {
            if ($sendCommand("STARTTLS", 220)) {
                $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                $crypto = @stream_socket_enable_crypto($socket, true, $cryptoMethod);
                if (!$crypto) {
                    $error = "Échec du chiffrement TLS avec {$connectedHost}.";
                    fclose($socket);
                    return false;
                }
                // Ré-envoyer EHLO après négociation TLS
                if (!$sendCommand("EHLO " . $clientHost, 250)) {
                    fclose($socket);
                    return false;
                }
            }
        }

        // 4. Authentification AUTH LOGIN
        if (!empty($user) && !empty($pass)) {
            if (!$sendCommand("AUTH LOGIN", 334)) {
                fclose($socket);
                return false;
            }
            if (!$sendCommand(base64_encode($user), 334)) {
                fclose($socket);
                return false;
            }
            if (!$sendCommand(base64_encode($pass), 235)) {
                $error = "Identifiants SMTP invalides pour {$user} sur {$connectedHost} (vérifiez le mot de passe dans config.php).";
                fclose($socket);
                return false;
            }
        }

        // 5. MAIL FROM
        if (!$sendCommand("MAIL FROM:<" . $fromEmail . ">", 250)) {
            fclose($socket);
            return false;
        }

        // 6. RCPT TO
        if (!$sendCommand("RCPT TO:<" . $toEmail . ">", [250, 251])) {
            fclose($socket);
            return false;
        }

        // 7. DATA
        if (!$sendCommand("DATA", 354)) {
            fclose($socket);
            return false;
        }

        // 8. Transmission du message
        $encodedSubject = "=?UTF-8?B?" . base64_encode($subject) . "?=";
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'From: ' . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromEmail),
            'To: <' . $toEmail . '>',
            'Reply-To: <' . $fromEmail . '>',
            'Subject: ' . $encodedSubject,
            'Date: ' . date('r'),
            'Message-ID: <' . time() . '.' . bin2hex(random_bytes(8)) . '@' . $clientHost . '>',
            'X-Mailer: ASERTask Mailer'
        ];

        // Normalisation CRLF pour SMTP (RFC 5321)
        $normalizedBody = preg_replace('/(?<!\r)\n/', "\r\n", $htmlBody);
        $normalizedBody = preg_replace('/^\./m', '..', $normalizedBody);

        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody . "\r\n.";

        if (!$sendCommand($payload, 250)) {
            fclose($socket);
            return false;
        }

        // 9. QUIT
        $sendCommand("QUIT", 221);
        fclose($socket);

        return true;
    }

    /**
     * Génère le template HTML de l'email de réinitialisation.
     */
    private static function renderPasswordResetTemplate(string $userName, string $resetUrl, string $fromEmail): string {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeUrl  = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $safeFrom = htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation de mot de passe</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 25px rgba(0,0,0,0.06); border:1px solid #e2e8f0;">
                    
                    <!-- Header avec dégradé aux couleurs ASERTask -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0084ff 0%, #004ecc 100%); padding:35px 30px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:-0.5px;">ASER<span style="color:#93c5fd;">Task</span></h1>
                            <p style="margin:6px 0 0 0; color:rgba(255,255,255,0.85); font-size:14px; text-transform:uppercase; letter-spacing:1px; font-weight:600;">Espace de Gestion Associative</p>
                        </td>
                    </tr>

                    <!-- Contenu principal -->
                    <tr>
                        <td style="padding:40px 35px;">
                            <h2 style="margin:0 0 16px 0; color:#0f172a; font-size:20px; font-weight:700;">Réinitialisation de votre mot de passe</h2>
                            
                            <p style="margin:0 0 16px 0; font-size:15px; line-height:1.6; color:#475569;">
                                Bonjour <strong>{$safeName}</strong>,
                            </p>
                            
                            <p style="margin:0 0 25px 0; font-size:15px; line-height:1.6; color:#475569;">
                                Une demande de réinitialisation de mot de passe a été effectuée pour votre compte ASERTask. Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe :
                            </p>

                            <!-- Bouton Call To Action -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:30px 0;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);">
                                        <a href="{$safeUrl}" target="_blank" style="display:inline-block; padding:14px 32px; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px; box-shadow:0 4px 14px rgba(37,99,235,0.35);">
                                            Réinitialiser mon mot de passe &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Informations de sécurité -->
                            <div style="background:#f8fafc; border-left:4px solid #3b82f6; padding:15px 18px; border-radius:0 8px 8px 0; margin-bottom:25px;">
                                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">
                                    <strong>⏱ Important :</strong> Ce lien est sécurisé et valable pendant <strong>1 heure</strong>. Passé ce délai, vous devrez effectuer une nouvelle demande.
                                </p>
                            </div>

                            <p style="margin:0 0 20px 0; font-size:13px; color:#64748b; line-height:1.5;">
                                Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email en toute sécurité. Votre mot de passe actuel restera inchangé.
                            </p>

                            <hr style="border:none; border-top:1px solid #e2e8f0; margin:25px 0;" />

                            <!-- Lien de secours en texte brut -->
                            <p style="margin:0; font-size:12px; color:#94a3b8; line-height:1.5;">
                                Si le bouton ne fonctionne pas, copiez-collez l'adresse suivante dans votre navigateur :<br/>
                                <a href="{$safeUrl}" style="color:#2563eb; word-break:break-all; text-decoration:underline;">{$safeUrl}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; padding:20px 35px; text-align:center; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:12px; color:#94a3b8;">
                                Cet email a été envoyé automatiquement par ASERTask.<br/>
                                Pour toute question, contactez notre support à <a href="mailto:{$safeFrom}" style="color:#64748b; text-decoration:none;">{$safeFrom}</a>.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Génère le template HTML soigné pour l'attribution d'une tâche.
     */
    private static function renderTaskAssignedTemplate(
        string $userName,
        string $taskTitle,
        ?string $taskDescription,
        string $dueDate,
        string $eventName,
        string $assignedByName,
        string $taskUrl,
        string $fromEmail
    ): string {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($taskTitle, ENT_QUOTES, 'UTF-8');
        $safeDesc = !empty($taskDescription) ? nl2br(htmlspecialchars($taskDescription, ENT_QUOTES, 'UTF-8')) : '<em>Aucune description détaillée renseignée.</em>';
        $safeEvent = htmlspecialchars($eventName, ENT_QUOTES, 'UTF-8');
        $safeAssignedBy = htmlspecialchars($assignedByName, ENT_QUOTES, 'UTF-8');
        $formattedDate = !empty($dueDate) ? date('d/m/Y à H:i', strtotime($dueDate)) : 'Non définie';
        $safeUrl = htmlspecialchars($taskUrl, ENT_QUOTES, 'UTF-8');
        $safeFrom = htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle tâche assignée</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 25px rgba(0,0,0,0.06); border:1px solid #e2e8f0;">
                    
                    <!-- Header avec dégradé aux couleurs ASERTask -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0084ff 0%, #004ecc 100%); padding:35px 30px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:-0.5px;">ASER<span style="color:#93c5fd;">Task</span></h1>
                            <p style="margin:6px 0 0 0; color:rgba(255,255,255,0.85); font-size:14px; text-transform:uppercase; letter-spacing:1px; font-weight:600;">Notification de Tâche</p>
                        </td>
                    </tr>

                    <!-- Contenu principal -->
                    <tr>
                        <td style="padding:40px 35px;">
                            <h2 style="margin:0 0 16px 0; color:#0f172a; font-size:20px; font-weight:700;">Une nouvelle tâche vous a été assignée</h2>
                            
                            <p style="margin:0 0 16px 0; font-size:15px; line-height:1.6; color:#475569;">
                                Bonjour <strong>{$safeName}</strong>,
                            </p>
                            
                            <p style="margin:0 0 25px 0; font-size:15px; line-height:1.6; color:#475569;">
                                <strong>{$safeAssignedBy}</strong> vient de vous attribuer une nouvelle tâche dans le cadre de l'événement <strong>{$safeEvent}</strong>.
                            </p>

                            <!-- Carte récapitulative de la tâche -->
                            <div style="background:#f8fafc; border-left:4px solid #2563eb; padding:20px; border-radius:0 10px 10px 0; margin-bottom:25px; border-top:1px solid #e2e8f0; border-right:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0;">
                                <h3 style="margin:0 0 12px 0; color:#1e293b; font-size:17px; font-weight:700;">📌 {$safeTitle}</h3>
                                
                                <p style="margin:0 0 8px 0; font-size:14px; color:#475569;">
                                    <strong>📅 Échéance :</strong> <span style="color:#0f172a; font-weight:600;">{$formattedDate}</span>
                                </p>
                                <p style="margin:0 0 12px 0; font-size:14px; color:#475569;">
                                    <strong>🎯 Événement :</strong> {$safeEvent}
                                </p>
                                <div style="margin-top:12px; padding-top:12px; border-top:1px dashed #cbd5e1; font-size:13px; color:#64748b; line-height:1.5;">
                                    <strong>📝 Description :</strong><br/>
                                    {$safeDesc}
                                </div>
                            </div>

                            <!-- Bouton Call To Action -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:30px 0;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);">
                                        <a href="{$safeUrl}" target="_blank" style="display:inline-block; padding:14px 32px; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px; box-shadow:0 4px 14px rgba(37,99,235,0.35);">
                                            Consulter la tâche sur ASERTask &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 20px 0; font-size:13px; color:#64748b; line-height:1.5;">
                                Vous pouvez mettre à jour l'avancement de cette tâche (À faire, En cours, Terminé) directement depuis votre tableau de bord.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; padding:20px 35px; text-align:center; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:12px; color:#94a3b8;">
                                Cet email a été envoyé automatiquement par ASERTask.<br/>
                                Pour toute question, contactez notre support à <a href="mailto:{$safeFrom}" style="color:#64748b; text-decoration:none;">{$safeFrom}</a>.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
