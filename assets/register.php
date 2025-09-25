<?php /* Patient Registration (single table, mysqli) - Care Group */
require_once __DIR__ . '/config.php';

$mysqli = db();
$errors = [];
$success = false;
$saved = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Collect and sanitize
  $name = trim($_POST['name'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $phones = $_POST['phones'] ?? [''];
  $emails = $_POST['emails'] ?? [''];
  if (!is_array($phones)) { $phones = [$phones]; }
  if (!is_array($emails)) { $emails = [$emails]; }

  // Normalize and filter empty
  $phones = array_values(array_filter(array_map(function($p){
    return preg_replace('/\s+/', '', (string)$p);
  }, $phones), function($p){ return $p !== ''; }));

  $emails = array_values(array_filter(array_map(function($e){
    return trim((string)$e);
  }, $emails), function($e){ return $e !== ''; }));

  // Password (do not echo back to UI)
  $password = (string)($_POST['password'] ?? '');

  // Validate
  if ($name === '') { $errors[] = 'Name is required.'; }
  if ($address === '') { $errors[] = 'Address is required.'; }

  if (count($phones) === 0) { $errors[] = 'At least one phone number is required.'; }
  else {
    foreach ($phones as $i => $p) {
      if (!preg_match('/^\+?[0-9\-]{7,15}$/', $p)) {
        $errors[] = 'Invalid phone at position ' . ($i+1) . ': ' . htmlspecialchars($p);
      }
    }
  }

  if (count($emails) === 0) { $errors[] = 'At least one email ID is required.'; }
  else {
    foreach ($emails as $i => $e) {
      if (!filter_var($e, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email at position ' . ($i+1) . ': ' . htmlspecialchars($e);
      }
    }
  }

  // Basic password validation
  if ($password === '') { $errors[] = 'Password is required.'; }
  elseif (strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters.'; }

  if (empty($errors)) {
    try {
      $stmt = $mysqli->prepare('INSERT INTO patient_registrations (name, address, phones_json, emails_json, password_hash) VALUES (?, ?, ?, ?, ?)');
      if (!$stmt) { throw new Exception('Prepare failed: ' . $mysqli->error); }

      $phonesJson = json_encode($phones, JSON_UNESCAPED_UNICODE);
      $emailsJson = json_encode($emails, JSON_UNESCAPED_UNICODE);

      // Hash password securely
      $passwordHash = password_hash($password, PASSWORD_DEFAULT);

      $stmt->bind_param('sssss', $name, $address, $phonesJson, $emailsJson, $passwordHash);
      if (!$stmt->execute()) { throw new Exception('Insert failed: ' . $stmt->error); }

      $patientId = (int)$stmt->insert_id;
      $stmt->close();

      // Auto-create login user in `users` and ensure a `patients` profile exists.
      $primaryEmail = $emails[0] ?? '';
      if ($primaryEmail === '' || !filter_var($primaryEmail, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('At least one valid email is required to create a login account.');
      }

      // Look for existing user by email
      $stmt = $mysqli->prepare('SELECT id, role, name FROM users WHERE email = ? LIMIT 1');
      if (!$stmt) { throw new Exception('Prepare failed: ' . $mysqli->error); }
      $stmt->bind_param('s', $primaryEmail);
      if (!$stmt->execute()) { throw new Exception('Lookup failed: ' . $stmt->error); }
      $res = $stmt->get_result();
      $existingUser = $res->fetch_assoc();
      $stmt->close();

      $userId = null;
      if ($existingUser) {
        // If user exists, reuse it (optionally update role/name to ensure patient access)
        $userId = (int)$existingUser['id'];
        // If role is not patient, do not downgrade automatically. We keep as-is.
        if (empty($existingUser['name']) && $name !== '') {
          $stmt = $mysqli->prepare('UPDATE users SET name = COALESCE(name, ?) WHERE id = ?');
          if ($stmt) { $stmt->bind_param('si', $name, $userId); $stmt->execute(); $stmt->close(); }
        }
      } else {
        // Create a new user with role=patient using the same password hash
        $role = 'patient';
        $stmt = $mysqli->prepare('INSERT INTO users(email, password_hash, role, name) VALUES(?,?,?,?)');
        if (!$stmt) { throw new Exception('Prepare failed: ' . $mysqli->error); }
        $stmt->bind_param('ssss', $primaryEmail, $passwordHash, $role, $name);
        if (!$stmt->execute()) { throw new Exception('User creation failed: ' . $stmt->error); }
        $userId = (int)$mysqli->insert_id;
        $stmt->close();
      }

      // Ensure a patients profile exists for this user
      if ($userId) {
        // Check if patients profile exists
        $stmt = $mysqli->prepare('SELECT id FROM patients WHERE user_id = ? LIMIT 1');
        if ($stmt) {
          $stmt->bind_param('i', $userId);
          if ($stmt->execute()) {
            $res = $stmt->get_result();
            $hasPatient = (bool)$res->fetch_assoc();
          } else { $hasPatient = false; }
          $stmt->close();
        } else { $hasPatient = false; }

        if (!$hasPatient) {
          $stmt = $mysqli->prepare('INSERT INTO patients(user_id, name) VALUES(?, ?)');
          if ($stmt) { $stmt->bind_param('is', $userId, $name); $stmt->execute(); $stmt->close(); }
        }
      }

      // Build success payload and clear POST
      $saved = [
        'id' => $patientId,
        'name' => $name,
        'address' => $address,
        'phones' => $phones,
        'emails' => $emails
      ];
      $success = true;
      // Clear POST so the form initial values are empty after success
      $_POST = [];
    } catch (Throwable $ex) {
      $errors[] = 'Registration failed: ' . htmlspecialchars($ex->getMessage());
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Patient Registration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
</head>
<body>
  <header id="site-navbar"></header>

  <main class="py-5 bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="card shadow-sm">
            <div class="card-body p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h4 mb-0">Patient Registration</h1>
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

              <?php if ($success) : ?>
                <div class="alert alert-success" role="alert">
                  Patient registered successfully.
                </div>
                <div class="mb-4">
                  <h2 class="h6">Summary</h2>
                  <dl class="row mb-0">
                    <dt class="col-sm-3">ID</dt>
                    <dd class="col-sm-9"><?= (int)$saved['id'] ?></dd>
                    <dt class="col-sm-3">Name</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($saved['name']) ?></dd>
                    <dt class="col-sm-3">Address</dt>
                    <dd class="col-sm-9"><pre class="mb-0"><?= htmlspecialchars($saved['address']) ?></pre></dd>
                    <dt class="col-sm-3">Phones</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars(implode(', ', $saved['phones'])) ?></dd>
                    <dt class="col-sm-3">Emails</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars(implode(', ', $saved['emails'])) ?></dd>
                  </dl>
                </div>
              <?php endif; ?>

              <?php if (!$success): ?>
              <form method="post" novalidate>
                <div class="mb-3">
                  <label for="name" class="form-label">Full Name</label>
                  <input type="text" class="form-control" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>

                <div class="mb-3">
                  <label for="address" class="form-label">Address</label>
                  <textarea class="form-control" id="address" name="address" rows="3" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                  <label class="form-label">Phone Numbers</label>
                  <div id="phoneList" class="vstack gap-2">
                    <?php 
                      $phonesPrefill = $_POST['phones'] ?? [''];
                      if (!is_array($phonesPrefill)) { $phonesPrefill = [$phonesPrefill]; }
                      if (count($phonesPrefill) === 0) { $phonesPrefill = ['']; }
                      foreach ($phonesPrefill as $p):
                    ?>
                      <div class="input-group">
                        <span class="input-group-text">+ / 0</span>
                        <input type="tel" class="form-control" name="phones[]" placeholder="e.g. +1234567890" value="<?= htmlspecialchars($p) ?>" required>
                        <button class="btn btn-outline-danger remove-phone" type="button" title="Remove">&times;</button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <button id="addPhone" type="button" class="btn btn-sm btn-outline-primary mt-2">+ Add phone</button>
                </div>

                <div class="mb-3">
                  <label class="form-label">Email IDs</label>
                  <div id="emailList" class="vstack gap-2">
                    <?php 
                      $emailsPrefill = $_POST['emails'] ?? [''];
                      if (!is_array($emailsPrefill)) { $emailsPrefill = [$emailsPrefill]; }
                      if (count($emailsPrefill) === 0) { $emailsPrefill = ['']; }
                      foreach ($emailsPrefill as $e):
                    ?>
                      <div class="input-group">
                        <span class="input-group-text">@</span>
                        <input type="email" class="form-control" name="emails[]" placeholder="e.g. name@example.com" value="<?= htmlspecialchars($e) ?>" required>
                        <button class="btn btn-outline-danger remove-email" type="button" title="Remove">&times;</button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <button id="addEmail" type="button" class="btn btn-sm btn-outline-primary mt-2">+ Add email</button>
                </div>

                <div class="mb-3">
                  <label for="password" class="form-label">Password</label>
                  <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Enter a strong password">
                  <div class="form-text">At least 8 characters.</div>
                </div>

                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-success">Register</button>
                  <button type="reset" class="btn btn-outline-secondary">Reset</button>
                </div>
              </form>
              <?php endif; ?>

            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer id="site-footer" class="mt-auto"></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/php/E-Project/assets/js/components.js"></script>
  <script>
    // Dynamic add/remove for phones and emails
    (function(){
      const phoneList = document.getElementById('phoneList');
      const emailList = document.getElementById('emailList');
      const addPhoneBtn = document.getElementById('addPhone');
      const addEmailBtn = document.getElementById('addEmail');

      function makePhoneRow(value = '') {
        const div = document.createElement('div');
        div.className = 'input-group';
        div.innerHTML = `
          <span class="input-group-text">+ / 0</span>
          <input type="tel" class="form-control" name="phones[]" placeholder="e.g. +1234567890" required>
          <button class="btn btn-outline-danger remove-phone" type="button" title="Remove">&times;</button>
        `;
        div.querySelector('input').value = value;
        return div;
      }

      function makeEmailRow(value = '') {
        const div = document.createElement('div');
        div.className = 'input-group';
        div.innerHTML = `
          <span class="input-group-text">@</span>
          <input type="email" class="form-control" name="emails[]" placeholder="e.g. name@example.com" required>
          <button class="btn btn-outline-danger remove-email" type="button" title="Remove">&times;</button>
        `;
        div.querySelector('input').value = value;
        return div;
      }

      addPhoneBtn?.addEventListener('click', () => {
        phoneList.appendChild(makePhoneRow(''));
      });

      addEmailBtn?.addEventListener('click', () => {
        emailList.appendChild(makeEmailRow(''));
      });

      phoneList?.addEventListener('click', (e) => {
        if (e.target.closest('.remove-phone')) {
          const row = e.target.closest('.input-group');
          if (row && phoneList.children.length > 1) {
            row.remove();
          }
        }
      });

      emailList?.addEventListener('click', (e) => {
        if (e.target.closest('.remove-email')) {
          const row = e.target.closest('.input-group');
          if (row && emailList.children.length > 1) {
            row.remove();
          }
        }
      });
    })();
  </script>
  <script src="/php/E-Project/assets/js/main.js"></script>
</body>
</html>
