<?php
/**
 * AdminBookController - add, edit, delete and search books (admin/manage_books.php).
 */
class AdminBookController extends AdminController
{
    /**
     * admin/manage_books.php - add, edit and delete books (with a cover upload).
     *   ?action=add         the add form
     *   ?action=edit&id=    the edit form
     *   (no action)         the list with search and paging
     */
    public function index(): void
    {
        $books       = new Book();
        $categories  = (new Category())->options();
        $circulation = new Circulation();
        $log         = new ActivityLog();
        $staffId     = (int) $this->user['id'];
        $action      = query('action');
        $errors      = [];
        $book        = null;

        if ($action === 'edit') {
            $book = $books->find(query_int('id'));
            if (!$book) {
                abort(404, 'This book does not exist.');
            }
        }

        if (is_post()) {
            Csrf::check();
            $postAction = $_POST['action'] ?? '';

            if ($postAction === 'delete') {
                $id     = post_int('id');
                $target = $books->find($id);
                if (!$target) {
                    Flash::error('This book does not exist.');
                } elseif ($books->hasLoans($id)) {
                    Flash::error('"' . $target['title'] . '" has loan history, so it cannot be deleted. You can mark its copies as lost instead.');
                } else {
                    $books->deleteById($id);          // its copies and reservations are deleted by the foreign keys
                    ImageUploader::delete($target['cover']);
                    $log->add($staffId, 'book', 'Deleted the book "' . $target['title'] . '"');
                    Flash::success('The book "' . $target['title'] . '" was deleted.');
                }
                redirect('admin/manage_books.php');
            }

            if ($postAction === 'save') {
                $isEdit = $book !== null;
                $v = new Validator($_POST);
                $v->required('title', 'Title')->maxLength('title', 200, 'Title')
                  ->required('author', 'Author')->maxLength('author', 200, 'Author')
                  ->required('isbn', 'ISBN')->isbn('isbn')
                  ->required('category_id', 'Category')->in('category_id', array_column($categories, 'id'), 'category')
                  ->maxLength('publisher', 120, 'Publisher')
                  ->integer('publish_year', 'Year', 1450, (int) date('Y') + 1)
                  ->integer('pages', 'Pages', 1, 20000)
                  ->maxLength('language', 40, 'Language')
                  ->maxLength('shelf_location', 30, 'Shelf')
                  ->maxLength('series', 100, 'Series')
                  ->integer('series_no', 'Number in the series', 1, 99)
                  ->integer('featured_rank', 'Front row position', 1, 999)
                  ->maxLength('description', 3000, 'Description');
                if (!$isEdit) {
                    $v->required('copies', 'Number of copies')->integer('copies', 'Number of copies', 0, 20);
                }
                $isbn = Validator::cleanIsbn($v->value('isbn'));
                if (!isset($v->errors()['isbn']) && $isbn !== '' && $books->isbnExists($isbn, $isEdit ? (int) $book['id'] : 0)) {
                    $v->addError('isbn', 'Another book already has this ISBN.');
                }

                $uploader = new ImageUploader();
                $newCover = null;
                if (!$v->fails()) {
                    $newCover = $uploader->upload($_FILES['cover'] ?? null, 'cover');
                    if ($uploader->hasError()) {
                        $v->addError('cover', $uploader->error());
                    }
                }

                if (!$v->fails()) {
                    $data = $_POST;
                    if ($isEdit) {
                        $cover = $book['cover'];
                        if ($newCover !== null || isset($_POST['remove_cover'])) {
                            ImageUploader::delete($book['cover']);
                            $cover = $newCover;
                        }
                        $books->update((int) $book['id'], $data, $cover);
                        $log->add($staffId, 'book', 'Edited the book "' . $v->value('title') . '"');
                        Flash::success('The book was saved.');
                        redirect('admin/manage_books.php');
                    } else {
                        $id = $books->create($data, $newCover);
                        $copies = (int) $v->value('copies');
                        if ($copies > 0) {
                            $circulation->addCopies($id, $copies, 'New', $staffId);
                        }
                        $log->add($staffId, 'book', 'Added the book "' . $v->value('title') . '" with ' . $copies . ' copy(ies)');
                        Flash::success('The book was added with ' . plural($copies, 'copy', 'copies') . '.');
                        redirect('admin/manage_copies.php?book_id=' . $id);
                    }
                }
                $errors = $v->errors();
                $action = $isEdit ? 'edit' : 'add';
            }
        }

        // ---- The list ----------------------------------------------------------
        $filters = ['q' => mb_substr(query('q'), 0, 100), 'category' => query_int('category'), 'availability' => '', 'sort' => 'newest'];
        $rows = [];
        $paginator = null;
        if ($action !== 'add' && $action !== 'edit') {
            [, $total] = $books->search($filters, 1, 0);
            $paginator = new Paginator($total, ADMIN_PER_PAGE, query_int('page', 1));
            [$rows]    = $books->search($filters, $paginator->perPage, $paginator->offset());
        }

        $seriesNames = ($action === 'add' || $action === 'edit') ? $books->seriesNames() : [];
        $pageTitle   = $action === 'add' ? 'Add a book' : ($action === 'edit' ? 'Edit a book' : 'Books');

        $this->render('admin/books', compact(
            'action', 'book', 'categories', 'errors', 'filters', 'paginator', 'rows', 'seriesNames', 'pageTitle'
        ));
    }
}
