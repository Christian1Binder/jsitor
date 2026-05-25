<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

// Filters
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';
$facility_filter = $_GET['facility'] ?? '';
$device_filter = $_GET['device_type'] ?? '';

// Build Query
$query = "SELECT c.*, f.name as facility_name, t.device_type, t.browser_name, t.operating_system
          FROM complaints c
          JOIN facilities f ON c.facility_id = f.id
          LEFT JOIN complaint_technical_meta t ON c.id = t.complaint_id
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
if ($device_filter) {
    $query .= " AND t.device_type = ?";
    $params[] = $device_filter;
}

$query .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// Statistics
$stats = [
    'total' => count($complaints),
    'new' => 0,
    'high_priority' => 0,
    'by_facility' => [],
    'by_type' => [],
    'by_device' => []
];

foreach ($complaints as $c) {
    if ($c['status'] === 'Neu') $stats['new']++;
    if ($c['priority_score'] >= 3) $stats['high_priority']++;

    $stats['by_facility'][$c['facility_name']] = ($stats['by_facility'][$c['facility_name']] ?? 0) + 1;
    $stats['by_type'][$c['type']] = ($stats['by_type'][$c['type']] ?? 0) + 1;
    $stats['by_device'][$c['device_type'] ?? 'Unbekannt'] = ($stats['by_device'][$c['device_type'] ?? 'Unbekannt'] ?? 0) + 1;
}

// Facilities for Filter
$facilities = $pdo->query("SELECT id, name FROM facilities ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BJW AWO</title>
    <link rel="stylesheet" href="../public/assets/style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            text-align: center;
        }
        .stat-card h3 { margin: 0; font-size: 14px; color: #666; }
        .stat-card p { margin: 10px 0 0; font-size: 32px; font-weight: bold; color: var(--primary-color); }

        .filter-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .filter-bar .form-group { margin-bottom: 0; flex: 1; min-width: 150px; }
    </style>
</head>
<body>
    <div class="container" style="max-width: 1200px;">
        <header style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Dashboard</h1>
            <div>
                <span>Angemeldet als: <strong><?php echo h($_SESSION['admin_username']); ?></strong></span>
                <a href="logout.php" class="btn btn-secondary" style="margin-left: 15px;">Abmelden</a>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Gesamt Meldungen</h3>
                <p><?php echo $stats['total']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Neue Meldungen</h3>
                <p><?php echo $stats['new']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Hohe Priorität</h3>
                <p style="color: var(--error-color);"><?php echo $stats['high_priority']; ?></p>
            </div>
        </div>

        <div class="card">
            <h3>Filter</h3>
            <form method="GET" class="filter-bar">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">Alle</option>
                        <option value="Neu" <?php echo $status_filter === 'Neu' ? 'selected' : ''; ?>>Neu</option>
                        <option value="In Prüfung" <?php echo $status_filter === 'In Prüfung' ? 'selected' : ''; ?>>In Prüfung</option>
                        <option value="In Bearbeitung" <?php echo $status_filter === 'In Bearbeitung' ? 'selected' : ''; ?>>In Bearbeitung</option>
                        <option value="Abgeschlossen" <?php echo $status_filter === 'Abgeschlossen' ? 'selected' : ''; ?>>Abgeschlossen</option>
                        <option value="Abgelehnt" <?php echo $status_filter === 'Abgelehnt' ? 'selected' : ''; ?>>Abgelehnt</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kategorie</label>
                    <select name="type">
                        <option value="">Alle</option>
                        <option value="Lob" <?php echo $type_filter === 'Lob' ? 'selected' : ''; ?>>Lob</option>
                        <option value="Beschwerde" <?php echo $type_filter === 'Beschwerde' ? 'selected' : ''; ?>>Beschwerde</option>
                        <option value="Kinderschutz / Grenzverletzung" <?php echo $type_filter === 'Kinderschutz / Grenzverletzung' ? 'selected' : ''; ?>>Kinderschutz</option>
                        <!-- Add more if needed -->
                    </select>
                </div>
                <div class="form-group">
                    <label>Einrichtung</label>
                    <select name="facility">
                        <option value="">Alle</option>
                        <?php foreach ($facilities as $f): ?>
                            <option value="<?php echo $f['id']; ?>" <?php echo (string)$facility_filter === (string)$f['id'] ? 'selected' : ''; ?>><?php echo h($f['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Gerät</label>
                    <select name="device_type">
                        <option value="">Alle</option>
                        <option value="Smartphone" <?php echo $device_filter === 'Smartphone' ? 'selected' : ''; ?>>Smartphone</option>
                        <option value="Tablet" <?php echo $device_filter === 'Tablet' ? 'selected' : ''; ?>>Tablet</option>
                        <option value="Desktop/Laptop" <?php echo $device_filter === 'Desktop/Laptop' ? 'selected' : ''; ?>>Desktop/Laptop</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filtern</button>
                <a href="dashboard.php" class="btn btn-secondary">Reset</a>
                <a href="export.php?<?php echo http_build_query($_GET); ?>" class="btn btn-secondary">CSV Export</a>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Nach Einrichtung</h3>
                <div style="text-align: left; font-size: 14px;">
                    <?php foreach ($stats['by_facility'] as $name => $count): ?>
                        <div><?php echo h($name); ?>: <strong><?php echo $count; ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Nach Kategorie</h3>
                <div style="text-align: left; font-size: 14px;">
                    <?php foreach ($stats['by_type'] as $name => $count): ?>
                        <div><?php echo h($name); ?>: <strong><?php echo $count; ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Nach Gerät</h3>
                <div style="text-align: left; font-size: 14px;">
                    <?php foreach ($stats['by_device'] as $name => $count): ?>
                        <div><?php echo h($name); ?>: <strong><?php echo $count; ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card" style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Vorgang</th>
                        <th>Datum</th>
                        <th>Art</th>
                        <th>Einrichtung</th>
                        <th>Status</th>
                        <th>Priorität</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr class="priority-<?php echo $c['priority_score']; ?>">
                            <td><strong><?php echo h($c['case_number']); ?></strong></td>
                            <td><?php echo date('d.m.Y', strtotime($c['created_at'])); ?></td>
                            <td><?php echo h($c['type']); ?></td>
                            <td><?php echo h($c['facility_name']); ?></td>
                            <td><span class="status-badge <?php echo get_status_class($c['status']); ?>"><?php echo h($c['status']); ?></span></td>
                            <td><?php echo get_priority_label($c['priority_score']); ?></td>
                            <td>
                                <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 12px;">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($complaints)): ?>
                        <tr><td colspan="7" style="text-align: center;">Keine Meldungen gefunden.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
