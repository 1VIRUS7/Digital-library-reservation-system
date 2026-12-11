<?php
/**
 * Controller - the "C" of MVC, the parent of every controller in
 * includes/controllers/.
 *
 * A controller reads the request ($_GET / $_POST), checks it with the
 * Validator, asks the models (includes/models/) to read or save the data,
 * and then either redirects or gives the data to a view (includes/views/).
 * It never prints HTML itself.
 */
abstract class Controller
{
    /** The logged-in user (a row of the users table) or null for a visitor. */
    protected ?array $user;

    public function __construct()
    {
        $this->user = Auth::user();
    }

    /** Gives the data to a view template and shows the page. */
    protected function render(string $template, array $data = []): void
    {
        View::render($template, $data + ['currentUser' => $this->user]);
    }

    /** Sends data as JSON (the answer to an Ajax request) and stops. */
    protected function json($payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload);
        exit;
    }
}
