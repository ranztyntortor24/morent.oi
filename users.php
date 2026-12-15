<?php
require_once __DIR__ . '/includes/functions.php';require_admin();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);$action=$_POST['action']??'';try{
  if($action==='role'&&$id!==current_user()['id']){$role=$_POST['role']??'';if(!in_array($role,['admin','user'],true))throw new RuntimeException('Invalid account role.');$pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]);flash('Account role updated.');}
  elseif($action==='password'&&$id===current_user()['id']){$currentPass=$_POST['current_password']??'';$pass=$_POST['password']??'';$check=$pdo->prepare('SELECT password_hash FROM users WHERE id=?');$check->execute([$id]);$hash=$check->fetchColumn();if(!$hash||!password_verify($currentPass,$hash))throw new RuntimeException('Current password is incorrect.');if(strlen($pass)<12)throw new RuntimeException('New password must be at least 12 characters.');$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$id]);flash('Your password has been changed.');}
  else throw new RuntimeException('Action not allowed.');
 }catch(Throwable $e){flash($e->getMessage(),'danger');}go('users.php');
}
$users=$pdo->query('SELECT id,name,email,phone,address,role,created_at FROM users ORDER BY created_at DESC')->fetchAll();$pageTitle='Users';require __DIR__.'/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="panel">
      <div class="panel-heading">
        <div>
          <h2>User accounts</h2>
          <div class="text-secondary small mt-1">
            Registered renters and system administrators.
          </div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Name / email</th>
              <th>Phone</th>
              <th>Role</th>
              <th>Joined</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>
                  <strong><?= e($u['name']) ?></strong>
                  <div class="text-secondary small"><?= e($u['email']) ?></div>
                  <div class="text-secondary small"><?= e($u['address']) ?></div>
                </td>
                <td><?= e($u['phone']) ?: '—' ?></td>
                <td>
                  <?php if ((int) $u['id'] === current_user()['id']): ?>
                    <span class="badge-soft badge-approved">Admin (you)</span>
                  <?php else: ?>
                    <form
                      method="post"
                      class="d-flex gap-2 align-items-center"
                    >
                      <?= csrf_field() ?>
                      <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $u['id'] ?>"
                      >
                      <input type="hidden" name="action" value="role">
                      <select
                        name="role"
                        class="form-select form-select-sm"
                        onchange="this.form.submit()"
                      >
                        <option
                          value="user"
                          <?= $u['role'] === 'user' ? 'selected' : '' ?>
                        >
                          User
                        </option>
                        <option
                          value="admin"
                          <?= $u['role'] === 'admin' ? 'selected' : '' ?>
                        >
                          Admin
                        </option>
                      </select>
                    </form>
                  <?php endif; ?>
                </td>
                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <form method="post" class="form-card">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <input
        type="hidden"
        name="id"
        value="<?= current_user()['id'] ?>"
      >
      <h2 class="mb-3">Change your password</h2>
      <label class="form-label">Current password</label>
      <input type="password" name="current_password" class="form-control mb-3" required>
      <label class="form-label">New password</label>
      <input
        type="password"
        name="password"
        minlength="12"
        class="form-control mb-3"
        required
      >
      <div class="text-secondary small mb-3">Use at least 12 characters.</div>
      <button class="btn btn-primary btn-sm">Update password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
