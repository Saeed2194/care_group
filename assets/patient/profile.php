<?php /* Patient Profile - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$user = current_user();

$mysqli = db();
// Load patient profile basics (scaffold)
$patient = [
  'name' => $user['name'] ?? '',
  'email' => $user['email'] ?? '',
  'address' => '',
];
if ($stmt = $mysqli->prepare('SELECT p.name, p.address FROM patients p WHERE p.user_id = ? LIMIT 1')) {
  $uid = (int)$user['id'];
  $stmt->bind_param('i', $uid);
  if ($stmt->execute()) {
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
      $patient['name'] = (string)($row['name'] ?? $patient['name']);
      $patient['address'] = (string)($row['address'] ?? '');
    }
  }
  $stmt->close();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    /* Ensure top navbar stays hidden on this page even if injected by cache */
    nav.navbar { display: none !important; }
  </style>
</head>
<body>
  <header class="d-none"></header>

  <main class="py-4 bg-light">
    <div class="container-fluid">
      <div class="row">
        <nav class="col-12 col-md-3 col-lg-2 mb-3 mb-md-0">
          <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#patientSidebar" aria-controls="patientSidebar" aria-expanded="true" aria-label="Toggle sidebar">
            <i class="bi bi-list me-1"></i> Menu
          </button>
          <div id="patientSidebar" class="collapse show">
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/patient/profile.php" aria-current="true">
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
            <h1 class="h4 mb-0">Profile</h1>
          </div>

          <div class="card shadow-sm">
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <div class="border rounded p-3 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                      <i class="bi bi-person-circle me-2 fs-4 text-primary"></i>
                      <div class="fw-semibold">Basic Info</div>
                    </div>
                    <dl class="row mb-0">
                      <dt class="col-sm-4">Name</dt>
                      <dd class="col-sm-8"><?= htmlspecialchars($patient['name'] ?: '—') ?></dd>
                      <dt class="col-sm-4">Email</dt>
                      <dd class="col-sm-8"><?= htmlspecialchars($patient['email'] ?: '—') ?></dd>
                      <dt class="col-sm-4">Address</dt>
                      <dd class="col-sm-8"><pre class="mb-0"><?= htmlspecialchars($patient['address'] ?: '—') ?></pre></dd>
                    </dl>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="border rounded p-3 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                      <i class="bi bi-shield-lock me-2 fs-4 text-secondary"></i>
                      <div class="fw-semibold">Account</div>
                    </div>
                    <p class="text-muted small mb-2">Manage your account from here (coming soon).</p>
                    <ul class="mb-0 small">
                      <li>Change password</li>
                      <li>Update profile details</li>
                      <li>Privacy & security</li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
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
