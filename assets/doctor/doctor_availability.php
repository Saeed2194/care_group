<?php /* Doctor - Availability management */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('doctor');
$mysqli = db();
$user = current_user();
$errors = [];
$ok = null;

// Find doctor id for this user
$doctor = null;
$stmt = $mysqli->prepare('SELECT id, name FROM doctors WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$res = $stmt->get_result();
$doctor = $res->fetch_assoc();
$stmt->close();
if (!$doctor) {
  // Create profile minimally
  $name = $user['name'] ?: $user['email'];
  $stmt = $mysqli->prepare('INSERT INTO doctors(user_id, name) VALUES(?, ?)');
  if ($stmt) { $stmt->bind_param('is', $user['id'], $name); $stmt->execute(); $stmt->close(); }
  $stmt = $mysqli->prepare('SELECT id, name FROM doctors WHERE user_id = ? LIMIT 1');
  $stmt->bind_param('i', $user['id']);
  $stmt->execute();
  $res = $stmt->get_result();
  $doctor = $res->fetch_assoc();
  $stmt->close();
}
$doctor_id = (int)$doctor['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  try {
    if ($action === 'add') {
      $day = (int)($_POST['day_of_week'] ?? -1);
      $start = trim($_POST['start_time'] ?? '');
      $end = trim($_POST['end_time'] ?? '');
      if ($day < 0 || $day > 6) { $errors[] = 'Invalid day.'; }
      if (!preg_match('/^\d{2}:\d{2}$/', $start)) { $errors[] = 'Invalid start time (HH:MM).'; }
      if (!preg_match('/^\d{2}:\d{2}$/', $end)) { $errors[] = 'Invalid end time (HH:MM).'; }
      if (!$errors) {
        $stmt = $mysqli->prepare('INSERT INTO doctor_availability(doctor_id, day_of_week, start_time, end_time) VALUES(?,?,?,?)');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('iiss', $doctor_id, $day, $start, $end);
        $stmt->execute();
        $stmt->close();
        $ok = 'Availability added.';
      }
    } elseif ($action === 'delete') {
      $id = (int)($_POST['id'] ?? 0);
      if ($id > 0) {
        $stmt = $mysqli->prepare('DELETE FROM doctor_availability WHERE id = ? AND doctor_id = ?');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('ii', $id, $doctor_id);
        $stmt->execute();
        $stmt->close();
        $ok = 'Availability removed.';
      }
    }
  } catch (Throwable $e) {
    $errors[] = 'Operation failed: ' . htmlspecialchars($e->getMessage());
  }
}

// Load availability grouped by day
$availability = array_fill(0, 7, []);
$stmt = $mysqli->prepare('SELECT id, day_of_week, start_time, end_time FROM doctor_availability WHERE doctor_id = ? ORDER BY day_of_week, start_time');
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $availability[(int)$row['day_of_week']][] = $row; }
$stmt->close();

$days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Doctor - My Availability</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
  <header class="d-none"></header>
  <main class="py-4 bg-light">
    <div class="container-fluid">
      <div class="row">
        <nav class="col-12 col-md-3 col-lg-2 mb-3 mb-md-0">
          <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#doctorSidebar" aria-controls="doctorSidebar" aria-expanded="false" aria-label="Toggle sidebar">
            <i class="bi bi-list me-1"></i> Menu
          </button>
          <div id="doctorSidebar" class="collapse">
            <div class="list-group shadow-sm">
              <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor.php">
                <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
              </a>
              <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_profile.php">
                <i class="bi bi-person me-2"></i><span>My Profile</span>
              </a>
              <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_availability.php" aria-current="true">
                <i class="bi bi-calendar2-range me-2"></i><span>My Availability</span>
              </a>
              <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_appointments.php">
                <i class="bi bi-people me-2"></i><span>Appointments</span>
              </a>
              <a class="list-group-item list-group-item-action d-flex align-items-center text-danger" href="/php/E-Project/assets/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span>
              </a>
            </div>
          </div>
        </nav>

        <div class="col-12 col-md-9 col-lg-10">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">My Availability</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm mb-4"><div class="card-body">
            <h2 class="h6">Add Availability</h2>
            <form method="post" class="row g-2">
              <input type="hidden" name="action" value="add">
              <div class="col-12 col-md-4">
                <label class="form-label">Day</label>
                <select class="form-select" name="day_of_week" required>
                  <?php foreach ($days as $idx=>$d): ?>
                    <option value="<?= $idx ?>"><?= $d ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-md-4">
                <label class="form-label">Start</label>
                <input type="time" class="form-control" name="start_time" required>
              </div>
              <div class="col-6 col-md-4">
                <label class="form-label">End</label>
                <input type="time" class="form-control" name="end_time" required>
              </div>
              <div class="col-12">
                <button class="btn btn-primary">Add</button>
              </div>
            </form>
          </div></div>

          <?php for ($d=0;$d<7;$d++): ?>
            <div class="card shadow-sm mb-3"><div class="card-body">
              <h2 class="h6 mb-3"><?= htmlspecialchars($days[$d]) ?></h2>
              <?php if (empty($availability[$d])): ?>
                <div class="text-muted">No availability set.</div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table align-middle">
                    <thead><tr><th>Start</th><th>End</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                      <?php foreach ($availability[$d] as $slot): ?>
                        <tr>
                          <td><?= htmlspecialchars(substr($slot['start_time'], 0, 5)) ?></td>
                          <td><?= htmlspecialchars(substr($slot['end_time'], 0, 5)) ?></td>
                          <td class="text-end">
                            <form method="post" class="d-inline" onsubmit="return confirm('Remove this slot?')">
                              <input type="hidden" name="action" value="delete">
                              <input type="hidden" name="id" value="<?= (int)$slot['id'] ?>">
                              <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div></div>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </main>
<footer id="site-footer" class="mt-auto"></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/php/E-Project/assets/js/components.js"></script>
<script src="/php/E-Project/assets/js/main.js"></script>
</body>
</html>
