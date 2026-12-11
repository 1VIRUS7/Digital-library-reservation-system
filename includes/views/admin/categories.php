<?php
/**
 * View of admin/manage_categories.php (controller: AdminCategoryController::index()).
 * It only shows the data it gets from the controller:
 * $editing, $errors, $list.
 */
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
