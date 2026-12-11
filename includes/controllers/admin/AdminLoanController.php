<?php
/**
 * AdminLoanController - the loans: hand over, take back, new loan at the desk
 * (admin/manage_loans.php).
 */
class AdminLoanController extends AdminController
{
    /**
     * admin/manage_loans.php - all the loans of the library:
     *   hand over a booked book (pending -> active), take a book back
     *   (active -> returned, the fine is calculated), cancel a booking,
     *   and lend a book directly at the desk.
     */
    public function index(): void
    {
        $circulation = new Circulation();
        $loanModel   = new Loan();
        $staffId     = (int) $this->user['id'];
        $statusTabs  = ['' => 'All', 'pending' => 'Waiting for pickup', 'active' => 'Borrowed', 'overdue' => 'Late', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
        $status      = array_key_exists(query('status'), $statusTabs) ? query('status') : '';
        $q           = mb_substr(query('q'), 0, 100);
        $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
        $back        = 'admin/manage_loans.php' . ($queryString !== '' ? '?' . $queryString : '');   // keep the filters after an action
        $errors      = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';
            try {
                switch ($action) {
                    case 'issue':
                        $due = $circulation->issue(post_int('loan_id'), $staffId);
                        Flash::success('Book handed over. Return date: ' . format_date($due, 'l d M Y') . '.');
                        break;
                    case 'return':
                        $result = $circulation->returnLoan(post_int('loan_id'), $staffId);
                        $msg = $result['days_late'] > 0
                            ? sprintf('Book returned %d day(s) late. A fine of %s was recorded for %s.', $result['days_late'], money($result['fine']), $result['loan']['user_name'])
                            : 'Book returned on time. No fine.';
                        if ($result['next']) {
                            $msg .= ' The copy is now booked for ' . $result['next']['user_name'] . ' (next on the waiting list).';
                        }
                        Flash::success($msg);
                        break;
                    case 'cancel':
                        $circulation->cancelLoan(post_int('loan_id'), null, $staffId, 'cancelled by the library');
                        Flash::success('The booking was cancelled.');
                        break;
                    case 'desk':
                        $v = new Validator($_POST);
                        $v->required('user_id', 'Reader')->required('book_id', 'Book')
                          ->required('loan_days', 'Loan period')->in('loan_days', LOAN_PERIODS, 'loan period');
                        if ($v->fails()) {
                            $errors = $v->errors();
                            Flash::error('Please choose the reader, the book and the loan period.');
                            break;
                        }
                        $loanId = $circulation->deskLoan(post_int('user_id'), post_int('book_id'), (int) $v->value('loan_days'), $staffId);
                        $loan = $loanModel->findDetailed($loanId);
                        Flash::success(sprintf('%s: "%s" lent to %s. Return by %s.', $loan['code'], $loan['title'], $loan['user_name'], format_date($loan['due_date'], 'l d M Y')));
                        redirect('admin/manage_loans.php?status=active');
                        break;
                    default:
                        Flash::error('Unknown action.');
                }
            } catch (LibraryException $e) {
                Flash::error($e->getMessage());
            }
            redirect($back);
        }

        [, $total]  = $loanModel->search($status, $q, 1, 0);
        $paginator  = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
        [$rows]     = $loanModel->search($status, $q, $paginator->perPage, $paginator->offset());
        $readers    = (new User())->activeReaders();
        $freeBooks  = (new Book())->withAvailableCopies();

        $pageTitle = 'Loans';

        $this->render('admin/loans', compact(
            'back', 'freeBooks', 'paginator', 'q', 'readers', 'rows', 'status', 'statusTabs',
            'pageTitle'
        ));
    }
}
