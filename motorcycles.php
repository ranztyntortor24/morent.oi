<?php
require_once __DIR__ . '/includes/functions.php'; require_login(); $pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_admin();verify_csrf();$action=$_POST['action']??'';
 try{
  if($action==='add'){$image=upload_motor_image();$s=$pdo->prepare('INSERT INTO motorcycles(name,motor_type,plate_number,description,daily_rate,image) VALUES(?,?,?,?,?,?)');$s->execute([trim($_POST['name']),trim($_POST['motor_type']),strtoupper(trim($_POST['plate_number'])),trim($_POST['description']??''),(float)$_POST['daily_rate'],$image]);flash('Motorcycle added to inventory.');}
  elseif($action==='status'){$status=$_POST['status']??'';if(!in_array($status,['available','maintenance'],true))throw new RuntimeException('Invalid status.');$s=$pdo->prepare("UPDATE motorcycles SET status=? WHERE id=? AND status<>'rented'");$s->execute([$status,(int)$_POST['id']]);flash('Motorcycle status updated.');}
 }catch(Throwable $e){flash($e instanceof PDOException?'Could not save motorcycle. Check that the plate number is unique.':$e->getMessage(),'danger');}
 go('motorcycles.php');
}
$items=$pdo->query('SELECT * FROM motorcycles ORDER BY created_at DESC')->fetchAll();$isAdmin=current_user()['role']==='admin';$pageTitle='Motorcycles';require __DIR__.'/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="h5 mb-1">Motorent </h2>
    <div class="text-secondary small">
      Browse and check daily rental rates.
    </div>
  </div>
  <?php if ($isAdmin): ?>
    <button
      class="btn btn-primary btn-sm"
      data-bs-toggle="modal"
      data-bs-target="#addMotor"
    >
      ＋ Add motorcycle
    </button>
  <?php endif; ?>
</div>

<div class="row g-3">
  <?php foreach ($items as $m): ?>
    <div class="col-sm-6 col-xl-4">
      <article class="motor-card">
        <div class="motor-photo">
          <?php if ($m['image']): ?>
            <img
              src="uploads/<?= e($m['image']) ?>"
              alt="<?= e($m['name']) ?>"
            >
          <?php else: ?>
            🏍
          <?php endif; ?>
        </div>
        <div class="motor-body">
          <div class="d-flex justify-content-between gap-2">
            <div>
              <h3><?= e($m['name']) ?></h3>
              <div class="motor-meta">
                <?= e($m['motor_type']) ?> · <?= e($m['plate_number']) ?>
              </div>
            </div>
            <span class="badge-soft badge-<?= e($m['status']) ?> align-self-start">
              <?= e(ucfirst($m['status'])) ?>
            </span>
          </div>
          <?php if ($m['description']): ?>
            <p class="motor-meta mt-3 mb-0"><?= e($m['description']) ?></p>
          <?php endif; ?>
          <div class="motor-foot">
            <div class="motor-price">
              ₱<?= number_format((float) $m['daily_rate'], 2) ?>
              <span class="motor-meta"> / day</span>
            </div>
            <?php if ($m['status'] === 'available' && !$isAdmin): ?>
              <a
                class="btn btn-primary btn-sm"
                href="rent.php?motorcycle_id=<?= (int) $m['id'] ?>"
              >
                Rent motorcycle
              </a>
            <?php elseif ($isAdmin && $m['status'] !== 'rented'): ?>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <input
                  type="hidden"
                  name="id"
                  value="<?= (int) $m['id'] ?>"
                >
                <input
                  type="hidden"
                  name="status"
                  value="<?= $m['status'] === 'available' ? 'maintenance' : 'available' ?>"
                >
                <button class="btn btn-outline-secondary btn-sm">
                  Mark <?= $m['status'] === 'available' ? 'maintenance' : 'available' ?>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    </div>
  <?php endforeach; ?>

  <?php if (!$items): ?>
    <div class="col-12">
      <div class="panel empty-state">No motorcycles added yet.</div>
    </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
  <div class="modal fade" id="addMotor" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <div class="modal-header">
            <h2 class="modal-title fs-5">Add motorcycle</h2>
            <button class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Motorcycle name / model</label>
                <input
                  name="name"
                  class="form-control"
                  required
                  maxlength="120"
                  placeholder="Honda Click 160"
                >
              </div>
              <div class="col-md-6">
                <label class="form-label">Motor type</label>
                <input
                  name="motor_type"
                  class="form-control"
                  required
                  maxlength="80"
                  placeholder="Scooter / Manual / Semi-automatic"
                >
              </div>
              <div class="col-md-6">
                <label class="form-label">Plate number</label>
                <input
                  name="plate_number"
                  class="form-control"
                  required
                  maxlength="30"
                >
              </div>
              <div class="col-md-6">
                <label class="form-label">Daily rate (₱)</label>
                <input
                  name="daily_rate"
                  type="number"
                  min="0"
                  step="0.01"
                  class="form-control"
                  required
                >
              </div>
              <div class="col-12">
                <label class="form-label">Description</label>
                <textarea
                  name="description"
                  class="form-control"
                  rows="2"
                ></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label">
                  Photo (JPG, PNG, WebP; max 5 MB)
                </label>
                <input
                  name="image"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="form-control"
                  data-preview="#motorPreview"
                >
              </div>
              <div class="col-md-6">
                <img
                  id="motorPreview"
                  alt="Preview"
                  class="rounded"
                  style="display:none;max-height:80px"
                >
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button
              type="button"
              class="btn btn-light"
              data-bs-dismiss="modal"
            >
              Cancel
            </button>
            <button class="btn btn-primary">Save motorcycle</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
