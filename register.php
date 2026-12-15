<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) go('dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$address=trim($_POST['address']??'');$password=$_POST['password']??'';
 if(strlen($password)<8)$error='Password must be at least 8 characters.';
 else try{$s=db()->prepare('INSERT INTO users(name,email,phone,address,password_hash) VALUES(?,?,?,?,?)');$s->execute([$name,$email,$phone,$address,password_hash($password,PASSWORD_DEFAULT)]);flash('Account created. Please sign in.');go('index.php');}catch(PDOException $e){$error=$e->getCode()==='23000'?'That email is already registered.':'Could not create account.';}
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · SCARLETMotoRent</title>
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
        <h1>Create your account</h1>
        <p>Register your details to request a motorcycle rental.</p>

        <?php if ($error): ?>
          <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Full name</label>
            <input
              name="name"
              class="form-control"
              required
              maxlength="120"
            >
          </div>
          <div class="mb-3">
            <label class="form-label">Email address</label>
            <input
              name="email"
              type="email"
              class="form-control"
              required
            >
          </div>
          <div class="mb-3">
            <label class="form-label">Phone number</label>
            <input name="phone" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Address</label>
            <input name="address" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password (at least 8 characters)</label>
            <input
              name="password"
              type="password"
              class="form-control"
              minlength="8"
              required
            >
          </div>
          <button class="btn btn-primary w-100 py-2">Create account</button>
        </form>

        <p class="mt-4 mb-0 text-center">
          Have an account?
          <a href="index.php" class="text-success fw-bold">Sign in</a>
        </p>
      </div>
    </div>
  </body>
</html>
