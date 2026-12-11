<?php
/**
 * list.php - the catalogue search: title / author / ISBN, category,
 * availability and sort, with a results table and paging.
 */
require_once __DIR__ . '/includes/init.php';

$filters = [
    'q'            => mb_substr(query('q'), 0, 100),
    'category'     => query_int('category'),
    'availability' => in_array(query('availability'), ['available', 'on_loan'], true) ? query('availability') : '',
    'sort'         => array_key_exists(query('sort'), Book::SORTS) ? query('sort') : 'title',
];

$bookModel  = new Book();
$categories = (new Category())->options();

// First count, then fetch only the rows of the current page.
[, $total]   = $bookModel->search($filters, 1, 0);
$paginator   = new Paginator($total, PER_PAGE, query_int('page', 1));
[$books]     = $bookModel->search($filters, $paginator->perPage, $paginator->offset());

$hasFilters = $filters['q'] !== '' || $filters['category'] || $filters['availability'] !== '';

$pageTitle = 'Catalogue';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title mb-1">Catalogue</h1>
        <p class="text-muted mb-0">Search by title, author or ISBN, then open a book to borrow or reserve it.</p>
    </div>
</div>

<form method="get" action="<?= url('list.php') ?>" class="card filter-card mb-4" role="search">
    <div class="card-body">
        <div class="form-row align-items-end">
            <div class="form-group col-lg-4 col-md-6 mb-lg-0">
                <label for="q" class="small font-weight-bold">Title, author or ISBN</label>
                <input type="search" id="q" name="q" class="form-control js-suggest" value="<?= e($filters['q']) ?>" placeholder="e.g. Clean Code" maxlength="100" autocomplete="off" list="suggest-list">
                <datalist id="suggest-list"></datalist>
            </div>
            <div class="form-group col-lg-3 col-md-6 mb-lg-0">
                <label for="category" class="small font-weight-bold">Category</label>
                <select id="category" name="category" class="custom-select">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"<?= selected($cat['id'], $filters['category']) ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-lg-2 col-md-4 mb-lg-0">
                <label for="availability" class="small font-weight-bold">Status</label>
                <select id="availability" name="availability" class="custom-select">
                    <option value="">Any</option>
                    <option value="available"<?= selected('available', $filters['availability']) ?>>Available now</option>
                    <option value="on_loan"<?= selected('on_loan', $filters['availability']) ?>>On loan</option>
                </select>
            </div>
            <div class="form-group col-lg-2 col-md-4 mb-lg-0">
                <label for="sort" class="small font-weight-bold">Sort by</label>
                <select id="sort" name="sort" class="custom-select">
                    <?php foreach (Book::SORTS as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= selected($key, $filters['sort']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-lg-1 col-md-4 mb-0">
                <button type="submit" class="btn btn-primary btn-block">Search</button>
            </div>
        </div>
    </div>
</form>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted" aria-live="polite">
        <?= e($paginator->summary()) ?><?= $filters['q'] !== '' ? ' for "<strong>' . e($filters['q']) . '</strong>"' : '' ?>
    </div>
    <?php if ($hasFilters): ?>
        <a href="<?= url('list.php') ?>" class="small">Clear the filters</a>
    <?php endif; ?>
</div>

<?php if (!$books): ?>
    <div class="empty-state card">
        <div class="card-body text-center py-5">
            <h2 class="h5">No books match your search</h2>
            <p class="text-muted">Try another word, or remove the category and status filters.</p>
            <a href="<?= url('list.php') ?>" class="btn btn-outline-primary">Show all books</a>
        </div>
    </div>
<?php else: ?>
    <div class="card table-card mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 results-table">
                <thead class="thead-light">
                    <tr>
                        <th scope="col" style="width:70px"><span class="sr-only">Cover</span></th>
                        <th scope="col">Title &amp; author</th>
                        <th scope="col" class="d-none d-md-table-cell">Category</th>
                        <th scope="col" class="d-none d-lg-table-cell">ISBN</th>
                        <th scope="col" class="d-none d-lg-table-cell">Shelf</th>
                        <th scope="col">Copies</th>
                        <th scope="col"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($books as $book): $available = (int) $book['available_copies']; ?>
                    <tr>
                        <td><a href="<?= url('details.php?id=' . (int) $book['id']) ?>" tabindex="-1" aria-hidden="true"><?= book_cover($book, 'xs') ?></a></td>
                        <td>
                            <a href="<?= url('details.php?id=' . (int) $book['id']) ?>" class="font-weight-bold text-reset"><?= e($book['title']) ?></a>
                            <div class="small text-muted"><?= e($book['author']) ?><?= $book['publish_year'] ? ' &middot; ' . (int) $book['publish_year'] : '' ?></div>
                        </td>
                        <td class="d-none d-md-table-cell"><span class="badge badge-light border"><?= e($book['category_name']) ?></span></td>
                        <td class="d-none d-lg-table-cell small text-monospace"><?= e($book['isbn']) ?></td>
                        <td class="d-none d-lg-table-cell small"><?= e($book['shelf_location'] ?? '-') ?></td>
                        <td>
                            <?php if ($available > 0): ?>
                                <span class="badge badge-success"><?= $available ?> of <?= (int) $book['total_copies'] ?> available</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">On loan (<?= (int) $book['total_copies'] ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <a href="<?= url('details.php?id=' . (int) $book['id']) ?>" class="btn btn-sm <?= $available > 0 ? 'btn-primary' : 'btn-outline-primary' ?>">
                                <?= $available > 0 ? 'Borrow' : 'Reserve' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= $paginator->render() ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
