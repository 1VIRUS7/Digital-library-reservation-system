<?php
/**
 * ajax/panel_counts.php - (staff) the numbers of the panel side-menu badges, asked for
 * every 30 seconds so they stay up to date (JSON).
 *
 * MVC: this file is only the address (URL). The work is done by
 * AdminDashboardController::counts(), which answers with JSON.
 */
require_once __DIR__ . '/../includes/init.php';

(new AdminDashboardController())->counts();
