<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/User.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 chars.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 chars.';
    $userModel = new User();
    if ($userModel->findByEmail($email)) $errors[] = 'Email already registered.';
    if (empty($errors)) {
        $userModel->create([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'customer'
        ]);
        redirect('/online-kids-toys-store/auth/login.php?registered=1');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="login-page">
  <div class="login-card">
    <h1 class="login-title">REGISTER</h1>
    <?php foreach ($errors as $er): ?><p class="login-error"><?php echo e($er); ?></p><?php endforeach; ?>
    <form method="post" class="login-form">
      <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
      <label>Username
        <input type="text" name="username" required>
      </label>
      <label>Email Address
        <input type="email" name="email" required>
      </label>
      <label>Password
        <span class="password-wrap">
          <input type="password" name="password" id="regPassword" required>
          <button type="button" class="password-toggle" aria-label="Show password">
            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </span>
      </label>
      <button type="submit" class="btn-login">Register</button>
    </form>
    <p class="login-register">Already have an account? <a href="/online-kids-toys-store/auth/login.php">Login</a></p>
  </div>
</section>
<script>
(function () {
  var btn = document.querySelector('.password-toggle');
  var input = document.getElementById('regPassword');
  if (!btn || !input) return;
  btn.addEventListener('click', function () {
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('visible', show);
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
