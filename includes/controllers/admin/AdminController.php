<?php
/**
 * AdminController - the parent of every controller of the librarian / admin
 * panel (includes/controllers/admin/).
 *
 * The role check is done once here, in the constructor, so no panel page can
 * forget it. A child class can allow fewer roles (AdminUserController: admin only).
 */
abstract class AdminController extends Controller
{
    /** The roles that may open the pages of this controller. */
    protected array $roles = ['librarian', 'admin'];

    public function __construct()
    {
        parent::__construct();
        Auth::requireRole(...$this->roles);
    }

    /** Panel pages use the panel layout with the side menu and its badges. */
    protected function render(string $template, array $data = []): void
    {
        $data['adminArea'] = true;
        $data['navCounts'] = (new Report())->panelCounts();
        parent::render($template, $data);
    }
}
