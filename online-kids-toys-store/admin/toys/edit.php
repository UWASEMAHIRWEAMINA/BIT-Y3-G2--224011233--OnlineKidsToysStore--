<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../../app/models/Toy.php';
$model = new Toy();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$toy = $id ? $model->find($id) : false;
if (!$toy) {
    http_response_code(404);
    exit('Toy not found.');
}
$errors = [];
$data = [
    'name' => $toy['name'], 'age_group' => $toy['age_group'], 'price' => $toy['price'],
    'stock' => $toy['stock'], 'category' => $toy['category'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $key => $value) $data[$key] = trim($_POST[$key] ?? (string)$value);
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    if ($data['name'] === '' || strlen($data['name']) > 100) $errors[] = 'Toy name is required and must be at most 100 characters.';
    if ($data['age_group'] === '' || strlen($data['age_group']) > 30) $errors[] = 'Age group is required and must be at most 30 characters.';
    if ($data['category'] === '' || strlen($data['category']) > 50) $errors[] = 'Category is required and must be at most 50 characters.';
    if (!is_numeric($data['price']) || (float)$data['price'] <= 0 || (float)$data['price'] > 99999999.99) $errors[] = 'Enter a price greater than zero and within the supported range.';
    $stock = filter_var($data['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
    if ($stock === false) $errors[] = 'Stock must be a non-negative whole number.';
    if (!$errors) {
        try {
            $model->update($id, [
                'name' => $data['name'], 'age_group' => $data['age_group'], 'price' => round((float)$data['price'], 2),
                'stock' => $stock, 'category' => $data['category'],
            ]);
            adminFlash('Toy updated successfully.');
            header('Location: ' . ADMIN_BASE . '/toys/index.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'The toy could not be updated. Check the entered values and try again.';
        }
    }
}
$pageTitle = 'Edit toy';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Edit toy #<?php echo (int)$toy['toy_id']; ?></h2><p>Update product details and inventory.</p></div></div>
<?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="form-card">
  <form class="admin-form" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
    <div class="form-row"><label for="name">Toy name</label><input class="field" id="name" name="name" maxlength="100" value="<?php echo e($data['name']); ?>" required></div>
    <div class="form-row"><label for="category">Category</label><input class="field" id="category" name="category" maxlength="50" value="<?php echo e($data['category']); ?>" required></div>
    <div class="form-row"><label for="age_group">Age group</label><input class="field" id="age_group" name="age_group" maxlength="30" value="<?php echo e($data['age_group']); ?>" required></div>
    <div class="form-row"><label for="price">Price (USD)</label><input class="field" id="price" name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?php echo e($data['price']); ?>" required></div>
    <div class="form-row"><label for="stock">Stock quantity</label><input class="field" id="stock" name="stock" type="number" min="0" step="1" value="<?php echo e($data['stock']); ?>" required></div>
    <div class="form-row full form-actions"><button class="btn" type="submit">Save changes</button><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/toys/index.php">Cancel</a></div>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
