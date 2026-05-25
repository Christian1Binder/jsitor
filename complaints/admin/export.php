<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

// Filters (same as dashboard)
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';
$facility_filter = $_GET['facility'] ?? '';

// Build Query
$query = "SELECT c.*, f.name as facility_name
          FROM complaints c
          JOIN facilities f ON c.facility_id = f.id
          WHERE 1=1";
$params = [];

if ($status_filter) {
    $query .= " AND c.status = ?";
    $params[] = $status_filter;
}
if ($type_filter) {
    $query .= " AND c.type = ?";
    $params[] = $type_filter;
}
if ($facility_filter) {
    $query .= " AND c.facility_id = ?";
    $params[] = (int)$facility_filter;
}

$query .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// CSV Headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=bjw_meldungen_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
// Add BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'Vorgangsnummer', 'Datum', 'Art', 'Rolle', 'Anonymität', 'Name', 'Email',
    'Telefon', 'Einrichtung', 'Bereich', 'Vorfall-Datum', 'Häufigkeit',
    'Beteiligung', 'Beschreibung', 'Status', 'Priorität'
]);

foreach ($complaints as $c) {
    fputcsv($output, [
        $c['case_number'],
        $c['created_at'],
        $c['type'],
        $c['reporter_role'],
        $c['anonymity_type'],
        $c['name'],
        $c['email'],
        $c['phone'],
        $c['facility_name'],
        $c['area'],
        $c['incident_date'],
        $c['incident_frequency'],
        $c['involvement_type'],
        $c['description'],
        $c['status'],
        get_priority_label($c['priority_score'])
    ]);
}

fclose($output);
exit;
