<?php
/**
 * View of list.php (controller: CatalogueController::index()).
 * It only shows the data it gets from the controller:
 * $books, $categories, $filters, $hasFilters, $paginator.
 * The results table is the partial catalogue_results, so Ajax can reload only that part.
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title mb-1">Catalogue</h1>
        <p class="text-muted mb-0">Search by title, author or ISBN, then open a book to borrow or reserve it.</p>
    </div>
</div>

<form method="get" action="<?= url('list.php') ?>" class="card filter-card mb-4 js-live-search" role="search"
      data-ajax-url="<?= url('ajax/catalogue.php') ?>" data-target="#catalogue-results">
    <div class="card-body">
        <div class="form-row align-items-end">
            <div class="form-group col-lg-3 col-md-6 mb-lg-0">
                <label for="q" class="small font-weight-bold">Title, author, series or ISBN</label>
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
            <div class="form-group col-lg-2 col-md-4 mb-0">
                <button type="submit" class="btn btn-primary btn-block">Search</button>
            </div>
        </div>
    </div>
</form>

<div id="catalogue-results" aria-live="polite">
    <?php View::partial('catalogue_results', compact('filters', 'paginator', 'books', 'hasFilters')); ?>
</div>
