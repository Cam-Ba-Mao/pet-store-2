@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Crawl Động')
@section('content')
<div class="bm-admin-title">
    <h1>Plugin Thu thập & Import Dữ liệu Tự động</h1>
</div>
<div class="bm-admin-content">
    <div class="bm-row"> 
        
        <div class="bm-column settings-column">
            <h3 class="column-title">🛠️ Cài đặt Cấu trúc Website</h3>
            
            <div class="form-group">
                <label class="form-label">1. Nguồn danh sách bài viết / URL:</label>
                <div class="radio-group mb-2">
                    <label class="radio-label">
                        <input type="radio" name="source_type" value="sitemap" checked onchange="toggleSourceType(this.value)"> Từ Sitemap XML
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="source_type" value="manual" onchange="toggleSourceType(this.value)"> Chọn/Nhập URL thủ công
                    </label>
                </div>

                <!-- Khối Sitemap (Mặc định hiện) -->
                <div id="sitemap_wrapper">
                    <input type="url" id="sitemap_url" value="https://jonathanmpham.com/category-sitemap.xml" class="form-input">
                </div>

                <!-- Khối Nhập URL thủ công (Mặc định ẩn) -->
                <div id="manual_url_wrapper" style="display: none;">
                    <textarea id="manual_urls" class="form-input" rows="5" placeholder="Nhập danh sách đường dẫn bài post cần update (Mỗi link một dòng)..."></textarea>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">2. Loại dữ liệu đích (Import vào đâu?):</label>
                <select id="post_type" class="form-select">
                    <option value="post">Bài viết (Posts)</option>
                    <option value="page">Trang tĩnh (Pages)</option>
                    <option value="category" selected>Danh mục (Categories)</option>
                </select>
            </div>

            <!-- MỚI: Thêm select gán bài viết cho User -->
            <div class="form-group">
                <label class="form-label">3. Gán bài viết cho User:</label>
                <select id="user_id" class="form-select">
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->display_name }} (ID: {{ $user->id }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">4. Cấu hình Selector tiêu đề (XPath):</label>
                <input type="text" id="selector_title" value="//h1" placeholder="Ví dụ: //h1 hoặc //h2[@class='title']" class="form-input">
            </div>

            <div class="form-group">
                <label class="form-label">5. Cấu hình Selector nội dung (XPath):</label>
               <input type="text" id="selector_content" value='//div[contains(@@class, "entry-content")]' placeholder="Ví dụ: //div[@id='content']" class="form-input">
            </div>

            <div class="form-group">
                <label class="form-label">6. Xử lý hình ảnh trong nội dung:</label>
                <div class="radio-group">
                    <label class="radio-label">
                        <input type="radio" name="image_action" value="download" checked> Tải ảnh về host & thay link
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="image_action" value="keep"> Giữ nguyên link gốc
                    </label>
                </div>
            </div>

            <!-- SỬA ĐỔI: Thay đổi Chế độ cập nhật dữ liệu -->
            <div class="form-group">
                <label class="form-label">7. Chế độ cập nhật dữ liệu:</label>
                <div class="radio-group">
                    <label class="radio-label">
                        <input type="radio" name="crawl_mode" value="full" checked> Cào đầy đủ (Nội dung, Ảnh, SEO...)
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="crawl_mode" value="partial"> Chỉ cập nhật 1 phần dữ liệu
                    </label>
                </div>

                <!-- MỚI: Checkbox chọn trường cập nhật, mặc định ẩn (chỉ hiện khi chọn "Chỉ cập nhật 1 phần dữ liệu") -->
                <div id="partial_fields_wrapper" style="display: none;">
                    <p>Chọn các trường muốn cập nhật:</p>
                    <div class="list-option-update">
                        <label>
                            <input type="checkbox" name="update_fields[]" value="title"> Tiêu đề (Title)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="content"> Nội dung (Content)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="thumbnail"> Ảnh đại diện (Thumbnail)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="seo_title" checked> SEO Title
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="meta_desc" checked> Meta Description
                        </label>
                        <!-- BỔ SUNG CÁC TRƯỜNG MỚI -->
                        <label>
                            <input type="checkbox" name="update_fields[]" value="created_at"> Ngày tạo (Created At)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="updated_at"> Ngày cập nhật (Updated At)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="categories"> Danh mục (Categories)
                        </label>
                        <label>
                            <input type="checkbox" name="update_fields[]" value="tags"> Thẻ (Tags)
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="bm-column action-column">
            <h3 class="column-title">⚡ Thực thi Tiến trình</h3>
            
            <p class="action-recommendation">Khuyến nghị nên bấm nút <strong>Xem trước cấu trúc</strong> để kiểm tra dữ liệu bóc tách thực tế trước khi bấm Lưu chính thức tránh lỗi dữ liệu.</p>
            
            <div class="button-group" id="crawl-actions-wrapper"
                data-token="{{ csrf_token() }}"
                data-preview-route="{{ route('crawl.preview') }}"
                data-execute-route="{{ route('crawl.execute') }}">
                <button id="btn-preview-crawl" class="btn btn-preview">
                    👁️ Xem trước Cấu trúc
                </button>

                <button id="btn-start-crawl" class="btn btn-start">
                    🚀 Lưu & Chạy chính thức
                </button>
            </div>

            <div id="progress-container">
                <div class="progress-info">
                    <span>📊 Tiến độ hoàn thành:</span>
                    <span id="progress-text">0% (0/0)</span>
                </div>
                <div class="progress-track">
                    <div id="progress-bar"></div>
                </div>
            </div>

            <div id="crawl-status">
                Sẵn sàng...
            </div>
        </div>
    </div>

    <div id="preview-container">
        <h3 class="preview-title">📊 Kết quả bóc tách thử nghiệm (1 bài đầu tiên)</h3>
        <p class="preview-url-meta"><strong>URL Test:</strong> <a id="preview-url" href="#" target="_blank"></a></p>
        
        <table class="preview-table">
            <thead>
                <tr>
                    <th>Trường dữ liệu</th>
                    <th>Giá trị bóc tách được</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Ảnh đại diện (og:image)</td>
                    <td>
                        <div id="preview-img-wrapper">
                            <img id="preview-thumb-src" src="" alt="Thumbnail">
                        </div>
                        <span id="preview-thumb-url"></span>
                    </td>
                </tr>
                <tr>
                    <td>Tiêu đề (Title)</td>
                    <td id="preview-title" class="text-bold text-blue"></td>
                </tr>
                <tr>
                    <td>Slug</td>
                    <td id="preview-slug" class="text-code"></td>
                </tr>
                <tr>
                    <td>SEO Title</td>
                    <td id="preview-seo-title"></td>
                </tr>
                <tr>
                    <td>Meta Description</td>
                    <td id="preview-meta-desc" class="text-muted"></td>
                </tr>
                <tr>
                    <td>Mô tả ngắn (Excerpt)</td>
                    <td id="preview-excerpt" class="text-italic"></td>
                </tr>
                <tr>
                    <td>Nội dung (HTML)</td>
                    <td>
                        <div id="preview-content"></div>
                    </td>
                </tr>
                <tr>
                    <td>Ngôn ngữ (Lang)</td>
                    <td id="preview-lang" class="text-bold text-pink"></td>
                </tr>
                <tr>
                    <td>Bản dịch (Translations)</td>
                    <td id="preview-translations"></td>
                </tr>
                <tr>
                    <td>Ngày tạo (Created At)</td>
                    <td id="preview-created-at" class="text-code"></td>
                </tr>
                <tr>
                    <td>Ngày cập nhật (Updated At)</td>
                    <td id="preview-updated-at" class="text-code"></td>
                </tr>
                <tr>
                    <td>Danh mục</td>
                    <td id="preview-category" class="text-code"></td>
                </tr>
                <tr>
                    <td>Thẻ (Tags)</td>
                    <td id="preview-tags" class="text-code"></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection