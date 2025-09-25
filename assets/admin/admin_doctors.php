<?php /* Admin - Manage Doctors */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('admin');
$mysqli = db();
$errors = [];
$ok = null;

// Load cities for dropdowns
$cities = [];
$res = $mysqli->query('SELECT id, name FROM cities ORDER BY name');
if ($res) { while ($row = $res->fetch_assoc()) { $cities[] = $row; } $res->close(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  try {
    if ($action === 'save') {
      $user_id = (int)($_POST['user_id'] ?? 0);
      $doctor_id = (int)($_POST['doctor_id'] ?? 0);
      $name = trim($_POST['name'] ?? '');
      $city_id = (int)($_POST['city_id'] ?? 0);
      $specialty = trim($_POST['specialty'] ?? '');
      $bio = trim($_POST['bio'] ?? '');
      if ($user_id <= 0) { $errors[] = 'Invalid user.'; }
      if ($name === '') { $errors[] = 'Name is required.'; }
      if (!$errors) {
        if ($doctor_id > 0) {
          $stmt = $mysqli->prepare('UPDATE doctors SET name=?, city_id=?, specialty=?, bio=? WHERE id=? AND user_id=?');
          if (!$stmt) throw new Exception($mysqli->error);
          $cityIdNullable = $city_id > 0 ? $city_id : null;
          $stmt->bind_param('sissii', $name, $cityIdNullable, $specialty, $bio, $doctor_id, $user_id);
          $stmt->execute();
          $stmt->close();
          $ok = 'Doctor updated.';
        } else {
          $stmt = $mysqli->prepare('INSERT INTO doctors(user_id, name, city_id, specialty, bio) VALUES(?,?,?,?,?)');
          if (!$stmt) throw new Exception($mysqli->error);
          $cityIdNullable = $city_id > 0 ? $city_id : null;
          $stmt->bind_param('isiss', $user_id, $name, $cityIdNullable, $specialty, $bio);
          $stmt->execute();
          $stmt->close();
          $ok = 'Doctor profile created.';
        }
      }
    }
  } catch (Throwable $e) {
    $errors[] = 'Operation failed: ' . htmlspecialchars($e->getMessage());
  }
}

// Fetch doctor-role users with their doctor profile
$rows = [];
$sql = "SELECT u.id AS user_id, u.email, u.name AS user_name, d.id AS doctor_id, d.name, d.city_id, d.specialty, d.bio
        FROM users u
        LEFT JOIN doctors d ON d.user_id = u.id
        WHERE u.role='doctor'
        ORDER BY u.created_at DESC";
$res = $mysqli->query($sql);
if ($res) { while ($r = $res->fetch_assoc()) { $rows[] = $r; } $res->close(); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Manage Doctors</title>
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
          <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-expanded="false" aria-label="Toggle sidebar">
            <i class="bi bi-list me-1"></i> Menu
          </button>
          <div id="adminSidebar" class="collapse">
          <div class="list-group shadow-sm">
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin.php">
              <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_users.php">
              <i class="bi bi-people me-2"></i><span>Users</span>
            </a>
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/admin/admin_doctors.php" aria-current="true">
              <i class="bi bi-person-badge me-2"></i><span>Doctors</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_patients.php">
              <i class="bi bi-person-hearts me-2"></i><span>Patients</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_appointments.php">
              <i class="bi bi-calendar2-check me-2"></i><span>Appointments</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_cities.php">
              <i class="bi bi-geo-alt me-2"></i><span>Cities</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_content.php">
              <i class="bi bi-journal-text me-2"></i><span>Content</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center text-danger" href="/php/E-Project/assets/logout.php">
              <i class="bi bi-box-arrow-right me-2"></i><span>Logout</span>
            </a>
          </div>
          </div>
        </nav>

        <div class="col-12 col-md-9 col-lg-10">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Manage Doctors</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm"><div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle">
                <thead>
                  <tr>
                    <th>User</th>
                    <th>Name</th>
                    <th>City</th>
                    <th>Specialty</th>
                    <th>Bio</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td>
                      <div class="small text-muted">ID #<?= (int)$r['user_id'] ?></div>
                      <div><?= htmlspecialchars($r['email']) ?></div>
                    </td>
                    <td style="min-width:220px;">
                      <form method="post" class="row g-2">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
                        <input type="hidden" name="doctor_id" value="<?= (int)($r['doctor_id'] ?? 0) ?>">
                        <div class="col-12">
                          <input class="form-control form-control-sm" name="name" placeholder="Doctor Name" value="<?= htmlspecialchars($r['name'] ?? ($r['user_name'] ?? '')) ?>" required>
                        </div>
                    </td>
                    <td style="min-width:180px;">
                        <select class="form-select form-select-sm" name="city_id">
                          <option value="">-- Select City --</option>
                          <?php foreach ($cities as $c): $sel = ((int)($r['city_id'] ?? 0) === (int)$c['id'])?'selected':''; ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $sel ?>><?= htmlspecialchars($c['name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                    </td>
                    <td style="min-width:200px;">
                        <input class="form-control form-control-sm" name="specialty" placeholder="e.g. Cardiologist" value="<?= htmlspecialchars($r['specialty'] ?? '') ?>">
                    </td>
                    <td style="min-width:260px;">
                        <input class="form-control form-control-sm" name="bio" placeholder="Short bio" value="<?= htmlspecialchars($r['bio'] ?? '') ?>">
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-primary">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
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
