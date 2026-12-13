<?php
/**
 * partials/featured_shelf.php - the front row of the home page: the featured
 * series (A Song of Ice and Fire, Harry Potter, The Hobbit, Dune, Silo ...).
 * Shown with View::partial('featured_shelf', ['featuredGroups' => $groups]),
 * $groups = [series name => [book rows from Book::featured()]].
 *
 * Without JavaScript it is a row of covers you can scroll. assets/js/main.js
 * (part 10) adds the series buttons (show one series) and the arrow buttons.
 */
$total = array_sum(array_map('count', $featuredGroups));
$slug = function (string $name): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
};
?>
<section class="featured mb-5" aria-labelledby="featured-title">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
        <div class="mr-3">
            <p class="featured-kicker mb-1">Front row</p>
            <h2 class="section-title mb-1" id="featured-title">Featured series</h2>
            <p class="text-muted small mb-0">The books behind Game of Thrones, the Harry Potter films, Dune and Silo. <?= $total ?> books, all on the shelf.</p>
        </div>
        <div class="featured-arrows d-none d-md-flex mt-2" aria-hidden="true">
            <button type="button" class="btn btn-icon js-shelf-prev" tabindex="-1" title="Scroll left">&#8249;</button>
            <button type="button" class="btn btn-icon js-shelf-next" tabindex="-1" title="Scroll right">&#8250;</button>
        </div>
    </div>

    <div class="series-pills mb-3" role="group" aria-label="Show one series">
        <button type="button" class="series-pill is-active js-series-pill" data-series="all" aria-pressed="true">All <span><?= $total ?></span></button>
        <?php foreach ($featuredGroups as $name => $books): ?>
            <button type="button" class="series-pill js-series-pill" data-series="<?= e($slug($name)) ?>" aria-pressed="false">
                <?= e($name) ?><?php if (count($books) > 1): ?> <span><?= count($books) ?></span><?php endif; ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="shelf js-shelf" tabindex="0" aria-label="Featured books, scroll sideways">
        <?php foreach ($featuredGroups as $name => $books): ?>
            <?php foreach ($books as $book): ?>
                <?php $free = (int) $book['available_copies']; ?>
                <article class="shelf-item" data-series="<?= e($slug($name)) ?>">
                    <a href="<?= url('details.php?id=' . (int) $book['id']) ?>" class="shelf-link">
                        <div class="shelf-cover">
                            <?= book_cover($book) ?>
                            <?php if ($book['series_no'] && count($books) > 1): ?><span class="shelf-no" aria-hidden="true"><?= (int) $book['series_no'] ?></span><?php endif; ?>
                        </div>
                        <div class="shelf-series"><?= e($name) ?><?= $book['series_no'] && count($books) > 1 ? ' &middot; Book ' . (int) $book['series_no'] : '' ?></div>
                        <h3 class="shelf-title"><?= e($book['title']) ?></h3>
                        <div class="shelf-meta">
                            <span class="dot <?= $free > 0 ? 'dot-ok' : 'dot-out' ?>" aria-hidden="true"></span>
                            <?= $free > 0 ? $free . ' of ' . (int) $book['total_copies'] . ' free' : 'All on loan' ?>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</section>
