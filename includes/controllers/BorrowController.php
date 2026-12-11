<?php
/**
 * BorrowController - borrowing / reserving a book (borrow.php) and the
 * confirmation with the booking code and the return date (confirmation.php).
 */
class BorrowController extends Controller
{
    /**
     * borrow.php?id= - the booking form.
     *  - a copy is free   -> choose the loan period and book it for pickup
     *  - no copy is free  -> join the waiting list (reservation)
     * The rules and the double-booking check are in the Circulation class.
     */
    public function create(): void
    {
        Auth::requireLogin();

        $id   = query_int('id');
        $book = $id > 0 ? (new Book())->findDetailed($id) : null;
        if (!$book) {
            abort(404, 'This book does not exist.');
        }

        $circulation = new Circulation();
        $userId      = (int) $this->user['id'];
        $available   = (int) $book['available_copies'];
        $mode        = $available > 0 ? 'borrow' : 'reserve';
        $errors      = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';
            try {
                if ($action === 'borrow') {
                    $v = new Validator($_POST);
                    $v->required('loan_days', 'Loan period')->in('loan_days', LOAN_PERIODS, 'loan period');
                    if ($v->fails()) {
                        $errors = $v->errors();
                    } else {
                        $loanId = $circulation->borrow($userId, $id, (int) $v->value('loan_days'));
                        Flash::success('Your booking is confirmed. Pick the book up within ' . PICKUP_DAYS . ' days.');
                        redirect('confirmation.php?loan=' . $loanId);
                    }
                } elseif ($action === 'reserve') {
                    $resId = $circulation->reserve($userId, $id);
                    Flash::success('You joined the waiting list.');
                    redirect('confirmation.php?reservation=' . $resId);
                } else {
                    $errors['form'] = 'Unknown action.';
                }
            } catch (LibraryException $e) {
                $errors['form'] = $e->getMessage();
                // The availability may have changed while the user was on the page.
                $book      = (new Book())->findDetailed($id);
                $available = (int) $book['available_copies'];
                $mode      = $available > 0 ? 'borrow' : 'reserve';
            }
        }

        $blocker     = $mode === 'borrow' ? $circulation->borrowBlocker($userId, $id) : $circulation->reserveBlocker($userId, $id);
        $waiting     = (new Reservation())->waitingCount($id);
        $chosenDays  = (int) old('loan_days', (string) DEFAULT_LOAN_DAYS);

        $pageTitle = $mode === 'borrow' ? 'Borrow a book' : 'Reserve a book';

        $this->render('borrow/form', compact(
            'available', 'blocker', 'book', 'chosenDays', 'errors', 'id', 'mode', 'waiting',
            'pageTitle'
        ));
    }

    /**
     * confirmation.php?loan=ID or ?reservation=ID - the booking confirmation:
     * a summary, the booking code and the return date. It can be printed.
     */
    public function confirmation(): void
    {
        Auth::requireLogin();

        $loanId = query_int('loan');
        $resId  = query_int('reservation');
        $loan = $reservation = null;

        if ($loanId > 0) {
            $loan = (new Loan())->findDetailed($loanId);
            if (!$loan || ((int) $loan['user_id'] !== (int) $this->user['id'] && !Auth::isStaff())) {
                abort(404, 'This booking does not exist.');
            }
        } elseif ($resId > 0) {
            $reservation = (new Reservation())->findDetailed($resId);
            if (!$reservation || ((int) $reservation['user_id'] !== (int) $this->user['id'] && !Auth::isStaff())) {
                abort(404, 'This reservation does not exist.');
            }
        } else {
            abort(404, 'Nothing to show.');
        }

        $pageTitle = $loan ? 'Booking ' . $loan['code'] : 'Reservation ' . $reservation['code'];

        $this->render('borrow/confirmation', compact('loan', 'reservation', 'pageTitle'));
    }
}
