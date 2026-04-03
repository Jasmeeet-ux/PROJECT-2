<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    if ($user['role'] === 'seller') {
        redirect('/icecream/seller/dashboard.php');
    }
    if ($user['role'] === 'admin') {
        redirect('/icecream/admin/dashboard.php');
    }
    redirect('/icecream/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $found = $stmt->fetch();

    if (!$found || !password_verify($password, $found['password'])) {
        set_flash('error', 'Invalid email or password.');
    } elseif ((int) ($found['blocked'] ?? 0) === 1) {
        set_flash('error', 'Your account is blocked. Please contact admin support.');
    } else {
        login_user($found);
        $loginTime = date('Y-m-d H:i:s');
        $loginHtml = build_email_shell(
            'Successful Login',
            '<p>Your ' . e(APP_NAME) . ' account was accessed successfully.</p>'
            . '<div style="margin:18px 0;padding:16px;border-radius:16px;background:#faf5f0;border:1px solid #f0e8e1;">'
            . '<div><strong>Name:</strong> ' . e((string) $found['name']) . '</div>'
            . '<div><strong>Email:</strong> ' . e((string) $found['email']) . '</div>'
            . '<div><strong>Login time:</strong> ' . e($loginTime) . '</div>'
            . '</div>'
            . '<p>If this was not you, change your password immediately.</p>'
        );
        send_email_notification(
            $pdo,
            (int) $found['id'],
            (string) $found['email'],
            'Login Alert - ' . APP_NAME,
            'A successful login was detected for your account on ' . $loginTime . '.',
            $loginHtml
        );
        set_flash('success', 'Login successful.');

        if ($found['role'] === 'seller') {
            redirect('/icecream/seller/dashboard.php');
        }
        if ($found['role'] === 'admin') {
            redirect('/icecream/admin/dashboard.php');
        }
        redirect('/icecream/index.php');
    }
}

if (isset($_GET['blocked'])) {
    set_flash('error', 'Your account is blocked.');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel" style="max-width: 560px; margin: 0 auto;">
  <h2>Login</h2>
  <form method="POST" class="form-grid">
    <div class="full">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="full">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>
    <div class="full row">
      <button type="submit">Login</button>
      <a class="btn btn-muted" href="/icecream/register.php">Create account</a>
    </div>
  </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
