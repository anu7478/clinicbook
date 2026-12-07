<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/../src/app.php';

// JSON endpoint used by the page to refresh free slots
if (($_GET['slots'] ?? '') !== '') {
    header('Content-Type: application/json');
    echo json_encode(free_slots((int) $_GET['doctor'], (string) $_GET['slots']));
    exit;
}

$error = $done = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $id = book((int) $_POST['doctor'], (string) $_POST['date'], (string) $_POST['time'], (string) $_POST['patient'], (string) $_POST['phone'], (string) ($_POST['reason'] ?? ''));
        $s = db()->prepare('SELECT a.*, d.name doc, d.fee FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.id=?');
        $s->execute([$id]);
        $done = $s->fetch();
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    }
}
$docs = doctors();
$date = $_POST['date'] ?? next_open_day();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>CarePoint Clinic · Book an appointment</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="wrap">
  <header><div class="logo">+</div><div><h1>CarePoint Clinic</h1><p>Book your visit in under a minute · Salt Lake, Kolkata</p></div><a class="admin" href="admin.php">Staff login</a></header>

  <?php if ($done): ?>
    <div class="card ok">
      <h2>✅ Appointment confirmed</h2>
      <p><b><?= e($done['patient']) ?></b>, you're booked with <b><?= e($done['doc']) ?></b> on
      <b><?= date('D, d M Y \a\t h:i A', strtotime($done['slot'])) ?></b>.</p>
      <p>Booking ID: <b>CP-<?= str_pad((string) $done['id'], 5, '0', STR_PAD_LEFT) ?></b> · Consultation fee: ₹<?= $done['fee'] ?> (pay at clinic)</p>
      <a class="btn" href="./">Book another</a>
    </div>
  <?php else: ?>
  <form method="post" class="card" id="f">
    <input type="hidden" name="_csrf" value="<?= csrf() ?>">
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <h2>1. Choose a doctor</h2>
    <div class="docs">
      <?php foreach ($docs as $i => $d): ?>
        <label class="doc"><input type="radio" name="doctor" value="<?= $d['id'] ?>" <?= ((int) ($_POST['doctor'] ?? 1)) === (int) $d['id'] ? 'checked' : '' ?>>
          <span><b><?= e($d['name']) ?></b><small><?= e($d['specialty']) ?> · ₹<?= $d['fee'] ?></small>
          <small class="days"><?= implode(' ', array_map(fn($n) => ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][(int) $n], explode(',', $d['days']))) ?></small></span></label>
      <?php endforeach; ?>
    </div>
    <h2>2. Pick a date &amp; time</h2>
    <input type="date" name="date" id="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>">
    <div class="slots" id="slots"></div>
    <input type="hidden" name="time" id="time" required>
    <h2>3. Your details</h2>
    <div class="row">
      <input name="patient" placeholder="Full name" required value="<?= e($_POST['patient'] ?? '') ?>">
      <input name="phone" placeholder="Mobile number" inputmode="tel" required value="<?= e($_POST['phone'] ?? '') ?>">
    </div>
    <input name="reason" placeholder="Reason for visit (optional)" value="<?= e($_POST['reason'] ?? '') ?>">
    <button class="btn wide" id="go" disabled>Confirm appointment</button>
  </form>
  <?php endif; ?>
</div>
<script>
const f = document.getElementById('f');
async function loadSlots() {
  if (!f) return;
  const doc = f.doctor.value, date = f.date.value, box = document.getElementById('slots');
  document.getElementById('time').value = ''; document.getElementById('go').disabled = true;
  const slots = await (await fetch(`?slots=${date}&doctor=${doc}`)).json();
  box.innerHTML = slots.length ? slots.map(t => `<button type="button" class="slot" data-t="${t}">${t}</button>`).join('')
    : '<p class="muted">No free slots on this day. The doctor may be off, or the day is fully booked.</p>';
  box.querySelectorAll('.slot').forEach(b => b.onclick = () => {
    box.querySelectorAll('.slot').forEach(x => x.classList.remove('on')); b.classList.add('on');
    document.getElementById('time').value = b.dataset.t; document.getElementById('go').disabled = false;
  });
}
if (f) { f.date.onchange = loadSlots; f.querySelectorAll('[name=doctor]').forEach(r => r.onchange = loadSlots); loadSlots(); }
</script>
</body>
</html>
