<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$id = (int)($_GET['id'] ?? 0);

// 1. Handle Status Change or Note Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Ungültiges CSRF-Token.");
    }

    if (isset($_POST['new_status'])) {
        $new_status = $_POST['new_status'];
        $comment = $_POST['status_comment'] ?? '';

        // Get old status
        $stmt_old = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
        $stmt_old->execute([$id]);
        $old_status = $stmt_old->fetchColumn();

        if ($new_status !== $old_status) {
            $pdo->beginTransaction();
            // Update complaint
            $stmt_upd = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
            $stmt_upd->execute([$new_status, $id]);

            // Add to history
            $stmt_hist = $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, old_status, new_status, comment, changed_by) VALUES (?, ?, ?, ?, ?)");
            $stmt_hist->execute([$id, $old_status, $new_status, $comment, $_SESSION['admin_username']]);
            $pdo->commit();
            $success_msg = "Status erfolgreich geändert.";
        }
    } elseif (isset($_POST['internal_note'])) {
        $note = $_POST['internal_note'];
        if (!empty($note)) {
            $stmt_note = $pdo->prepare("INSERT INTO complaint_notes (complaint_id, note, created_by) VALUES (?, ?, ?)");
            $stmt_note->execute([$id, $note, $_SESSION['admin_username']]);
            $success_msg = "Notiz erfolgreich hinzugefügt.";
        }
    }
}

// 2. Fetch Data
$stmt = $pdo->prepare("SELECT c.*, f.name as facility_name FROM complaints c JOIN facilities f ON c.facility_id = f.id WHERE c.id = ?");
$stmt->execute([$id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    die("Meldung nicht gefunden.");
}

$stmt_meta = $pdo->prepare("SELECT * FROM complaint_technical_meta WHERE complaint_id = ?");
$stmt_meta->execute([$id]);
$meta = $stmt_meta->fetch();

$stmt_hist = $pdo->prepare("SELECT * FROM complaint_status_history WHERE complaint_id = ? ORDER BY created_at DESC");
$stmt_hist->execute([$id]);
$history = $stmt_hist->fetchAll();

$stmt_notes = $pdo->prepare("SELECT * FROM complaint_notes WHERE complaint_id = ? ORDER BY created_at DESC");
$stmt_notes->execute([$id]);
$notes = $stmt_notes->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Details: <?php echo h($complaint['case_number']); ?> - BJW AWO</title>
    <link rel="stylesheet" href="../public/assets/style.css">
    <style>
        .detail-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .info-group { margin-bottom: 20px; }
        .info-group label { color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 2px; }
        .info-group p { margin: 0; font-size: 16px; }
        .meta-list { list-style: none; padding: 0; font-size: 14px; }
        .meta-list li { margin-bottom: 5px; display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 2px; }
        .meta-list span { color: #666; }
        .history-item, .note-item { padding: 10px; border-left: 3px solid #ddd; background: #f8f9fa; margin-bottom: 10px; font-size: 14px; }
        .history-item small, .note-item small { color: #888; }
        @media (max-width: 900px) { .detail-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container" style="max-width: 1200px;">
        <header style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Meldung <?php echo h($complaint['case_number']); ?></h1>
            <a href="dashboard.php" class="btn btn-secondary">Zurück zur Übersicht</a>
        </header>

        <div class="detail-grid">
            <div class="main-content">
                <div class="card">
                    <h3>Inhalt der Meldung</h3>
                    <div class="detail-grid" style="grid-template-columns: 1fr 1fr;">
                        <div class="info-group">
                            <label>Art der Rückmeldung</label>
                            <p><strong><?php echo h($complaint['type']); ?></strong></p>
                        </div>
                        <div class="info-group">
                            <label>Priorität</label>
                            <p><span class="status-badge priority-<?php echo $complaint['priority_score']; ?>"><?php echo get_priority_label($complaint['priority_score']); ?></span></p>
                        </div>
                        <div class="info-group">
                            <label>Einrichtung</label>
                            <p><?php echo h($complaint['facility_name']); ?></p>
                        </div>
                        <div class="info-group">
                            <label>Bereich</label>
                            <p><?php echo h($complaint['area'] ?: '-'); ?></p>
                        </div>
                    </div>

                    <hr>

                    <div class="info-group">
                        <label>Was ist passiert?</label>
                        <p><?php echo nl2br(h($complaint['description'])); ?></p>
                    </div>

                    <div class="detail-grid" style="grid-template-columns: 1fr 1fr;">
                         <div class="info-group">
                            <label>Zeitpunkt</label>
                            <p><?php echo date('d.m.Y', strtotime($complaint['incident_date'])); ?> <?php echo h($complaint['incident_time'] ?: ''); ?> (<?php echo h($complaint['incident_frequency']); ?>)</p>
                        </div>
                        <div class="info-group">
                            <label>Beteiligung</label>
                            <p><?php echo h($complaint['involvement_type']); ?></p>
                        </div>
                    </div>

                    <div class="info-group">
                        <label>Beteiligte Personen</label>
                        <p><?php echo nl2br(h($complaint['involved_persons'] ?: '-')); ?></p>
                    </div>

                    <div class="info-group">
                        <label>Ort</label>
                        <p><?php echo h($complaint['location_detail'] ?: '-'); ?></p>
                    </div>

                    <div class="info-group">
                        <label>Gewünschte Lösung</label>
                        <p><?php echo nl2br(h($complaint['desired_solution'] ?: '-')); ?></p>
                    </div>

                    <div class="info-group">
                        <label>Dringlichkeitshinweise</label>
                        <p><?php echo nl2br(h($complaint['urgent_notes'] ?: '-')); ?></p>
                    </div>
                </div>

                <div class="card">
                    <h3>Kontaktinformationen</h3>
                    <div class="info-group">
                        <label>Anonymität</label>
                        <p><?php echo h($complaint['anonymity_type']); ?></p>
                    </div>
                    <?php if ($complaint['anonymity_type'] !== 'Ich möchte anonym bleiben'): ?>
                        <div class="detail-grid" style="grid-template-columns: 1fr 1fr;">
                            <div class="info-group">
                                <label>Name</label>
                                <p><?php echo h($complaint['name']); ?></p>
                            </div>
                            <div class="info-group">
                                <label>Rolle</label>
                                <p><?php echo h($complaint['reporter_role']); ?></p>
                            </div>
                            <div class="info-group">
                                <label>E-Mail</label>
                                <p><a href="mailto:<?php echo h($complaint['email']); ?>"><?php echo h($complaint['email']); ?></a></p>
                            </div>
                            <div class="info-group">
                                <label>Telefon</label>
                                <p><?php echo h($complaint['phone'] ?: '-'); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar">
                <div class="card">
                    <h3>Status ändern</h3>
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <select name="new_status">
                                <option value="Neu" <?php echo $complaint['status'] === 'Neu' ? 'selected' : ''; ?>>Neu</option>
                                <option value="In Prüfung" <?php echo $complaint['status'] === 'In Prüfung' ? 'selected' : ''; ?>>In Prüfung</option>
                                <option value="Rückfrage nötig" <?php echo $complaint['status'] === 'Rückfrage nötig' ? 'selected' : ''; ?>>Rückfrage nötig</option>
                                <option value="In Bearbeitung" <?php echo $complaint['status'] === 'In Bearbeitung' ? 'selected' : ''; ?>>In Bearbeitung</option>
                                <option value="Abgeschlossen" <?php echo $complaint['status'] === 'Abgeschlossen' ? 'selected' : ''; ?>>Abgeschlossen</option>
                                <option value="Abgelehnt" <?php echo $complaint['status'] === 'Abgelehnt' ? 'selected' : ''; ?>>Abgelehnt</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Kommentar zur Änderung</label>
                            <textarea name="status_comment" style="height: 60px;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Status aktualisieren</button>
                    </form>
                </div>

                <div class="card">
                    <h3>Technische Informationen</h3>
                    <ul class="meta-list">
                        <li><span>Gerät:</span> <?php echo h($meta['device_type'] ?? 'unbekannt'); ?></li>
                        <li><span>OS:</span> <?php echo h($meta['operating_system'] ?? 'unbekannt'); ?></li>
                        <li><span>Browser:</span> <?php echo h($meta['browser_name'] ?? 'unbekannt'); ?></li>
                        <li><span>Bildschirm:</span> <?php echo (int)($meta['screen_width'] ?? 0); ?>x<?php echo (int)($meta['screen_height'] ?? 0); ?></li>
                        <li><span>Viewport:</span> <?php echo (int)($meta['viewport_width'] ?? 0); ?>x<?php echo (int)($meta['viewport_height'] ?? 0); ?></li>
                        <li><span>Eingabe:</span> <?php echo h($meta['input_type'] ?? 'unbekannt'); ?></li>
                        <li><span>Sprache:</span> <?php echo h($meta['browser_language'] ?? '-'); ?></li>
                    </ul>
                    <details>
                        <summary style="cursor: pointer; font-size: 12px; color: #666;">Vollständiger User-Agent</summary>
                        <p style="font-size: 10px; word-break: break-all; margin-top: 5px; color: #888;"><?php echo h($meta['user_agent'] ?? '-'); ?></p>
                    </details>
                </div>

                <div class="card">
                    <h3>Interne Notizen</h3>
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <textarea name="internal_note" placeholder="Neue Notiz hinzufügen..." style="height: 80px;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-secondary" style="width: 100%;">Notiz speichern</button>
                    </form>
                    <div style="margin-top: 20px;">
                        <?php foreach ($notes as $n): ?>
                            <div class="note-item">
                                <p><?php echo nl2br(h($n['note'])); ?></p>
                                <small><?php echo h($n['created_by']); ?> am <?php echo date('d.m.Y H:i', strtotime($n['created_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card">
                    <h3>Statushistorie</h3>
                    <?php foreach ($history as $h): ?>
                        <div class="history-item">
                            <strong><?php echo h($h['old_status'] ?: 'Start'); ?> &rarr; <?php echo h($h['new_status']); ?></strong>
                            <?php if ($h['comment']): ?><p style="margin: 5px 0;"><?php echo h($h['comment']); ?></p><?php endif; ?>
                            <small><?php echo h($h['changed_by']); ?> am <?php echo date('d.m.Y H:i', strtotime($h['created_at'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
