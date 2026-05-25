<?php
/**
 * Utility Functions for the Complaints Platform
 */

/**
 * Generate a unique case number
 * Format: BJW-[YEAR]-[6-DIGIT-ID]
 *
 * @param PDO $pdo
 * @return string
 */
function generate_case_number($pdo) {
    $year = date('Y');

    // We get the next ID by checking the latest entry (simpler than relying on auto-increment for the string)
    // In a high-concurrency environment, a sequence table or better locking might be needed.
    $stmt = $pdo->query("SELECT MAX(id) as max_id FROM complaints");
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;

    return sprintf("BJW-%s-%06d", $year, $next_id);
}

/**
 * Calculate priority score based on type and keywords
 *
 * @param string $type
 * @param string $description
 * @return int 1=Low, 2=Medium, 3=High, 4=Very High
 */
function calculate_priority($type, $description) {
    $score = 1; // Default: Low

    // Base score by type
    $type_scores = [
        'Kinderschutz / Grenzverletzung' => 4,
        'schwerwiegender Vorfall' => 3,
        'Datenschutz / organisatorischer Hinweis' => 2,
        'Beschwerde' => 2,
        'Konflikt' => 2,
        'Verbesserungsvorschlag' => 1,
        'Lob' => 1,
        'Allgemeines Feedback' => 1
    ];

    if (isset($type_scores[$type])) {
        $score = $type_scores[$type];
    }

    // Keyword escalation
    $escalation_keywords = [
        'Gewalt', 'Angst', 'bedroht', 'Übergriff', 'sexuell',
        'Diskriminierung', 'Mobbing', 'Datenschutz', 'Kindeswohl', 'Verletzung'
    ];

    foreach ($escalation_keywords as $keyword) {
        if (stripos($description, $keyword) !== false) {
            $score++;
            break; // Increase once if any keyword found
        }
    }

    // Cap score at 4
    return min($score, 4);
}

/**
 * Escape string for HTML output
 *
 * @param string $string
 * @return string
 */
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Simple helper to detect device type from user agent (fallback if JS fails)
 */
function detect_device_type($ua) {
    $ua = strtolower($ua);
    if (strpos($ua, 'tablet') !== false || strpos($ua, 'ipad') !== false) return 'Tablet';
    if (strpos($ua, 'mobile') !== false || strpos($ua, 'iphone') !== false || strpos($ua, 'android') !== false) return 'Smartphone';
    return 'Desktop/Laptop';
}

/**
 * Get Priority Label
 */
function get_priority_label($score) {
    $labels = [
        1 => 'Niedrig',
        2 => 'Mittel',
        3 => 'Hoch',
        4 => 'Sehr Hoch'
    ];
    return $labels[$score] ?? 'Unbekannt';
}

/**
 * Get Status CSS Class
 */
function get_status_class($status) {
    switch ($status) {
        case 'Neu': return 'status-new';
        case 'In Prüfung': return 'status-review';
        case 'In Bearbeitung': return 'status-progress';
        case 'Abgeschlossen': return 'status-closed';
        case 'Abgelehnt': return 'status-rejected';
        default: return '';
    }
}
