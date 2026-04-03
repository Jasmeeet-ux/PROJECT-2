<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$stmt = $pdo->query("SELECT id, name, email, role, blocked, created_at FROM users ORDER BY created_at DESC");
$rows = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel"><h2>User Management</h2></section>
<section class="panel table-wrap">
  <table>
    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Blocked</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int) $r['id'] ?></td>
          <td><?= e($r['name']) ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= e($r['role']) ?></td>
          <td><?= (int) $r['blocked'] === 1 ? 'Yes' : 'No' ?></td>
          <td>
            <?php if ($r['role'] !== 'admin'): ?>
            <form method="POST" action="/icecream/actions/admin/toggle_user.php" class="inline-form">
              <input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
              <input type="hidden" name="blocked" value="<?= (int) $r['blocked'] === 1 ? '0' : '1' ?>">
              <button type="submit" class="btn btn-muted"><?= (int) $r['blocked'] === 1 ? 'Unblock' : 'Block' ?></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
