<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$errors = [];
$data = ['username' => '', 'email' => '', 'role' => 'customer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['username'] = trim($_POST['username'] ?? '');
    $data['email'] = trim($_POST['email'] ?? '');
    $data['role'] = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    if (strlen($data['username']) < 3 || strlen($data['username']) > 50) $errors[] = 'Username must be between 3 and 50 characters.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) $errors[] = 'Enter a valid email address (maximum 100 characters).';
    if (!in_array($data['role'], ['admin', 'customer'], true)) $errors[] = 'Choose a valid user role.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!$errors) {
        $emailQuery = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $emailQuery->execute([$data['email']]);
        if ($emailQuery->fetch()) $errors[] = 'That email address is already in use.';
    }
    if (!$errors) {
        try {
            $createQuery = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $createQuery->execute([$data['username'], $data['email'], password_hash($password, PASSWORD_DEFAULT), $data['role']]);
            adminFlash('User created successfully.');
            header('Location: ' . ADMIN_BASE . '/users/index.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'The user could not be saved. Check that the username and email are unique.';
        }
    }
}
$pageTitle = 'Add user';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Add user</h2><p>Create a new Online Kids Toys Store administrator or customer account.</p></div></div>
<?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="form-card">
  <form class="admin-form" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
    <div class="form-row"><label for="username">Username</label><input class="field" id="username" name="username" value="<?php echo e($data['username']); ?>" maxlength="50" required></div>
    <div class="form-row"><label for="email">Email address</label><input class="field" id="email" name="email" type="email" value="<?php echo e($data['email']); ?>" maxlength="100" required></div>
    <div class="form-row"><label for="password">Password</label><input class="field" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
    <div class="form-row"><label for="role">Role</label><select class="field" id="role" name="role"><option value="customer" <?php echo $data['role'] === 'customer' ? 'selected' : ''; ?>>Customer</option><option value="admin" <?php echo $data['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option></select></div>
    <div class="form-row full form-actions"><button class="btn" type="submit">Create user</button><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/users/index.php">Cancel</a></div>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
