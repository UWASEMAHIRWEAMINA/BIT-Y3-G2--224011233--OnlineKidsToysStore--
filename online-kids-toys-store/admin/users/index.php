<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(username LIKE ? OR email LIKE ? OR CAST(user_id AS CHAR) = ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = $q;
}
if (in_array($role, ['admin', 'customer'], true)) {
    $conditions[] = 'role = ?';
    $params[] = $role;
} else {
    $role = '';
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM users' . $where);
$countQuery->execute($params);
$totalUsers = (int)$countQuery->fetchColumn();
$pagination = adminPagination($_GET['page'] ?? 1, $totalUsers);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        adminFlash('Your request could not be verified. Please try again.', 'error');
    } else {
        $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            adminFlash('Choose a valid user to delete.', 'error');
        } elseif ($id === (int)($_SESSION['user_id'] ?? 0)) {
            adminFlash('You cannot delete the administrator account you are currently using.', 'error');
        } else {
            $userQuery = $pdo->prepare('SELECT role FROM users WHERE user_id = ?');
            $userQuery->execute([$id]);
            $userToDelete = $userQuery->fetch();
            if (!$userToDelete) {
                adminFlash('That user no longer exists.', 'error');
            } elseif ($userToDelete['role'] === 'admin') {
                $adminCountQuery = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                $adminCountQuery->execute();
                if ((int)$adminCountQuery->fetchColumn() <= 1) {
                    adminFlash('The last administrator account cannot be deleted.', 'error');
                } else {
                    $deleteQuery = $pdo->prepare('DELETE FROM users WHERE user_id = ?');
                    $deleteQuery->execute([$id]);
                    adminFlash('User and associated orders deleted.');
                }
            } else {
                $deleteQuery = $pdo->prepare('DELETE FROM users WHERE user_id = ?');
                $deleteQuery->execute([$id]);
                adminFlash('User and associated orders deleted.');
            }
        }
    }
    header('Location: ' . ADMIN_BASE . '/users/index.php');
    exit;
}

$listQuery = $pdo->prepare(
    'SELECT user_id, username, email, role, created_at FROM users' . $where .
    ' ORDER BY user_id DESC LIMIT ' . (int)$pagination['per_page'] . ' OFFSET ' . (int)$pagination['offset']
);
$listQuery->execute($params);
$users = $listQuery->fetchAll();
$pageTitle = 'Users';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><h2>Users management</h2><p>Manage administrator and customer accounts.</p></div>
  <a class="btn" href="<?php echo ADMIN_BASE; ?>/users/create.php">+ Add user</a>
</div>
<div class="toolbar">
  <form class="filter-form" method="get">
    <input type="search" name="q" id="userSearch" value="<?php echo e($q); ?>" placeholder="Search name, email or ID" aria-label="Search users">
    <select name="role" aria-label="Filter by role">
      <option value="">All roles</option>
      <option value="customer" <?php echo $role === 'customer' ? 'selected' : ''; ?>>Customer</option>
      <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
    </select>
    <button class="btn btn-secondary" type="submit">Search</button>
    <?php if ($q !== '' || $role !== ''): ?><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/users/index.php">Clear</a><?php endif; ?>
  </form>
</div>
<section class="panel">
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody id="userResults">
        <tr id="userNoResults" style="<?php echo empty($users) ? '' : 'display:none'; ?>"><td class="empty-results" colspan="5">No users match your search.</td></tr>
      <?php foreach ($users as $user): ?>
        <tr>
          <td class="table-primary">#<?php echo (int)$user['user_id']; ?> &middot; <?php echo e($user['username']); ?></td>
          <td><?php echo e($user['email']); ?></td>
          <td><span class="status-pill"><?php echo e($user['role']); ?></span></td>
          <td><?php echo e(date('M j, Y', strtotime($user['created_at']))); ?></td>
          <td><div class="actions">
            <a href="<?php echo ADMIN_BASE; ?>/users/edit.php?id=<?php echo (int)$user['user_id']; ?>">Edit</a>
            <?php if ((int)$user['user_id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
              <form method="post" data-confirm="Delete this user? Their orders will also be deleted.">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" value="<?php echo (int)$user['user_id']; ?>">
                <button class="btn btn-danger btn-small" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="pagination">
    <div class="pagination-links">
      <?php if ($pagination['page'] > 1): ?><a href="<?php echo e(adminPageUrl($pagination['page'] - 1)); ?>">Previous</a><?php endif; ?><?php if ($pagination['page'] < $pagination['pages']): ?><a href="<?php echo e(adminPageUrl($pagination['page'] + 1)); ?>">Next</a><?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
