<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

// Fetch facilities for the dropdown
$stmt = $pdo->query("SELECT id, name, area FROM facilities WHERE active = 1 ORDER BY name ASC");
$facilities = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rückmeldeplattform - BJW AWO Mittelfranken</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Rückmeldeplattform</h1>
            <p>Ihre Meinung ist uns wichtig. Gemeinsam verbessern wir unsere Arbeit.</p>
        </header>

        <div class="progress-container">
            <div class="progress-bar" style="width: 11%;"></div>
        </div>

        <form id="complaintForm" action="submit.php" method="POST" class="card">
            <?php echo csrf_field(); ?>

            <!-- Step 1: Art der Rückmeldung -->
            <div class="form-step active">
                <h2>1. Art der Rückmeldung</h2>
                <div class="form-group">
                    <label for="type">Was möchten Sie uns mitteilen?</label>
                    <select name="type" id="type" required>
                        <option value="">Bitte wählen...</option>
                        <option value="Lob">Lob</option>
                        <option value="Allgemeines Feedback">Allgemeines Feedback</option>
                        <option value="Verbesserungsvorschlag">Verbesserungsvorschlag</option>
                        <option value="Beschwerde">Beschwerde</option>
                        <option value="Konflikt">Konflikt</option>
                        <option value="schwerwiegender Vorfall">schwerwiegender Vorfall</option>
                        <option value="Kinderschutz / Grenzverletzung">Kinderschutz / Grenzverletzung</option>
                        <option value="Datenschutz / organisatorischer Hinweis">Datenschutz / organisatorischer Hinweis</option>
                    </select>
                </div>
                <div class="btn-container">
                    <span></span>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 2: Wer meldet? -->
            <div class="form-step">
                <h2>2. Wer meldet?</h2>
                <div class="form-group">
                    <label for="reporter_role">In welcher Rolle melden Sie sich?</label>
                    <select name="reporter_role" id="reporter_role" required>
                        <option value="">Bitte wählen...</option>
                        <option value="Mitarbeiter/in">Mitarbeiter/in</option>
                        <option value="Betreuungskraft Ferienbetreuung">Betreuungskraft Ferienbetreuung</option>
                        <option value="Mitarbeiter/in Ganztagesschule">Mitarbeiter/in Ganztagesschule</option>
                        <option value="Kind">Kind</option>
                        <option value="Elternteil / Sorgeberechtigte">Elternteil / Sorgeberechtigte</option>
                        <option value="sonstige Person">sonstige Person</option>
                    </select>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 3: Anonymität -->
            <div class="form-step">
                <h2>3. Anonymität / Kontakt</h2>
                <div class="form-group">
                    <label>Wie möchten Sie Ihre Meldung abgeben?</label>
                    <div class="checkbox-group">
                        <input type="radio" name="anonymity_type" id="anon_yes" value="Ich möchte anonym bleiben" required>
                        <label for="anon_yes">Ich möchte anonym bleiben<br><small>Anonyme Meldungen können unter Umständen nur eingeschränkt bearbeitet werden, wenn Rückfragen notwendig sind.</small></label>
                    </div>
                    <div class="checkbox-group">
                        <input type="radio" name="anonymity_type" id="anon_no" value="Ich gebe meine Kontaktdaten freiwillig an">
                        <label for="anon_no">Ich gebe meine Kontaktdaten freiwillig an</label>
                    </div>
                    <div class="checkbox-group">
                        <input type="radio" name="anonymity_type" id="anon_conf" value="Ich möchte vertraulich kontaktiert werden">
                        <label for="anon_conf">Ich möchte vertraulich kontaktiert werden</label>
                    </div>
                </div>

                <div id="contactFields" style="display:none;">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" name="name" id="name">
                    </div>
                    <div class="form-group">
                        <label for="email">E-Mail</label>
                        <input type="email" name="email" id="email">
                    </div>
                    <div class="form-group">
                        <label for="phone">Telefonnummer (optional)</label>
                        <input type="tel" name="phone" id="phone">
                    </div>
                </div>

                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 4: Einrichtung -->
            <div class="form-step">
                <h2>4. Einrichtung / Standort</h2>
                <div class="form-group">
                    <label for="facility_id">Auf welche Einrichtung bezieht sich Ihre Meldung?</label>
                    <select name="facility_id" id="facility_id" required>
                        <option value="">Bitte wählen...</option>
                        <?php foreach ($facilities as $f): ?>
                            <option value="<?php echo $f['id']; ?>"><?php echo h($f['name']); ?> (<?php echo h($f['area']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="area_detail">Bereich / Gruppe / Klasse (optional)</label>
                    <input type="text" name="area_detail" id="area_detail" placeholder="z.B. Gruppe Blau, 3. Klasse...">
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 5: Zeitpunkt -->
            <div class="form-step">
                <h2>5. Zeitpunkt</h2>
                <div class="form-group">
                    <label for="incident_date">Datum des Vorfalls</label>
                    <input type="date" name="incident_date" id="incident_date" required>
                </div>
                <div class="form-group">
                    <label for="incident_time">Uhrzeit (optional)</label>
                    <input type="time" name="incident_time" id="incident_time">
                </div>
                <div class="form-group">
                    <label for="incident_frequency">Häufigkeit</label>
                    <select name="incident_frequency" id="incident_frequency" required>
                        <option value="einmalig">einmalig</option>
                        <option value="wiederholt">wiederholt</option>
                        <option value="laufend">laufend</option>
                    </select>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 6: Beteiligung -->
            <div class="form-step">
                <h2>6. Beteiligung</h2>
                <div class="form-group">
                    <label for="involvement_type">Wie sind Sie an dem Vorfall beteiligt?</label>
                    <select name="involvement_type" id="involvement_type" required>
                        <option value="">Bitte wählen...</option>
                        <option value="Ich bin direkt betroffen">Ich bin direkt betroffen</option>
                        <option value="Ich habe es beobachtet">Ich habe es beobachtet</option>
                        <option value="Ich melde es für mein Kind">Ich melde es für mein Kind</option>
                        <option value="Ich habe davon gehört">Ich habe davon gehört</option>
                        <option value="Ich möchte eine allgemeine Rückmeldung geben">Ich möchte eine allgemeine Rückmeldung geben</option>
                    </select>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 7: Beschreibung -->
            <div class="form-step">
                <h2>7. Inhaltliche Beschreibung</h2>
                <div class="form-group">
                    <label for="description">Was ist passiert? (Beschreibung)</label>
                    <textarea name="description" id="description" required placeholder="Bitte beschreiben Sie den Vorfall möglichst genau..."></textarea>
                </div>
                <div class="form-group">
                    <label for="involved_persons">Wer war beteiligt? (optional, sensibel behandeln)</label>
                    <textarea name="involved_persons" id="involved_persons"></textarea>
                </div>
                <div class="form-group">
                    <label for="location_detail">Wo ist es passiert?</label>
                    <input type="text" name="location_detail" id="location_detail">
                </div>
                <div class="form-group">
                    <label for="witnesses">Gab es Zeugen?</label>
                    <input type="text" name="witnesses" id="witnesses">
                </div>
                <div class="form-group">
                    <label for="already_reported_to">Wurde bereits mit jemandem darüber gesprochen?</label>
                    <input type="text" name="already_reported_to" id="already_reported_to">
                </div>
                <div class="form-group">
                    <label for="desired_solution">Was wäre aus Ihrer Sicht eine gute Lösung?</label>
                    <textarea name="desired_solution" id="desired_solution"></textarea>
                </div>
                <div class="form-group">
                    <label for="urgent_notes">Gibt es etwas, das sofort beachtet werden muss?</label>
                    <textarea name="urgent_notes" id="urgent_notes"></textarea>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="button" class="btn btn-primary next-btn">Weiter</button>
                </div>
            </div>

            <!-- Step 8: Technische Info & Bestätigung -->
            <div class="form-step">
                <h2>8. Abschluss & Datenschutz</h2>

                <div class="card" style="background: #f8f9fa; border: 1px solid #ddd; margin-bottom: 20px;">
                    <h3>Technische Informationen zur Meldung</h3>
                    <p><small>Zur technischen Verbesserung der Plattform speichern wir grundlegende Informationen darüber, mit welchem Gerätetyp diese Meldung abgegeben wurde. Es werden keine Standortdaten und standardmäßig keine IP-Adressen gespeichert.</small></p>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="seriousness_confirmed" id="confirm1" required value="1">
                        <label for="confirm1">Ich bestätige, dass meine Angaben nach bestem Wissen korrekt sind.</label>
                    </div>
                    <div class="checkbox-group">
                        <input type="checkbox" name="falseness_aware" id="confirm2" required value="1">
                        <label for="confirm2">Mir ist bewusst, dass bewusst falsche Anschuldigungen schwerwiegende Folgen haben können.</label>
                    </div>
                    <div class="checkbox-group">
                        <input type="checkbox" name="measures_aware" id="confirm3" required value="1">
                        <label for="confirm3">Ich verstehe, dass nicht jede Meldung automatisch zu direkten Maßnahmen führt.</label>
                    </div>
                    <div class="checkbox-group">
                        <input type="checkbox" name="privacy_confirmed" id="confirm4" required value="1">
                        <label for="confirm4">Ich habe die Datenschutzhinweise gelesen und akzeptiere diese. <br><small>Wir speichern neben Ihrer Meldung grundlegende technische Informationen wie Gerätetyp, Browser und Bildschirmgröße. Diese Angaben helfen uns, die Plattform technisch zu verbessern und Missbrauch zu erkennen.</small></label>
                    </div>
                </div>

                <!-- Hidden Technical Fields -->
                <input type="hidden" name="device_type" id="device_type" value="unbekannt">
                <input type="hidden" name="operating_system" id="operating_system" value="unbekannt">
                <input type="hidden" name="browser_name" id="browser_name" value="unbekannt">
                <input type="hidden" name="screen_width" id="screen_width" value="">
                <input type="hidden" name="screen_height" id="screen_height" value="">
                <input type="hidden" name="viewport_width" id="viewport_width" value="">
                <input type="hidden" name="viewport_height" id="viewport_height" value="">
                <input type="hidden" name="input_type" id="input_type" value="unbekannt">
                <input type="hidden" name="browser_language" id="browser_language" value="">
                <input type="hidden" name="user_agent" id="user_agent_raw" value="">

                <div class="btn-container">
                    <button type="button" class="btn btn-secondary prev-btn">Zurück</button>
                    <button type="submit" class="btn btn-primary">Meldung absenden</button>
                </div>
            </div>
        </form>
    </div>

    <script src="assets/app.js"></script>
</body>
</html>
