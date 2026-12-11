<?php
/**
 * AuthController - log in (login.php), create an account (register.php)
 * and log out (logout.php).
 */
class AuthController extends Controller
{
    /**
     * login.php - log in with email + password (password_verify).
     */
    public function login(): void
    {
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

        $this->render('auth/login', compact('errors', 'pageTitle'));
    }

    /**
     * register.php - a new reader creates an account. The password is hashed with password_hash().
     */
    public function register(): void
    {
        if (Auth::check()) {
            redirect('my.php');
        }

        $errors = [];
        if (is_post()) {
            Csrf::check();
            $users = new User();
            $v = new Validator($_POST);
            $v->required('name', 'Full name')->minLength('name', 3, 'Full name')->maxLength('name', 100, 'Full name')
              ->required('email', 'Email')->email('email')->maxLength('email', 150, 'Email')
              ->maxLength('student_no', 20, 'Student number')
              ->phone('phone')
              ->required('password', 'Password')->password('password')
              ->required('password_confirm', 'Password confirmation')->matches('password_confirm', 'password', 'Password confirmation')
              ->check(isset($_POST['terms']), 'terms', 'Please accept the library rules.');
            if ($v->value('student_no') !== '') {
                $v->check((bool) preg_match('/^[0-9]{5,20}$/', $v->value('student_no')), 'student_no', 'Student number must contain digits only.');
            }
            if (!$v->fails() && $users->emailExists($v->value('email'))) {
                $v->addError('email', 'An account with this email already exists. Try logging in.');
            }

            if (!$v->fails()) {
                $id = $users->create([
                    'name'       => $v->value('name'),
                    'email'      => $v->value('email'),
                    'password'   => (string) $_POST['password'],
                    'phone'      => $v->value('phone'),
                    'student_no' => $v->value('student_no'),
                    'role'       => 'reader',
                ]);
                (new ActivityLog())->add($id, 'register', 'New reader account: ' . $v->value('email'));
                Auth::login($users->find($id));
                Flash::success('Your account is ready. Welcome to the library!');
                redirect('list.php');
            }
            $errors = $v->errors();
        }

        $pageTitle = 'Create account';

        $this->render('auth/register', compact('errors', 'pageTitle'));
    }

    /**
     * logout.php - ends the session (POST only, protected by the CSRF token).
     */
    public function logout(): void
    {
        if (!is_post()) {
            redirect('index.php');
        }
        Csrf::check();
        Auth::logout();

        session_start();
        Flash::info('You have been logged out. See you soon!');
        redirect('index.php');
    }

    /**
     * ajax/check_email.php?email= - (Ajax) tells the register form, while the
     * reader is typing, whether the email is valid and still free.
     * The register form checks it again on the server when it is sent.
     */
    public function checkEmail(): void
    {
        $email = mb_strtolower(trim(query('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['ok' => true, 'valid' => false, 'available' => false, 'message' => 'This is not a valid email yet.']);
        }
        $taken = (new User())->emailExists($email);
        $this->json([
            'ok'        => true,
            'valid'     => true,
            'available' => !$taken,
            'message'   => $taken ? 'An account with this email already exists. Log in instead?' : 'Good, this email is free.',
        ]);
    }
}
