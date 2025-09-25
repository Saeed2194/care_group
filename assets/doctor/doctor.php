<?php /* Doctor Dashboard - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('doctor');
$user = current_user();

// Load doctor's appointment status counts
$mysqli = db();
$doctor_id = null;
if ($stmt = $mysqli->prepare('SELECT id FROM doctors WHERE user_id = ? LIMIT 1')) {
  $uid = (int)$user['id'];
  $stmt->bind_param('i', $uid);
  if ($stmt->execute()) {
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) { $doctor_id = (int)$row['id']; }
  }
  $stmt->close();
}

$counts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0];
if ($doctor_id) {
  $sql = "SELECT status, COUNT(*) c FROM appointments WHERE doctor_id = ? GROUP BY status";
  if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param('i', $doctor_id);
    if ($stmt->execute()) {
      $res = $stmt->get_result();
      while ($row = $res->fetch_assoc()) {
        $st = strtolower((string)($row['status'] ?? ''));
        if (isset($counts[$st])) { $counts[$st] = (int)$row['c']; }
      }
    }
    $stmt->close();
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Doctor Dashboard</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor.php" aria-current="true">
              <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_profile.php">
              <i class="bi bi-person me-2"></i><span>My Profile</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_availability.php">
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
            <h1 class="h4 mb-0">Doctor Dashboard</h1>
          </div>
          <div class="card shadow-sm">
            <div class="card-body">
              <?php $displayName = (isset($user['name']) && trim((string)$user['name']) !== '') ? (string)$user['name'] : null; ?>
              <p class="mb-1">Signed in as: <strong><?= htmlspecialchars($displayName ?: $user['email']) ?></strong><?php if ($displayName) { ?> <span class="text-muted">(<?= htmlspecialchars($user['email']) ?>)</span><?php } ?></p>
              <p class="text-muted">Role: <?= htmlspecialchars($user['role']) ?></p>
              <hr>
              <div class="row g-3 my-3">
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small d-flex align-items-center"><i class="bi bi-hourglass-split me-2"></i>Appointments Pending</div>
                    <div class="h4 mb-0 text-warning"><?= (int)($counts['pending'] ?? 0) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small d-flex align-items-center"><i class="bi bi-check2-circle me-2"></i>Appointments Confirmed</div>
                    <div class="h4 mb-0 text-success"><?= (int)($counts['confirmed'] ?? 0) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small d-flex align-items-center"><i class="bi bi-flag me-2"></i>Appointments Completed</div>
                    <div class="h4 mb-0 text-primary"><?= (int)($counts['completed'] ?? 0) ?></div>
                  </div>
                </div>
              </div>
              <p class="mb-0">This is a placeholder doctor dashboard. Add features like viewing assigned patients, updating medical records, etc.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer id="site-footer" class="mt-auto"></footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/php/E-Project/assets/js/admin.js"></script>
  <script src="/php/E-Project/assets/js/components.js?v=2"></script>
  <script src="/php/E-Project/assets/js/main.js"></script>
</body>
</html>
