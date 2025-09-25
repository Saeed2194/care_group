<?php /* Patient Dashboard - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$user = current_user();

// Load patient-specific appointment stats
$mysqli = db();
$stats = ['pending' => 0, 'confirmed' => 0];
$patient_id = null;

// Find the patient profile for this user
if ($stmt = $mysqli->prepare('SELECT id FROM patients WHERE user_id = ? LIMIT 1')) {
  $uid = (int)$user['id'];
  $stmt->bind_param('i', $uid);
  if ($stmt->execute()) {
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) { $patient_id = (int)$row['id']; }
  }
  $stmt->close();
}

if ($patient_id) {
  if ($stmt = $mysqli->prepare("SELECT COUNT(*) c FROM appointments WHERE patient_id = ? AND status = 'pending'")) {
    $stmt->bind_param('i', $patient_id);
    if ($stmt->execute()) { $res = $stmt->get_result(); $stats['pending'] = (int)($res->fetch_assoc()['c'] ?? 0); }
    $stmt->close();
  }
  if ($stmt = $mysqli->prepare("SELECT COUNT(*) c FROM appointments WHERE patient_id = ? AND status = 'confirmed'")) {
    $stmt->bind_param('i', $patient_id);
    if ($stmt->execute()) { $res = $stmt->get_result(); $stats['confirmed'] = (int)($res->fetch_assoc()['c'] ?? 0); }
    $stmt->close();
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Patient Dashboard</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/patient/patient.php" aria-current="true">
              <i class="bi bi-speedometer2 me-2"></i>
              <span>Dashboard</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/patient_search.php">
              <i class="bi bi-search me-2"></i>
              <span>Search Doctors</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/appointments.php">
              <i class="bi bi-calendar-check me-2"></i>
              <span>My Appointments</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/patient/profile.php">
              <i class="bi bi-person me-2"></i>
              <span>Profile</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center text-danger" href="/php/E-Project/assets/logout.php">
              <i class="bi bi-box-arrow-right me-2"></i>
              <span>Logout</span>
            </a>
          </div>
          </div>
        </nav>

        <div class="col-12 col-md-9 col-lg-10">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Patient Dashboard</h1>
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
                    <div class="text-muted small">Appointments Pending</div>
                    <div class="h4 mb-0 text-warning"><?= (int)$stats['pending'] ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small">Appointments Confirmed</div>
                    <div class="h4 mb-0 text-success"><?= (int)$stats['confirmed'] ?></div>
                  </div>
                </div>
              </div>
              <p class="mb-0">Welcome to your patient dashboard. You can extend this page to show appointments, prescriptions, and health records.</p>
            </div>
          </div>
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
