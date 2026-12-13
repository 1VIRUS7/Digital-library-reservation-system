<?php
/**
 * partials/catalogue_results.php - the results of a catalogue search: the
 * summary line, the results table and the page links.
 * Shown inside catalogue/list.php, and sent alone as HTML to the Ajax
 * live search (CatalogueController::results).
 * Needs $filters, $paginator, $books, $hasFilters.
 */
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted">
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
                            <?php if ($book['series']): ?><span class="badge badge-series mt-1"><?= e($book['series']) ?><?= $book['series_no'] ? ' &middot; Book ' . (int) $book['series_no'] : '' ?></span><?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell"><span class="badge badge-light border"><?= e($book['category_name']) ?></span></td>
                        <td class="d-none d-lg-table-cell small text-monospace"><?= e($book['isbn']) ?></td>
                        <td class="d-none d-lg-table-cell small text-nowrap"><?= e($book['shelf_location'] ?? '-') ?></td>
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
