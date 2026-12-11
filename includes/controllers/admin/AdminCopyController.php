<?php
/**
 * AdminCopyController - the copies of one book (admin/manage_copies.php).
 */
class AdminCopyController extends AdminController
{
    /**
     * admin/manage_copies.php?book_id= - the physical copies of one book:
     * add copies, change their status (available / maintenance / lost),
     * edit the condition note and delete copies that were never borrowed.
     */
    public function index(): void
    {
        $bookId = query_int('book_id');
        $book   = $bookId > 0 ? (new Book())->findDetailed($bookId) : null;
        if (!$book) {
            abort(404, 'This book does not exist.');
        }

        $copies      = new BookCopy();
        $circulation = new Circulation();
        $staffId     = (int) $this->user['id'];
        $self        = 'admin/manage_copies.php?book_id=' . $bookId;
        $errors      = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';
            try {
                if ($action === 'add') {
                    $v = new Validator($_POST);
                    $v->required('count', 'Number of copies')->integer('count', 'Number of copies', 1, 20)->maxLength('note', 150, 'Condition note');
                    if (!$v->fails()) {
                        $served = $circulation->addCopies($bookId, (int) $v->value('count'), $v->value('note'), $staffId);
                        $msg = plural((int) $v->value('count'), 'copy', 'copies') . ' added.';
                        if ($served) {
                            $msg .= ' ' . plural($served, 'copy', 'copies') . ' went straight to readers on the waiting list.';
                        }
                        Flash::success($msg);
                        redirect($self);
                    }
                    $errors = $v->errors();
                } else {
                    $copyId = post_int('copy_id');
                    $copy   = $copies->find($copyId);
                    if (!$copy || (int) $copy['book_id'] !== $bookId) {
                        throw new LibraryException('Copy not found.');
                    }
                    if ($action === 'status') {
                        $circulation->setCopyStatus($copyId, (string) ($_POST['status'] ?? ''), $staffId);
                        $copies->updateNote($copyId, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 150));
                        $fresh = $copies->find($copyId);
                        Flash::success('Copy ' . $copy['barcode'] . ' saved' . ($fresh['status'] === 'reserved' ? ' and booked for the first reader on the waiting list.' : '.'));
                    } elseif ($action === 'delete') {
                        if ($copies->hasLoans($copyId)) {
                            throw new LibraryException('Copy ' . $copy['barcode'] . ' has loan history and cannot be deleted. Mark it as lost instead.');
                        }
                        $copies->deleteById($copyId);
                        (new ActivityLog())->add($staffId, 'copy', 'Deleted copy ' . $copy['barcode']);
                        Flash::success('Copy ' . $copy['barcode'] . ' deleted.');
                    }
                    redirect($self);
                }
            } catch (LibraryException $e) {
                Flash::error($e->getMessage());
                redirect($self);
            }
        }

        $list    = $copies->forBook($bookId);
        $waiting = (new Reservation())->waitingCount($bookId);

        $pageTitle = 'Copies of ' . $book['title'];

        $this->render('admin/copies', compact(
            'book', 'bookId', 'errors', 'list', 'self', 'waiting', 'pageTitle'
        ));
    }
}
