<?php
/**
 * CatalogueController - the catalogue: the search page (list.php), the
 * page of one book (details.php) and two Ajax answers: the live results
 * (ajax/catalogue.php) and the search suggestions (ajax/suggest.php).
 */
class CatalogueController extends Controller
{
    /**
     * list.php - the catalogue search: title / author / ISBN, category,
     * availability and sort, with a results table and paging.
     */
    public function index(): void
    {
        $data = $this->search();
        $data['categories'] = (new Category())->options();
        $data['pageTitle']  = 'Catalogue';

        $this->render('catalogue/list', $data);
    }

    /**
     * ajax/catalogue.php - (Ajax) the same search, but it sends back only the
     * results table as HTML, so the page changes while the reader types or picks
     * a filter, without reloading.
     */
    public function results(): void
    {
        $data = $this->search();
        $this->json([
            'ok'    => true,
            'total' => $data['paginator']->total,
            'html'  => View::capture('catalogue_results', $data),
        ]);
    }

    /** Reads the filters from the address (GET) and asks the Book model for one page of results. */
    private function search(): array
    {
        $filters = [
            'q'            => mb_substr(query('q'), 0, 100),
            'category'     => query_int('category'),
            'availability' => in_array(query('availability'), ['available', 'on_loan'], true) ? query('availability') : '',
            'sort'         => array_key_exists(query('sort'), Book::SORTS) ? query('sort') : 'title',
        ];

        $bookModel = new Book();

        // First count, then fetch only the rows of the current page.
        [, $total] = $bookModel->search($filters, 1, 0);
        $paginator = new Paginator($total, PER_PAGE, query_int('page', 1));
        [$books]   = $bookModel->search($filters, $paginator->perPage, $paginator->offset());

        $hasFilters = $filters['q'] !== '' || $filters['category'] || $filters['availability'] !== '';

        return compact('filters', 'paginator', 'books', 'hasFilters');
    }

    /**
     * details.php?id= - one book: its details, the status of every copy,
     * the Borrow / Reserve button and the other books of its series.
     */
    public function show(): void
    {
        $id   = query_int('id');
        $book = $id > 0 ? (new Book())->findDetailed($id) : null;
        if (!$book) {
            abort(404, 'This book does not exist or was removed from the catalogue.');
        }

        $copies       = (new BookCopy())->forBook($id);
        $reservations = new Reservation();
        $waiting      = $reservations->waitingCount($id);
        $related      = (new Book())->related($id, (int) $book['category_id'], 4);
        $series       = $book['series'] ? (new Book())->inSeries($book['series']) : [];
        $available    = (int) $book['available_copies'];

        // The earliest date a copy should come back (for books with no free copy).
        $nextBack = null;
        foreach ($copies as $copy) {
            if ($copy['loan_status'] === 'active' && ($nextBack === null || $copy['due_date'] < $nextBack)) {
                $nextBack = $copy['due_date'];
            }
        }

        // What can the current user do with this book?
        $blocker = null;
        $myWaiting = null;
        $isReader = $this->user && $this->user['role'] === 'reader';
        if ($isReader) {
            $circulation = new Circulation();
            $userId      = (int) $this->user['id'];
            $myWaiting   = $reservations->userWaitingFor($userId, $id);
            $blocker     = $available > 0 ? $circulation->borrowBlocker($userId, $id) : $circulation->reserveBlocker($userId, $id);
        }

        $pageTitle = $book['title'];

        $this->render('catalogue/details', compact(
            'available', 'blocker', 'book', 'copies', 'id', 'isReader', 'myWaiting', 'nextBack',
            'related', 'series', 'waiting', 'pageTitle'
        ));
    }

    /**
     * ajax/suggest.php?q= - (Ajax) the titles that match what the reader is
     * typing, as JSON, for the live search box (assets/js/main.js).
     */
    public function suggest(): void
    {
        $q = mb_substr(query('q'), 0, 60);
        if (mb_strlen($q) < 2) {
            $this->json([]);
        }
        $rows = (new Book())->suggestions($q, 8);
        $this->json(array_map(function ($row) {
            return ['id' => (int) $row['id'], 'title' => $row['title'], 'author' => $row['author']];
        }, $rows));
    }
}
