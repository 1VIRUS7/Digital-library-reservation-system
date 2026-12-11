<?php /* errors/error.php - the error page (403, 404 ...), shown by abort() in functions.php */ ?>
<div class="row justify-content-center my-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="error-code"><?= (int) $errorCode ?></div>
        <h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
        <p class="text-muted mb-4"><?= e($errorText) ?></p>
        <a href="<?= url('index.php') ?>" class="btn btn-primary">Go to the home page</a>
        <a href="<?= url('list.php') ?>" class="btn btn-outline-secondary ml-2">Search the catalogue</a>
    </div>
</div>
