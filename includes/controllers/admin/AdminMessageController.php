<?php
/**
 * AdminMessageController - the messages sent from the contact form (admin/messages.php).
 */
class AdminMessageController extends AdminController
{
    /**
     * admin/messages.php - messages sent from the contact page.
     */
    public function index(): void
    {
        $messages = new Message();
        $filter   = query('filter') === 'unread' ? 'unread' : '';

        if (is_post()) {
            Csrf::check();
            $id     = post_int('id');
            $action = $_POST['action'] ?? '';
            if ($messages->find($id)) {
                if ($action === 'read' || $action === 'unread') {
                    $messages->setRead($id, $action === 'read');
                    Flash::success('Message marked as ' . $action . '.');
                } elseif ($action === 'delete') {
                    $messages->deleteById($id);
                    Flash::success('Message deleted.');
                }
            }
            redirect('admin/messages.php' . ($filter ? '?filter=unread' : ''));
        }

        [, $total] = $messages->search($filter, 1, 0);
        $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
        [$rows]    = $messages->search($filter, $paginator->perPage, $paginator->offset());

        $pageTitle = 'Messages';

        $this->render('admin/messages', compact('filter', 'paginator', 'rows', 'pageTitle'));
    }
}
