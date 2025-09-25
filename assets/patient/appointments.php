<?php /* Patient Appointments - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$user = current_user();

$mysqli = db();
// Fetch the patient's profile id
$patient_id = null;
if ($stmt = $mysqli->prepare('SELECT id FROM patients WHERE user_id = ? LIMIT 1')) {
  $uid = (int)$user['id'];
  $stmt->bind_param('i', $uid);
  if ($stmt->execute()) {
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) { $patient_id = (int)$row['id']; }
  }
  $stmt->close();
}

// Load upcoming and past appointments (basic scaffold)
$appointments = [];
if ($patient_id) {
  $sql = "SELECT a.id, a.scheduled_at, a.status, d.name AS doctor_name
          FROM appointments a
          LEFT JOIN doctors d ON a.doctor_id = d.id
          WHERE a.patient_id = ?
          ORDER BY a.scheduled_at DESC";
  if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param('i', $patient_id);
    if ($stmt->execute()) {
      $result = $stmt->get_result();
      while ($row = $result->fetch_assoc()) { $appointments[] = $row; }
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
  <title>Care Group - My Appointments</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/patient/appointments.php" aria-current="true">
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
            <h1 class="h4 mb-0">My Appointments</h1>
          </div>

          <div class="card shadow-sm">
            <div class="card-body">
              <?php if (empty($appointments)): ?>
                <div class="text-center text-muted py-5">
                  <i class="bi bi-calendar2-week display-6 d-block mb-2"></i>
                  <div>No appointments yet.</div>
                  <div class="small">Use "Search Doctors" to book your first appointment.</div>
                </div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table align-middle">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th>Date/Time</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($appointments as $i => $a): ?>
                        <tr>
                          <td><?= (int)$a['id'] ?></td>
                          <td><?= htmlspecialchars($a['doctor_name'] ?? '—') ?></td>
                          <td><?= htmlspecialchars($a['scheduled_at'] ?? '—') ?></td>
                          <td>
                            <?php $st = (string)($a['status'] ?? ''); ?>
                            <span class="badge bg-<?= $st === 'confirmed' ? 'success' : ($st === 'pending' ? 'warning text-dark' : 'secondary') ?>">
                              <?= htmlspecialchars(ucfirst($st)) ?>
                            </span>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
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
