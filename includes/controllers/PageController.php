<?php
/**
 * PageController - the simple pages: about.php and contact.php.
 */
class PageController extends Controller
{
    /**
     * about.php - about the library and its rules (the numbers come from config.php).
     */
    public function about(): void
    {
        $totals = (new Book())->totals();
        $pageTitle = 'About';

        $this->render('pages/about', compact('totals', 'pageTitle'));
    }

    /**
     * contact.php - the contact form. Messages are saved in the database
     * and the librarian reads them in the panel (no real email is sent).
     */
    public function contact(): void
    {
        $errors = [];
        if (is_post()) {
            Csrf::check();
            $v = new Validator($_POST);
            $v->required('name', 'Name')->minLength('name', 3, 'Name')->maxLength('name', 100, 'Name')
              ->required('email', 'Email')->email('email')->maxLength('email', 150, 'Email')
              ->required('subject', 'Subject')->minLength('subject', 3, 'Subject')->maxLength('subject', 150, 'Subject')
              ->required('body', 'Message')->minLength('body', 10, 'Message')->maxLength('body', 2000, 'Message');
            if (!$v->fails()) {
                (new Message())->create([
                    'name' => $v->value('name'), 'email' => $v->value('email'),
                    'subject' => $v->value('subject'), 'body' => $v->value('body'),
                ], Auth::id());
                Flash::success('Thank you! Your message was sent to the library team.');
                redirect('contact.php');
            }
            $errors = $v->errors();
        }

        $pageTitle = 'Contact';

        $this->render('pages/contact', compact('errors', 'pageTitle'));
    }
}
