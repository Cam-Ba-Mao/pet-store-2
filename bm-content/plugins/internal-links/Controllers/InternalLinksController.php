<?php
namespace BmContent\Plugins\InternalLinks\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\InternalLinks\Models\InternalLink;

class InternalLinksController extends BaseController
{
    public function index(Request $request)
    {
        $limit = 20;
        $notice = '';
        $params = [];
        $query = InternalLink::query();
        $order = $request->input('order');
        $orderby = $request->input('orderby');
        $keyword = trim($request->input('keyword'));

        if ($orderby && $order) {
            $params['orderby'] = $orderby;
            $params['order'] = $order;
        }
        else {
            $orderby = 'id';
            $order = 'desc';
        }
        $query->orderBy($orderby, $order);
        
        /*
        |--------------------------------------------------------------------------
        | 🔍 SEARCH HANDLER
        |--------------------------------------------------------------------------
        */
        if ($keyword !== '') {

            // 🔹 Split keyword by whitespace + remove empty values + limit to 5 words
            $keywords = array_slice(
                array_values(array_filter(preg_split('/\s+/', $keyword))),
                0,
                5
            );

            // 🔒 Escape LIKE special characters + remove very short words
            $keywords = array_filter(
                array_map(fn($w) => addcslashes($w, '%_'), $keywords),
                fn($w) => mb_strlen($w) >= 2
            );

            // 🔍 Apply search conditions (AND logic between keywords)
            if (!empty($keywords)) {
                $query->where(function ($q) use ($keywords) {
                    foreach ($keywords as $word) {
                        $q->where(function ($sub) use ($word) {
                            $sub->where('title', 'like', "%{$word}%")
                                ->orWhere('url', 'like', "%{$word}%")
                                ->orWhere('keywords', 'like', "%{$word}%");
                        });
                    }
                });
            }

            // 📌 Keep keyword in URL params
            $params['keyword'] = $keyword;

            // 💬 Success notice message
            $notice = sprintf(
                __(PAGENOW.'::messages.search_success'),
                $keyword
            );
        }
        
        /*
        |--------------------------------------------------------------------------
        | 📝 HANDLE FORM SUBMIT
        |--------------------------------------------------------------------------
        */
        if ($request->isMethod('post') && $request->filled('action')) {
            
            $ids = $request->input('ids');
            $action = $request->input('action');
            $redirect = admin_url(TAXONOMY, 'index', $params);

            /*
            |--------------------------------------------------------------------------
            | 🔍 SEARCH ACTION
            |--------------------------------------------------------------------------
            */
            if ($action === 'search') {
                if (!empty($notice)) {
                    return redirect($redirect)->with('success', $notice);
                }
                return redirect($redirect);
            }

            /*
            |--------------------------------------------------------------------------
            | 🔒 VALIDATE IDS
            |--------------------------------------------------------------------------
            */
            if (empty($ids) || !is_array($ids)) {
                return redirect($redirect);
            }

            /*
            |--------------------------------------------------------------------------
            | ⚙️ ACTION MAP
            |--------------------------------------------------------------------------
            */
            $actions = [
                'delete' => fn() => InternalLink::whereIn('id', $ids)->delete(),
                'active' => fn() => InternalLink::whereIn('id', $ids)->update(['status' => 1]),
                'inactive' => fn() => InternalLink::whereIn('id', $ids)->update(['status' => 0]),
            ];

            /*
            |--------------------------------------------------------------------------
            | 💬 NOTICE MAP
            |--------------------------------------------------------------------------
            */
            $notices = [
                'delete'   => PAGENOW.'::messages.delete_success',
                'active'   => PAGENOW.'::messages.active_success',
                'inactive' => PAGENOW.'::messages.inactive_success',
            ];

            /*
            |--------------------------------------------------------------------------
            | ❌ INVALID ACTION
            |--------------------------------------------------------------------------
            */
            if (!isset($actions[$action])) {
                return redirect($redirect);
            }

            /*
            |--------------------------------------------------------------------------
            | 🚀 EXECUTE ACTION
            |--------------------------------------------------------------------------
            */
            $actions[$action]();
            \BmContent\Plugins\InternalLinks\Classes\Client::clear_page_cache();

            /*
            |--------------------------------------------------------------------------
            | 📊 RESULT & NOTICE
            |--------------------------------------------------------------------------
            */
            $count  = count($ids);
            $key    = $notices[$action] ?? null;
            $notice = $key ? sprintf(__($key), $count) : 'Success';

            /*
            |--------------------------------------------------------------------------
            | 🔁 REDIRECT BACK
            |--------------------------------------------------------------------------
            */
            return redirect($redirect)->with('success', $notice);
        }

        /*
        |--------------------------------------------------------------------------
        | 📄 FETCH PAGINATED LIST
        |--------------------------------------------------------------------------
        | - Apply sorting (latest first)
        | - Apply request query params for pagination links
        | - Pass data to view with clear naming
        */
        $data = $query->latest()->paginate($limit)->appends($request->all());

        /*
        |--------------------------------------------------------------------------
        | 📤 RETURN VIEW
        |--------------------------------------------------------------------------
        | - Pass paginated items
        | - Include search keyword & notice for user feedback
        */
        return $this->view(PAGENOW.'.index', $data);
    }
    
    public function create(Request $request)
    {
        $model = new InternalLink();

        /*
        |--------------------------------------------------------------------------
        | 📝 HANDLE FORM SUBMIT
        |--------------------------------------------------------------------------
        | - Check POST request
        | - Collect input fields
        | - Normalize checkbox values (true/false)
        | - Create new record
        | - Redirect with success message
        */
        if ($request->isMethod('post') && $request->filled('dosubmit'))
        {
            // 🔹 Collect basic input fields
            $input = $request->only($model->getFillable());
            
            // 🔒 Normalize checkbox fields (boolean)
            foreach ($model->getCasts() as $field => $type) {
                if ($type === 'boolean') {
                    $input[$field] = $request->has($field);
                }
            }
            
            // 🚀 Create record
            $data = InternalLink::create($input);
            \BmContent\Plugins\InternalLinks\Classes\Client::clear_page_cache();

            // 🔁 Redirect to edit page with success notice
            return redirect(
                admin_url(TAXONOMY, 'edit', $data->id)
            )->with(
                'success',
                __(PAGENOW.'::messages.create_success')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 📄 SHOW CREATE FORM
        |--------------------------------------------------------------------------
        */
        return $this->view(PAGENOW.'.create');
    }

    public function edit(Request $request, $id)
    {
        $model = new InternalLink();

        // 🔍 Find record or fail
        $data = InternalLink::findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | 📝 HANDLE UPDATE
        |--------------------------------------------------------------------------
        | - Validate request
        | - Normalize input
        | - Update record
        | - Redirect with success message
        */
        if ($request->isMethod('post') && $request->filled('dosubmit'))
        {
            // 🔹 Collect basic input fields
            $input = $request->only($model->getFillable());
            
            // 🔒 Normalize checkbox fields (boolean)
            foreach ($model->getCasts() as $field => $type) {
                if ($type === 'boolean') {
                    $input[$field] = $request->has($field);
                }
            }

            // 🚀 Update record
            $data->update($input);
            \BmContent\Plugins\InternalLinks\Classes\Client::clear_page_cache();

            // 🔁 Redirect back to edit page with notice
            return redirect(
                admin_url(TAXONOMY, 'edit', $id)
            )->with(
                'success',
                __(PAGENOW.'::messages.edit_success')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 📄 SHOW EDIT FORM
        |--------------------------------------------------------------------------
        */
        return $this->view(PAGENOW.'.edit', $data);
    }

    public function delete(Request $request, $id)
    {
        /*
        |--------------------------------------------------------------------------
        | 🗑️ DELETE RECORD
        |--------------------------------------------------------------------------
        | - Find record or fail
        | - Delete record
        | - Redirect back with success message
        */
        $data = InternalLink::findOrFail($id);

        // 🚀 Delete
        $data->delete();
        \BmContent\Plugins\InternalLinks\Classes\Client::clear_page_cache();

        // 🔁 Redirect back with notice
        return redirect()->back()->with(
            'success',
            sprintf(__(PAGENOW.'::messages.delete_success'), 1)
        );
    }
}
