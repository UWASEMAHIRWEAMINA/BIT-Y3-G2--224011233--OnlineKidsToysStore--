<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$findQuery = $pdo->prepare('SELECT user_id, username, email, role FROM users WHERE user_id = ?');
$findQuery->execute([$id ?: 0]);
$user = $findQuery->fetch();
if (!$user) {
    http_response_code(404);
    exit('User not found.');
}
$errors = [];
$data = ['username' => $user['username'], 'email' => $user['email'], 'role' => $user['role']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['username'] = trim($_POST['username'] ?? '');
    $data['email'] = trim($_POST['email'] ?? '');
    $data['role'] = $_POST['role'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    if (strlen($data['username']) < 3 || strlen($data['username']) > 50) $errors[] = 'Username must be between 3 and 50 characters.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) $errors[] = 'Enter a valid email address (maximum 100 characters).';
    if (!in_array($data['role'], ['admin', 'customer'], true)) $errors[] = 'Choose a valid user role.';
    if ((int)$user['user_id'] === (int)($_SESSION['user_id'] ?? 0) && $data['role'] !== 'admin') $errors[] = 'You cannot remove administrator access from your own account.';
    if ($user['role'] === 'admin' && $data['role'] !== 'admin') {
        $adminCountQuery = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $adminCountQuery->execute();
        if ((int)$adminCountQuery->fetchColumn() <= 1) $errors[] = 'The last administrator must remain an administrator.';
    }
    if (!$errors) {
        $emailQuery = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
        $emailQuery->execute([$data['email'], $id]);
        if ($emailQuery->fetch()) $errors[] = 'That email address is already in use.';
    }
    if (!$errors) {
        try {
            $updateQuery = $pdo->prepare('UPDATE users SET username = ?, email = ?, role = ? WHERE user_id = ?');
            $updateQuery->execute([$data['username'], $data['email'], $data['role'], $id]);
            adminFlash('User updated successfully.');
            header('Location: ' . ADMIN_BASE . '/users/index.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'The user could not be updated. Check that the username and email are unique.';
        }
    }
}
$pageTitle = 'Edit user';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Edit user #<?php echo (int)$user['user_id']; ?></h2><p>Update account details and permissions.</p></div></div>
<?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="form-card">
  <form class="admin-form" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
    <div class="form-row"><label for="username">Username</label><input class="field" id="username" name="username" value="<?php echo e($data['username']); ?>" maxlength="50" required></div>
    <div class="form-row"><label for="email">Email address</label><input class="field" id="email" name="email" type="email" value="<?php echo e($data['email']); ?>" maxlength="100" required></div>
    <div class="form-row"><label for="role">Role</label><select class="field" id="role" name="role"><option value="customer" <?php echo $data['role'] === 'customer' ? 'selected' : ''; ?>>Customer</option><option value="admin" <?php echo $data['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option></select></div>
    <div class="form-row full form-actions"><button class="btn" type="submit">Save changes</button><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/users/index.php">Cancel</a></div>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
