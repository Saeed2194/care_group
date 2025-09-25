<?php /* Doctor Appointments - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('doctor');

$user = current_user();
$mysqli = db();
$errors = [];
$doctor = null;
$appointments = [];

try {
  // Find doctor profile for the logged-in user
  $stmt = $mysqli->prepare('SELECT id, name FROM doctors WHERE user_id = ? LIMIT 1');
  if (!$stmt) { throw new Exception($mysqli->error); }
  $uid = (int)$user['id'];
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $res = $stmt->get_result();
  $doctor = $res->fetch_assoc();
  $stmt->close();

  if ($doctor) {
    // Fetch upcoming appointments for this doctor
    $sql = "SELECT a.id, a.scheduled_at, a.status, a.notes, p.name AS patient_name
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            WHERE a.doctor_id = ?
            ORDER BY a.scheduled_at DESC";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) { throw new Exception($mysqli->error); }
    $docId = (int)$doctor['id'];
    $stmt->bind_param('i', $docId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $appointments[] = $row; }
    $stmt->close();
  }
} catch (Throwable $e) {
  $errors[] = 'Failed to load appointments: ' . htmlspecialchars($e->getMessage());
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
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_availability.php">
              <i class="bi bi-calendar2-range me-2"></i><span>My Availability</span>
            </a>
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_appointments.php" aria-current="true">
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
            <h1 class="h4 mb-0">My Appointments</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php endif; ?>

          <div class="card shadow-sm"><div class="card-body">
            <?php if (!$doctor): ?>
              <p class="mb-0">No doctor profile found for your account. Ask an administrator to create or link your doctor profile.</p>
            <?php else: ?>
              <?php if (!$appointments): ?>
                <p class="mb-0">You have no appointments yet.</p>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table align-middle">
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>Scheduled At</th>
                        <th>Status</th>
                        <th>Patient</th>
                        <th>Notes</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($appointments as $a): ?>
                        <tr>
                          <td><?= (int)$a['id'] ?></td>
                          <td><?= htmlspecialchars($a['scheduled_at']) ?></td>
                          <td><span class="badge bg-secondary text-uppercase"><?= htmlspecialchars($a['status']) ?></span></td>
                          <td><?= htmlspecialchars($a['patient_name']) ?></td>
                          <td><?= htmlspecialchars($a['notes'] ?? '') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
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
