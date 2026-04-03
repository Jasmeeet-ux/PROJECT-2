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
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = ($_POST['role'] ?? 'user') === 'seller' ? 'seller' : 'user';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        set_flash('error', 'Please fill all fields. Password must be at least 6 characters.');
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetch()) {
            set_flash('error', 'Email already exists. Please use another one.');
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, blocked) VALUES (?, ?, ?, ?, ?, 0)');
            $insert->execute([$name, $email, $hashed, $role, $phone !== '' ? $phone : null]);

            $newId = (int) $pdo->lastInsertId();
            $newUser = [
                'id' => $newId,
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'blocked' => 0,
            ];
            login_user($newUser);

            send_email_notification($pdo, $newId, $email, 'Welcome to ' . APP_NAME, 'Your account was created successfully.');

            set_flash('success', 'Account created successfully. Welcome!');
            redirect($role === 'seller' ? '/icecream/seller/dashboard.php' : '/icecream/index.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel" style="max-width: 620px; margin: 0 auto;">
  <h2>Create your account</h2>
  <form method="POST" class="form-grid">
    <div class="full">
      <label>Name</label>
      <input type="text" name="name" required>
    </div>
    <div>
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div>
      <label>Phone (optional)</label>
      <input type="text" name="phone" placeholder="+91...">
    </div>
    <div class="full">
      <label>Password</label>
      <input type="password" name="password" minlength="6" required>
    </div>
    <div class="full">
      <label>Account type</label>
      <select name="role" required>
        <option value="user">User (buyer)</option>
        <option value="seller">Seller (shop owner)</option>
      </select>
    </div>
    <div class="full row">
      <button type="submit">Register</button>
      <a class="btn btn-muted" href="/icecream/login.php">Already have an account?</a>
    </div>
  </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
