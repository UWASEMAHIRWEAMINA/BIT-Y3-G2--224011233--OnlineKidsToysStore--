<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/User.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = (new User())->findByEmail($email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid credentials.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        redirect($user['role'] === 'admin' ? '/online-kids-toys-store/admin/dashboard.php' : '/online-kids-toys-store/public/index.php');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="login-page">
  <div class="login-card">
    <h1 class="login-title">LOGIN</h1>
    <?php if (isset($_GET['registered'])): ?><p class="login-success">Registration successful! Please log in to your account.</p><?php endif; ?>
    <?php foreach ($errors as $er): ?><p class="login-error"><?php echo e($er); ?></p><?php endforeach; ?>
    <form method="post" class="login-form">
      <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
      <label>Email Address
        <input type="email" name="email" required>
      </label>
      <label>Password
        <span class="password-wrap">
          <input type="password" name="password" id="loginPassword" required>
          <button type="button" class="password-toggle" aria-label="Show password">
            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </span>
      </label>
      <button type="submit" class="btn-login">Login</button>
    </form>
    <p class="login-register">New customer? <a href="/online-kids-toys-store/auth/register.php">Create an account</a></p>
  </div>
</section>
<script>
(function () {
  var btn = document.querySelector('.password-toggle');
  var input = document.getElementById('loginPassword');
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
