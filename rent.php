<?php
require_once __DIR__ . '/includes/functions.php'; require_login();if(current_user()['role']==='admin')go('motorcycles.php');$pdo=db();$id=(int)($_GET['motorcycle_id']??$_POST['motorcycle_id']??0);$s=$pdo->prepare("SELECT * FROM motorcycles WHERE id=? AND status='available'");$s->execute([$id]);$motor=$s->fetch();if(!$motor){flash('That motorcycle is no longer available.','warning');go('motorcycles.php');}
$profile=$pdo->prepare('SELECT * FROM users WHERE id=?');$profile->execute([current_user()['id']]);$profile=$profile->fetch();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$name=trim($_POST['renter_name']??'');$email=trim($_POST['renter_email']??'');$phone=trim($_POST['renter_phone']??'');$address=trim($_POST['renter_address']??'');$days=(int)($_POST['days']??0);$startRaw=$_POST['start_at']??'';
 $start=DateTime::createFromFormat('Y-m-d\TH:i',$startRaw);$now=new DateTime();
 if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||!$phone||!$address)$error='Please complete all renter information.';
 elseif($days<1||$days>90)$error='Rental duration must be between 1 and 90 days.';
 elseif(!$start||$start<$now)$error='Choose a valid rental start date and time in the future.';
 else try{$due=(clone $start)->modify('+'.$days.' days');$pdo->beginTransaction();$lock=$pdo->prepare("SELECT status,daily_rate FROM motorcycles WHERE id=? FOR UPDATE");$lock->execute([$id]);$locked=$lock->fetch();if(!$locked||$locked['status']!=='available')throw new RuntimeException('Motorcycle is no longer available.');$rate=(float)$locked['daily_rate'];$add=$pdo->prepare("INSERT INTO rentals(user_id,motorcycle_id,renter_name,renter_email,renter_phone,renter_address,start_at,days,due_at,daily_rate,total_cost) VALUES(?,?,?,?,?,?,?,?,?,?,?)");$add->execute([current_user()['id'],$id,$name,$email,$phone,$address,$start->format('Y-m-d H:i:s'),$days,$due->format('Y-m-d H:i:s'),$rate,$rate*$days]);$pdo->commit();flash('Rental request sent. It will show as pending until the admin approves it.');go('rentals.php');}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$pageTitle='Rental information';require __DIR__.'/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-7">
    <form class="form-card" method="post">
      <?= csrf_field() ?>
      <input
        type="hidden"
        name="motorcycle_id"
        value="<?= (int) $motor['id'] ?>"
      >
      <h2 class="mb-1">Renter information</h2>
      <p class="text-secondary small mb-4">
        Enter your details and the date, time, and number of rental days.
      </p>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Full name</label>
          <input
            class="form-control"
            name="renter_name"
            required
            value="<?= e($_POST['renter_name'] ?? $profile['name']) ?>"
          >
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input
            class="form-control"
            name="renter_email"
            type="email"
            required
            value="<?= e($_POST['renter_email'] ?? $profile['email']) ?>"
          >
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone number</label>
          <input
            class="form-control"
            name="renter_phone"
            required
            value="<?= e($_POST['renter_phone'] ?? $profile['phone']) ?>"
          >
        </div>
        <div class="col-md-6">
          <label class="form-label">Address</label>
          <input
            class="form-control"
            name="renter_address"
            required
            value="<?= e($_POST['renter_address'] ?? $profile['address']) ?>"
          >
        </div>
        <div class="col-md-6">
          <label class="form-label">Rental start date and time</label>
          <input
            class="form-control"
            name="start_at"
            type="datetime-local"
            min="<?= date('Y-m-d\TH:i') ?>"
            value="<?= e($_POST['start_at'] ?? date('Y-m-d\TH:i', strtotime('+1 hour'))) ?>"
            required
          >
        </div>
        <div class="col-md-6">
          <label class="form-label">How many days?</label>
          <input
            class="form-control"
            id="rentalDays"
            name="days"
            type="number"
            min="1"
            max="90"
            value="<?= e($_POST['days'] ?? '1') ?>"
            required
          >
        </div>
      </div>

      <div class="alert alert-light border small mt-4 mb-3">
        Estimated return time:
        <strong id="duePreview">Calculated from your selected start time</strong>
        <br>
        Final approval is handled by the admin.
      </div>
      <button class="btn btn-primary">Send rental request</button>
      <a class="btn btn-light" href="motorcycles.php">Cancel</a>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="motor-card">
      <?php if ($motor['image']): ?>
        <div class="motor-photo">
          <img src="uploads/<?= e($motor['image']) ?>" alt="">
        </div>
      <?php endif; ?>
      <div class="motor-body">
        <span class="badge-soft badge-available">Available</span>
        <h3 class="mt-3"><?= e($motor['name']) ?></h3>
        <div class="motor-meta">
          <?= e($motor['motor_type']) ?> · <?= e($motor['plate_number']) ?>
        </div>
        <div class="motor-foot">
          <span class="motor-meta">Daily rental rate</span>
          <span class="motor-price">
            ₱<?= number_format((float) $motor['daily_rate'], 2) ?> / day
          </span>
        </div>
        <div class="motor-foot">
          <span class="motor-meta">Estimated total</span>
          <strong class="motor-price" id="totalPreview">
            ₱<?= number_format((float) $motor['daily_rate'], 2) ?>
          </strong>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  window.dailyRate = <?= json_encode((float) $motor['daily_rate']) ?>;
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
