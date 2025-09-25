<?php /* Admin - Manage Appointments */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('admin');
$mysqli = db();
$errors = [];
$ok = null;

// Filters
$status = $_GET['status'] ?? 'pending';
$allowedStatuses = ['all','pending','confirmed','cancelled','completed'];
if (!in_array($status, $allowedStatuses, true)) { $status = 'pending'; }

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['id'] ?? 0);
  try {
    if ($id > 0 && in_array($action, ['approve','reject','complete','delete'], true)) {
      if ($action === 'approve') {
        $stmt = $mysqli->prepare("UPDATE appointments SET status='confirmed' WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute(); $stmt->close();
        $ok = 'Appointment approved.';
      } elseif ($action === 'reject') {
        $stmt = $mysqli->prepare("UPDATE appointments SET status='cancelled' WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute(); $stmt->close();
        $ok = 'Appointment rejected.';
      } elseif ($action === 'complete') {
        $stmt = $mysqli->prepare("UPDATE appointments SET status='completed' WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute(); $stmt->close();
        $ok = 'Appointment marked as completed.';
      } elseif ($action === 'delete') {
        $stmt = $mysqli->prepare('DELETE FROM appointments WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute(); $stmt->close();
        $ok = 'Appointment deleted.';
      }
    }
  } catch (Throwable $e) {
    $errors[] = 'Operation failed: ' . htmlspecialchars($e->getMessage());
  }
}

// Build query
$whereSql = '';
$params = [];
if ($status !== 'all') { $whereSql = "WHERE a.status = ?"; $params[] = $status; }
$sql = "SELECT a.id, a.scheduled_at, a.status, a.notes,
               d.name AS doctor_name, p.name AS patient_name
        FROM appointments a
        INNER JOIN doctors d ON d.id = a.doctor_id
        INNER JOIN patients p ON p.id = a.patient_id
        $whereSql
        ORDER BY a.scheduled_at DESC
        LIMIT 200";

$rows = [];
if ($params) {
  $stmt = $mysqli->prepare($sql);
  if ($stmt) {
    $typeStr = str_repeat('s', count($params));
    $stmt->bind_param($typeStr, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) { $rows[] = $r; }
    $stmt->close();
  } else { $errors[] = 'Failed to prepare list.'; }
} else {
  $res = $mysqli->query($sql);
  if ($res) { while ($r = $res->fetch_assoc()) { $rows[] = $r; } $res->close(); }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Manage Appointments</title>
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
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_doctors.php">
              <i class="bi bi-person-badge me-2"></i><span>Doctors</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_patients.php">
              <i class="bi bi-person-hearts me-2"></i><span>Patients</span>
            </a>
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/admin/admin_appointments.php" aria-current="true">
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
            <h1 class="h4 mb-0">Manage Appointments</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm mb-3"><div class="card-body">
            <form class="row g-2" method="get">
              <div class="col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select" name="status" onchange="this.form.submit()">
                  <?php foreach ($allowedStatuses as $st): $sel = ($status===$st)?'selected':''; ?>
                    <option value="<?= $st ?>" <?= $sel ?>><?= ucfirst($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </form>
          </div></div>

          <div class="card shadow-sm"><div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Date/Time</th>
                    <th>Doctor</th>
                    <th>Patient</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td>#<?= (int)$r['id'] ?></td>
                    <td><span class="small text-muted"><?= htmlspecialchars($r['scheduled_at']) ?></span></td>
                    <td><?= htmlspecialchars($r['doctor_name']) ?></td>
                    <td><?= htmlspecialchars($r['patient_name']) ?></td>
                    <td>
                      <?php
                        $badge = 'secondary';
                        if ($r['status']==='pending') $badge='warning';
                        elseif ($r['status']==='confirmed') $badge='success';
                        elseif ($r['status']==='cancelled') $badge='danger';
                      ?>
                      <span class="badge text-bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span>
                    </td>
                    <td class="small" style="max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= htmlspecialchars($r['notes'] ?? '') ?>">
                      <?= htmlspecialchars($r['notes'] ?? '') ?>
                    </td>
                    <td class="text-end">
                      <div class="d-flex gap-2 justify-content-end flex-wrap">
                        <?php if ($r['status']==='pending'): ?>
                          <form method="post" class="d-inline">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button class="btn btn-sm btn-success">Approve</button>
                          </form>
                          <form method="post" class="d-inline" onsubmit="return confirm('Reject this appointment?')">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button class="btn btn-sm btn-outline-danger">Reject</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($r['status']==='confirmed'): ?>
                          <form method="post" class="d-inline" onsubmit="return confirm('Mark as completed?')">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="complete">
                            <button class="btn btn-sm btn-primary">Complete</button>
                          </form>
                        <?php endif; ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this record?')">
                          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button class="btn btn-sm btn-outline-secondary">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
              <?php if (!$rows): ?>
                <div class="alert alert-info mb-0">No appointments found for the selected filter.</div>
              <?php endif; ?>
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
