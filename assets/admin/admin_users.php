<?php /* Admin - Manage Users */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('admin');
$mysqli = db();
$errors = [];
$ok = null;

function fetch_users(mysqli $db): array {
  $rows = [];
  $res = $db->query("SELECT id, email, role, name, created_at FROM users ORDER BY created_at DESC");
  if ($res) { while ($r = $res->fetch_assoc()) { $rows[] = $r; } $res->close(); }
  return $rows;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  try {
    if ($action === 'create') {
      $email = trim($_POST['email'] ?? '');
      $name = trim($_POST['name'] ?? '');
      $role = $_POST['role'] ?? '';
      $password = (string)($_POST['password'] ?? '');
      if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Valid email is required.'; }
      if (!in_array($role, ['admin','doctor','patient'], true)) { $errors[] = 'Role is required.'; }
      if ($password === '' || strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters.'; }
      if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO users(email, password_hash, role, name) VALUES(?,?,?,?)');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('ssss', $email, $hash, $role, $name);
        $stmt->execute();
        $stmt->close();
        // Auto-create profile rows for doctor/patient for convenience
        $user_id = (int)$mysqli->insert_id;
        if ($role === 'doctor') {
          $nameOrEmail = $name !== '' ? $name : $email;
          $stmt = $mysqli->prepare('INSERT IGNORE INTO doctors(user_id, name) VALUES(?, ?)');
          if ($stmt) { $stmt->bind_param('is', $user_id, $nameOrEmail); $stmt->execute(); $stmt->close(); }
        } elseif ($role === 'patient') {
          $nameOrEmail = $name !== '' ? $name : $email;
          $stmt = $mysqli->prepare('INSERT IGNORE INTO patients(user_id, name) VALUES(?, ?)');
          if ($stmt) { $stmt->bind_param('is', $user_id, $nameOrEmail); $stmt->execute(); $stmt->close(); }
        }
        $ok = 'User created.';
      }
    } elseif ($action === 'delete') {
      $id = (int)($_POST['id'] ?? 0);
      if ($id > 0) {
        $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $ok = 'User deleted.';
      }
    } elseif ($action === 'update_role') {
      $id = (int)($_POST['id'] ?? 0);
      $role = $_POST['role'] ?? '';
      if ($id > 0 && in_array($role, ['admin','doctor','patient'], true)) {
        $stmt = $mysqli->prepare('UPDATE users SET role = ? WHERE id = ?');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('si', $role, $id);
        $stmt->execute();
        $stmt->close();
        $ok = 'User role updated.';
      }
    } elseif ($action === 'reset_password') {
      $id = (int)($_POST['id'] ?? 0);
      $password = (string)($_POST['password'] ?? '');
      if ($id > 0 && strlen($password) >= 8) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        if (!$stmt) throw new Exception($mysqli->error);
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $stmt->close();
        $ok = 'Password reset.';
      } else {
        $errors[] = 'Password must be at least 8 characters.';
      }
    }
  } catch (Throwable $e) {
    $errors[] = 'Operation failed: ' . htmlspecialchars($e->getMessage());
  }
}

$users = fetch_users($mysqli);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Manage Users</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/admin/admin_users.php" aria-current="true">
              <i class="bi bi-people me-2"></i><span>Users</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_doctors.php">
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
            <h1 class="h4 mb-0">Manage Users</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm mb-4"><div class="card-body">
            <h2 class="h6">Create User</h2>
            <form method="post" class="row g-3">
              <input type="hidden" name="action" value="create">
              <div class="col-md-4">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Role</label>
                <select class="form-select" name="role" required>
                  <option value="doctor">Doctor</option>
                  <option value="patient">Patient</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Name (optional)</label>
                <input class="form-control" name="name">
              </div>
              <div class="col-md-2">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" minlength="8" required>
              </div>
              <div class="col-12">
                <button class="btn btn-primary">Create</button>
              </div>
            </form>
          </div></div>

          <div class="card shadow-sm"><div class="card-body">
            <h2 class="h6">Existing Users</h2>
            <div class="table-responsive">
              <table class="table align-middle">
                <thead><tr><th>ID</th><th>Email</th><th>Name</th><th>Role</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                  <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['name'] ?? '') ?></td>
                    <td>
                      <form method="post" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="action" value="update_role">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <select class="form-select form-select-sm" name="role">
                          <?php foreach(['doctor'=>'Doctor','patient'=>'Patient'] as $val=>$label): ?>
                            <option value="<?= $val ?>" <?= $u['role']===$val?'selected':'' ?>><?= $label ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-outline-primary">Save</button>
                      </form>
                    </td>
                    <td><span class="small text-muted"><?= htmlspecialchars($u['created_at']) ?></span></td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <div class="input-group input-group-sm" style="max-width: 260px;">
                          <input type="password" class="form-control" name="password" placeholder="New password" minlength="8" required>
                          <button class="btn btn-outline-secondary">Reset</button>
                        </div>
                      </form>
                      <form method="post" class="d-inline" onsubmit="return confirm('Delete this user? This removes related profiles too.')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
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
