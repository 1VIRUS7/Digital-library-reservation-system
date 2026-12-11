<?php
/**
 * AdminFineController - the fines: mark paid / waive (admin/manage_fines.php).
 */
class AdminFineController extends AdminController
{
    /**
     * admin/manage_fines.php - the fines created by late returns.
     * Payment is simulated: the librarian marks a fine as paid at the desk, or waives it.
     */
    public function index(): void
    {
        $fines      = new Fine();
        $statusTabs = ['' => 'All', 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived'];
        $status     = array_key_exists(query('status'), $statusTabs) ? query('status') : '';
        $q          = mb_substr(query('q'), 0, 100);
        $self       = 'admin/manage_fines.php?status=' . urlencode($status) . ($q !== '' ? '&q=' . urlencode($q) : '');

        if (is_post()) {
            Csrf::check();
            $id     = post_int('fine_id');
            $action = $_POST['action'] ?? '';
            $fine   = $fines->find($id);
            if ($fine && in_array($action, ['paid', 'waived'], true) && $fines->settle($id, $action)) {
                (new ActivityLog())->add((int) $this->user['id'], 'fine', sprintf('Fine #%d (%s) marked as %s', $id, money($fine['amount']), $action));
                Flash::success('The fine of ' . money($fine['amount']) . ' was marked as ' . $action . '.');
            } else {
                Flash::error('Only an unpaid fine can be changed.');
            }
            redirect($self);
        }

        $totals    = $fines->totals();
        [, $total] = $fines->search($status, $q, 1, 0);
        $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
        [$rows]    = $fines->search($status, $q, $paginator->perPage, $paginator->offset());

        $pageTitle = 'Fines';

        $this->render('admin/fines', compact(
            'paginator', 'q', 'rows', 'self', 'status', 'statusTabs', 'totals', 'pageTitle'
        ));
    }
}
