<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pdo = db();
$isAdmin = current_user()['role'] === 'admin';

$motorCount = (int) $pdo->query('SELECT COUNT(*) FROM motorcycles')->fetchColumn();
$available = (int) $pdo
    ->query("SELECT COUNT(*) FROM motorcycles WHERE status='available'")
    ->fetchColumn();

if ($isAdmin) {
    $rentalCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM rentals WHERE status IN ('pending','approved')")
        ->fetchColumn();
} else {
    $query = $pdo->prepare(
        "SELECT COUNT(*) FROM rentals WHERE user_id=? AND status IN ('pending','approved')"
    );
    $query->execute([current_user()['id']]);
    $rentalCount = (int) $query->fetchColumn();
}

$users = (int) $pdo
    ->query("SELECT COUNT(*) FROM users WHERE role='user'")
    ->fetchColumn();

$sql = 'SELECT r.*, m.name AS motorcycle_name, m.plate_number
        FROM rentals r
        JOIN motorcycles m ON m.id = r.motorcycle_id';
$args = [];

if (!$isAdmin) {
    $sql .= ' WHERE r.user_id=?';
    $args[] = current_user()['id'];
}

$sql .= ' ORDER BY r.created_at DESC LIMIT 7';
$query = $pdo->prepare($sql);
$query->execute($args);
$recent = $query->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon">◉</span>
            <div class="stat-label">Total motorcycles</div>
            <div class="stat-value"><?= $motorCount ?></div>
            <div class="stat-note">Registered in inventory</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon">✓</span>
            <div class="stat-label">Available now</div>
            <div class="stat-value"><?= $available ?></div>
            <div class="stat-note">Ready for rental</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon">⇄</span>
            <div class="stat-label">
                <?= $isAdmin ? 'Active rentals' : 'My active rentals' ?>
            </div>
            <div class="stat-value"><?= $rentalCount ?></div>
            <div class="stat-note">Pending or currently rented</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon">♙</span>
            <div class="stat-label">
                <?= $isAdmin ? 'Registered users' : 'Account type' ?>
            </div>
            <div class="stat-value"><?= $isAdmin ? $users : 'User' ?></div>
            <div class="stat-note">
                <?= $isAdmin ? 'Renter accounts' : 'Welcome to SCARLETMotoRent' ?>
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <h2><?= $isAdmin ? 'Recent rental activity' : 'My rental activity' ?></h2>
        <a class="btn btn-sm btn-outline-success" href="rentals.php">View rentals</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Motorcycle</th>
                    <?php if ($isAdmin): ?>
                        <th>Renter</th>
                    <?php endif; ?>
                    <th>Start</th>
                    <th>Duration</th>
                    <th>Due time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td>
                            <strong><?= e($r['motorcycle_name']) ?></strong>
                            <div class="text-secondary small">
                                <?= e($r['plate_number']) ?>
                            </div>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td><?= e($r['renter_name']) ?></td>
                        <?php endif; ?>
                        <td><?= date('M j, Y g:i A', strtotime($r['start_at'])) ?></td>
                        <td>
                            <?= (int) $r['days'] ?> day<?= $r['days'] > 1 ? 's' : '' ?>
                        </td>
                        <td><?= date('M j, Y g:i A', strtotime($r['due_at'])) ?></td>
                        <td>
                            <span class="badge-soft badge-<?= e($r['status']) ?>">
                                <?= e(ucfirst($r['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$recent): ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            No rental activity yet.
                            <a href="motorcycles.php">Browse motorcycles</a>.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
