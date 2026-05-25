<?php
/**
 * Mailer Functionality
 * This file provides a structured way to send confirmation and protocol emails.
 * It is designed to be easily integrated with PHPMailer or use PHP's mail() function.
 */

/**
 * Send a structured email
 *
 * @param string $to
 * @param string $subject
 * @param string $body_html
 * @param array $options
 * @return bool
 */
function send_complaint_email($to, $subject, $body_html, $options = []) {
    // --- PHPMailer Integration Example (Commented out) ---
    /*
    require 'path/to/PHPMailer/src/PHPMailer.php';
    require 'path/to/PHPMailer/src/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer();
    $mail->isSMTP();
    $mail->Host = 'smtp.example.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'user@example.com';
    $mail->Password = 'secret';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;
    $mail->setFrom('noreply@bjw-awo.de', 'BJW Beschwerdeplattform');
    $mail->addAddress($to);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $body_html;
    return $mail->send();
    */

    // --- Standard PHP mail() Fallback ---
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: <noreply@bjw-awo.de>' . "\r\n";

    // In a real sandbox environment, we might not actually send emails
    // error_log("Email to $to: $subject");

    return mail($to, $subject, $body_html, $headers);
}

/**
 * Format the structured protocol for the facility
 */
function format_protocol_email($data, $technical) {
    $html = "<h2>Protokoll einer neuen Meldung</h2>";
    $html .= "<p><strong>Vorgangsnummer:</strong> {$data['case_number']}</p>";
    $html .= "<p><strong>Datum der Meldung:</strong> " . date('d.m.Y H:i') . "</p>";
    $html .= "<hr>";
    $html .= "<p><strong>Art der Rückmeldung:</strong> {$data['type']}</p>";
    $html .= "<p><strong>Einrichtung:</strong> {$data['facility_name']}</p>";
    $html .= "<p><strong>Rolle der meldenden Person:</strong> {$data['reporter_role']}</p>";
    $html .= "<p><strong>Anonymität:</strong> {$data['anonymity_type']}</p>";

    if ($data['anonymity_type'] !== 'Ich möchte anonym bleiben') {
        $html .= "<p><strong>Kontakt:</strong> {$data['name']} ({$data['email']}, {$data['phone']})</p>";
    }

    $html .= "<hr>";
    $html .= "<h3>Inhalt</h3>";
    $html .= "<p><strong>Zeitpunkt:</strong> {$data['incident_date']} {$data['incident_time']} ({$data['incident_frequency']})</p>";
    $html .= "<p><strong>Beteiligung:</strong> {$data['involvement_type']}</p>";
    $html .= "<p><strong>Beschreibung:</strong><br>" . nl2br($data['description']) . "</p>";
    $html .= "<p><strong>Beteiligte Personen:</strong> {$data['involved_persons']}</p>";
    $html .= "<p><strong>Ort:</strong> {$data['location_detail']}</p>";
    $html .= "<p><strong>Zeugen:</strong> {$data['witnesses']}</p>";
    $html .= "<p><strong>Bisherige Meldung:</strong> {$data['already_reported_to']}</p>";
    $html .= "<p><strong>Gewünschte Lösung:</strong> {$data['desired_solution']}</p>";
    $html .= "<p><strong>Dringlichkeitshinweise:</strong> {$data['urgent_notes']}</p>";

    $html .= "<hr>";
    $html .= "<p><strong>Priorität (automatisch):</strong> " . $data['priority_label'] . "</p>";
    $html .= "<p><a href='https://your-domain.de/complaints/admin/detail.php?id={$data['id']}'>Direkt zur Admin-Ansicht</a></p>";

    $html .= "<hr>";
    $html .= "<h3>Technische Angaben</h3>";
    $html .= "<ul>";
    $html .= "<li><strong>Gerätetyp:</strong> {$technical['device_type']}</li>";
    $html .= "<li><strong>Betriebssystem:</strong> {$technical['operating_system']}</li>";
    $html .= "<li><strong>Browser:</strong> {$technical['browser_name']}</li>";
    $html .= "</ul>";

    return $html;
}

/**
 * Format the confirmation email for the reporter
 */
function format_confirmation_email($data) {
    $html = "<h2>Eingangsbestätigung Ihrer Meldung</h2>";
    $html .= "<p>Guten Tag,</p>";
    $html .= "<p>vielen Dank für Ihre Rückmeldung an das Bezirksjugendwerk der AWO Mittelfranken.</p>";
    $html .= "<p>Ihre Meldung wurde unter der folgenden Vorgangsnummer erfasst: <strong>{$data['case_number']}</strong></p>";
    $html .= "<p>Wir werden Ihr Anliegen prüfen und uns ggf. bei Ihnen melden, sofern Sie Kontaktdaten angegeben haben.</p>";
    $html .= "<p>Bitte bewahren Sie diese Vorgangsnummer für eventuelle Rückfragen auf.</p>";
    $html .= "<br><p>Mit freundlichen Grüßen,<br>Ihr Bezirksjugendwerk</p>";

    return $html;
}
