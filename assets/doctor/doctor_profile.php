<?php /* Doctor - Profile view/edit */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('doctor');
$mysqli = db();
$user = current_user();
$errors = [];
$ok = null;

// Ensure doctor profile exists for this user
$doctor = null;
$stmt = $mysqli->prepare('SELECT d.id, d.user_id, d.name, d.city_id, d.specialty, d.bio FROM doctors d WHERE d.user_id = ? LIMIT 1');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$res = $stmt->get_result();
$doctor = $res->fetch_assoc();
$stmt->close();
if (!$doctor) {
  // create a minimal profile
  $name = $user['name'] ?: $user['email'];
  $stmt = $mysqli->prepare('INSERT INTO doctors(user_id, name) VALUES(?, ?)');
  if ($stmt) { $stmt->bind_param('is', $user['id'], $name); $stmt->execute(); $stmt->close(); }
  // reload
  $stmt = $mysqli->prepare('SELECT d.id, d.user_id, d.name, d.city_id, d.specialty, d.bio FROM doctors d WHERE d.user_id = ? LIMIT 1');
  $stmt->bind_param('i', $user['id']);
  $stmt->execute();
  $res = $stmt->get_result();
  $doctor = $res->fetch_assoc();
  $stmt->close();
}

// Load cities
$cities = [];
$res = $mysqli->query('SELECT id, name FROM cities ORDER BY name');
if ($res) { while ($row = $res->fetch_assoc()) { $cities[] = $row; } $res->close(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $city_id = (int)($_POST['city_id'] ?? 0);
  $specialty = trim($_POST['specialty'] ?? '');
  $bio = trim($_POST['bio'] ?? '');

  if ($name === '') { $errors[] = 'Name is required.'; }
  if (!$errors) {
    try {
      $stmt = $mysqli->prepare('UPDATE doctors SET name = ?, city_id = ?, specialty = ?, bio = ? WHERE id = ? AND user_id = ?');
      if (!$stmt) throw new Exception($mysqli->error);
      $cityIdNullable = $city_id > 0 ? $city_id : null;
      $stmt->bind_param('sissii', $name, $cityIdNullable, $specialty, $bio, $doctor['id'], $user['id']);
      $stmt->execute();
      $stmt->close();
      $ok = 'Profile updated.';
      // refresh
      $stmt = $mysqli->prepare('SELECT d.id, d.user_id, d.name, d.city_id, d.specialty, d.bio FROM doctors d WHERE d.user_id = ? LIMIT 1');
      $stmt->bind_param('i', $user['id']);
      $stmt->execute();
      $res = $stmt->get_result();
      $doctor = $res->fetch_assoc();
      $stmt->close();
    } catch (Throwable $e) {
      $errors[] = 'Failed to update: ' . htmlspecialchars($e->getMessage());
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Doctor - My Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  </head>
  <body>
  
  <header class="d-none"></header>
  <main class="py-4 bg-light">
    <div class="container-fluid">
      <div class="row">
        <nav class="col-4 col-md-3 col-lg-2 mb-3 mb-md-0">
        <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#doctorSidebar" aria-controls="doctorSidebar" aria-expanded="false" aria-label="Toggle sidebar">
            <i class="bi bi-list me-1"></i> Menu
          </button>
          <div id="doctorSidebarWrap">
            <div id="doctorSidebar" class="collapse">
              <div class="list-group shadow-sm">
                <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor.php">
                  <i class="bi bi-speedometer2 me-2"></i><span>Dashboard</span>
                </a>
                <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/doctor/doctor_profile.php" aria-current="true">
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
          </div>
        </nav>

        <div class="col-8 col-md-9 col-lg-10">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">My Profile</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm"><div class="card-body">
            <form method="post" class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Name</label>
                <input class="form-control" name="name" required value="<?= htmlspecialchars($doctor['name'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">City</label>
                <select class="form-select" name="city_id">
                  <option value="">-- Select City --</option>
                  <?php foreach ($cities as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= ((int)$doctor['city_id'] === (int)$c['id'])?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Specialty</label>
                <input class="form-control" name="specialty" value="<?= htmlspecialchars($doctor['specialty'] ?? '') ?>">
              </div>
              <div class="col-12">
                <label class="form-label">Bio</label>
                <textarea class="form-control" name="bio" rows="4"><?= htmlspecialchars($doctor['bio'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <button class="btn btn-primary">Save Changes</button>
              </div>
            </form>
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
