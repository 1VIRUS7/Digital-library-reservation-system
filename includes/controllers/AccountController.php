<?php
/**
 * AccountController - "My account" (my.php): my loans with the colours,
 * my reservations, my fines and my profile.
 */
class AccountController extends Controller
{
    /**
     * my.php - "My account": my loans with colours (on time / close / late),
     * my reservations, my fines and my profile.
     * The delay and the fine are calculated by LoanPolicy.
     */
    public function index(): void
    {
        Auth::requireLogin();

        $userId      = (int) $this->user['id'];
        $tabs        = ['loans' => 'My loans', 'reservations' => 'Reservations', 'fines' => 'Fines', 'profile' => 'Profile'];
        $tab         = array_key_exists(query('tab'), $tabs) ? query('tab') : 'loans';
        $circulation = new Circulation();
        $userModel   = new User();
        $errors      = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';
            try {
                switch ($action) {
                    case 'renew':
                        $newDue = $circulation->renew(post_int('loan_id'), $userId);
                        Flash::success('Renewed. The new return date is ' . format_date($newDue, 'l d M Y') . '.');
                        redirect('my.php?tab=loans');
                        break;
                    case 'cancel_loan':
                        $circulation->cancelLoan(post_int('loan_id'), $userId, null, 'cancelled by the reader');
                        Flash::success('Your booking was cancelled and the copy went back to the shelf.');
                        redirect('my.php?tab=loans');
                        break;
                    case 'cancel_reservation':
                        $circulation->cancelReservation(post_int('reservation_id'), $userId);
                        Flash::success('You left the waiting list.');
                        redirect('my.php?tab=reservations');
                        break;
                    case 'profile':
                        $tab = 'profile';
                        $v = new Validator($_POST);
                        $v->required('name', 'Full name')->minLength('name', 3, 'Full name')->maxLength('name', 100, 'Full name')
                          ->phone('phone')->maxLength('student_no', 20, 'Student number');
                        if ($v->value('student_no') !== '') {
                            $v->check((bool) preg_match('/^[0-9]{5,20}$/', $v->value('student_no')), 'student_no', 'Student number must contain digits only.');
                        }
                        if (!$v->fails()) {
                            $userModel->updateProfile($userId, ['name' => $v->value('name'), 'phone' => $v->value('phone'), 'student_no' => $v->value('student_no')]);
                            Flash::success('Your profile was saved.');
                            redirect('my.php?tab=profile');
                        }
                        $errors = $v->errors();
                        break;
                    case 'password':
                        $tab = 'profile';
                        $v = new Validator($_POST);
                        $v->required('current_password', 'Current password')
                          ->required('new_password', 'New password')->password('new_password', 'New password')
                          ->required('new_password_confirm', 'Confirmation')->matches('new_password_confirm', 'new_password', 'Confirmation');
                        if (!$v->fails() && !$userModel->checkPassword($userId, (string) $_POST['current_password'])) {
                            $v->addError('current_password', 'The current password is wrong.');
                        }
                        if (!$v->fails()) {
                            $userModel->changePassword($userId, (string) $_POST['new_password']);
                            Flash::success('Your password was changed.');
                            redirect('my.php?tab=profile');
                        }
                        $errors = $v->errors();
                        break;
                    default:
                        Flash::error('Unknown action.');
                        redirect('my.php');
                }
            } catch (LibraryException $e) {
                Flash::error($e->getMessage());
                redirect('my.php?tab=' . ($action === 'cancel_reservation' ? 'reservations' : 'loans'));
            }
        }

        $loanModel    = new Loan();
        $current      = $loanModel->forUser($userId, true);
        $history      = $loanModel->forUser($userId, false);
        $reservations = (new Reservation())->forUser($userId);
        $fines        = (new Fine())->forUser($userId);
        $unpaid       = (new Fine())->unpaidTotal($userId);
        $user         = $userModel->find($userId);

        // Work out the colour, the delay and the fine so far for every active loan.
        $lateCount = 0;
        $lateFine  = 0.0;
        foreach ($current as &$loan) {
            $loan['due'] = $loan['status'] === 'active' ? LoanPolicy::describe($loan['due_date']) : null;
            if ($loan['due'] && $loan['due']['state'] === LoanPolicy::LATE) {
                $lateCount++;
                $lateFine += $loan['due']['fine'];
            }
        }
        unset($loan);
        $waitingCount = count(array_filter($reservations, function ($r) { return $r['status'] === 'waiting'; }));

        $pageTitle = $tabs[$tab];

        $this->render('account/my', compact(
            'current', 'errors', 'fines', 'history', 'lateCount', 'lateFine', 'reservations',
            'tab', 'tabs', 'unpaid', 'user', 'waitingCount', 'pageTitle'
        ));
    }

    /**
     * ajax/renew.php - (Ajax, POST) renews one of my loans by RENEW_DAYS days
     * and sends back the new return date and colour, so "My loans" changes
     * without reloading. The same rules as the normal form are used
     * (Circulation::renew), and the CSRF token is checked.
     */
    public function renew(): void
    {
        Auth::requireLogin();
        if (!is_post()) {
            abort(405, 'Use POST.');
        }
        Csrf::check();

        try {
            $newDue = (new Circulation())->renew(post_int('loan_id'), (int) $this->user['id']);
        } catch (LibraryException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $due = LoanPolicy::describe($newDue);
        $this->json([
            'ok'       => true,
            'message'  => 'Renewed. The new return date is ' . format_date($newDue, 'l d M Y') . '.',
            'due_date' => format_date($newDue, 'D d M Y'),
            'state'    => $due['state'],
            'color'    => $due['color'],
            'badge'    => $due['label'] . ': ' . $due['text'],
        ]);
    }
}
