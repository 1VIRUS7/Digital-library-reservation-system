<?php
/**
 * partials/book_card.php - one book as a card (home page and book page).
 * Shown with View::partial('book_card', ['book' => $book]),
 * $book is a row from Book::latest / popular / related.
 */
$available = (int) $book['available_copies'];
?>
<div class="card book-card h-100">
    <a href="<?= url('details.php?id=' . (int) $book['id']) ?>" class="book-card-cover" tabindex="-1" aria-hidden="true">
        <?= book_cover($book) ?>
    </a>
    <div class="card-body d-flex flex-column">
        <div class="small text-muted mb-1"><?= e($book['category_name']) ?></div>
        <h3 class="h6 card-title mb-1">
            <a href="<?= url('details.php?id=' . (int) $book['id']) ?>" class="stretched-link text-reset"><?= e($book['title']) ?></a>
        </h3>
        <div class="small text-muted mb-2 text-truncate"><?= e($book['author']) ?></div>
        <div class="mt-auto">
            <?php if ($available > 0): ?>
                <span class="badge badge-success"><?= $available ?> of <?= (int) $book['total_copies'] ?> available</span>
            <?php else: ?>
                <span class="badge badge-secondary">All copies on loan</span>
            <?php endif; ?>
        </div>
    </div>
</div>
