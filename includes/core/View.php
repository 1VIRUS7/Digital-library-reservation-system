<?php
/**
 * View - the "V" of MVC. It turns a template from includes/views/ into HTML.
 *
 * A controller asks the models for the data, then calls for example
 *     View::render('catalogue/list', ['books' => $books, ...]);
 * The template only prints the data it was given: it never runs a query.
 * Every page is wrapped in the same layout (layout/header.php + layout/footer.php).
 */
class View
{
    private const DIR = __DIR__ . '/../views/';

    /** Shows a whole page: the layout header, the template, then the layout footer. */
    public static function render(string $template, array $data = []): void
    {
        $data += [
            'pageTitle'   => APP_NAME,
            'adminArea'   => false,          // true = the librarian / admin panel layout
            'navCounts'   => [],             // badges of the panel menu
            'currentUser' => Auth::user(),   // the logged-in user (or null)
        ];
        extract($data, EXTR_SKIP);
        require self::file('layout/header');
        require self::file($template);
        require self::file('layout/footer');
    }

    /** Shows a small piece of a page (a book card, the panel menu) inside a template. */
    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require self::file('partials/' . $name);
    }

    /** Returns a partial as a string instead of showing it (used to send HTML to Ajax). */
    public static function capture(string $name, array $data = []): string
    {
        ob_start();
        self::partial($name, $data);
        return (string) ob_get_clean();
    }

    private static function file(string $template): string
    {
        $file = self::DIR . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        return $file;
    }
}
