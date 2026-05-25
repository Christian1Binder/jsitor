<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// 1. CSRF Validation
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    die("Ungültiges CSRF-Token. Bitte versuchen Sie es erneut.");
}

// 2. Data Sanitization & Extraction
$type = $_POST['type'] ?? '';
$reporter_role = $_POST['reporter_role'] ?? '';
$anonymity_type = $_POST['anonymity_type'] ?? '';
$name = ($anonymity_type === 'Ich möchte anonym bleiben') ? null : ($_POST['name'] ?? null);
$email = ($anonymity_type === 'Ich möchte anonym bleiben') ? null : ($_POST['email'] ?? null);
$phone = ($anonymity_type === 'Ich möchte anonym bleiben') ? null : ($_POST['phone'] ?? null);
$facility_id = (int)($_POST['facility_id'] ?? 0);
$area_detail = $_POST['area_detail'] ?? '';
$incident_date = $_POST['incident_date'] ?? '';
$incident_time = $_POST['incident_time'] ?: null;
$incident_frequency = $_POST['incident_frequency'] ?? '';
$involvement_type = $_POST['involvement_type'] ?? '';
$description = $_POST['description'] ?? '';
$involved_persons = $_POST['involved_persons'] ?? '';
$location_detail = $_POST['location_detail'] ?? '';
$witnesses = $_POST['witnesses'] ?? '';
$already_reported_to = $_POST['already_reported_to'] ?? '';
$desired_solution = $_POST['desired_solution'] ?? '';
$urgent_notes = $_POST['urgent_notes'] ?? '';
$seriousness_confirmed = isset($_POST['seriousness_confirmed']) ? 1 : 0;
$privacy_confirmed = isset($_POST['privacy_confirmed']) ? 1 : 0;

// Technical Data
$technical = [
    'device_type' => substr($_POST['device_type'] ?? 'unbekannt', 0, 50),
    'operating_system' => substr($_POST['operating_system'] ?? 'unbekannt', 0, 50),
    'browser_name' => substr($_POST['browser_name'] ?? 'unbekannt', 0, 50),
    'screen_width' => (int)($_POST['screen_width'] ?? 0),
    'screen_height' => (int)($_POST['screen_height'] ?? 0),
    'viewport_width' => (int)($_POST['viewport_width'] ?? 0),
    'viewport_height' => (int)($_POST['viewport_height'] ?? 0),
    'input_type' => substr($_POST['input_type'] ?? 'unbekannt', 0, 50),
    'browser_language' => substr($_POST['browser_language'] ?? '', 0, 20),
    'user_agent' => substr($_POST['user_agent'] ?? '', 0, 500),
];

// 3. Validation
if (empty($type) || empty($facility_id) || empty($description) || empty($incident_date)) {
    die("Bitte füllen Sie alle Pflichtfelder aus.");
}

// 4. Processing
try {
    $pdo->beginTransaction();

    // Generate Case Number
    $case_number = generate_case_number($pdo);

    // Calculate Priority
    $priority_score = calculate_priority($type, $description);

    // Insert into complaints
    $sql = "INSERT INTO complaints (
        case_number, type, reporter_role, anonymity_type, name, email, phone,
        facility_id, area, incident_date, incident_time, incident_frequency,
        involvement_type, description, involved_persons, location_detail,
        witnesses, already_reported_to, desired_solution, urgent_notes,
        seriousness_confirmed, privacy_confirmed, status, priority_score
    ) VALUES (
        :case_number, :type, :reporter_role, :anonymity_type, :name, :email, :phone,
        :facility_id, :area, :incident_date, :incident_time, :incident_frequency,
        :involvement_type, :description, :involved_persons, :location_detail,
        :witnesses, :already_reported_to, :desired_solution, :urgent_notes,
        :seriousness_confirmed, :privacy_confirmed, 'Neu', :priority_score
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'case_number' => $case_number,
        'type' => $type,
        'reporter_role' => $reporter_role,
        'anonymity_type' => $anonymity_type,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'facility_id' => $facility_id,
        'area' => $area_detail,
        'incident_date' => $incident_date,
        'incident_time' => $incident_time,
        'incident_frequency' => $incident_frequency,
        'involvement_type' => $involvement_type,
        'description' => $description,
        'involved_persons' => $involved_persons,
        'location_detail' => $location_detail,
        'witnesses' => $witnesses,
        'already_reported_to' => $already_reported_to,
        'desired_solution' => $desired_solution,
        'urgent_notes' => $urgent_notes,
        'seriousness_confirmed' => $seriousness_confirmed,
        'privacy_confirmed' => $privacy_confirmed,
        'priority_score' => $priority_score
    ]);

    $complaint_id = $pdo->lastInsertId();

    // Insert into technical meta
    $sql_meta = "INSERT INTO complaint_technical_meta (
        complaint_id, device_type, operating_system, browser_name,
        screen_width, screen_height, viewport_width, viewport_height,
        input_type, browser_language, user_agent
    ) VALUES (
        :complaint_id, :device_type, :operating_system, :browser_name,
        :screen_width, :screen_height, :viewport_width, :viewport_height,
        :input_type, :browser_language, :user_agent
    )";

    $stmt_meta = $pdo->prepare($sql_meta);
    $technical['complaint_id'] = $complaint_id;
    $stmt_meta->execute($technical);

    $pdo->commit();

    // 5. Emails

    // Get facility info for email
    $stmt_fac = $pdo->prepare("SELECT name, email_recipient, escalation_email FROM facilities WHERE id = ?");
    $stmt_fac->execute([$facility_id]);
    $facility = $stmt_fac->fetch();

    $email_data = [
        'id' => $complaint_id,
        'case_number' => $case_number,
        'type' => $type,
        'facility_name' => $facility['name'],
        'reporter_role' => $reporter_role,
        'anonymity_type' => $anonymity_type,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'incident_date' => $incident_date,
        'incident_time' => $incident_time,
        'incident_frequency' => $incident_frequency,
        'involvement_type' => $involvement_type,
        'description' => $description,
        'involved_persons' => $involved_persons,
        'location_detail' => $location_detail,
        'witnesses' => $witnesses,
        'already_reported_to' => $already_reported_to,
        'desired_solution' => $desired_solution,
        'urgent_notes' => $urgent_notes,
        'priority_label' => get_priority_label($priority_score)
    ];

    // Protocol to Facility
    $protocol_html = format_protocol_email($email_data, $technical);
    send_complaint_email($facility['email_recipient'], "Neue Meldung: $case_number", $protocol_html);

    // Escalation if necessary
    if ($priority_score >= 3 && !empty($facility['escalation_email'])) {
        send_complaint_email($facility['escalation_email'], "ESKALATION - Hohe Priorität: $case_number", $protocol_html);
    }

    // Confirmation to Reporter
    if (!empty($email)) {
        $confirmation_html = format_confirmation_email($email_data);
        send_complaint_email($email, "Eingangsbestätigung Ihrer Meldung - $case_number", $confirmation_html);
    }

    // 6. Success View
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meldung erfolgreich gesendet</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <div class="card" style="text-align: center; margin-top: 50px;">
            <h2 style="color: var(--success-color);">Vielen Dank!</h2>
            <p>Ihre Meldung wurde erfolgreich gesendet und wird nun bearbeitet.</p>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; border: 1px solid #ddd;">
                <p>Ihre Vorgangsnummer:</p>
                <h3 style="margin: 0; font-size: 24px;"><?php echo h($case_number); ?></h3>
            </div>
            <?php if (!empty($email)): ?>
                <p>Eine Bestätigungsmail wurde an <strong><?php echo h($email); ?></strong> gesendet.</p>
            <?php endif; ?>
            <p>Bitte bewahren Sie die Vorgangsnummer für eventuelle Rückfragen auf.</p>
            <br>
            <a href="index.php" class="btn btn-primary">Zur Startseite</a>
        </div>
    </div>
</body>
</html>
<?php
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    die("Ein Fehler ist aufgetreten. Bitte versuchen Sie es später erneut.");
}
