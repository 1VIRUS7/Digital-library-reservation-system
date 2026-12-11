<?php
/**
 * index.php - the home page: search box, numbers, categories,
 * new books and the most borrowed books. Everything comes from the database.
 */
require_once __DIR__ . '/includes/init.php';

$bookModel  = new Book();
$totals     = $bookModel->totals();
$categories = (new Category())->allWithCounts();
$latest     = $bookModel->latest(4);
$popular    = $bookModel->popular(4);
$readers    = (new User())->countByRole('reader');

// A small summary for a logged-in reader.
$myCurrent = $myLate = 0;
if ($currentUser && $currentUser['role'] === 'reader') {
    $loanModel = new Loan();
    $myCurrent = $loanModel->currentCount((int) $currentUser['id']);
    $myLate    = $loanModel->overdueCount((int) $currentUser['id']);
}

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero mb-5">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-4 mb-lg-0">
            <p class="hero-kicker mb-2">University library &middot; open online 24/7</p>
            <h1 class="hero-title">Find a book, book it online,<br class="d-none d-lg-inline"> pick it up at the desk.</h1>
            <p class="hero-text">Search <?= (int) $totals['books'] ?> titles, see which copies are on the shelf right now,
                and follow your return dates so you never pay a late fine.</p>
            <form action="<?= url('list.php') ?>" method="get" class="hero-search" role="search">
                <div class="input-group input-group-lg">
                    <label for="hero-q" class="sr-only">Title, author or ISBN</label>
                    <input type="search" id="hero-q" name="q" class="form-control js-suggest" placeholder="Title, author or ISBN" autocomplete="off" list="suggest-list">
                    <div class="input-group-append">
                        <button class="btn btn-accent px-4" type="submit">Search</button>
                    </div>
                </div>
                <datalist id="suggest-list"></datalist>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="row hero-stats text-center">
                <div class="col-6 mb-3"><div class="stat-box"><div class="stat-number"><?= (int) $totals['books'] ?></div><div class="stat-label">Titles</div></div></div>
                <div class="col-6 mb-3"><div class="stat-box"><div class="stat-number"><?= (int) $totals['copies'] ?></div><div class="stat-label">Copies</div></div></div>
                <div class="col-6"><div class="stat-box"><div class="stat-number"><?= (int) $totals['available'] ?></div><div class="stat-label">On the shelf now</div></div></div>
                <div class="col-6"><div class="stat-box"><div class="stat-number"><?= (int) $readers ?></div><div class="stat-label">Readers</div></div></div>
            </div>
        </div>
    </div>
</section>

<?php if ($currentUser && $currentUser['role'] === 'reader'): ?>
    <div class="alert <?= $myLate ? 'alert-danger' : 'alert-light border' ?> d-flex flex-wrap justify-content-between align-items-center mb-5">
        <span>
            Welcome back, <strong><?= e($currentUser['name']) ?></strong>.
            You have <?= plural($myCurrent, 'book') ?> booked or borrowed<?= $myLate ? ', and <strong>' . plural($myLate, 'book') . ' late</strong>' : '' ?>.
        </span>
        <a href="<?= url('my.php') ?>" class="btn btn-sm <?= $myLate ? 'btn-danger' : 'btn-primary' ?>">Open my loans</a>
    </div>
<?php elseif ($currentUser): ?>
    <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center mb-5">
        <span>You are signed in as <strong><?= e(ucfirst($currentUser['role'])) ?></strong>.</span>
        <a href="<?= url('admin/index.php') ?>" class="btn btn-sm btn-primary">Open the library panel</a>
    </div>
<?php endif; ?>

<section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
        <h2 class="section-title mb-0">Browse by category</h2>
        <a href="<?= url('list.php') ?>" class="small">See the whole catalogue &rarr;</a>
    </div>
    <div class="category-chips">
        <?php foreach ($categories as $cat): ?>
            <a class="category-chip" href="<?= url('list.php?category=' . (int) $cat['id']) ?>">
                <?= e($cat['name']) ?> <span class="badge badge-light ml-1"><?= (int) $cat['book_count'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
        <h2 class="section-title mb-0">New on the shelves</h2>
        <a href="<?= url('list.php?sort=newest') ?>" class="small">All new books &rarr;</a>
    </div>
    <div class="row">
        <?php foreach ($latest as $book): ?>
            <div class="col-6 col-md-3 mb-4"><?php require __DIR__ . '/includes/book_card.php'; ?></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
        <h2 class="section-title mb-0">Most borrowed</h2>
        <a href="<?= url('list.php?sort=popular') ?>" class="small">See more &rarr;</a>
    </div>
    <div class="row">
        <?php foreach ($popular as $book): ?>
            <div class="col-6 col-md-3 mb-4"><?php require __DIR__ . '/includes/book_card.php'; ?></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="how-it-works mb-4">
    <h2 class="section-title mb-4">How it works</h2>
    <div class="row">
        <div class="col-md-3 mb-3"><div class="step"><span class="step-number">1</span><h3 class="h6">Search</h3><p class="small text-muted mb-0">Find a book by title, author, ISBN or category and see how many copies are free.</p></div></div>
        <div class="col-md-3 mb-3"><div class="step"><span class="step-number">2</span><h3 class="h6">Book online</h3><p class="small text-muted mb-0">Choose <?= e(implode(', ', LOAN_PERIODS)) ?> days. If no copy is free, join the waiting list.</p></div></div>
        <div class="col-md-3 mb-3"><div class="step"><span class="step-number">3</span><h3 class="h6">Pick it up</h3><p class="small text-muted mb-0">Show your booking code at the desk within <?= PICKUP_DAYS ?> days.</p></div></div>
        <div class="col-md-3 mb-3"><div class="step"><span class="step-number">4</span><h3 class="h6">Return on time</h3><p class="small text-muted mb-0">"My loans" shows green, yellow or red. A late day costs <?= money(FINE_PER_DAY) ?>.</p></div></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
