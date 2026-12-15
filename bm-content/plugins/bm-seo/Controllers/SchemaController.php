<?php
namespace BmContent\Plugins\BmSEO\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;

class SchemaController extends BaseController
{
    public function index(Request $request)
    {
        if ($request->isMethod('post')) {
            // 1. Lấy dữ liệu cơ bản từ Form
            $schemaType       = $request->input('bm_seo_site_schema_type', 'Organization');
            $organizationName = $request->input('bm_seo_schema_org_name', '');
            $organizationLogo = $request->input('bm_seo_schema_org_logo', '');

            // 2. Lấy dữ liệu nâng cao cho Person Entity
            $altNames   = $request->input('bm_seo_schema_person_alt_names', '');
            $bio        = $request->input('bm_seo_schema_person_bio', '');
            $sameAs     = $request->input('bm_seo_schema_person_same_as', '');
            $knowsAbout = $request->input('bm_seo_schema_person_knows_about', '');
            $languages  = $request->input('bm_seo_schema_person_languages', '');
            $slogan     = $request->input('bm_seo_schema_person_slogan', '');
            $brandDesc  = $request->input('bm_seo_schema_person_brand_desc', '');
            $birthDate  = $request->input('bm_seo_schema_person_birth_date', '');
            $jobTitle   = $request->input('bm_seo_schema_person_job_title', '');

            // 3. Chuẩn hóa Mảng -> Chuỗi JSON trước khi lưu để tránh lỗi "Array to string conversion"
            $altNamesArr   = array_filter(array_map('trim', explode("\n", str_replace("\r", "", $altNames))));
            $knowsAboutArr = array_filter(array_map('trim', explode(',', $knowsAbout)));
            $languagesArr  = array_filter(array_map('trim', explode(',', $languages)));

            // 4. Lưu vào DB Options
            update_option('bm_seo_schema_site_type', $schemaType);
            update_option('bm_seo_schema_org_name', $organizationName);
            update_option('bm_seo_schema_org_logo', $organizationLogo);

            update_option('bm_seo_schema_person_alt_names', array_values($altNamesArr));
            update_option('bm_seo_schema_person_knows_about', array_values($knowsAboutArr));
            update_option('bm_seo_schema_person_languages', array_values($languagesArr));
            update_option('bm_seo_schema_person_bio', $bio);
            update_option('bm_seo_schema_person_same_as', $sameAs);
            update_option('bm_seo_schema_person_slogan', $slogan);
            update_option('bm_seo_schema_person_brand_desc', $brandDesc);
            update_option('bm_seo_schema_person_birth_date', $birthDate);
            update_option('bm_seo_schema_person_job_title', $jobTitle);

            return redirect()->back()->with('success', 'Đã cập nhật cấu hình Schema thành công!');
        }

        // Đọc dữ liệu ra View
        $siteType = get_option('bm_seo_schema_site_type', 'Organization');
        $orgName  = get_option('bm_seo_schema_org_name', get_option('blogname'));
        $orgLogo  = get_option('bm_seo_schema_org_logo', '');

        // Đọc & Decode các biến mảng thành Chuỗi để hiển thị lại trên Form
        $altNamesArr = get_option('bm_seo_schema_person_alt_names', []);
        $altNames    = is_array($altNamesArr) ? implode("\n", $altNamesArr) : '';

        $personBio = get_option('bm_seo_schema_person_bio', '');
        $sameAs    = get_option('bm_seo_schema_person_same_as', '');

        $knowsAboutArr = get_option('bm_seo_schema_person_knows_about', []);
        $knowsAbout    = is_array($knowsAboutArr) ? implode(', ', $knowsAboutArr) : '';

        $languagesArr = get_option('bm_seo_schema_person_languages', []);
        $languages    = is_array($languagesArr) ? implode(', ', $languagesArr) : '';

        $slogan    = get_option('bm_seo_schema_person_slogan', '');
        $brandDesc = get_option('bm_seo_schema_person_brand_desc', '');
        $birthDate = get_option('bm_seo_schema_person_birth_date', '');
        $jobTitle  = get_option('bm_seo_schema_person_job_title', '');

        return view('bm-seo::schema.index', compact(
            'siteType', 'orgName', 'orgLogo',
            'altNames', 'personBio', 'sameAs', 'knowsAbout', 'languages',
            'slogan', 'brandDesc', 'birthDate', 'jobTitle'
        ));
    }
}