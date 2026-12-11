<?php
/**
 * layout/footer.php - closes the layout opened by layout/header.php and loads
 * the scripts. View::render() includes it after the page template.
 */
?>
<?php if ($adminArea): ?>
        </main>
    </div>
</div>
<?php else: ?>
    </div>
</main>
<?php endif; ?>

<footer class="site-footer mt-auto">
    <div class="container<?= $adminArea ? '-fluid px-lg-4' : '' ?>">
        <div class="row">
            <div class="col-md-5 mb-3">
                <h2 class="h6 text-white"><?= e(APP_FULL_NAME) ?></h2>
                <p class="small mb-0">Search the catalogue, book a copy online, pick it up at the desk and follow your return dates. SW302 Web Engineering project.</p>
            </div>
            <div class="col-md-4 mb-3">
                <h2 class="h6 text-white">Library rules</h2>
                <ul class="list-unstyled small mb-0">
                    <li>Loan period: <?= e(implode(', ', LOAN_PERIODS)) ?> days</li>
                    <li>Up to <?= MAX_ACTIVE_LOANS ?> books at a time</li>
                    <li>Late fine: <?= money(FINE_PER_DAY) ?> per day</li>
                </ul>
            </div>
            <div class="col-md-3 mb-3">
                <h2 class="h6 text-white">Links</h2>
                <ul class="list-unstyled small mb-0">
                    <li><a href="<?= url('list.php') ?>">Catalogue</a></li>
                    <li><a href="<?= url('about.php') ?>">About the library</a></li>
                    <li><a href="<?= url('contact.php') ?>">Contact us</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom small">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Egyptian Russian University &middot; Faculty of Artificial Intelligence</div>
    </div>
</footer>

<script src="<?= asset('vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/ajax.js') ?>"></script>
</body>
</html>
