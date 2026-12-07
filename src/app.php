<?php
declare(strict_types=1);

/* ClinicBook core: database, slot logic and helpers. */

const OPEN_HOUR = 10;   // first slot 10:00
const CLOSE_HOUR = 18;  // last slot ends 18:00
const SLOT_MIN = 30;

function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $path = __DIR__ . '/../data/clinic.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $fresh = !file_exists($path);
    $pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    if ($fresh) {
        $pdo->exec("
            CREATE TABLE doctors (id INTEGER PRIMARY KEY, name TEXT NOT NULL, specialty TEXT NOT NULL, fee INTEGER NOT NULL, days TEXT NOT NULL);
            CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT, doctor_id INTEGER NOT NULL REFERENCES doctors(id),
                patient TEXT NOT NULL, phone TEXT NOT NULL, reason TEXT, slot TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'booked', created_at TEXT NOT NULL,
                UNIQUE (doctor_id, slot)
            );
            CREATE TABLE admins (id INTEGER PRIMARY KEY, email TEXT UNIQUE, password_hash TEXT);
        ");
        $d = $pdo->prepare('INSERT INTO doctors (name, specialty, fee, days) VALUES (?,?,?,?)');
        foreach ([['Dr. Ananya Sen', 'General Physician', 400, '1,2,3,4,5,6'], ['Dr. Rahul Bose', 'Dentist', 600, '1,3,5'], ['Dr. Priya Ghosh', 'Dermatologist', 700, '2,4,6']] as $r) $d->execute($r);
        $pdo->prepare('INSERT INTO admins (email, password_hash) VALUES (?,?)')->execute(['admin@clinic.test', password_hash('demo1234', PASSWORD_DEFAULT)]);
        $a = $pdo->prepare('INSERT INTO appointments (doctor_id, patient, phone, reason, slot, created_at) VALUES (?,?,?,?,?,?)');
        $day = next_open_day(1);
        foreach ([[1, 'Ravi Kumar', '9830000001', 'Fever', '10:00'], [1, 'Sneha Das', '9830000002', 'Follow-up', '11:30'], [2, 'Amit Roy', '9830000003', 'Tooth pain', '10:30']] as [$doc, $p, $ph, $why, $t]) {
            if (in_array((int) date('N', strtotime($day)), doctor_days($pdo, $doc), true)) $a->execute([$doc, $p, $ph, $why, "$day $t", date('Y-m-d H:i:s')]);
        }
    }
    return $pdo;
}

function doctor_days(PDO $pdo, int $id): array
{
    $s = $pdo->prepare('SELECT days FROM doctors WHERE id=?');
    $s->execute([$id]);
    return array_map('intval', explode(',', (string) $s->fetchColumn()));
}

function next_open_day(int $doctorId = 1): string
{
    $t = strtotime('today');
    for ($i = 0; $i < 7; $i++) {
        $day = date('Y-m-d', $t + $i * 86400);
        if (date('N', strtotime($day)) != 7) return $day; // closed Sundays
    }
    return date('Y-m-d');
}

/** All free slots for a doctor on a date. Past times and booked slots are removed. */
function free_slots(int $doctorId, string $date): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) return [];
    if (!in_array((int) date('N', strtotime($date)), doctor_days(db(), $doctorId), true)) return [];
    $s = db()->prepare("SELECT substr(slot, 12, 5) FROM appointments WHERE doctor_id=? AND slot LIKE ? AND status != 'cancelled'");
    $s->execute([$doctorId, "$date%"]);
    $taken = array_flip($s->fetchAll(PDO::FETCH_COLUMN));
    $out = [];
    for ($m = OPEN_HOUR * 60; $m < CLOSE_HOUR * 60; $m += SLOT_MIN) {
        $t = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        if (isset($taken[$t])) continue;
        if ($date === date('Y-m-d') && $t <= date('H:i')) continue;
        $out[] = $t;
    }
    return $out;
}

function book(int $doctorId, string $date, string $time, string $patient, string $phone, string $reason): int
{
    $patient = trim($patient);
    $phone = preg_replace('/\D/', '', $phone);
    if ($patient === '' || strlen($phone) < 10) throw new InvalidArgumentException('Please enter your name and a 10-digit phone number.');
    if (!in_array($time, free_slots($doctorId, $date), true)) throw new InvalidArgumentException('Sorry, that slot was just taken. Please pick another.');
    try {
        db()->prepare('INSERT INTO appointments (doctor_id, patient, phone, reason, slot, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$doctorId, $patient, $phone, trim($reason), "$date $time", date('Y-m-d H:i:s')]);
    } catch (PDOException $e) { // UNIQUE(doctor_id, slot) guards against double booking
        throw new InvalidArgumentException('Sorry, that slot was just taken. Please pick another.');
    }
    return (int) db()->lastInsertId();
}

function doctors(): array { return db()->query('SELECT * FROM doctors ORDER BY id')->fetchAll(); }
function e(?string $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function check_csrf(): void { if (!hash_equals(csrf(), $_POST['_csrf'] ?? '')) { http_response_code(419); exit('Session expired, please reload.'); } }
