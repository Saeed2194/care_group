<?php /* Single Login (mysqli) - Care Group */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$mysqli = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = (string)($_POST['password'] ?? '');

  if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email is required.';
  }
  if ($password === '') {
    $errors[] = 'Password is required.';
  }

  if (empty($errors)) {
    try {
      $stmt = $mysqli->prepare('SELECT id, email, password_hash, role, name FROM users WHERE email = ? LIMIT 1');
      if (!$stmt) { throw new Exception('Prepare failed: ' . $mysqli->error); }
      $stmt->bind_param('s', $email);
      if (!$stmt->execute()) { throw new Exception('Query failed: ' . $stmt->error); }
      $res = $stmt->get_result();
      $user = $res->fetch_assoc();
      $stmt->close();

      if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid email or password.';
      } else {
        login_user($user);
        role_redirect($user['role']);
      }
    } catch (Throwable $ex) {
      $errors[] = 'Login failed: ' . htmlspecialchars($ex->getMessage());
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
</head>
<body>
  <header id="site-navbar"></header>

  <main class="py-5 bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
          <div class="card shadow-sm">
            <div class="card-body p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h4 mb-0">Sign In</h1>
                <a class="btn btn-outline-secondary btn-sm" href="/php/E-Project/">Home</a>
              </div>

              <?php if (!empty($errors)) : ?>
                <div class="alert alert-danger" role="alert">
                  <div class="fw-bold mb-1">Please fix the following:</div>
                  <ul class="mb-0">
                    <?php foreach ($errors as $err) : ?>
                      <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <form method="post" novalidate>
                <div class="mb-3">
                  <label for="email" class="form-label">Email address</label>
                  <input type="email" class="form-control" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                  <label for="password" class="form-label">Password</label>
                  <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="d-grid gap-2">
                  <button type="submit" class="btn btn-primary">Login</button>
                </div>
              </form>
              <div class="mt-3 small text-muted">
                Patients without an account? Ask admin to create a user or use the <a href="/php/E-Project/assets/register.php">patient registration</a> form (separate from login).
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
