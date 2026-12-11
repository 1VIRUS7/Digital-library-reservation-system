<?php
/**
 * ajax/message_read.php - (POST, staff) marks a contact message as read / unread
 * without reloading (JSON).
 *
 * MVC: this file is only the address (URL). The work is done by
 * AdminMessageController::toggleRead(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminMessageController())->toggleRead();
