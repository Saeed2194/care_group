<?php /* Patient - Search Doctors */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$mysqli = db();
$errors = [];
$ok = null;

// Load cities and specialties for filters
$cities = [];
$res = $mysqli->query('SELECT id, name FROM cities ORDER BY name');
if ($res) { while ($row = $res->fetch_assoc()) { $cities[] = $row; } $res->close(); }

$specialties = [];
$res = $mysqli->query("SELECT DISTINCT specialty FROM doctors WHERE specialty IS NOT NULL AND specialty <> '' ORDER BY specialty");
if ($res) { while ($row = $res->fetch_assoc()) { $specialties[] = $row['specialty']; } $res->close(); }

// Handle search query
$name_q = trim($_GET['q'] ?? '');
$city_id = (int)($_GET['city_id'] ?? 0);
$spec = trim($_GET['specialty'] ?? '');

$params = [];
$wheres = [];
if ($name_q !== '') { $wheres[] = '(d.name LIKE CONCAT("%", ?, "%") OR u.email LIKE CONCAT("%", ?, "%"))'; $params[] = $name_q; $params[] = $name_q; }
if ($city_id > 0) { $wheres[] = 'd.city_id = ?'; $params[] = $city_id; }
if ($spec !== '') { $wheres[] = 'd.specialty = ?'; $params[] = $spec; }
$whereSql = $wheres ? ('WHERE ' . implode(' AND ', $wheres)) : '';

$sql = "SELECT d.id as doctor_id, d.name, d.specialty, d.bio, c.name AS city_name
        FROM doctors d
        LEFT JOIN cities c ON c.id = d.city_id
        INNER JOIN users u ON u.id = d.user_id AND u.role='doctor'
        $whereSql
        ORDER BY d.name";

$doctors = [];
if ($params) {
  // Prepare with dynamic bindings
  $stmt = $mysqli->prepare($sql);
  if ($stmt) {
    $types = '';
    foreach ($params as $p) { $types .= is_int($p) ? 'i' : 's'; }
    // mysqli doesn't easily let dynamic binding arrays, so expand manually
    $bindArgs = [];
    $bindArgs[] = & $types;
    for ($i=0; $i<count($params); $i++) { $bindArgs[] = & $params[$i]; }
    call_user_func_array([$stmt, 'bind_param'], $bindArgs);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $doctors[] = $row; }
    $stmt->close();
  } else {
    $errors[] = 'Failed to prepare search.';
  }
} else {
  // No filters => show top N
  $res = $mysqli->query("SELECT d.id as doctor_id, d.name, d.specialty, d.bio, c.name AS city_name
                          FROM doctors d
                          LEFT JOIN cities c ON c.id = d.city_id
                          INNER JOIN users u ON u.id = d.user_id AND u.role='doctor'
                          ORDER BY d.name LIMIT 25");
  if ($res) { while ($row = $res->fetch_assoc()) { $doctors[] = $row; } $res->close(); }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Search Doctors - Care Group</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/patient/patient_search.php" aria-current="true">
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
            <h1 class="h4 mb-0">Search Doctors</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm mb-4"><div class="card-body">
            <form class="row g-2" method="get">
              <div class="col-md-4">
                <label class="form-label">Name or Email</label>
                <input class="form-control" name="q" value="<?= htmlspecialchars($name_q) ?>" placeholder="e.g. Ahmed, john@...">
              </div>
              <div class="col-md-3">
                <label class="form-label">City</label>
                <select class="form-select" name="city_id">
                  <option value="">-- Any --</option>
                  <?php foreach ($cities as $c): $sel = ($city_id === (int)$c['id'])?'selected':''; ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $sel ?>><?= htmlspecialchars($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Specialty</label>
                <select class="form-select" name="specialty">
                  <option value="">-- Any --</option>
                  <?php foreach ($specialties as $s): $sel = ($spec === $s)?'selected':''; ?>
                    <option <?= $sel ?>><?= htmlspecialchars($s) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Search</button>
              </div>
            </form>
          </div></div>

          <div class="row g-3">
            <?php foreach ($doctors as $d): ?>
              <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                  <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                      <h3 class="h5 mb-0"><?= htmlspecialchars($d['name']) ?></h3>
                      <span class="badge text-bg-light border"><?= htmlspecialchars($d['city_name'] ?? 'Unknown') ?></span>
                    </div>
                    <div class="text-muted-small mb-2"><?= htmlspecialchars($d['specialty'] ?? 'General') ?></div>
                    <p class="mb-3 small"><?= htmlspecialchars($d['bio'] ?? '') ?></p>
                    <div class="mt-auto d-flex justify-content-end">
                      <a class="btn btn-sm btn-primary" href="/php/E-Project/assets/patient/patient_book.php?doctor_id=<?= (int)$d['doctor_id'] ?>">Book Appointment</a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if (!$doctors): ?>
              <div class="col-12"><div class="alert alert-info mb-0">No doctors found. Try adjusting your filters.</div></div>
            <?php endif; ?>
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
