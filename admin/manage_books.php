<?php
/**
 * admin/manage_books.php - add, edit and delete books (with a cover upload).
 *   ?action=add         the add form
 *   ?action=edit&id=    the edit form
 *   (no action)         the list with search and paging
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$books       = new Book();
$categories  = (new Category())->options();
$circulation = new Circulation();
$log         = new ActivityLog();
$staffId     = (int) $currentUser['id'];
$action      = query('action');
$errors      = [];
$book        = null;

if ($action === 'edit') {
    $book = $books->find(query_int('id'));
    if (!$book) {
        abort(404, 'This book does not exist.');
    }
}

if (is_post()) {
    Csrf::check();
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'delete') {
        $id     = post_int('id');
        $target = $books->find($id);
        if (!$target) {
            Flash::error('This book does not exist.');
        } elseif ($books->hasLoans($id)) {
            Flash::error('"' . $target['title'] . '" has loan history, so it cannot be deleted. You can mark its copies as lost instead.');
        } else {
            $books->deleteById($id);          // its copies and reservations are deleted by the foreign keys
            ImageUploader::delete($target['cover']);
            $log->add($staffId, 'book', 'Deleted the book "' . $target['title'] . '"');
            Flash::success('The book "' . $target['title'] . '" was deleted.');
        }
        redirect('admin/manage_books.php');
    }

    if ($postAction === 'save') {
        $isEdit = $book !== null;
        $v = new Validator($_POST);
        $v->required('title', 'Title')->maxLength('title', 200, 'Title')
          ->required('author', 'Author')->maxLength('author', 200, 'Author')
          ->required('isbn', 'ISBN')->isbn('isbn')
          ->required('category_id', 'Category')->in('category_id', array_column($categories, 'id'), 'category')
          ->maxLength('publisher', 120, 'Publisher')
          ->integer('publish_year', 'Year', 1450, (int) date('Y') + 1)
          ->integer('pages', 'Pages', 1, 20000)
          ->maxLength('language', 40, 'Language')
          ->maxLength('shelf_location', 30, 'Shelf')
          ->maxLength('description', 3000, 'Description');
        if (!$isEdit) {
            $v->required('copies', 'Number of copies')->integer('copies', 'Number of copies', 0, 20);
        }
        $isbn = Validator::cleanIsbn($v->value('isbn'));
        if (!isset($v->errors()['isbn']) && $isbn !== '' && $books->isbnExists($isbn, $isEdit ? (int) $book['id'] : 0)) {
            $v->addError('isbn', 'Another book already has this ISBN.');
        }

        $uploader = new ImageUploader();
        $newCover = null;
        if (!$v->fails()) {
            $newCover = $uploader->upload($_FILES['cover'] ?? null, 'cover');
            if ($uploader->hasError()) {
                $v->addError('cover', $uploader->error());
            }
        }

        if (!$v->fails()) {
            $data = $_POST;
            if ($isEdit) {
                $cover = $book['cover'];
                if ($newCover !== null || isset($_POST['remove_cover'])) {
                    ImageUploader::delete($book['cover']);
                    $cover = $newCover;
                }
                $books->update((int) $book['id'], $data, $cover);
                $log->add($staffId, 'book', 'Edited the book "' . $v->value('title') . '"');
                Flash::success('The book was saved.');
                redirect('admin/manage_books.php');
            } else {
                $id = $books->create($data, $newCover);
                $copies = (int) $v->value('copies');
                if ($copies > 0) {
                    $circulation->addCopies($id, $copies, 'New', $staffId);
                }
                $log->add($staffId, 'book', 'Added the book "' . $v->value('title') . '" with ' . $copies . ' copy(ies)');
                Flash::success('The book was added with ' . plural($copies, 'copy', 'copies') . '.');
                redirect('admin/manage_copies.php?book_id=' . $id);
            }
        }
        $errors = $v->errors();
        $action = $isEdit ? 'edit' : 'add';
    }
}

// ---- The list ----------------------------------------------------------
$filters = ['q' => mb_substr(query('q'), 0, 100), 'category' => query_int('category'), 'availability' => '', 'sort' => 'newest'];
$rows = [];
$paginator = null;
if ($action !== 'add' && $action !== 'edit') {
    [, $total] = $books->search($filters, 1, 0);
    $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
    [$rows]    = $books->search($filters, $paginator->perPage, $paginator->offset());
}

$pageTitle = $action === 'add' ? 'Add a book' : ($action === 'edit' ? 'Edit a book' : 'Books');
$adminArea = true;
require __DIR__ . '/../includes/header.php';

$val = function (string $field, $default = '') use ($book) {
    if (is_post()) {
        return old($field);
    }
    return $book[$field] ?? $default;
};
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="page-title mb-0"><?= $action === 'add' ? 'Add a book' : 'Edit: ' . e($book['title']) ?></h1>
        <a href="<?= url('admin/manage_books.php') ?>" class="btn btn-outline-secondary">Back to the list</a>
    </div>
    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">Please fix the <?= plural(count($errors), 'error') ?> below.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card form-card needs-validation" novalidate
          action="<?= url('admin/manage_books.php?action=' . $action . ($book ? '&id=' . (int) $book['id'] : '')) ?>">
        <div class="card-body p-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="save">
            <div class="row">
                <div class="col-lg-8">
                    <div class="form-group">
                        <label for="title">Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control<?= invalid($errors, 'title') ?>" value="<?= e($val('title')) ?>" required maxlength="200">
                        <?= field_error($errors, 'title') ?: '<div class="invalid-feedback">The title is required.</div>' ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label for="author">Author(s) <span class="text-danger">*</span></label>
                            <input type="text" id="author" name="author" class="form-control<?= invalid($errors, 'author') ?>" value="<?= e($val('author')) ?>" required maxlength="200">
                            <?= field_error($errors, 'author') ?: '<div class="invalid-feedback">The author is required.</div>' ?>
                        </div>
                        <div class="form-group col-md-5">
                            <label for="isbn">ISBN <span class="text-danger">*</span></label>
                            <input type="text" id="isbn" name="isbn" class="form-control text-monospace<?= invalid($errors, 'isbn') ?>" value="<?= e($val('isbn')) ?>" required maxlength="17" data-isbn placeholder="978...">
                            <?= field_error($errors, 'isbn') ?: '<div class="invalid-feedback">Enter a valid ISBN-10 or ISBN-13.</div>' ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="category_id">Category <span class="text-danger">*</span></label>
                            <select id="category_id" name="category_id" class="custom-select<?= invalid($errors, 'category_id') ?>" required>
                                <option value="">Choose...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $val('category_id')) ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= field_error($errors, 'category_id') ?: '<div class="invalid-feedback">Choose a category.</div>' ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="publisher">Publisher</label>
                            <input type="text" id="publisher" name="publisher" class="form-control<?= invalid($errors, 'publisher') ?>" value="<?= e($val('publisher')) ?>" maxlength="120">
                            <?= field_error($errors, 'publisher') ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6 col-md-3">
                            <label for="publish_year">Year</label>
                            <input type="number" id="publish_year" name="publish_year" class="form-control<?= invalid($errors, 'publish_year') ?>" value="<?= e($val('publish_year')) ?>" min="1450" max="<?= (int) date('Y') + 1 ?>">
                            <?= field_error($errors, 'publish_year') ?: '<div class="invalid-feedback">A year between 1450 and ' . ((int) date('Y') + 1) . '.</div>' ?>
                        </div>
                        <div class="form-group col-6 col-md-3">
                            <label for="pages">Pages</label>
                            <input type="number" id="pages" name="pages" class="form-control<?= invalid($errors, 'pages') ?>" value="<?= e($val('pages')) ?>" min="1" max="20000">
                            <?= field_error($errors, 'pages') ?: '<div class="invalid-feedback">A positive number.</div>' ?>
                        </div>
                        <div class="form-group col-6 col-md-3">
                            <label for="language">Language</label>
                            <input type="text" id="language" name="language" class="form-control<?= invalid($errors, 'language') ?>" value="<?= e($val('language', 'English')) ?>" maxlength="40">
                            <?= field_error($errors, 'language') ?>
                        </div>
                        <div class="form-group col-6 col-md-3">
                            <label for="shelf_location">Shelf</label>
                            <input type="text" id="shelf_location" name="shelf_location" class="form-control<?= invalid($errors, 'shelf_location') ?>" value="<?= e($val('shelf_location')) ?>" maxlength="30" placeholder="SE-A1">
                            <?= field_error($errors, 'shelf_location') ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="5" class="form-control<?= invalid($errors, 'description') ?>" maxlength="3000" data-counter="#description-counter"><?= e($val('description')) ?></textarea>
                        <?= field_error($errors, 'description') ?>
                        <small id="description-counter" class="form-text text-muted text-right">0 / 3000</small>
                    </div>
                    <?php if ($action === 'add'): ?>
                        <div class="form-group">
                            <label for="copies">Number of copies to add now <span class="text-danger">*</span></label>
                            <input type="number" id="copies" name="copies" class="form-control<?= invalid($errors, 'copies') ?>" style="max-width:140px" value="<?= e(old('copies', '1')) ?>" min="0" max="20" required>
                            <?= field_error($errors, 'copies') ?: '<div class="invalid-feedback">Between 0 and 20.</div>' ?>
                            <small class="form-text text-muted">Barcodes are created automatically. You can add more later.</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <label for="cover" class="d-block">Cover image</label>
                    <div class="cover-preview mb-2">
                        <?php if ($book): ?><?= book_cover($book, 'md') ?><?php else: ?><div class="book-cover book-cover-md book-cover-placeholder" style="--hue:200"><span>No cover yet</span></div><?php endif; ?>
                        <img id="cover-preview" class="book-cover book-cover-md d-none" alt="Preview of the new cover">
                    </div>
                    <div class="custom-file">
                        <input type="file" id="cover" name="cover" class="custom-file-input<?= invalid($errors, 'cover') ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#cover-preview" data-max-size="<?= COVER_MAX_SIZE ?>">
                        <label class="custom-file-label" for="cover">Choose an image...</label>
                        <?= field_error($errors, 'cover') ?>
                    </div>
                    <small class="form-text text-muted">JPG, PNG, WEBP or GIF, up to <?= COVER_MAX_SIZE / 1024 / 1024 ?> MB.</small>
                    <?php if ($book && $book['cover']): ?>
                        <div class="custom-control custom-checkbox mt-2">
                            <input type="checkbox" class="custom-control-input" id="remove_cover" name="remove_cover" value="1">
                            <label class="custom-control-label" for="remove_cover">Remove the current cover</label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white">
            <button type="submit" class="btn btn-primary"><?= $action === 'add' ? 'Add the book' : 'Save changes' ?></button>
            <a href="<?= url('admin/manage_books.php') ?>" class="btn btn-link">Cancel</a>
            <?php if ($book): ?><a href="<?= url('admin/manage_copies.php?book_id=' . (int) $book['id']) ?>" class="btn btn-outline-secondary float-right">Manage copies</a><?php endif; ?>
        </div>
    </form>

<?php else: ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="page-title mb-0">Books</h1>
        <a href="<?= url('admin/manage_books.php?action=add') ?>" class="btn btn-primary">Add a book</a>
    </div>
    <form method="get" class="form-inline mb-3 admin-filter">
        <label class="sr-only" for="q">Search</label>
        <input type="search" id="q" name="q" class="form-control mr-2 mb-2" placeholder="Title, author or ISBN" value="<?= e($filters['q']) ?>">
        <label class="sr-only" for="category">Category</label>
        <select id="category" name="category" class="custom-select mr-2 mb-2">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $filters['category']) ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary mb-2" type="submit">Filter</button>
        <?php if ($filters['q'] !== '' || $filters['category']): ?><a href="<?= url('admin/manage_books.php') ?>" class="btn btn-link mb-2">Clear</a><?php endif; ?>
    </form>
    <div class="card table-card mb-3">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr><th></th><th>Title</th><th>Category</th><th>ISBN</th><th>Copies</th><th>Borrowed</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td style="width:56px"><?= book_cover($row, 'xs') ?></td>
                        <td><a href="<?= url('details.php?id=' . (int) $row['id']) ?>" class="font-weight-bold text-reset"><?= e($row['title']) ?></a><div class="small text-muted"><?= e($row['author']) ?></div></td>
                        <td class="small"><?= e($row['category_name']) ?></td>
                        <td class="small text-monospace"><?= e($row['isbn']) ?></td>
                        <td><span class="badge badge-<?= (int) $row['available_copies'] > 0 ? 'success' : 'secondary' ?>"><?= (int) $row['available_copies'] ?> / <?= (int) $row['total_copies'] ?></span></td>
                        <td class="small"><?= (int) $row['times_borrowed'] ?>&times;</td>
                        <td class="text-right text-nowrap">
                            <a href="<?= url('admin/manage_copies.php?book_id=' . (int) $row['id']) ?>" class="btn btn-sm btn-outline-secondary">Copies</a>
                            <a href="<?= url('admin/manage_books.php?action=edit&id=' . (int) $row['id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" action="<?= url('admin/manage_books.php') ?>" class="d-inline" data-confirm="Delete &quot;<?= e($row['title']) ?>&quot; and all its copies? This cannot be undone.">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No books found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center">
        <span class="small text-muted"><?= e($paginator->summary()) ?></span>
        <?= $paginator->render() ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
