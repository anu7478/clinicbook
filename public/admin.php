<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/../src/app.php';

if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['email'])) {
        $s = db()->prepare('SELECT * FROM admins WHERE email=?');
        $s->execute([trim($_POST['email'])]);
        $u = $s->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) { session_regenerate_id(true); $_SESSION['admin'] = $u['email']; }
        else $error = 'Wrong email or password.';
    } elseif (!empty($_SESSION['admin']) && in_array($_POST['status'] ?? '', ['booked', 'checked-in', 'done', 'cancelled'], true)) {
        db()->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$_POST['status'], (int) $_POST['id']]);
    }
    header('Location: admin.php?' . http_build_query(['day' => $_POST['day'] ?? date('Y-m-d')])); exit;
}

$day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['day'] ?? '') ? $_GET['day'] : date('Y-m-d');
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ClinicBook · Staff</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="wrap">
<?php if (empty($_SESSION['admin'])): ?>
  <form method="post" class="card narrow">
    <h2>Staff login</h2>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="_csrf" value="<?= csrf() ?>">
    <input name="email" type="email" value="admin@clinic.test" required>
    <input name="password" type="password" value="demo1234" required>
    <button class="btn wide">Sign in</button>
    <p class="muted">Demo login is pre-filled.</p>
  </form>
<?php else:
    $s = db()->prepare("SELECT a.*, d.name doc, d.fee FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.slot LIKE ? ORDER BY a.slot");
    $s->execute(["$day%"]);
    $rows = $s->fetchAll();
    $count = fn($st) => count(array_filter($rows, fn($r) => $r['status'] === $st));
    $revenue = array_sum(array_map(fn($r) => $r['status'] === 'done' ? $r['fee'] : 0, $rows));
?>
  <header><div class="logo">+</div><div><h1>Appointments</h1><p><?= date('l, d M Y', strtotime($day)) ?></p></div>
    <form><input type="date" name="day" value="<?= $day ?>" onchange="this.form.submit()"></form><a class="admin" href="?logout=1">Log out</a></header>
  <div class="kpis">
    <div class="card"><small>Total</small><b><?= count($rows) ?></b></div>
    <div class="card"><small>Waiting</small><b><?= $count('booked') + $count('checked-in') ?></b></div>
    <div class="card"><small>Completed</small><b><?= $count('done') ?></b></div>
    <div class="card"><small>Fees collected</small><b>₹<?= number_format($revenue) ?></b></div>
  </div>
  <div class="card">
    <table>
      <tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr><td><b><?= date('h:i A', strtotime($r['slot'])) ?></b></td><td><?= e($r['patient']) ?><br><small class="muted"><?= e($r['phone']) ?></small></td>
          <td><?= e($r['doc']) ?></td><td><?= e($r['reason']) ?></td>
          <td><form method="post"><input type="hidden" name="_csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="day" value="<?= $day ?>">
            <select name="status" class="st <?= $r['status'] ?>" onchange="this.form.submit()">
              <?php foreach (['booked', 'checked-in', 'done', 'cancelled'] as $st): ?><option <?= $st === $r['status'] ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
            </select></form></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="muted">No appointments for this day.</td></tr><?php endif; ?>
    </table>
  </div>
<?php endif; ?>
</div>
</body>
</html>
