<?php
/**
 * View of admin/messages.php (controller: AdminMessageController::index()).
 * It only shows the data it gets from the controller:
 * $filter, $paginator, $rows.
 */
?>
<h1 class="page-title mb-3">Messages</h1>
<ul class="nav nav-pills status-pills mb-3">
    <li class="nav-item"><a class="nav-link<?= $filter === '' ? ' active' : '' ?>" href="<?= url('admin/messages.php') ?>">All</a></li>
    <li class="nav-item"><a class="nav-link<?= $filter === 'unread' ? ' active' : '' ?>" href="<?= url('admin/messages.php?filter=unread') ?>">Unread</a></li>
</ul>

<?php foreach ($rows as $msg): ?>
    <div class="card message-card mb-3<?= $msg['is_read'] ? '' : ' is-unread' ?>">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between">
                <div>
                    <h2 class="h6 mb-1"><?= $msg['is_read'] ? '' : '<span class="badge badge-primary mr-1">New</span>' ?><?= e($msg['subject']) ?></h2>
                    <div class="small text-muted mb-2"><?= e($msg['name']) ?> &lt;<a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a>&gt;<?= $msg['user_id'] ? ' &middot; registered user' : '' ?> &middot; <?= format_datetime($msg['created_at']) ?></div>
                </div>
                <div class="text-nowrap">
                    <form method="post" action="<?= e(url('admin/messages.php' . ($filter ? '?filter=unread' : ''))) ?>" class="d-inline js-ajax-read"
                          data-ajax-url="<?= url('ajax/message_read.php') ?>">
                        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                        <input type="hidden" name="action" value="<?= $msg['is_read'] ? 'unread' : 'read' ?>">
                        <button class="btn btn-sm btn-outline-primary" type="submit">Mark as <?= $msg['is_read'] ? 'unread' : 'read' ?></button>
                    </form>
                    <form method="post" action="<?= e(url('admin/messages.php' . ($filter ? '?filter=unread' : ''))) ?>" class="d-inline" data-confirm="Delete this message?">
                        <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $msg['id'] ?>"><input type="hidden" name="action" value="delete">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                    </form>
                </div>
            </div>
            <p class="mb-0"><?= nl2br(e($msg['body'])) ?></p>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card"><div class="card-body text-center text-muted py-5">No messages.</div></div><?php endif; ?>
<div class="d-flex justify-content-between align-items-center">
    <span class="small text-muted"><?= e($paginator->summary()) ?></span>
    <?= $paginator->render() ?>
</div>
