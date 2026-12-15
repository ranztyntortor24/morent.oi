<?php
require_once __DIR__ . '/includes/functions.php';require_login();$pdo=db();$isAdmin=current_user()['role']==='admin';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_admin();verify_csrf();$id=(int)($_POST['id']??0);$action=$_POST['action']??'';
 try{$pdo->beginTransaction();$q=$pdo->prepare('SELECT * FROM rentals WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();if(!$r)throw new RuntimeException('Rental record not found.');
  if($action==='approve'&&$r['status']==='pending'){$m=$pdo->prepare('SELECT status FROM motorcycles WHERE id=? FOR UPDATE');$m->execute([$r['motorcycle_id']]);if($m->fetchColumn()!=='available')throw new RuntimeException('Motorcycle is not available.');$pdo->prepare("UPDATE rentals SET status='approved' WHERE id=?")->execute([$id]);$pdo->prepare("UPDATE motorcycles SET status='rented' WHERE id=?")->execute([$r['motorcycle_id']]);flash('Rental approved. Motorcycle marked rented.');}
  elseif($action==='reject'&&$r['status']==='pending'){$pdo->prepare("UPDATE rentals SET status='rejected' WHERE id=?")->execute([$id]);flash('Rental request rejected.');}
  elseif($action==='return'&&$r['status']==='approved'){$pdo->prepare("UPDATE rentals SET status='returned',returned_at=NOW() WHERE id=?")->execute([$id]);$pdo->prepare("UPDATE motorcycles SET status='available' WHERE id=?")->execute([$r['motorcycle_id']]);flash('Motorcycle return recorded and marked available.');}
  else throw new RuntimeException('That action is not available for this rental.');$pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getMessage(),'danger');}go('rentals.php');
}
$sql='SELECT r.*,m.name AS motorcycle_name,m.plate_number,u.name AS account_name FROM rentals r JOIN motorcycles m ON m.id=r.motorcycle_id JOIN users u ON u.id=r.user_id';$args=[];if(!$isAdmin){$sql.=' WHERE r.user_id=?';$args[]=current_user()['id'];}$sql.=' ORDER BY r.created_at DESC';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();$pageTitle='Rentals';require __DIR__.'/includes/header.php';
?>
<div class="panel">
  <div class="panel-heading">
    <div>
      <h2>Rental records</h2>
      <div class="text-secondary small mt-1">
        <?= $isAdmin
          ? 'Review requests and track motorcycle returns.'
          : 'Your rental requests and history.' ?>
      </div>
    </div>
    <?php if (!$isAdmin): ?>
      <a class="btn btn-primary btn-sm" href="motorcycles.php">＋ New rental</a>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Motorcycle</th>
          <?php if ($isAdmin): ?>
            <th>Renter / contact</th>
          <?php endif; ?>
          <th>Rental starts</th>
          <th>Duration</th>
          <th>Due time</th>
          <th>Total</th>
          <th>Status</th>
          <?php if ($isAdmin): ?>
            <th>Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td>
              <strong><?= e($r['motorcycle_name']) ?></strong>
              <div class="text-secondary small"><?= e($r['plate_number']) ?></div>
            </td>
            <?php if ($isAdmin): ?>
              <td>
                <?= e($r['renter_name']) ?>
                <div class="text-secondary small">
                  <?= e($r['renter_phone']) ?> · <?= e($r['renter_email']) ?>
                </div>
                <div class="text-secondary small">
                  <?= e($r['renter_address']) ?>
                </div>
              </td>
            <?php endif; ?>
            <td><?= date('M j, Y g:i A', strtotime($r['start_at'])) ?></td>
            <td>
              <?= (int) $r['days'] ?> day<?= $r['days'] > 1 ? 's' : '' ?>
            </td>
            <td><?= date('M j, Y g:i A', strtotime($r['due_at'])) ?></td>
            <td>₱<?= number_format((float) $r['total_cost'], 2) ?></td>
            <td>
              <span class="badge-soft badge-<?= e($r['status']) ?>">
                <?= e(ucfirst($r['status'])) ?>
              </span>
              <?php if ($r['returned_at']): ?>
                <div class="text-secondary small mt-1">
                  Returned <?= date('M j, g:i A', strtotime($r['returned_at'])) ?>
                </div>
              <?php endif; ?>
            </td>
            <?php if ($isAdmin): ?>
              <td>
                <div class="table-actions">
                  <?php if ($r['status'] === 'pending'): ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $r['id'] ?>"
                      >
                      <input type="hidden" name="action" value="approve">
                      <button class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="post" data-confirm="Reject this request?">
                      <?= csrf_field() ?>
                      <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $r['id'] ?>"
                      >
                      <input type="hidden" name="action" value="reject">
                      <button class="btn btn-outline-danger btn-sm">
                        Reject
                      </button>
                    </form>
                  <?php elseif ($r['status'] === 'approved'): ?>
                    <form
                      method="post"
                      data-confirm="Record the motorcycle return? This marks it available."
                    >
                      <?= csrf_field() ?>
                      <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $r['id'] ?>"
                      >
                      <input type="hidden" name="action" value="return">
                      <button class="btn btn-outline-success btn-sm">
                        Mark returned
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>

        <?php if (!$rows): ?>
          <tr>
            <td colspan="8" class="empty-state">No rental records yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
