<?php
/**
 * login.php - log in with email + password (password_verify).
 */
require_once __DIR__ . '/includes/init.php';

if (Auth::check()) {
    redirect(after_login_target(Auth::user()));
}

$errors = [];
if (is_post()) {
    Csrf::check();
    $v = new Validator($_POST);
    $v->required('email', 'Email')->email('email')
      ->required('password', 'Password');

    if (!$v->fails()) {
        $error = Auth::attempt($v->value('email'), (string) ($_POST['password'] ?? ''));
        if ($error === null) {
            $user = Auth::user();
            Flash::success('Welcome back, ' . $user['name'] . '!');
            redirect(after_login_target($user));
        }
        $errors['login'] = $error;
    } else {
        $errors = $v->errors();
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card auth-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-1">Log in</h1>
                <p class="text-muted mb-4">Use your library account to borrow and reserve books.</p>

                <?php if (isset($errors['login'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['login']) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= url('login.php') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email"
                               value="<?= e(old('email')) ?>" required maxlength="150" autocomplete="email" autofocus>
                        <?= field_error($errors, 'email') ?: '<div class="invalid-feedback">Please enter a valid email.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password"
                                   required autocomplete="current-password">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="#password">Show</button>
                            </div>
                            <?= field_error($errors, 'password') ?: '<div class="invalid-feedback">Please enter your password.</div>' ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Log in</button>
                </form>
                <p class="text-center mt-4 mb-0 small">No account yet? <a href="<?= url('register.php') ?>">Create one</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
