<?php /* Admin Dashboard - Care Group */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('admin');
$user = current_user();

// Load quick stats
$mysqli = db();
$stats = ['doctors'=>0, 'patients'=>0, 'pending'=>0, 'confirmed'=>0, 'completed'=>0];
if ($res = $mysqli->query("SELECT COUNT(*) c FROM doctors")) { $stats['doctors'] = (int)$res->fetch_assoc()['c']; $res->close(); }
if ($res = $mysqli->query("SELECT COUNT(*) c FROM patients")) { $stats['patients'] = (int)$res->fetch_assoc()['c']; $res->close(); }
if ($res = $mysqli->query("SELECT COUNT(*) c FROM appointments WHERE status='pending'")) { $stats['pending'] = (int)$res->fetch_assoc()['c']; $res->close(); }
if ($res = $mysqli->query("SELECT COUNT(*) c FROM appointments WHERE status='confirmed'")) { $stats['confirmed'] = (int)$res->fetch_assoc()['c']; $res->close(); }
if ($res = $mysqli->query("SELECT COUNT(*) c FROM appointments WHERE status='completed'")) { $stats['completed'] = (int)$res->fetch_assoc()['c']; $res->close(); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Admin Dashboard</title>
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
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/admin/admin.php" aria-current="true">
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
            <h1 class="h4 mb-0">Admin Dashboard</h1>
          </div>
          <div class="card shadow-sm">
            <div class="card-body">
              <p class="mb-1">Signed in as: <strong><?= htmlspecialchars($user['email']) ?></strong></p>
              <p class="text-muted">Role: <?= htmlspecialchars($user['role']) ?></p>
              <div class="row g-3 my-3">
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small">Total Doctors</div>
                    <div class="h4 mb-0"><?= (int)$stats['doctors'] ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small">Total Patients</div>
                    <div class="h4 mb-0"><?= (int)$stats['patients'] ?></div>
                  </div>
                </div>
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
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-3 bg-white h-100">
                    <div class="text-muted small">Appointments Completed</div>
                    <div class="h4 mb-0 text-primary"><?= (int)$stats['completed'] ?></div>
                  </div>
                </div>
              </div>
              <div class="row g-3 my-3">
                <div class="col-12">
                  <div class="card border-0 shadow-sm">
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0">Dashboard Overview</h2>
                        <span class="text-muted small">Pie Chart</span>
                      </div>
                      <div style="max-width: 500px; height: 300px; margin: 0 auto;">
                        <canvas id="appointmentsStatusChart"></canvas>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <hr>
              <p class="mb-0">This is a placeholder admin dashboard. From here you can manage users, doctors, and patients.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer id="site-footer" class="mt-auto"></footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="/php/E-Project/assets/js/admin.js"></script>
  <script src="/php/E-Project/assets/js/components.js"></script>
  <script src="/php/E-Project/assets/js/main.js"></script>
  <script>
    (function(){
      const ctx = document.getElementById('appointmentsStatusChart');
      if (!ctx) return;
      const dataCounts = {
        doctors: <?= json_encode((int)($stats['doctors'] ?? 0)) ?>,
        patients: <?= json_encode((int)($stats['patients'] ?? 0)) ?>,
        pending: <?= json_encode((int)($stats['pending'] ?? 0)) ?>,
        confirmed: <?= json_encode((int)($stats['confirmed'] ?? 0)) ?>,
        completed: <?= json_encode((int)($stats['completed'] ?? 0)) ?>
      };
      const labels = ['Total Doctors','Total Patients','Appointments Pending','Appointments Confirmed','Appointments Completed'];
      const data = [dataCounts.doctors, dataCounts.patients, dataCounts.pending, dataCounts.confirmed, dataCounts.completed];
      new Chart(ctx, {
        type: 'pie',
        data: {
          labels,
          datasets: [{
            data,
            backgroundColor: ['#6610f2', '#20c997', '#f0ad4e', '#5cb85c', '#0d6efd'],
            borderColor: '#ffffff',
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'bottom' },
            tooltip: { enabled: true }
          }
        }
      });
    })();
  </script>
</body>
</html>
