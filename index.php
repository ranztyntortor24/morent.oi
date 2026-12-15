<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) go('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE email=?'); $stmt->execute([$email]); $account = $stmt->fetch();
    if ($account && password_verify($password, $account['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user'] = ['id'=>(int)$account['id'],'name'=>$account['name'],'email'=>$account['email'],'role'=>$account['role']]; go('dashboard.php');
    }
    $error = 'Email or password is incorrect.';
}
?>
<?php $notice = take_flash(); ?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · SCARLETMotoRent</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <link href="assets/style.css" rel="stylesheet">
  </head>
  <body>
    <div class="auth-wrap">
      <div class="auth-card">
        <a class="brand" href="index.php">
          <span class="brand-mark">S</span>
          <span>SCARLET<span class="brand-light">MotoRent</span></span>
        </a>
        <h1>Welcome back</h1>
        <p>Sign in to manage or rent a motorcycle.</p>

        <?php if ($notice): ?>
          <div class="alert alert-<?= e($notice[1]) ?> py-2 small">
            <?= e($notice[0]) ?>
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Email address</label>
            <input
              name="email"
              type="email"
              class="form-control"
              required
              autofocus
            >
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input
              name="password"
              type="password"
              class="form-control"
              required
            >
          </div>
          <button class="btn btn-primary w-100 py-2">Sign in</button>
        </form>

        <p class="mt-4 mb-0 text-center">
          New renter?
          <a href="register.php" class="text-success fw-bold">Create an account</a>
        </p>
      </div>
    </div>
  </body>
</html>
