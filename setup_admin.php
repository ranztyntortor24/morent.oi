<?php
require_once __DIR__ . '/includes/functions.php';

$localOnly = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$localOnly) {
    http_response_code(403);
    exit('Admin setup can only be opened from this computer.');
}

$adminCount = (int) db()
    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
    ->fetchColumn();
$error = '';
$created = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminCount) {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a name and valid email address.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The passwords do not match.';
    } else {
        $statement = db()->prepare(
            "INSERT INTO users(name, email, phone, address, password_hash, role)
             VALUES(?, ?, '', '', ?, 'admin')"
        );
        try {
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $created = true;
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000'
                ? 'That email is already in use. Try another email.'
                : 'Could not create the admin account.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Set up admin · MotoMonitor</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 520px">
  <section class="card shadow-sm"><div class="card-body p-4">
    <?php if ($created): ?>
      <h1 class="h4">Admin account created</h1>
      <p>You can now sign in with the email and password you chose.</p>
      <a class="btn btn-primary" href="index.php">Go to sign in</a>
      <p class="small text-danger mt-3 mb-0">For security, delete setup_admin.php from this project now.</p>
    <?php elseif ($adminCount): ?>
      <h1 class="h4">Admin account already exists</h1>
      <p>Sign in to the system, then use <strong>Users → Change your password</strong>.</p>
      <a class="btn btn-primary" href="index.php">Go to sign in</a>
      <p class="small text-danger mt-3 mb-0">Delete setup_admin.php from this project.</p>
    <?php else: ?>
      <h1 class="h4 mb-3">Create the first admin account</h1>
      <p class="text-secondary">This setup page only works from this computer. Choose a unique password with at least 12 characters.</p>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="form-label" for="name">Name</label>
        <input class="form-control mb-3" id="name" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
        <label class="form-label" for="email">Admin email</label>
        <input class="form-control mb-3" id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">
        <label class="form-label" for="password">Password</label>
        <input class="form-control mb-3" id="password" name="password" type="password" minlength="12" required>
        <label class="form-label" for="confirm_password">Confirm password</label>
        <input class="form-control mb-3" id="confirm_password" name="confirm_password" type="password" minlength="12" required>
        <button class="btn btn-primary w-100">Create admin account</button>
      </form>
    <?php endif; ?>
  </div></section>
</main>
</body>
</html>
