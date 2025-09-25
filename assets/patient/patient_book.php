<?php /* Patient - Book Appointment */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$mysqli = db();
$user = current_user();
$errors = [];
$ok = null;

$doctor_id = (int)($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
if ($doctor_id <= 0) {
  http_response_code(400);
  echo 'Invalid doctor.';
  exit;
}

// Fetch doctor info
$doctor = null;
$stmt = $mysqli->prepare('SELECT d.id, d.name, d.specialty, d.bio, c.name AS city_name FROM doctors d LEFT JOIN cities c ON c.id=d.city_id WHERE d.id=? LIMIT 1');
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
$doctor = $res->fetch_assoc();
$stmt->close();
if (!$doctor) { $errors[] = 'Doctor not found.'; }

// Ensure patient profile exists and get patient_id
$patient_id = null;
$stmt = $mysqli->prepare('SELECT id FROM patients WHERE user_id=? LIMIT 1');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();
if ($row) {
  $patient_id = (int)$row['id'];
} else {
  // Create a minimal patient profile
  $name = $user['name'] ?: $user['email'];
  $stmt = $mysqli->prepare('INSERT INTO patients(user_id, name) VALUES(?,?)');
  if ($stmt) { $stmt->bind_param('is', $user['id'], $name); $stmt->execute(); $stmt->close(); }
  $patient_id = (int)$mysqli->insert_id;
}

// Handle booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
  $action = $_POST['action'] ?? '';
  if ($action === 'book') {
    $date = trim($_POST['date'] ?? ''); // YYYY-MM-DD
    $time = trim($_POST['time'] ?? ''); // HH:MM:SS
    if ($date === '' || $time === '') {
      $errors[] = 'Please choose a date and a time.';
    } else {
      $dtStr = $date . ' ' . $time . ':00';
      // If time already includes seconds, handle gracefully
      if (strlen($time) === 8) { $dtStr = $date . ' ' . $time; }
      $dt = DateTime::createFromFormat('Y-m-d H:i:s', $dtStr);
      if (!$dt) { $errors[] = 'Invalid date/time.'; }
      else {
        // Must be in future
        $now = new DateTime('now');
        if ($dt <= $now) {
          $errors[] = 'Please select a future time.';
        } else {
          // Check that this datetime fits within availability
          $dow = (int)$dt->format('w'); // 0=Sun .. 6=Sat
          $stmt = $mysqli->prepare('SELECT start_time, end_time FROM doctor_availability WHERE doctor_id=? AND day_of_week=?');
          $stmt->bind_param('ii', $doctor_id, $dow);
          $stmt->execute();
          $res = $stmt->get_result();
          $fits = false;
          while ($row = $res->fetch_assoc()) {
            $start = DateTime::createFromFormat('Y-m-d H:i:s', $date.' '.$row['start_time']);
            $end = DateTime::createFromFormat('Y-m-d H:i:s', $date.' '.$row['end_time']);
            if ($start && $end && $dt >= $start && $dt < $end) { $fits = true; break; }
          }
          $stmt->close();
          if (!$fits) {
            $errors[] = 'Selected time is outside of doctor availability.';
          } else {
            // Check conflict: another appointment at same time
            $dtSql = $dt->format('Y-m-d H:i:s');
            $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM appointments WHERE doctor_id=? AND scheduled_at=? AND status <> 'cancelled'");
            $stmt->bind_param('is', $doctor_id, $dtSql);
            $stmt->execute();
            $res = $stmt->get_result();
            $count = (int)($res->fetch_assoc()['c'] ?? 0);
            $stmt->close();
            if ($count > 0) {
              $errors[] = 'This slot has just been booked by someone else. Please pick another.';
            } else {
              // Create appointment
              $status = 'pending';
              $notes = trim($_POST['notes'] ?? '');
              $stmt = $mysqli->prepare('INSERT INTO appointments(doctor_id, patient_id, scheduled_at, status, notes) VALUES(?,?,?,?,?)');
              if (!$stmt) { $errors[] = 'Failed to prepare booking.'; }
              else {
                $stmt->bind_param('iisss', $doctor_id, $patient_id, $dtSql, $status, $notes);
                $stmt->execute();
                $stmt->close();
                $ok = 'Appointment booked successfully. Status: pending.';
              }
            }
          }
        }
      }
    }
  }
}

// Selected date for viewing time slots
$sel_date = trim($_GET['date'] ?? $_POST['date'] ?? '');
if ($sel_date === '') { $sel_date = (new DateTime('tomorrow'))->format('Y-m-d'); }

// Build available 30-min slots for the selected day
$slots = [];
if (empty($errors)) {
  $dow = (int)DateTime::createFromFormat('Y-m-d', $sel_date)->format('w');
  // Load availability for that day
  $stmt = $mysqli->prepare('SELECT start_time, end_time FROM doctor_availability WHERE doctor_id=? AND day_of_week=? ORDER BY start_time');
  $stmt->bind_param('ii', $doctor_id, $dow);
  $stmt->execute();
  $res = $stmt->get_result();
  $blocks = $res->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  // Load existing appointments for the day
  $stmt = $mysqli->prepare("SELECT scheduled_at FROM appointments WHERE doctor_id=? AND DATE(scheduled_at)=? AND status <> 'cancelled'");
  $stmt->bind_param('is', $doctor_id, $sel_date);
  $stmt->execute();
  $res = $stmt->get_result();
  $booked = [];
  while ($row = $res->fetch_assoc()) { $booked[] = (new DateTime($row['scheduled_at']))->format('H:i:s'); }
  $stmt->close();

  // Generate 30-min increments
  $now = new DateTime('now');
  foreach ($blocks as $b) {
    $start = DateTime::createFromFormat('Y-m-d H:i:s', $sel_date.' '.$b['start_time']);
    $end = DateTime::createFromFormat('Y-m-d H:i:s', $sel_date.' '.$b['end_time']);
    if (!$start || !$end) continue;
    $cur = clone $start;
    while ($cur < $end) {
      $timeStr = $cur->format('H:i:s');
      $inFuture = $cur > $now;
      $isBooked = in_array($timeStr, $booked, true);
      if ($inFuture && !$isBooked) {
        $slots[] = $timeStr;
      }
      $cur->modify('+30 minutes');
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Book Appointment - Care Group</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
<header id="site-navbar" class="d-none"></header>
<main class="py-4 bg-light">
  <div class="container-fluid">
    <div class="row">
      <nav class="col-12 col-md-3 col-lg-2 mb-3 mb-md-0">
        <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#patientSidebar" aria-controls="patientSidebar" aria-expanded="false" aria-label="Toggle sidebar">
          <i class="bi bi-list me-1"></i> Menu
        </button>
        <div id="patientSidebar" class="collapse">
        <div class="list-group shadow-sm">
          <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/patient.php">
            <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
          </a>
          <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/patient_search.php">
            <i class="bi bi-search me-2"></i><span>Search Doctors</span>
          </a>
          <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/appointments.php">
            <i class="bi bi-calendar-check me-2"></i><span>My Appointments</span>
          </a>
          <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/profile.php">
            <i class="bi bi-person me-2"></i><span>Profile</span>
          </a>
          <a class="list-group-item list-group-item-action d-flex align-items-center text-danger" href="/php/E-Project/assets/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span>
          </a>
        </div>
        </div>
      </nav>

      <div class="col-12 col-md-9 col-lg-10">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h1 class="h4 mb-0">Book Appointment</h1>
          <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="/php/E-Project/assets/patient/patient_search.php">Back to Search</a>
          </div>
        </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
    <?php elseif ($ok): ?>
      <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4"><div class="card-body">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
          <h2 class="h5 mb-1"><?= htmlspecialchars($doctor['name'] ?? 'Unknown Doctor') ?></h2>
          <div class="text-muted-small">Specialty: <?= htmlspecialchars($doctor['specialty'] ?? 'General') ?></div>
          <div class="text-muted-small">City: <?= htmlspecialchars($doctor['city_name'] ?? 'N/A') ?></div>
        </div>
        <form class="d-flex align-items-end gap-2" method="get">
          <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
          <div>
            <label class="form-label">Date</label>
            <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($sel_date) ?>">
          </div>
          <button class="btn btn-outline-primary">Check Availability</button>
        </form>
      </div>
    </div></div>

    <div class="card shadow-sm"><div class="card-body">
      <h2 class="h6">Available Time Slots (<?= htmlspecialchars($sel_date) ?>)</h2>
      <?php if ($slots): ?>
        <form method="post" class="row g-2">
          <input type="hidden" name="action" value="book">
          <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
          <input type="hidden" name="date" value="<?= htmlspecialchars($sel_date) ?>">
          <div class="col-md-4">
            <label class="form-label">Time</label>
            <select class="form-select" name="time" required>
              <option value="">-- Select a slot --</option>
              <?php foreach ($slots as $t): ?>
                <option value="<?= htmlspecialchars(substr($t,0,5)) ?>:00"><?= htmlspecialchars(substr($t,0,5)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label">Notes (optional)</label>
            <input class="form-control" name="notes" placeholder="Reason for visit or additional info">
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Book Appointment</button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-info mb-0">No available slots for the selected date.</div>
      <?php endif; ?>
    </div></div>
      </div>
    </div>
  </div>
</main>
<footer id="site-footer" class="mt-auto"></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/php/E-Project/assets/js/admin.js"></script>
<script src="/php/E-Project/assets/js/components.js"></script>
<script src="/php/E-Project/assets/js/main.js"></script>
</body>
</html>
