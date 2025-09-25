<?php /* Admin - Manage Website Content (Form-based CRUD) */
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config.php';
require_role('admin');

$errors = [];
$ok = null;

// Map keys to files
$CONTENT_FILES = [
  'diseases' => __DIR__ . '/../data/diseases.json',
  'news' => __DIR__ . '/../data/news.json',
  'inventions' => __DIR__ . '/../data/inventions.json',
];

$active = $_GET['type'] ?? 'news';
if (!isset($CONTENT_FILES[$active])) { $active = 'news'; }
// Helpers to load and save JSON arrays
function load_items(string $path): array {
  if (!is_file($path)) return [];
  $txt = file_get_contents($path);
  $data = json_decode($txt, true);
  return is_array($data) ? $data : [];
}

function save_items(string $path, array $items): bool {
  $pretty = json_encode(array_values($items), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
  return file_put_contents($path, $pretty) !== false;
}

function next_id(array $items): int {
  $max = 0;
  foreach ($items as $it) { $max = max($max, (int)($it['id'] ?? 0)); }
  return $max + 1;
}

// Normalize comma/line-separated text into array of trimmed strings
function parse_list(string $text): array {
  $parts = preg_split('/[,\n\r]+/', $text);
  $out = [];
  foreach ($parts as $p) {
    $t = trim($p);
    if ($t !== '') $out[] = $t;
  }
  return $out;
}

$filepath = $CONTENT_FILES[$active];
$items = load_items($filepath);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $type = $_POST['type'] ?? $active;
  if (!isset($CONTENT_FILES[$type])) {
    $errors[] = 'Invalid content type.';
  } else {
    $active = $type; // keep tab
    $filepath = $CONTENT_FILES[$type];
    $items = load_items($filepath);
    $action = $_POST['action'] ?? '';

    try {
      if (in_array($type, ['news','inventions'], true)) {
        // Common fields for news/inventions
        if ($action === 'create' || $action === 'update') {
          $id = (int)($_POST['id'] ?? 0);
          $title = trim($_POST['title'] ?? '');
          $summary = trim($_POST['summary'] ?? '');
          $date = trim($_POST['date'] ?? '');
          $ctype = trim($_POST['ctype'] ?? '');
          $url = trim($_POST['url'] ?? '');
          if ($title === '') $errors[] = 'Title is required.';
          if ($date === '') $errors[] = 'Date is required (YYYY-MM-DD).';
          if (!$errors) {
            $obj = [
              'id' => $id > 0 ? $id : next_id($items),
              'title' => $title,
              'summary' => $summary,
              'date' => $date,
              'type' => $ctype,
              'url' => $url,
            ];
            if ($action === 'update' && $id > 0) {
              foreach ($items as $k=>$v) { if ((int)$v['id'] === $id) { $items[$k] = $obj; break; } }
              $ok = 'Item updated.';
            } else {
              $items[] = $obj; $ok = 'Item added.';
            }
          }
        } elseif ($action === 'delete') {
          $id = (int)($_POST['id'] ?? 0);
          $items = array_values(array_filter($items, fn($x)=> (int)($x['id']??0) !== $id));
          $ok = 'Item deleted.';
        }
      } elseif ($type === 'diseases') {
        if ($action === 'create' || $action === 'update') {
          $id = (int)($_POST['id'] ?? 0);
          $name = trim($_POST['name'] ?? '');
          $category = trim($_POST['category'] ?? '');
          $severity = trim($_POST['severity'] ?? '');
          $summary = trim($_POST['summary'] ?? '');
          $symptoms = parse_list($_POST['symptoms'] ?? '');
          $prevention = parse_list($_POST['prevention'] ?? '');
          $treatment = parse_list($_POST['treatment'] ?? '');
          if ($name === '') $errors[] = 'Name is required.';
          if ($category === '') $errors[] = 'Category is required.';
          if ($severity === '') $errors[] = 'Severity is required.';
          if (!$errors) {
            $obj = [
              'id' => $id > 0 ? $id : next_id($items),
              'name' => $name,
              'category' => $category,
              'severity' => $severity,
              'summary' => $summary,
              'symptoms' => $symptoms,
              'prevention' => $prevention,
              'treatment' => $treatment,
            ];
            if ($action === 'update' && $id > 0) {
              foreach ($items as $k=>$v) { if ((int)$v['id'] === $id) { $items[$k] = $obj; break; } }
              $ok = 'Disease updated.';
            } else {
              $items[] = $obj; $ok = 'Disease added.';
            }
          }
        } elseif ($action === 'delete') {
          $id = (int)($_POST['id'] ?? 0);
          $items = array_values(array_filter($items, fn($x)=> (int)($x['id']??0) !== $id));
          $ok = 'Disease deleted.';
        }
      }

      if (!$errors) {
        if (!save_items($filepath, $items)) {
          $errors[] = 'Failed to write file. Check permissions on assets/data/.';
        }
      }
    } catch (Throwable $e) {
      $errors[] = 'Operation failed: ' . htmlspecialchars($e->getMessage());
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Manage Website Content</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    .monospace { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
    textarea.code-editor { min-height: 420px; }
  </style>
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
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_appointments.php">
              <i class="bi bi-calendar2-check me-2"></i><span>Appointments</span>
            </a>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="/php/E-Project/assets/admin/admin_cities.php">
              <i class="bi bi-geo-alt me-2"></i><span>Cities</span>
            </a>
            <a class="list-group-item list-group-item-action active d-flex align-items-center" href="/php/E-Project/assets/admin/admin_content.php" aria-current="true">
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
            <h1 class="h4 mb-0">Manage Website Content</h1>
          </div>

          <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e){ echo '<li>'.htmlspecialchars($e).'</li>'; } ?></ul></div>
          <?php elseif ($ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
          <?php endif; ?>

          <div class="card shadow-sm mb-3"><div class="card-body">
            <div class="btn-group" role="group">
              <a class="btn btn-outline-primary <?= $active==='news'?'active':'' ?>" href="?type=news">News</a>
              <a class="btn btn-outline-primary <?= $active==='inventions'?'active':'' ?>" href="?type=inventions">Inventions</a>
              <a class="btn btn-outline-primary <?= $active==='diseases'?'active':'' ?>" href="?type=diseases">Diseases</a>
            </div>
            <p class="text-muted small mt-2 mb-0">Manage content using the forms below. Changes are saved to <code>assets/data/<?= htmlspecialchars(basename($filepath)) ?></code>.</p>
          </div></div>

    <?php if (in_array($active, ['news','inventions'], true)): ?>
      <!-- Add New (News/Inventions) -->
      <div class="card shadow-sm mb-4"><div class="card-body">
        <h2 class="h6">Add New <?= htmlspecialchars(ucfirst($active)) ?></h2>
        <form method="post" class="row g-2">
          <input type="hidden" name="type" value="<?= htmlspecialchars($active) ?>">
          <input type="hidden" name="action" value="create">
          <div class="col-md-4">
            <label class="form-label">Title</label>
            <input class="form-control" name="title" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Date</label>
            <input type="date" class="form-control" name="date" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Type</label>
            <input class="form-control" name="ctype" placeholder="e.g. Research">
          </div>
          <div class="col-md-4">
            <label class="form-label">URL</label>
            <input class="form-control" name="url" placeholder="https://...">
          </div>
          <div class="col-12">
            <label class="form-label">Summary</label>
            <textarea class="form-control" name="summary" rows="2"></textarea>
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Add</button>
          </div>
        </form>
      </div></div>

      <!-- Existing Items -->
      <div class="card shadow-sm"><div class="card-body">
        <h2 class="h6 mb-3">Existing <?= htmlspecialchars(ucfirst($active)) ?></h2>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead><tr><th>ID</th><th>Title</th><th>Date</th><th>Type</th><th>URL</th><th>Summary</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= (int)$it['id'] ?></td>
                <td style="min-width:220px;">
                  <form method="post" class="row g-2">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($active) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                    <div class="col-12">
                      <input class="form-control form-control-sm" name="title" value="<?= htmlspecialchars($it['title'] ?? '') ?>" required>
                    </div>
                </td>
                <td style="min-width:140px;">
                    <input type="date" class="form-control form-control-sm" name="date" value="<?= htmlspecialchars($it['date'] ?? '') ?>" required>
                </td>
                <td style="min-width:140px;">
                    <input class="form-control form-control-sm" name="ctype" value="<?= htmlspecialchars($it['type'] ?? '') ?>">
                </td>
                <td style="min-width:220px;">
                    <input class="form-control form-control-sm" name="url" value="<?= htmlspecialchars($it['url'] ?? '') ?>" placeholder="https://...">
                </td>
                <td style="min-width:280px;">
                    <input class="form-control form-control-sm" name="summary" value="<?= htmlspecialchars($it['summary'] ?? '') ?>">
                </td>
                <td class="text-end">
                  <div class="d-flex gap-2 justify-content-end">
                    <button class="btn btn-sm btn-primary">Save</button>
                  </form>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this item?')">
                      <input type="hidden" name="type" value="<?= htmlspecialchars($active) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div></div>
    <?php elseif ($active === 'diseases'): ?>
      <!-- Add New Disease -->
      <div class="card shadow-sm mb-4"><div class="card-body">
        <h2 class="h6">Add New Disease</h2>
        <form method="post" class="row g-2">
          <input type="hidden" name="type" value="diseases">
          <input type="hidden" name="action" value="create">
          <div class="col-md-4">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Category</label>
            <select class="form-select" name="category" required>
              <option value="">-- Select --</option>
              <option>Infectious</option>
              <option>Chronic</option>
              <option>Genetic</option>
              <option>Autoimmune</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Severity</label>
            <select class="form-select" name="severity" required>
              <option value="">-- Select --</option>
              <option>Mild</option>
              <option>Moderate</option>
              <option>Severe</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Summary</label>
            <textarea class="form-control" name="summary" rows="2"></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Symptoms (comma or line separated)</label>
            <textarea class="form-control" name="symptoms" rows="3"></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Prevention (comma or line separated)</label>
            <textarea class="form-control" name="prevention" rows="3"></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Treatment (comma or line separated)</label>
            <textarea class="form-control" name="treatment" rows="3"></textarea>
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Add</button>
          </div>
        </form>
      </div></div>

      <!-- Existing Diseases -->
      <div class="card shadow-sm"><div class="card-body">
        <h2 class="h6 mb-3">Existing Diseases</h2>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>ID</th><th>Name</th><th>Category</th><th>Severity</th><th>Summary</th>
                <th>Symptoms</th><th>Prevention</th><th>Treatment</th><th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= (int)$it['id'] ?></td>
                <td style="min-width:180px;">
                  <form method="post" class="row g-2">
                    <input type="hidden" name="type" value="diseases">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                    <div class="col-12">
                      <input class="form-control form-control-sm" name="name" value="<?= htmlspecialchars($it['name'] ?? '') ?>" required>
                    </div>
                </td>
                <td style="min-width:140px;">
                    <select class="form-select form-select-sm" name="category" required>
                      <?php foreach(['Infectious','Chronic','Genetic','Autoimmune'] as $opt): $sel = (($it['category'] ?? '')===$opt)?'selected':''; ?>
                        <option <?= $sel ?>><?= $opt ?></option>
                      <?php endforeach; ?>
                    </select>
                </td>
                <td style="min-width:120px;">
                    <select class="form-select form-select-sm" name="severity" required>
                      <?php foreach(['Mild','Moderate','Severe'] as $opt): $sel = (($it['severity'] ?? '')===$opt)?'selected':''; ?>
                        <option <?= $sel ?>><?= $opt ?></option>
                      <?php endforeach; ?>
                    </select>
                </td>
                <td style="min-width:200px;">
                    <input class="form-control form-control-sm" name="summary" value="<?= htmlspecialchars($it['summary'] ?? '') ?>">
                </td>
                <td style="min-width:220px;">
                    <textarea class="form-control form-control-sm" rows="2" name="symptoms"><?= htmlspecialchars(implode(', ', $it['symptoms'] ?? [])) ?></textarea>
                </td>
                <td style="min-width:220px;">
                    <textarea class="form-control form-control-sm" rows="2" name="prevention"><?= htmlspecialchars(implode(', ', $it['prevention'] ?? [])) ?></textarea>
                </td>
                <td style="min-width:220px;">
                    <textarea class="form-control form-control-sm" rows="2" name="treatment"><?= htmlspecialchars(implode(', ', $it['treatment'] ?? [])) ?></textarea>
                </td>
                <td class="text-end">
                  <div class="d-flex gap-2 justify-content-end">
                    <button class="btn btn-sm btn-primary">Save</button>
                  </form>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this disease?')">
                      <input type="hidden" name="type" value="diseases">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div></div>
    <?php endif; ?>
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
