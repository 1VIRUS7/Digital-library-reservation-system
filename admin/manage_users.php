<?php
/**
 * admin/manage_users.php - (admin only) add, edit, block and delete users,
 * and give the librarian / admin roles.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireRole('admin');

$users   = new User();
$adminId = (int) $currentUser['id'];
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

$val = function (string $field, $default = '') use ($editing) {
    return is_post() ? old($field) : ($editing[$field] ?? $default);
};

$pageTitle = 'Users';
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="page-title mb-0">Users</h1>
    <?php if (!$showForm): ?><a href="<?= url('admin/manage_users.php?form=1') ?>" class="btn btn-primary">Add a user</a><?php endif; ?>
</div>

<?php if ($showForm): ?>
    <div class="card form-card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3"><?= $editing ? 'Edit ' . e($editing['name']) : 'Add a user' ?></h2>
            <?php if ($errors): ?><div class="alert alert-danger">Please fix the <?= plural(count($errors), 'error') ?> below.</div><?php endif; ?>
            <form method="post" action="<?= url('admin/manage_users.php' . ($editing ? '?edit=' . (int) $editing['id'] : '?form=1')) ?>" class="needs-validation" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" class="form-control<?= invalid($errors, 'name') ?>" value="<?= e($val('name')) ?>" required minlength="3" maxlength="100">
                        <?= field_error($errors, 'name') ?: '<div class="invalid-feedback">The name is required.</div>' ?>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control<?= invalid($errors, 'email') ?>" value="<?= e($val('email')) ?>" required maxlength="150">
                        <?= field_error($errors, 'email') ?: '<div class="invalid-feedback">A valid email is required.</div>' ?>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="password"><?= $editing ? 'New password (leave empty to keep)' : 'Password' ?></label>
                        <input type="password" id="password" name="password" class="form-control<?= invalid($errors, 'password') ?>" <?= $editing ? '' : 'required' ?> minlength="8" autocomplete="new-password">
                        <?= field_error($errors, 'password') ?: '<div class="invalid-feedback">At least 8 characters with a letter and a number.</div>' ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="student_no">Student number</label>
                        <input type="text" id="student_no" name="student_no" class="form-control<?= invalid($errors, 'student_no') ?>" value="<?= e($val('student_no')) ?>" maxlength="20">
                        <?= field_error($errors, 'student_no') ?>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" class="form-control<?= invalid($errors, 'phone') ?>" value="<?= e($val('phone')) ?>" maxlength="15">
                        <?= field_error($errors, 'phone') ?>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="role">Role</label>
                        <select id="role" name="role" class="custom-select<?= invalid($errors, 'role') ?>" required>
                            <?php foreach (User::ROLES as $r): ?><option value="<?= e($r) ?>"<?= selected($r, $val('role', 'reader')) ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'role') ?>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="custom-select<?= invalid($errors, 'status') ?>" required>
                            <?php foreach (User::STATUSES as $s): ?><option value="<?= e($s) ?>"<?= selected($s, $val('status', 'active')) ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'status') ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save' : 'Create account' ?></button>
                <a href="<?= url('admin/manage_users.php') ?>" class="btn btn-link">Cancel</a>
            </form>
        </div>
    </div>
<?php endif; ?>

<form method="get" class="form-inline mb-3 admin-filter">
    <label class="sr-only" for="q">Search</label>
    <input type="search" id="q" name="q" class="form-control mr-2 mb-2" placeholder="Name, email or student no." value="<?= e($q) ?>">
    <label class="sr-only" for="role-filter">Role</label>
    <select id="role-filter" name="role" class="custom-select mr-2 mb-2">
        <option value="">All roles</option>
        <?php foreach (User::ROLES as $r): ?><option value="<?= e($r) ?>"<?= selected($r, $role) ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary mb-2" type="submit">Filter</button>
</form>

<div class="card table-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Books now</th><th>Unpaid fines</th><th>Joined</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $u): ?>
                <tr>
                    <td class="font-weight-bold"><?= e($u['name']) ?><?= $u['student_no'] ? '<div class="small text-muted font-weight-normal">' . e($u['student_no']) . '</div>' : '' ?></td>
                    <td class="small"><?= e($u['email']) ?></td>
                    <td><?= status_badge($u['role']) ?></td>
                    <td><?= account_badge($u['status']) ?></td>
                    <td><?= (int) $u['current_loans'] ?></td>
                    <td class="small"><?= (float) $u['unpaid_fines'] > 0 ? '<span class="text-danger">' . money($u['unpaid_fines']) . '</span>' : '-' ?></td>
                    <td class="small"><?= format_date($u['created_at']) ?></td>
                    <td class="text-right text-nowrap">
                        <a href="<?= url('admin/manage_users.php?edit=' . (int) $u['id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <?php if ((int) $u['id'] !== $adminId): ?>
                            <form method="post" action="<?= url('admin/manage_users.php') ?>" class="d-inline" data-confirm="Delete the account of <?= e($u['name']) ?>?">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center">
    <span class="small text-muted"><?= e($paginator->summary()) ?></span>
    <?= $paginator->render() ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
