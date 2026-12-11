<?php
/**
 * AdminCategoryController - add, edit and delete categories (admin/manage_categories.php).
 */
class AdminCategoryController extends AdminController
{
    /**
     * admin/manage_categories.php - add, edit and delete categories.
     * A category that still has books cannot be deleted.
     */
    public function index(): void
    {
        $categories = new Category();
        $staffId    = (int) $this->user['id'];
        $editing    = query_int('edit') ? $categories->find(query_int('edit')) : null;
        $errors     = [];

        if (is_post()) {
            Csrf::check();
            $action = $_POST['action'] ?? '';

            if ($action === 'delete') {
                $id  = post_int('id');
                $cat = $categories->find($id);
                if (!$cat) {
                    Flash::error('Category not found.');
                } elseif ($categories->hasBooks($id)) {
                    Flash::error('"' . $cat['name'] . '" still has books. Move or delete them first.');
                } else {
                    $categories->deleteById($id);
                    (new ActivityLog())->add($staffId, 'category', 'Deleted the category "' . $cat['name'] . '"');
                    Flash::success('The category "' . $cat['name'] . '" was deleted.');
                }
                redirect('admin/manage_categories.php');
            }

            if ($action === 'save') {
                $id = post_int('id');
                if ($id && !$categories->find($id)) {
                    abort(404, 'Category not found.');
                }
                $v = new Validator($_POST);
                $v->required('name', 'Name')->minLength('name', 2, 'Name')->maxLength('name', 80, 'Name')
                  ->maxLength('description', 255, 'Description');
                if (!$v->fails() && $categories->nameExists($v->value('name'), $id)) {
                    $v->addError('name', 'A category with this name already exists.');
                }
                if (!$v->fails()) {
                    if ($id) {
                        $categories->update($id, $v->value('name'), $v->value('description'));
                        Flash::success('The category was saved.');
                    } else {
                        $categories->create($v->value('name'), $v->value('description'));
                        Flash::success('The category "' . $v->value('name') . '" was added.');
                    }
                    (new ActivityLog())->add($staffId, 'category', ($id ? 'Edited' : 'Added') . ' the category "' . $v->value('name') . '"');
                    redirect('admin/manage_categories.php');
                }
                $errors  = $v->errors();
                $editing = $id ? $categories->find($id) : null;
            }
        }

        $list = $categories->allWithCounts();

        $pageTitle = 'Categories';

        $this->render('admin/categories', compact('editing', 'errors', 'list', 'pageTitle'));
    }
}
