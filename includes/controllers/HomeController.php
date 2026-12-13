<?php
/**
 * HomeController - the home page (index.php).
 */
class HomeController extends Controller
{
    /**
     * index.php - the home page: search box, numbers, the featured series
     * (front row), categories, new books and the most borrowed books.
     * Everything comes from the database.
     */
    public function index(): void
    {
        $bookModel  = new Book();
        $totals     = $bookModel->totals();
        $categories = (new Category())->allWithCounts();
        $latest     = $bookModel->latest(4);

        // The front row: the featured books, grouped by series
        // (a book without a series is a group of its own, e.g. The Hobbit).
        $featuredGroups = [];
        foreach ($bookModel->featured() as $book) {
            $featuredGroups[$book['series'] ?: $book['title']][] = $book;
        }
        $popular    = $bookModel->popular(4);
        $readers    = (new User())->countByRole('reader');

        // A small summary for a logged-in reader.
        $myCurrent = $myLate = 0;
        if ($this->user && $this->user['role'] === 'reader') {
            $loanModel = new Loan();
            $myCurrent = $loanModel->currentCount((int) $this->user['id']);
            $myLate    = $loanModel->overdueCount((int) $this->user['id']);
        }

        $pageTitle = 'Home';

        $this->render('home/index', compact(
            'categories', 'featuredGroups', 'latest', 'myCurrent', 'myLate', 'popular', 'readers', 'totals',
            'pageTitle'
        ));
    }
}
