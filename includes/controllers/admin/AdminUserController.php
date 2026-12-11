<?php
/**
 * AdminUserController - (admin only) add, edit, block and delete users
 * (admin/manage_users.php).
 */
class AdminUserController extends AdminController
{
    /** Only the admin manages users (librarians get 403). */
    protected array $roles = ['admin'];

    /**
     * admin/manage_users.php - (admin only) add, edit, block and delete users,
     * and give the librarian / admin roles.
     */
    public function index(): void
    {
        $users   = new User();
        $adminId = (int) $this->user['id'];
        $role    = in_array(query('role'), User::ROLES, true) ? query('role') : '';
        $q       = mb_substr(query('q'), 0, 100);
        $editing = query_int('edit') ? $users->find(query_int('edit')) : null;
        $errors  = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';
            $log    = new ActivityLog();

            if ($action === 'delete') {
                $id     = post_int('id');
                $target = $users->find($id);
                if (!$target) {
                    Flash::error('User not found.');
                } elseif ($id === $adminId) {
                    Flash::error('You cannot delete your own account.');
                } elseif ($users->hasLoans($id)) {
                    Flash::error($target['name'] . ' has loan history, so the account cannot be deleted. Block it instead.');
                } else {
                    $users->deleteById($id);
                    $log->add($adminId, 'user', 'Deleted the account ' . $target['email']);
                    Flash::success('The account of ' . $target['name'] . ' was deleted.');
                }
                redirect('admin/manage_users.php');
            }

            if ($action === 'save') {
                $id     = post_int('id');
                $target = $id ? $users->find($id) : null;
                if ($id && !$target) {
                    abort(404, 'User not found.');
                }
                $v = new Validator($_POST);
                $v->required('name', 'Full name')->minLength('name', 3, 'Full name')->maxLength('name', 100, 'Full name')
                  ->required('email', 'Email')->email('email')->maxLength('email', 150, 'Email')
                  ->phone('phone')->maxLength('student_no', 20, 'Student number')
                  ->required('role', 'Role')->in('role', User::ROLES, 'role')
                  ->required('status', 'Status')->in('status', User::STATUSES, 'status')
                  ->password('password');
                if (!$id) {
                    $v->required('password', 'Password');
                }
                if (!$v->fails() && $users->emailExists($v->value('email'), $id)) {
                    $v->addError('email', 'Another account already uses this email.');
                }
                if ($id === $adminId && ($v->value('role') !== 'admin' || $v->value('status') !== 'active')) {
                    $v->addError('role', 'You cannot remove your own admin role or block yourself.');
                }
                if (!$v->fails()) {
                    $data = [
                        'name' => $v->value('name'), 'email' => $v->value('email'), 'phone' => $v->value('phone'),
                        'student_no' => $v->value('student_no'), 'role' => $v->value('role'), 'status' => $v->value('status'),
                        'password' => (string) ($_POST['password'] ?? ''),
                    ];
                    if ($id) {
                        $users->updateByAdmin($id, $data);
                        $log->add($adminId, 'user', 'Edited the account ' . $data['email'] . ' (' . $data['role'] . ', ' . $data['status'] . ')');
                        Flash::success('The account was saved.');
                    } else {
                        $users->create($data);
                        $log->add($adminId, 'user', 'Created the account ' . $data['email'] . ' (' . $data['role'] . ')');
                        Flash::success('The account of ' . $data['name'] . ' was created.');
                    }
                    redirect('admin/manage_users.php');
                }
                $errors  = $v->errors();
                $editing = $target;
                $_GET['form'] = '1';
            }
        }

        [, $total] = $users->search($q, $role, 1, 0);
        $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
        [$rows]    = $users->search($q, $role, $paginator->perPage, $paginator->offset());
        $showForm  = $editing || query('form') === '1';

        $pageTitle = 'Users';

        $this->render('admin/users', compact(
            'adminId', 'editing', 'errors', 'paginator', 'q', 'role', 'rows', 'showForm', 'pageTitle'
        ));
    }
}
