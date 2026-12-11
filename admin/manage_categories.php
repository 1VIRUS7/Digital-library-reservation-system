<?php
/**
 * admin/manage_categories.php - add, edit and delete categories.
 * A category that still has books cannot be deleted.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$categories = new Category();
$staffId    = (int) $currentUser['id'];
$editing    = query_int('edit') ? $categories->find(query_int('edit')) : null;
$errors     = [];

if (is_post()) {
    Csrf::check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id  = post_int('id');
        $cat = $categories->find($id);
        if (!$cat) {
            Flash::error('Category not found.');
        } elseif ($categories->hasBooks($id)) {
            Flash::error('"' . $cat['name'] . '" still has books. Move or delete them first.');
        } else {
            $categories->deleteById($id);
            (new ActivityLog())->add($staffId, 'category', 'Deleted the category "' . $cat['name'] . '"');
            Flash::success('The category "' . $cat['name'] . '" was deleted.');
        }
        redirect('admin/manage_categories.php');
    }

    if ($action === 'save') {
        $id = post_int('id');
        if ($id && !$categories->find($id)) {
            abort(404, 'Category not found.');
        }
        $v = new Validator($_POST);
        $v->required('name', 'Name')->minLength('name', 2, 'Name')->maxLength('name', 80, 'Name')
          ->maxLength('description', 255, 'Description');
        if (!$v->fails() && $categories->nameExists($v->value('name'), $id)) {
            $v->addError('name', 'A category with this name already exists.');
        }
        if (!$v->fails()) {
            if ($id) {
                $categories->update($id, $v->value('name'), $v->value('description'));
                Flash::success('The category was saved.');
            } else {
                $categories->create($v->value('name'), $v->value('description'));
                Flash::success('The category "' . $v->value('name') . '" was added.');
            }
            (new ActivityLog())->add($staffId, 'category', ($id ? 'Edited' : 'Added') . ' the category "' . $v->value('name') . '"');
            redirect('admin/manage_categories.php');
        }
        $errors  = $v->errors();
        $editing = $id ? $categories->find($id) : null;
    }
}

$list = $categories->allWithCounts();

$pageTitle = 'Categories';
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title mb-3">Categories</h1>
<div class="row">
    <div class="col-xl-8 mb-4">
        <div class="card table-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light"><tr><th>Name</th><th>Description</th><th>Books</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($list as $cat): ?>
                        <tr<?= $editing && (int) $editing['id'] === (int) $cat['id'] ? ' class="table-active"' : '' ?>>
                            <td class="font-weight-bold"><?= e($cat['name']) ?></td>
                            <td class="small text-muted"><?= e($cat['description'] ?? '') ?></td>
                            <td><a href="<?= url('admin/manage_books.php?category=' . (int) $cat['id']) ?>"><?= (int) $cat['book_count'] ?></a></td>
                            <td class="text-right text-nowrap">
                                <a href="<?= url('admin/manage_categories.php?edit=' . (int) $cat['id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="post" action="<?= url('admin/manage_categories.php') ?>" class="d-inline" data-confirm="Delete the category &quot;<?= e($cat['name']) ?>&quot;?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"<?= (int) $cat['book_count'] ? ' disabled title="This category has books"' : '' ?>>Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4 mb-4">
        <div class="card form-card">
            <div class="card-body">
                <h2 class="h6"><?= $editing ? 'Edit "' . e($editing['name']) . '"' : 'Add a category' ?></h2>
                <form method="post" action="<?= url('admin/manage_categories.php' . ($editing ? '?edit=' . (int) $editing['id'] : '')) ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control<?= invalid($errors, 'name') ?>" value="<?= e(is_post() ? old('name') : ($editing['name'] ?? '')) ?>" required minlength="2" maxlength="80">
                        <?= field_error($errors, 'name') ?: '<div class="invalid-feedback">The name is required.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" class="form-control<?= invalid($errors, 'description') ?>" maxlength="255"><?= e(is_post() ? old('description') : ($editing['description'] ?? '')) ?></textarea>
                        <?= field_error($errors, 'description') ?>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Save' : 'Add' ?></button>
                    <?php if ($editing): ?><a href="<?= url('admin/manage_categories.php') ?>" class="btn btn-link">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
