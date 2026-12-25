<?php
namespace BmContent\Plugins\InternalLinks\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Http\Request;
use BmAdmin\Core\Controllers\BaseController;
use BmContent\Plugins\InternalLinks\Models\InternalLinkSetting;

class InternalLinksSettingController extends BaseController
{
    public function index(Request $request)
    {
        // 🔹 Default data (extend later if needed)
        $model = new InternalLinkSetting();
        $data = InternalLinkSetting::first();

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

            foreach ($model->getCasts() as $field => $type) {
                if ($type === 'boolean') {
                    $input[$field] = $request->has($field);
                }
            }

            // Để trống hoặc không phải số thì dùng mặc định là 1
            $max = $input['post_max_links'] ?? null;
            $input['post_max_links'] = is_numeric($max) ? max(0, (int) $max) : 1;

            // 🚀 Update or Create record
            $data = InternalLinkSetting::firstOrNew();
            $data->fill($input);
            $data->save();
            \BmContent\Plugins\InternalLinks\Classes\Client::clear_page_cache();

            // 🔁 Redirect to edit page with success notice
            return redirect(
                admin_url(TAXONOMY, 'setting')
            )->with(
                'success',
                __(PAGENOW.'::messages.save_success')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 📤 RETURN VIEW
        |--------------------------------------------------------------------------
        | - Pass paginated items
        | - Include search keyword & notice for user feedback
        */
        return $this->view('setting.index', $data);
    }
}