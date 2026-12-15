<?php
namespace BmContent\Plugins\BMCrawl\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Post\Models\PostCategoryModel;
use BmAdmin\Modules\Post\Models\TagModel;
use BmAdmin\Modules\Post\Models\PostMetaModel;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Page\Models\PageMetaModel;
use BmAdmin\Modules\User\Models\BmUser;

class BMCrawlController extends BaseController
{
    public function index()
    {
        // Lấy danh sách users để gán bài viết (chỉ lấy id và display_name để tối ưu)
        $users = BmUser::select('id', 'display_name')->get();

        // Trả về view cấu hình crawl dữ liệu ngoài Admin kèm danh sách users
        return view('bm-crawl::index', compact('users'));
    }

    /**
     * TÍNH NĂNG MỚI: Xem trước dữ liệu của 1 bài viết đầu tiên để test Selector
     */
    public function previewCrawl(Request $request)
    {
        $sourceType = $request->input('source_type', 'sitemap'); // Lấy nguồn chọn từ request
        $targetUrl = '';

        if ($sourceType === 'manual') {
            // Lấy danh sách URL thủ công và bóc tách lấy URL hợp lệ đầu tiên
            $rawUrls = $request->input('manual_urls', '');
            $lines = explode("\n", str_replace("\r", "", $rawUrls));
            
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line) && filter_var($line, FILTER_VALIDATE_URL)) {
                    $targetUrl = $line;
                    break;
                }
            }

            if (empty($targetUrl)) {
                return response()->json(['status' => 'error', 'message' => 'Vui lòng nhập ít nhất 1 URL hợp lệ để preview.'], 400);
            }
        } else {
            // Xử lý đọc XML Sitemap như cũ
            $url = $request->input('sitemap_url');
            if (empty($url)) {
                return response()->json(['status' => 'error', 'message' => 'Đường dẫn Sitemap trống.'], 400);
            }

            $sitemap = @simplexml_load_file($url);
            if ($sitemap === false) {
                return response()->json(['status' => 'error', 'message' => "Không thể đọc sitemap từ: $url"], 400);
            }

            foreach ($sitemap->url as $urlItem) {
                if (!empty($urlItem->loc)) {
                    $targetUrl = (string) $urlItem->loc;
                    break;
                }
            }
        }

        if (empty($targetUrl)) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy đường dẫn bài viết hợp lệ nào để preview.'], 400);
        }

        // Tiến hành cào dữ liệu URL thử nghiệm ($targetUrl) như cũ...
        $type = $request->input('post_type', 'post');
        $selectors = [
            'title'   => $request->input('selector_title', '//h1'),
            'content' => $request->input('selector_content')
        ];

        $slug = pathinfo($targetUrl, PATHINFO_FILENAME);
        $htmlData = self::getHtmlFromUrl($targetUrl);

        if (strpos($htmlData, 'Lỗi') === 0) {
            return response()->json(['status' => 'error', 'message' => "Không thể lấy HTML từ link test: $targetUrl. Chi tiết: $htmlData"], 400);
        }

        $imageAction = $request->input('image_action', 'download');
        $parsedData = self::parseHtmlData($htmlData, $slug, $type, $selectors, $imageAction);
        $parsedData['test_url'] = $targetUrl;

        return response()->json([
            'status' => 'success',
            'data' => $parsedData
        ]);
    }

    /**
     * Tiến trình xử lý Crawl chính
     */
    public function executeCrawl(Request $request)
    {
        $sourceType = $request->input('source_type', 'sitemap'); // 'sitemap' hoặc 'manual'
        $type = $request->input('post_type', 'post');
        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 5); // Mỗi lượt xử lý 5 bài
        
        $selectors = [
            'title'   => $request->input('selector_title', '//h1'),
            'content' => $request->input('selector_content')
        ];

        $allLinks = [];

        // 1. Thu thập danh sách URL dựa vào nguồn người dùng chọn
        if ($sourceType === 'manual') {
            // Lấy danh sách URL do người dùng tự chủ động dán vào
            $rawUrls = $request->input('manual_urls', '');
            $lines = explode("\n", str_replace("\r", "", $rawUrls));
            
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line) && filter_var($line, FILTER_VALIDATE_URL)) {
                    $allLinks[] = $line;
                }
            }

            if (empty($allLinks)) {
                return response()->json(['status' => 'error', 'message' => 'Vui lòng nhập ít nhất 1 URL hợp lệ.'], 400);
            }
        } else {
            // Lấy danh sách URL từ file Sitemap XML
            $url = $request->input('sitemap_url');
            if (empty($url)) {
                return response()->json(['status' => 'error', 'message' => 'Đường dẫn Sitemap trống.'], 400);
            }

            $sitemap = @simplexml_load_file($url);
            if ($sitemap === false) {
                return response()->json(['status' => 'error', 'message' => "Không thể đọc sitemap từ: $url"], 400);
            }

            foreach ($sitemap->url as $urlItem) {
                if (!empty($urlItem->loc)) {
                    $allLinks[] = (string) $urlItem->loc;
                }
            }
        }

        $totalItems = count($allLinks);

        // 2. Cắt mảng lấy đúng phân đoạn cần xử lý dựa vào offset và limit
        $linksToCrawl = array_slice($allLinks, $offset, $limit);
        
        $importedCount = 0;
        $processedTitles = []; // Để hiển thị log ra màn hình

        // 3. Lặp qua phân đoạn được chọn để cào và import
        foreach ($linksToCrawl as $loc) {
            $path = parse_url($loc, PHP_URL_PATH);
            $slug = basename(rtrim($path, '/'));
            if (empty($slug)) continue;

            $htmlData = self::getHtmlFromUrl($loc);
            if (strpos($htmlData, 'Lỗi') === 0) continue;

            $imageAction = $request->input('image_action', 'download');
            $parsedData = self::parseHtmlData($htmlData, $slug, $type, $selectors, $imageAction);
            
            // Nhận và truyền thêm cấu hình xuống các hàm import
            $parsedData['crawl_mode'] = $request->input('crawl_mode', 'full');
            $parsedData['update_fields'] = $request->input('update_fields', []); // Danh sách các trường được tick chọn
            $parsedData['user_id'] = $request->input('user_id', 1); // User ID được chọn từ UI

            if ($type === 'category') {
                $this->importCategory($parsedData);
            } elseif ($type === 'post') {
                $this->importPost($parsedData);
            } elseif ($type === 'page') {
                $this->importPage($parsedData);
            }

            $importedCount++;
            $processedTitles[] = $parsedData['title'] ?? $slug;
        }

        // Tính toán offset tiếp theo
        $nextOffset = $offset + $limit;
        $isFinished = $nextOffset >= $totalItems;

        return response()->json([
            'status' => 'success', 
            'is_finished' => $isFinished,
            'imported_count' => $importedCount,
            'current_offset' => $offset,
            'next_offset' => $nextOffset,
            'total_items' => $totalItems,
            'processed_titles' => $processedTitles,
            'message' => "Đã xử lý xong từ mục $offset đến " . min($nextOffset, $totalItems) . " (Tổng số: $totalItems bài)."
        ]);
    }

    /* =========================================================================
     * CÁC HÀM IMPORT VÀO DATABASE
     * ========================================================================= */
    private function importCategory($data)
    {
        $crawlMode = $data['crawl_mode'] ?? 'full';
        $updateFields = $data['update_fields'] ?? [];
        
        // Tìm xem category đã tồn tại chưa
        $category = PostCategoryModel::where('slug', $data['slug'])->first();

        $createdAt = !empty($data['created_at']) ? date('Y-m-d H:i:s', strtotime($data['created_at'])) : now();
        $updatedAt = !empty($data['updated_at']) ? date('Y-m-d H:i:s', strtotime($data['updated_at'])) : now();

        if ($crawlMode === 'partial') {
            if (!$category) return; // Nếu chọn cập nhật từng phần mà danh mục chưa tồn tại thì bỏ qua
            
            $updateData = [];
            if (in_array('title', $updateFields)) {
                $updateData['title'] = $data['title'] ?? 'No Title';
            }
            if (in_array('content', $updateFields)) {
                $updateData['description'] = $data['content'] ?? '';
            }
            if (in_array('thumbnail', $updateFields)) {
                $imageAction = $data['image_action'] ?? 'download';
                $updateData['thumbnail'] = ($imageAction === 'keep') 
                    ? ($data['og_image'] ?? '') 
                    : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'post_category') : '');
            }

            // 🚀 BỔ SUNG: Ngày tạo / Ngày cập nhật nếu bảng category có 2 cột này
            if (in_array('created_at', $updateFields) && !empty($data['created_at'])) {
                $updateData['created_at'] = $createdAt;
            }
            if (in_array('updated_at', $updateFields) && !empty($data['updated_at'])) {
                $updateData['updated_at'] = $updatedAt;
            }

            if (!empty($updateData)) {
                $category->update($updateData);
            }
            $categoryId = $category->id;
        } else {
            // Chế độ FULL cũ
            $imageAction = $data['image_action'] ?? 'download';
            $thumbnail = ($imageAction === 'keep') 
                ? ($data['og_image'] ?? '') 
                : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'post_category') : '');

            $category = PostCategoryModel::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title'       => $data['title'] ?? 'No Title',
                    'description' => $data['content'] ?? '',
                    'parent_id'   => null,
                    'thumbnail'   => $thumbnail,
                ]
            );
            $categoryId = $category->id;
        }
        
        // ĐỒNG BỘ DỮ LIỆU SEO VÀO BẢNG PHẲNG
        if ($crawlMode === 'full' || in_array('seo_title', $updateFields) || in_array('meta_desc', $updateFields)) {
            $seoTitle = !empty($data['seo_title']) ? $data['seo_title'] : ($data['title'] ?? 'No Title');
            $metaDesc = !empty($data['meta_desc']) ? $data['meta_desc'] : ($data['content'] ?? '');

            // Nếu là cập nhật từng phần, ta lấy dữ liệu SEO hiện tại làm fallback để không đè trống
            $existingSeo = DB::table('bm_seo_indexable')
                ->where('object_id', $categoryId)
                ->where('object_type', 'post_category')
                ->first();

            $seoUpdate = [];
            if ($crawlMode === 'full' || in_array('seo_title', $updateFields)) {
                $seoUpdate['seo_title'] = $seoTitle;
            } else {
                $seoUpdate['seo_title'] = $existingSeo->seo_title ?? '';
            }

            if ($crawlMode === 'full' || in_array('meta_desc', $updateFields)) {
                $seoUpdate['meta_desc'] = \Illuminate\Support\Str::limit(strip_tags($metaDesc), 300);
            } else {
                $seoUpdate['meta_desc'] = $existingSeo->meta_desc ?? '';
            }

            DB::table('bm_seo_indexable')->updateOrInsert(
                [
                    'object_id'   => $categoryId,
                    'object_type' => 'post_category'
                ],
                array_merge($seoUpdate, [
                    'is_robots_noindex' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ])
            );
        }

        // 2. 🚀 SỬ DỤNG HELPER CỦA POLYLANG ĐỂ ĐỒNG BỘ NGÔN NGỮ
        // - Tham số 1: ID của danh mục vừa tạo/cập nhật ($category->id)
        // - Tham số 2: Object Type (ở đây truyền cứng giá trị định danh là 'post_category' dựa theo hàm pp_get_taxonomy_map)
        // - Tham số 3: Mã ngôn ngữ bóc tách được (ví dụ: 'vi', 'en'), mặc định là 'vi'
        // - Tham số 4: $groupId để null vì đây là bài cào độc lập (hệ thống tự lấy $category->id làm group gốc)
        
        // $lang = $data['lang'] ?? 'vi';
        // if (function_exists('update_language_object_type')) {
        //     update_language_object_type($category->id, 'post_category', $lang, null);
        // }

        // 2. 🚀 XỬ LÝ ĐỒNG BỘ NGÔN NGỮ & NHÓM DỊCH (bm_translations)
        $lang = $data['lang'] ?? 'vi';
        $groupId = null;

        if (function_exists('update_language_object_type')) {
        
            // 🔍 Bước A: Quét các bản dịch liên quan xem có bản nào đã được import trước đó chưa
            if (!empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    $existingTransCat = PostCategoryModel::where('slug', $transInfo['slug'])->first();
                    
                    if ($existingTransCat) {
                        // Kiểm tra xem danh mục đã tồn tại này có bản ghi dịch thuật trong `bm_translations` chưa
                        $hasGroup = DB::table('bm_translations')
                            ->where('object_id', $existingTransCat->id)
                            ->where('object_type', 'post_category')
                            ->first();
                        
                        // Nếu tìm thấy, lấy luôn translation_group của nó làm nhóm chung
                        if ($hasGroup && !empty($hasGroup->translation_group)) {
                            $groupId = $hasGroup->translation_group;
                            break; // Thoát vòng lặp khi tìm thấy nhóm gốc
                        }
                    }
                }
            }

            // 📝 Bước B: Cập nhật ngôn ngữ và gán vào nhóm dịch chung cho danh mục hiện tại
            update_language_object_type($category->id, 'post_category', $lang, $groupId);

            // 🔄 Bước C: Nếu ban đầu chưa có Group gốc (đây là bài import đầu tiên của cụm), 
            // hệ thống sẽ tự sinh group bằng chính ID hiện tại. Ta lấy ra để map ngược cho các bản dịch sau.
            if (empty($groupId)) {
                $currentRelation = DB::table('bm_translations')
                    ->where('object_id', $category->id)
                    ->where('object_type', 'post_category')
                    ->first();
                $groupId = $currentRelation ? $currentRelation->translation_group : null;
            }

            // 🔗 Bước D: Áp ngược translation_group này cho các bản dịch liên quan nếu chúng đã lỡ nằm ở group khác hoặc tạo trước
            if (!empty($groupId) && !empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    if ($transLang === $lang) continue;

                    $relatedCat = PostCategoryModel::where('slug', $transInfo['slug'])->first();
                    if ($relatedCat) {
                        update_language_object_type($relatedCat->id, 'post_category', $transLang, $groupId);
                    }
                }
            }
        }
    }

    /**
     * Hàm tự động Import/Tạo mới Tag nếu chưa tồn tại
     */
    private function importTag(array $tagInfo)
    {
        if (empty($tagInfo['slug'])) {
            return null;
        }

        $title = $tagInfo['name'] ?? 'No Title';
        $slug  = $tagInfo['slug'];

        // Sử dụng updateOrCreate để tự tạo mới nếu chưa có hoặc trả về Tag đã tồn tại
        return TagModel::updateOrCreate(
            ['slug' => $slug],
            [
                'title'       => $title,
                'description' => null,
            ]
        );
    }

    private function importPost($data)
    {
        $crawlMode = $data['crawl_mode'] ?? 'full';
        $updateFields = $data['update_fields'] ?? [];
        $userId = $data['user_id'] ?? 1; // Sử dụng User ID được chọn từ UI thay vì cố định 1

        $post = PostModel::where('slug', $data['slug'])->first();

        // Chuẩn hóa dữ liệu ngày tháng
        $createdAt = !empty($data['created_at']) ? date('Y-m-d H:i:s', strtotime($data['created_at'])) : now();
        $updatedAt = !empty($data['updated_at']) ? date('Y-m-d H:i:s', strtotime($data['updated_at'])) : now();

        if ($crawlMode === 'partial') {
            if (!$post) return; // Không có bài này thì bỏ qua

            $updateData = [];
            if (in_array('title', $updateFields)) {
                $updateData['title'] = $data['title'] ?? 'No Title';
            }
            if (in_array('content', $updateFields)) {
                $updateData['content'] = $data['content'] ?? '';
                $updateData['excerpt'] = $data['excerpt'] ?? '';
            }
            if (in_array('thumbnail', $updateFields)) {
                $imageAction = $data['image_action'] ?? 'download';
                $updateData['thumbnail'] = ($imageAction === 'keep') 
                    ? ($data['og_image'] ?? '') 
                    : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'post') : '');
            }

            // 🚀 BỔ SUNG: Cập nhật Ngày tạo & Ngày cập nhật
            if (in_array('created_at', $updateFields) && !empty($data['created_at'])) {
                $updateData['created_at'] = $createdAt;
            }
            if (in_array('updated_at', $updateFields) && !empty($data['updated_at'])) {
                $updateData['updated_at'] = $updatedAt;
            }
            
            // Cập nhật thêm User ID được chọn cho bài viết cũ nếu muốn
            $updateData['user_id'] = $userId; 

            if (!empty($updateData)) {
                $post->update($updateData);
            }
            $postId = $post->id;

            // 🚀 BỔ SUNG: Cập nhật Danh mục trong chế độ Partial
            if (in_array('categories', $updateFields) && !empty($data['categories']) && is_array($data['categories'])) {
                $this->syncPostCategories($post, $data['categories']);
            }

            // 🚀 BỔ SUNG: Cập nhật Tags trong chế độ Partial
            if (in_array('tags', $updateFields) && !empty($data['tags']) && is_array($data['tags'])) {
                $this->syncPostTags($post, $data['tags']);
            }
        } else {
            // Chế độ FULL cũ
            $imageAction = $data['image_action'] ?? 'download';
            $thumbnail = ($imageAction === 'keep') 
                ? ($data['og_image'] ?? '') 
                : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'post') : '');

            $post = PostModel::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title'      => $data['title'] ?? 'No Title',
                    'content'    => $data['content'] ?? '',
                    'excerpt'    => $data['excerpt'] ?? '',
                    'status'     => 'publish',
                    'user_id'    => $userId,
                    'thumbnail'  => $thumbnail,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]
            );

            $postId = $post->id;

            // Logic tự động gắn TẤT CẢ danh mục vào bài viết
            if (!empty($data['categories']) && is_array($data['categories'])) {
                $this->syncPostCategories($post, $data['categories']);
            }

            // 🚀 BỔ SUNG: Tự động gắn TẤT CẢ Tags vào bài viết
            if (!empty($data['tags']) && is_array($data['tags'])) {
                $this->syncPostTags($post, $data['tags']);
            }
        }

        // ĐỒNG BỘ DỮ LIỆU VÀO BẢNG PHẲNG SEO MỚI
        if ($crawlMode === 'full' || in_array('seo_title', $updateFields) || in_array('meta_desc', $updateFields)) {
            $seoTitle = !empty($data['seo_title']) ? $data['seo_title'] : ($data['title'] ?? 'No Title');
            $metaDesc = !empty($data['meta_desc']) ? $data['meta_desc'] : ($data['excerpt'] ?? '');

            $existingSeo = DB::table('bm_seo_indexable')
                ->where('object_id', $postId)
                ->where('object_type', 'post')
                ->first();

            $seoUpdate = [];
            if ($crawlMode === 'full' || in_array('seo_title', $updateFields)) {
                $seoUpdate['seo_title'] = $seoTitle;
            } else {
                $seoUpdate['seo_title'] = $existingSeo->seo_title ?? '';
            }

            if ($crawlMode === 'full' || in_array('meta_desc', $updateFields)) {
                $seoUpdate['meta_desc'] = \Illuminate\Support\Str::limit(strip_tags($metaDesc), 300);
            } else {
                $seoUpdate['meta_desc'] = $existingSeo->meta_desc ?? '';
            }

            DB::table('bm_seo_indexable')->updateOrInsert(
                [
                    'object_id'   => $postId,
                    'object_type' => 'post'
                ],
                array_merge($seoUpdate, [
                    'is_robots_noindex' => 1,
                    'created_at' => $createdAt,
                    'updated_at' => now()
                ])
            );
        }

        // 2. 🚀 XỬ LÝ ĐỒNG BỘ NGÔN NGỮ & NHÓM DỊCH (bm_translations)
        $lang = $data['lang'] ?? 'vi';
        $groupId = null;

        if (function_exists('update_language_object_type')) {
            
            // 🔍 Bước A: Quét tìm translation_group từ các bài viết bản dịch khác đã được import trước đó
            if (!empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    $existingTransPost = PostModel::where('slug', $transInfo['slug'])->first();
                    
                    if ($existingTransPost) {
                        // Kiểm tra xem bài viết đã tồn tại này đã được ghi nhận trong bảng bm_translations chưa
                        $hasGroup = DB::table('bm_translations')
                            ->where('object_id', $existingTransPost->id)
                            ->where('object_type', 'post')
                            ->first();
                        
                        // Nếu đã có group, lấy luôn translation_group của nó làm nhóm chung cho cả cụm bài này
                        if ($hasGroup && !empty($hasGroup->translation_group)) {
                            $groupId = $hasGroup->translation_group;
                            break; // Tìm thấy group chung thì dừng quét ngay
                        }
                    }
                }
            }

            // 📝 Bước B: Cập nhật ngôn ngữ và đưa bài viết hiện tại vào đúng nhóm dịch
            update_language_object_type($post->id, 'post', $lang, $groupId);

            // 🔄 Bước C: Nếu đây là bài đầu tiên của cụm được import (chưa có group gốc trước đó),
            // helper sẽ tự động sinh group bằng chính ID bài này. Ta lấy group_id vừa sinh đó ra để map ngược.
            if (empty($groupId)) {
                $currentRelation = DB::table('bm_translations')
                    ->where('object_id', $post->id)
                    ->where('object_type', 'post')
                    ->first();
                $groupId = $currentRelation ? $currentRelation->translation_group : null;
            }

            // 🔗 Bước D: Áp ngược translation_group chung này cho các bài dịch liên quan đã có trong DB
            if (!empty($groupId) && !empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    if ($transLang === $lang) continue;

                    $relatedPost = PostModel::where('slug', $transInfo['slug'])->first();
                    if ($relatedPost) {
                        update_language_object_type($relatedPost->id, 'post', $transLang, $groupId);
                    }
                }
            }
        }

        // Lưu các cấu hình tùy biến bổ sung vào Post Meta
        if (!empty($data['meta_fields'])) {
            foreach ($data['meta_fields'] as $key => $value) {
                PostMetaModel::updateOrCreate(
                    ['post_id' => $post->id, 'meta_key' => $key],
                    ['meta_value' => $value]
                );
            }
        }
    }

    private function importPage($data)
    {
        $crawlMode = $data['crawl_mode'] ?? 'full';
        $updateFields = $data['update_fields'] ?? [];
        $userId = $data['user_id'] ?? 1;

        $page = PageModel::where('slug', $data['slug'])->first();

        $createdAt = !empty($data['created_at']) ? date('Y-m-d H:i:s', strtotime($data['created_at'])) : now();
        $updatedAt = !empty($data['updated_at']) ? date('Y-m-d H:i:s', strtotime($data['updated_at'])) : now();

        if ($crawlMode === 'partial') {
            if (!$page) return;

            $updateData = [];
            if (in_array('title', $updateFields)) {
                $updateData['title'] = $data['title'] ?? 'No Title';
            }
            if (in_array('content', $updateFields)) {
                $updateData['content'] = $data['content'] ?? '';
                $updateData['excerpt'] = $data['excerpt'] ?? '';
            }
            if (in_array('thumbnail', $updateFields)) {
                $imageAction = $data['image_action'] ?? 'download';
                $updateData['thumbnail'] = ($imageAction === 'keep') 
                    ? ($data['og_image'] ?? '') 
                    : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'page') : '');
            }

            // 🚀 BỔ SUNG: Cập nhật Ngày tạo / Ngày cập nhật cho Page
            if (in_array('created_at', $updateFields) && !empty($data['created_at'])) {
                $updateData['created_at'] = $createdAt;
            }
            if (in_array('updated_at', $updateFields) && !empty($data['updated_at'])) {
                $updateData['updated_at'] = $updatedAt;
            }
            
            $updateData['user_id'] = $userId;

            if (!empty($updateData)) {
                $page->update($updateData);
            }
            $pageId = $page->id;
        } else {
            // Chế độ FULL cũ
            $imageAction = $data['image_action'] ?? 'download';
            $thumbnail = ($imageAction === 'keep') 
                ? ($data['og_image'] ?? '') 
                : (!empty($data['og_image']) ? downloadAndSaveThumbnail($data['og_image'], 'page') : '');

            $page = PageModel::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title'     => $data['title'] ?? 'No Title',
                    'content'   => $data['content'] ?? '',
                    'excerpt'   => $data['excerpt'] ?? '',
                    'status'    => 'publish',
                    'user_id'   => $userId,
                    'thumbnail' => $thumbnail,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]
            );

            $pageId = $page->id;
        }

        // ĐỒNG BỘ DỮ LIỆU VÀO BẢNG PHẲNG SEO MỚI
        if ($crawlMode === 'full' || in_array('seo_title', $updateFields) || in_array('meta_desc', $updateFields)) {
            $seoTitle = !empty($data['seo_title']) ? $data['seo_title'] : ($data['title'] ?? 'No Title');
            $metaDesc = !empty($data['meta_desc']) ? $data['meta_desc'] : ($data['excerpt'] ?? '');

            $existingSeo = DB::table('bm_seo_indexable')
                ->where('object_id', $pageId)
                ->where('object_type', 'page')
                ->first();

            $seoUpdate = [];
            if ($crawlMode === 'full' || in_array('seo_title', $updateFields)) {
                $seoUpdate['seo_title'] = $seoTitle;
            } else {
                $seoUpdate['seo_title'] = $existingSeo->seo_title ?? '';
            }

            if ($crawlMode === 'full' || in_array('meta_desc', $updateFields)) {
                $seoUpdate['meta_desc'] = \Illuminate\Support\Str::limit(strip_tags($metaDesc), 300);
            } else {
                $seoUpdate['meta_desc'] = $existingSeo->meta_desc ?? '';
            }

            DB::table('bm_seo_indexable')->updateOrInsert(
                [
                    'object_id'   => $pageId,
                    'object_type' => 'page'
                ],
                array_merge($seoUpdate, [
                    'is_robots_noindex' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ])
            );
        }

        // 2. 🚀 XỬ LÝ ĐỒNG BỘ NGÔN NGỮ & NHÓM DỊCH (bm_translations)
        $lang = $data['lang'] ?? 'vi';
        $groupId = null;

        if (function_exists('update_language_object_type')) {
            
            // 🔍 Bước A: Quét tìm translation_group từ các trang bản dịch đã có sẵn trong DB
            if (!empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    $existingTransPage = PageModel::where('slug', $transInfo['slug'])->first();
                    
                    if ($existingTransPage) {
                        $hasGroup = DB::table('bm_translations')
                            ->where('object_id', $existingTransPage->id)
                            ->where('object_type', 'page')
                            ->first();
                        
                        if ($hasGroup && !empty($hasGroup->translation_group)) {
                            $groupId = $hasGroup->translation_group;
                            break;
                        }
                    }
                }
            }

            // 📝 Bước B: Đưa trang hiện tại vào đúng ngôn ngữ và đúng nhóm dịch
            update_language_object_type($page->id, 'page', $lang, $groupId);

            // 🔄 Bước C: Lấy translation_group vừa tự sinh ra nếu trang này là trang đầu tiên của cụm dịch được import
            if (empty($groupId)) {
                $currentRelation = DB::table('bm_translations')
                    ->where('object_id', $page->id)
                    ->where('object_type', 'page')
                    ->first();
                $groupId = $currentRelation ? $currentRelation->translation_group : null;
            }

            // 🔗 Bước D: Đồng bộ đồng loạt translation_group cho tất cả các trang bản dịch còn lại
            if (!empty($groupId) && !empty($data['translations'])) {
                foreach ($data['translations'] as $transLang => $transInfo) {
                    if ($transLang === $lang) continue;

                    $relatedPage = PageModel::where('slug', $transInfo['slug'])->first();
                    if ($relatedPage) {
                        update_language_object_type($relatedPage->id, 'page', $transLang, $groupId);
                    }
                }
            }
        }

        // 3. Lưu dữ liệu bổ sung vào Page Meta (Giữ nguyên cấu trúc của bạn)
        if (!empty($data['meta_fields'])) {
            foreach ($data['meta_fields'] as $key => $value) {
                PageMetaModel::updateOrCreate(
                    ['page_id' => $page->id, 'meta_key' => $key],
                    ['meta_value' => $value]
                );
            }
        }

        // Lưu dữ liệu vào Page Meta
        if (!empty($data['meta_fields'])) {
            foreach ($data['meta_fields'] as $key => $value) {
                PageMetaModel::updateOrCreate(
                    ['page_id' => $page->id, 'meta_key' => $key],
                    ['meta_value' => $value]
                );
            }
        }
    }

    /* =========================================================================
     * CÁC HÀM CÀO DỮ LIỆU HTML & BÓC TÁCH XPATH
     * ========================================================================= */

    public static function getHtmlFromUrl($url) 
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $htmlData = curl_exec($ch);

        if (curl_errno($ch)) {
            $err = curl_error($ch);
            curl_close($ch);
            return "Lỗi cURL: " . $err;
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return "Lỗi! HTTP Code: " . $httpCode;
        }

        return $htmlData; 
    }

    public static function parseHtmlData($html, $slug, $type, $selectors, $imageAction = 'download')
    {
        $dom = new \DOMDocument();
        // Tắt báo lỗi HTML không chuẩn của DOMDocument để tránh tràn log
        libxml_use_internal_errors(true);
        // @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        // 🔄 SỬA DÒNG NÀY: Thay vì mb_convert_encoding với 'HTML-ENTITIES'
        // Hãy chèn trực tiếp thẻ meta charset vào chuỗi HTML để DOMDocument tự nhận diện:
        $html = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $html;
        @$dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xpath = new \DOMXPath($dom);
        libxml_clear_errors();

        $data = [
            'slug'        => $slug,
            'title'       => '',
            'content'     => '',
            'excerpt'     => '',
            'seo_title'   => '',
            'meta_desc'   => '',
            'og_image'    => '',
            'lang'        => 'vi',
            'translations'=> [],
            'created_at'   => null,
            'updated_at'   => null,
        ];

        // 💡 TỰ ĐỘNG BÓC TÁCH TẤT CẢ DANH MỤC TỪ articleSection TRONG YOAST SEO JSON-LD
        $data['categories'] = []; // Lưu danh sách các danh mục tìm thấy
        // Khởi tạo mảng chứa tags
        $data['tags'] = [];

        try {
            $jsonNode = $xpath->query("//script[contains(@class, 'yoast-schema-graph')]");
            if ($jsonNode && $jsonNode->length > 0) {
                $jsonData = json_decode($jsonNode->item(0)->nodeValue, true);
                
                if (isset($jsonData['@graph']) && is_array($jsonData['@graph'])) {
                    foreach ($jsonData['@graph'] as $graphItem) {
                        // Tìm object có @type chứa 'Article' hoặc 'BlogPosting'
                        $types = (array) ($graphItem['@type'] ?? []);
                        if (in_array('Article', $types) || in_array('BlogPosting', $types)) {
                            
                            // 1. Bóc tách Categories (Đã có sẵn)
                            if (!empty($graphItem['articleSection'])) {
                                $sections = (array) $graphItem['articleSection'];
                                foreach ($sections as $rawCategory) {
                                    $catName = trim(html_entity_decode($rawCategory, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                    $catSlug = \Illuminate\Support\Str::slug($catName);
                                    
                                    if (!empty($catSlug)) {
                                        $data['categories'][] = [
                                            'name' => $catName,
                                            'slug' => $catSlug
                                        ];
                                    }
                                }
                            }

                            // 2. BÓC TÁCH TAGS TỪ KEYWORDS (Bổ sung mới)
                            if (!empty($graphItem['keywords'])) {
                                $keywords = (array) $graphItem['keywords'];
                                foreach ($keywords as $rawTag) {
                                    $tagName = trim(html_entity_decode($rawTag, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                    $tagSlug = \Illuminate\Support\Str::slug($tagName);
                                    
                                    if (!empty($tagSlug)) {
                                        $data['tags'][] = [
                                            'name' => $tagName,
                                            'slug' => $tagSlug
                                        ];
                                    }
                                }
                            }

                            break;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi parse JSON
        }

        // 💡 TỰ ĐỘNG BÓC TÁCH NGÀY TẠO TỪ META TAGS
        try {
            // Cách 1: Tìm theo property trước (Phổ biến nhất ở bài viết Yoast SEO)
            $publishedNode = @$xpath->query("//meta[@property='article:published_time']");
            
            // Cách 2: Nếu cách 1 trống, tìm theo name='publish-date' hoặc các biến thể khác
            if (!$publishedNode || $publishedNode->length === 0) {
                $publishedNode = @$xpath->query("//meta[@name='publish-date']");
            }
            
            // Cách 3: Dự phòng thêm trường hợp og:published_time
            if (!$publishedNode || $publishedNode->length === 0) {
                $publishedNode = @$xpath->query("//meta[@property='og:published_time']");
            }

            // Nếu tìm thấy ở bất kỳ cách nào thì tiến hành parse dữ liệu
            if ($publishedNode && $publishedNode->length > 0) {
                $contentAttr = $publishedNode->item(0)->getAttribute('content');
                if (!empty($contentAttr)) {
                    $data['created_at'] = date('Y-m-d H:i:s', strtotime($contentAttr));
                }
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi parse ngày tháng
        }

        // 💡 TỰ ĐỘNG BÓC TÁCH NGÀY CẬP NHẬT TỪ META TAGS
        try {
            $modifiedNode = @$xpath->query("//meta[@property='article:modified_time']");
            
            if (!$modifiedNode || $modifiedNode->length === 0) {
                $modifiedNode = @$xpath->query("//meta[@property='og:updated_time']");
            }

            if ($modifiedNode && $modifiedNode->length > 0) {
                $contentAttr = $modifiedNode->item(0)->getAttribute('content');
                if (!empty($contentAttr)) {
                    $data['updated_at'] = date('Y-m-d H:i:s', strtotime($contentAttr));
                }
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi
        }

        // 💡 TỰ ĐỘNG BÓC TÁCH NGÔN NGỮ TỪ THẺ <html lang="...">
        try {
            $htmlNode = $xpath->query('/html');
            if ($htmlNode && $htmlNode->length > 0) {
                $htmlLang = $htmlNode->item(0)->getAttribute('lang');
                if (!empty($htmlLang)) {
                    // Thường giá trị trả về dạng "vi-VN" hoặc "en-US", ta cắt ra lấy 2 ký tự đầu "vi", "en"
                    $data['lang'] = strtolower(substr(explode('-', $htmlLang)[0], 0, 2));
                }
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi
        }

        // 💡 BÓC TÁCH CÁC THẺ ALTERNATE HREFLANG
        try {
            $alternateNodes = $xpath->query("//link[@rel='alternate' and @hreflang]");
            if ($alternateNodes && $alternateNodes->length > 0) {
                foreach ($alternateNodes as $node) {
                    $hreflang = strtolower(substr(explode('-', $node->getAttribute('hreflang'))[0], 0, 2));
                    $href = $node->getAttribute('href');
                    
                    if (!empty($hreflang) && !empty($href)) {
                        // Lấy slug từ link bản dịch để sau này mapping trong DB
                        $transSlug = pathinfo($href, PATHINFO_FILENAME);
                        
                        $data['translations'][$hreflang] = [
                            'url'  => $href,
                            'slug' => $transSlug
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi
        }

        // 1. Bóc tách Tiêu đề (Có kiểm tra lỗi XPath)
        if (!empty($selectors['title'])) {
            try {
                $h1Node = @$xpath->query($selectors['title']);
                if ($h1Node && $h1Node->length > 0) {
                    $data['title'] = trim($h1Node->item(0)->nodeValue);
                }
            } catch (\Exception $e) {
                $data['title'] = '[Lỗi XPath Tiêu đề: Cú pháp không hợp lệ]';
            }
        } else {
            $data['title'] = '[Chưa cấu hình Selector Tiêu đề]';
        }

        // 2. Bóc tách Nội dung (Có kiểm tra lỗi XPath)
        if (!empty($selectors['content'])) {
            try {
                $contentNode = @$xpath->query($selectors['content']);
                if ($contentNode && $contentNode->length > 0) {
                    $innerHTML = "";
                    
                    // Duyệt qua TẤT CẢ các node tìm được
                    foreach ($contentNode as $node) {

                        // 🛑 1. LOẠI BỎ CÁC THẺ RÁC VÀ COMPONENT KHÔNG NÊN CÓ
                        // Tạo một XPath phụ dựa trên node hiện tại
                        $subXpath = new \DOMXPath($node->ownerDocument);

                        // Danh sách các selector rác cần xoá bỏ tận gốc
                        $junkQuery = "
                            .//*[contains(@class, 'yoast-breadcrumbs')] 
                            | .//*[contains(@class, 'wp-block-spacer')] 
                            | .//*[contains(@class, 'ez-toc-container')] 
                            | .//*[contains(@class, 'ez-toc-title')]
                            | .//*[starts-with(@id, 'section_')]
                            | .//*[starts-with(@class, 'section_')]
                            | .//script
                            | .//style
                            | .//iframe
                        ";

                        $junkNodes = $subXpath->query($junkQuery, $node);
                        if ($junkNodes) {
                            // Xoá ngược từ dưới lên hoặc chuyển sang array để không bị hỏng con trỏ DOM
                            $nodesToRemove = [];
                            foreach ($junkNodes as $junk) {
                                $nodesToRemove[] = $junk;
                            }
                            foreach ($nodesToRemove as $junk) {
                                if ($junk->parentNode) {
                                    $junk->parentNode->removeChild($junk);
                                }
                            }
                        }

                        // 🚀 2. Xử lý tải ảnh nếu imageAction === 'download'
                        if ($imageAction === 'download') {
                            $imgNodes = $node->getElementsByTagName('img');
                            foreach ($imgNodes as $img) {
                                $src = $img->getAttribute('src');
                                if (!empty($src) && (strpos($src, 'http://') === 0 || strpos($src, 'https://') === 0)) {
                                    try {
                                        $localPath = downloadAndSaveThumbnail($src, $type);
                                        if (!empty($localPath)) {
                                            $img->setAttribute('src', asset($localPath));
                                            if ($img->hasAttribute('srcset')) {
                                                $img->removeAttribute('srcset');
                                            }
                                        }
                                    } catch (\Exception $ex) {
                                        Log::error("Không thể tải ảnh trong bài viết: " . $src . " - Lỗi: " . $ex->getMessage());
                                    }
                                }
                            }
                        }
                        
                        $innerHTML .= $dom->saveHTML($node);
                    }
                    
                    // 🟢 3. Làm sạch nhẹ chuỗi HTML sau khi xuất
                    // Xoá thẻ span ez-toc-section & ez-toc-section-end
                    $innerHTML = preg_replace('/<span\b[^>]*class="[^"]*ez-toc-section[^"]*"[^>]*>.*?<\/span>/i', '', $innerHTML);
                    $innerHTML = preg_replace('/<span\b[^>]*class="[^"]*ez-toc-section-end[^"]*"[^>]*>.*?<\/span>/i', '', $innerHTML);

                    // Làm sạch thuộc tính id trùng lặp trên các thẻ Heading gốc
                    $innerHTML = preg_replace_callback('/<h([1-6])([^>]*)>(.*?)<\/h\1>/iU', function ($matches) {
                        $tag = $matches[1];
                        $attributes = $matches[2];
                        $titleContent = $matches[3];

                        $cleanAttributes = preg_replace('/\s*id=["\'][^"\']*["\']/i', '', $attributes);
                        return '<h' . $tag . trim($cleanAttributes) . '>' . $titleContent . '</h' . $tag . '>';
                    }, $innerHTML);

                    // 🟢 4. Dùng strip_tags lọc lại lần cuối để CHỈ GIỮ LẠI CÁC THẺ CKEDITOR CHẤP NHẬN
                    $allowedTags = '<h1><h2><h3><h4><h5><h6><p><blockquote><ul><ol><li><img><figure><figcaption><a><b><strong><i><em><table><thead><tbody><tr><th><td><br><hr>';
                    $data['content'] = strip_tags($innerHTML, $allowedTags);
                    $data['excerpt'] = wp_strip_all_tags_excerpt($data['content']);
                } else {
                    $data['content'] = '<span style="color:orange;">[Không tìm thấy nội dung khớp với XPath này]</span>';
                }
            } catch (\Exception $e) {
                $data['content'] = '<span style="color:red;">[Lỗi XPath Nội dung: Cú pháp không hợp lệ. Vui lòng kiểm tra lại!]</span>';
            }
        } else {
            $data['content'] = '<span style="color:red;">[Chưa cấu hình Selector Nội dung]</span>';
        }

        // 3. Bóc tách các thẻ SEO mặc định
        try {
            $seoTitleNode = @$xpath->query('//title');
            if ($seoTitleNode && $seoTitleNode->length > 0) {
                $data['seo_title'] = trim($seoTitleNode->item(0)->nodeValue);
            }
            $metaDescNode = @$xpath->query("//meta[@name='description']");
            if ($metaDescNode && $metaDescNode->length > 0) {
                $data['meta_desc'] = trim($metaDescNode->item(0)->getAttribute('content'));
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi thẻ SEO hệ thống
        }

        // 💡 TỰ ĐỘNG BÓC TÁCH ẢNH ĐẠI DIỆN TỪ OG:IMAGE
        try {
            $ogImageNode = @$xpath->query("//meta[@property='og:image']");
            if ($ogImageNode && $ogImageNode->length > 0) {
                $data['og_image'] = trim($ogImageNode->item(0)->getAttribute('content'));
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu lỗi thẻ OG hệ thống
        }

        $data['image_action'] = $imageAction;

        return $data;
    }

    /**
     * Helper đồng bộ danh mục vào bài viết (TỰ ĐỘNG TẠO danh mục nếu chưa có)
     */
    private function syncPostCategories($post, array $categories)
    {
        $categoryIds = [];
        $isPrimary = true;

        foreach ($categories as $catInfo) {
            if (empty($catInfo['slug'])) continue;

            $catName = $catInfo['name'] ?? 'No Name';
            $catSlug = $catInfo['slug'];

            // Tự động tìm hoặc tạo mới Danh mục nếu chưa có trong DB
            $category = PostCategoryModel::firstOrCreate(
                ['title' => $catName], // Tìm theo tên
                [
                    'slug'        => $catSlug, // Tạo mới thì lấy slug này
                    'description' => null,
                    'parent_id'   => null,
                ]
            );

            if ($category) {
                // Thêm vào mảng với pivot values (is_primary)
                $categoryIds[$category->id] = ['is_primary' => $isPrimary ? 1 : 0];
                $isPrimary = false; // Chỉ danh mục đầu tiên trong mảng mới là Primary
            }
        }

        if (!empty($categoryIds)) {
            // Đồng bộ toàn bộ danh mục vào bảng trung gian
            $post->categories()->sync($categoryIds);
        }
    }

    /**
     * Helper đồng bộ danh sách Tags vào Bài viết (bm_post_tag)
     */
    private function syncPostTags($post, array $tags)
    {
        $tagIds = [];

        foreach ($tags as $tagInfo) {
            // Tự động kiểm tra & tạo Tag nếu chưa có
            $tag = $this->importTag($tagInfo);

            if ($tag) {
                $tagIds[] = $tag->id;
            }
        }

        if (!empty($tagIds)) {
            // Đồng bộ danh sách tag_id vào quan hệ posts -> tags
            $post->tags()->sync($tagIds);
        }
    }
}

/**
 * Hàm bổ trợ cắt chuỗi làm Excerpt ngắn gọn cho Post/Page
 */
function wp_strip_all_tags_excerpt($text, $length = 120) {
    // 1. Loại bỏ toàn bộ các thẻ HTML
    $text = strip_tags($text);
    
    // 2. 🌟 QUAN TRỌNG: Lọc bỏ toàn bộ các ký tự hoặc byte bị lỗi mã hóa UTF-8 trước khi xử lý
    $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    
    // 3. Làm sạch khoảng trắng thừa và xuống dòng thừa
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    // 4. Cắt chuỗi theo ký tự Multibyte an toàn (Áp dụng hoàn hảo cho cả tiếng Nhật, Việt, Anh)
    if (mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '...';
    }
    
    return $text;
}