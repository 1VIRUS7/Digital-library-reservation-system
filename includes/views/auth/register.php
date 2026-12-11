<?php
/**
 * View of register.php (controller: AuthController::register()).
 * It only shows the data it gets from the controller:
 * $errors.
 */
?>
<div class="row justify-content-center">
    <div class="col-md-9 col-lg-7">
        <div class="card auth-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-1">Create a reader account</h1>
                <p class="text-muted mb-4">With an account you can book books online and follow your return dates.</p>

                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">Please fix the <?= plural(count($errors), 'error') ?> below.</div>
                <?php endif; ?>

                <form method="post" action="<?= url('register.php') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="name">Full name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control<?= invalid($errors, 'name') ?>" id="name" name="name" value="<?= e(old('name')) ?>" required minlength="3" maxlength="100" autocomplete="name">
                            <?= field_error($errors, 'name') ?: '<div class="invalid-feedback">Please enter your full name (3 characters or more).</div>' ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150" autocomplete="email"
                                   data-check-url="<?= url('ajax/check_email.php') ?>" aria-describedby="email-check">
                            <?= field_error($errors, 'email') ?: '<div class="invalid-feedback">Please enter a valid email.</div>' ?>
                            <small id="email-check" class="form-text" aria-live="polite"></small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="student_no">Student number</label>
                            <input type="text" class="form-control<?= invalid($errors, 'student_no') ?>" id="student_no" name="student_no" value="<?= e(old('student_no')) ?>" maxlength="20" pattern="[0-9]{5,20}" inputmode="numeric">
                            <?= field_error($errors, 'student_no') ?: '<div class="invalid-feedback">Digits only (5 to 20).</div>' ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="phone">Phone</label>
                            <input type="tel" class="form-control<?= invalid($errors, 'phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="15" pattern="\+?[0-9 ]{7,15}" autocomplete="tel">
                            <?= field_error($errors, 'phone') ?: '<div class="invalid-feedback">7 to 15 digits.</div>' ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="password">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password" required minlength="8" autocomplete="new-password" data-strength="#password-strength">
                                <div class="input-group-append"><button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="#password">Show</button></div>
                                <?= field_error($errors, 'password') ?: '<div class="invalid-feedback">At least 8 characters with a letter and a number.</div>' ?>
                            </div>
                            <small id="password-strength" class="form-text text-muted">At least 8 characters with a letter and a number.</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="password_confirm">Confirm password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control<?= invalid($errors, 'password_confirm') ?>" id="password_confirm" name="password_confirm" required data-match="#password" autocomplete="new-password">
                            <?= field_error($errors, 'password_confirm') ?: '<div class="invalid-feedback">The two passwords must match.</div>' ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input<?= invalid($errors, 'terms') ?>" id="terms" name="terms" value="1" required <?= isset($_POST['terms']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="terms">I accept the library rules: return books on time (late fine <?= money(FINE_PER_DAY) ?> per day).</label>
                            <?= field_error($errors, 'terms') ?: '<div class="invalid-feedback">Please accept the library rules.</div>' ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">Create account</button>
                </form>
                <p class="text-center mt-4 mb-0 small">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
            </div>
        </div>
    </div>
</div>
