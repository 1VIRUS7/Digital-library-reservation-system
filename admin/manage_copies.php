<?php
/**
 * admin/manage_copies.php?book_id= - the physical copies of one book:
 * add copies, change their status (available / maintenance / lost),
 * edit the condition note and delete copies that were never borrowed.
 */
require_once __DIR__ . '/../includes/init.php';
Auth::requireStaff();

$bookId = query_int('book_id');
$book   = $bookId > 0 ? (new Book())->findDetailed($bookId) : null;
if (!$book) {
    abort(404, 'This book does not exist.');
}

$copies      = new BookCopy();
$circulation = new Circulation();
$staffId     = (int) $currentUser['id'];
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
$adminArea = true;
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb bg-transparent px-0">
        <li class="breadcrumb-item"><a href="<?= url('admin/manage_books.php') ?>">Books</a></li>
        <li class="breadcrumb-item active" aria-current="page">Copies</li>
    </ol>
</nav>

<div class="media mb-4">
    <?= book_cover($book, 'sm') ?>
    <div class="media-body ml-3">
        <h1 class="h4 mb-1"><?= e($book['title']) ?></h1>
        <div class="text-muted mb-2"><?= e($book['author']) ?> &middot; ISBN <?= e($book['isbn']) ?></div>
        <span class="badge badge-success"><?= (int) $book['available_copies'] ?> available</span>
        <span class="badge badge-light border"><?= (int) $book['total_copies'] ?> copies (not counting lost)</span>
        <?php if ($waiting): ?><span class="badge badge-info"><?= plural($waiting, 'reader') ?> waiting</span><?php endif; ?>
        <div class="mt-2">
            <a href="<?= url('admin/manage_books.php?action=edit&id=' . $bookId) ?>" class="small">Edit the book</a> &middot;
            <a href="<?= url('details.php?id=' . $bookId) ?>" class="small">Public page</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-8 mb-4">
        <div class="card table-card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="thead-light"><tr><th>Barcode</th><th>Status</th><th>Current loan</th><th>Change status / note</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($list as $copy): $locked = in_array($copy['status'], ['reserved', 'on_loan'], true); ?>
                        <tr>
                            <td class="text-monospace"><?= e($copy['barcode']) ?></td>
                            <td><?= status_badge($copy['status']) ?></td>
                            <td class="small">
                                <?php if ($copy['loan_id']): ?>
                                    <?= e($copy['loan_code']) ?> &middot; <?= e($copy['borrower_name']) ?><br>
                                    <?= $copy['loan_status'] === 'active' ? 'due ' . format_date($copy['due_date']) : 'pick up by ' . format_date($copy['pickup_deadline']) ?>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td>
                                <?php if ($locked): ?>
                                    <span class="small text-muted">Set by the loan</span>
                                <?php else: ?>
                                    <form method="post" action="<?= url($self) ?>" class="form-inline flex-nowrap">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="copy_id" value="<?= (int) $copy['id'] ?>">
                                        <label class="sr-only" for="status-<?= (int) $copy['id'] ?>">Status</label>
                                        <select id="status-<?= (int) $copy['id'] ?>" name="status" class="custom-select custom-select-sm mr-1">
                                            <?php foreach (BookCopy::MANUAL_STATUSES as $status): ?>
                                                <option value="<?= e($status) ?>"<?= selected($status, $copy['status']) ?>><?= e(ucfirst($status)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="sr-only" for="note-<?= (int) $copy['id'] ?>">Condition note</label>
                                        <input type="text" id="note-<?= (int) $copy['id'] ?>" name="note" class="form-control form-control-sm mr-1" value="<?= e($copy['condition_note'] ?? '') ?>" maxlength="150" placeholder="Condition">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if (!$locked && !(int) $copy['loan_history']): ?>
                                    <form method="post" action="<?= url($self) ?>" data-confirm="Delete copy <?= e($copy['barcode']) ?>?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="copy_id" value="<?= (int) $copy['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$list): ?><tr><td colspan="5" class="text-center text-muted py-4">No copies yet. Add the first one.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4 mb-4">
        <div class="card form-card">
            <div class="card-body">
                <h2 class="h6">Add copies</h2>
                <form method="post" action="<?= url($self) ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label for="count">How many?</label>
                        <input type="number" id="count" name="count" class="form-control<?= invalid($errors, 'count') ?>" value="<?= e(old('count', '1')) ?>" min="1" max="20" required>
                        <?= field_error($errors, 'count') ?: '<div class="invalid-feedback">Between 1 and 20.</div>' ?>
                    </div>
                    <div class="form-group">
                        <label for="note">Condition note</label>
                        <input type="text" id="note" name="note" class="form-control<?= invalid($errors, 'note') ?>" value="<?= e(old('note', 'New')) ?>" maxlength="150">
                        <?= field_error($errors, 'note') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Add copies</button>
                    <?php if ($waiting): ?><p class="small text-muted mt-2 mb-0">New copies go first to the <?= plural($waiting, 'reader') ?> on the waiting list.</p><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
