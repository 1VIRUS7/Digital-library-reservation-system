<?php
/**
 * contact.php - the contact form. Messages are saved in the database
 * and the librarian reads them in the panel (no real email is sent).
 */
require_once __DIR__ . '/includes/init.php';

$errors = [];
if (is_post()) {
    Csrf::check();
    $v = new Validator($_POST);
    $v->required('name', 'Name')->minLength('name', 3, 'Name')->maxLength('name', 100, 'Name')
      ->required('email', 'Email')->email('email')->maxLength('email', 150, 'Email')
      ->required('subject', 'Subject')->minLength('subject', 3, 'Subject')->maxLength('subject', 150, 'Subject')
      ->required('body', 'Message')->minLength('body', 10, 'Message')->maxLength('body', 2000, 'Message');
    if (!$v->fails()) {
        (new Message())->create([
            'name' => $v->value('name'), 'email' => $v->value('email'),
            'subject' => $v->value('subject'), 'body' => $v->value('body'),
        ], Auth::id());
        Flash::success('Thank you! Your message was sent to the library team.');
        redirect('contact.php');
    }
    $errors = $v->errors();
}

$pageTitle = 'Contact';
require __DIR__ . '/includes/header.php';
?>
<div class="row">
    <div class="col-lg-7 mb-4">
        <h1 class="page-title">Contact the library</h1>
        <p class="text-muted">A question about a book, a fine or the opening hours? Send us a message.</p>
        <div class="card form-card">
            <div class="card-body p-4">
                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">Please fix the <?= plural(count($errors), 'error') ?> below.</div>
                <?php endif; ?>
                <form method="post" action="<?= url('contact.php') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="name">Name</label>
                            <input type="text" id="name" name="name" class="form-control<?= invalid($errors, 'name') ?>" value="<?= e(old('name', $currentUser['name'] ?? '')) ?>" required minlength="3" maxlength="100">
                            <?= field_error($errors, 'name') ?: '<div class="invalid-feedback">Please enter your name.</div>' ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control<?= invalid($errors, 'email') ?>" value="<?= e(old('email', $currentUser['email'] ?? '')) ?>" required maxlength="150">
                            <?= field_error($errors, 'email') ?: '<div class="invalid-feedback">Please enter a valid email.</div>' ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-control<?= invalid($errors, 'subject') ?>" value="<?= e(old('subject')) ?>" required minlength="3" maxlength="150">
                        <?= field_error($errors, 'subject') ?: '<div class="invalid-feedback">Please write a subject.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="body">Message</label>
                        <textarea id="body" name="body" rows="6" class="form-control<?= invalid($errors, 'body') ?>" required minlength="10" maxlength="2000" data-counter="#body-counter"><?= e(old('body')) ?></textarea>
                        <?= field_error($errors, 'body') ?: '<div class="invalid-feedback">Please write at least 10 characters.</div>' ?>
                        <small id="body-counter" class="form-text text-muted text-right">0 / 2000</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Send message</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mb-4">
        <div class="card contact-card mt-lg-5">
            <div class="card-body">
                <h2 class="h5">Visit us</h2>
                <p class="small mb-3">Central Library, Egyptian Russian University<br>Badr City, Cairo, Egypt</p>
                <h2 class="h6">Opening hours</h2>
                <p class="small mb-3">Sunday to Thursday, 9:00 - 17:00</p>
                <h2 class="h6">At the desk you can</h2>
                <ul class="small mb-0">
                    <li>collect the books you booked online (show your code)</li>
                    <li>return books and pay fines</li>
                    <li>ask the librarian to find a book for you</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
