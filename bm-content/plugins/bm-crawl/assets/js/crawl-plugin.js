/**
 * Plugin Thu thập & Import Dữ liệu Tự động - Module Quản lý Tiến trình Ajax (JS Thuần)
 */

// Hàm xử lý ẩn/hiện Nguồn bài cào (Global Scope để gán vào inline Event Listener)
function toggleSourceType(value) {
    const sitemapWrapper = document.getElementById('sitemap_wrapper');
    const manualWrapper = document.getElementById('manual_url_wrapper');
    if (!sitemapWrapper || !manualWrapper) return;

    if (value === 'sitemap') {
        sitemapWrapper.style.display = 'block';
        manualWrapper.style.display = 'none';
    } else {
        sitemapWrapper.style.display = 'none';
        manualWrapper.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // 1. KHỞI TẠO ĐỐI TƯỢNG ĐIỀU KHIỂN TIẾN TRÌNH
    let currentOffset = 0;
    const itemsPerBatch = 5;

    // Lấy cấu hình dynamic từ HTML data attributes
    const configWrapper = document.getElementById('crawl-actions-wrapper');
    if (!configWrapper) return;

    const APP_CONFIG = {
        token: configWrapper.dataset.token,
        previewUrl: configWrapper.dataset.previewRoute,
        executeUrl: configWrapper.dataset.executeRoute
    };

    // DOM Elements Chức năng
    const startBtn = document.getElementById('btn-start-crawl');
    const previewBtn = document.getElementById('btn-preview-crawl');
    const statusBox = document.getElementById('crawl-status');
    const progressContainer = document.getElementById('progress-container');
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');

    // MỚI: Xử lý ẩn/hiện danh sách checkbox cho chế độ cập nhật 1 phần dữ liệu
    const crawlModeRadios = document.querySelectorAll('input[name="crawl_mode"]');
    const partialFieldsWrapper = document.getElementById('partial_fields_wrapper');

    crawlModeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.value === 'partial') {
                partialFieldsWrapper.style.display = 'block';
            } else {
                partialFieldsWrapper.style.display = 'none';
            }
        });
    });

    // DOM Elements hiển thị bảng Preview
    const previewElements = {
        container: document.getElementById('preview-container'),
        url: document.getElementById('preview-url'),
        title: document.getElementById('preview-title'),
        slug: document.getElementById('preview-slug'),
        seoTitle: document.getElementById('preview-seo-title'),
        metaDesc: document.getElementById('preview-meta-desc'),
        excerpt: document.getElementById('preview-excerpt'),
        content: document.getElementById('preview-content'),
        lang: document.getElementById('preview-lang'),
        createdAt: document.getElementById('preview-created-at'),
        updatedAt: document.getElementById('preview-updated-at'),
        category: document.getElementById('preview-category'),
        tags: document.getElementById('preview-tags'),
        thumbSrc: document.getElementById('preview-thumb-src'),
        thumbUrl: document.getElementById('preview-thumb-url'),
        translations: document.getElementById('preview-translations')
    };

    // 2. CÁC HÀM HELPER HỖ TRỢ XỬ LÝ UI / FORM
    function getFormData() {
        const sourceType = document.querySelector('input[name="source_type"]:checked').value;
        const sitemapUrl = document.getElementById('sitemap_url').value.trim();
        const manualUrls = document.getElementById('manual_urls').value.trim();

        const postType = document.getElementById('post_type').value;
        const userId = document.getElementById('user_id').value;
        const selectorTitle = document.getElementById('selector_title').value.trim();
        const selectorContent = document.getElementById('selector_content').value.trim();
        const imageAction = document.querySelector('input[name="image_action"]:checked').value;
        const crawlMode = document.querySelector('input[name="crawl_mode"]:checked').value;

        // Validation theo nguồn đã chọn
        if (sourceType === 'sitemap' && !sitemapUrl) {
            alert('Vui lòng nhập đường dẫn Sitemap XML!');
            return null;
        }

        if (sourceType === 'manual' && !manualUrls) {
            alert('Vui lòng dán ít nhất 1 URL bài viết vào khung nhập!');
            return null;
        }

        if (!selectorTitle || !selectorContent) {
            alert('Vui lòng điền đầy đủ thông tin cấu hình Selector!');
            return null;
        }

        const formData = new FormData();
        formData.append('_token', APP_CONFIG.token);
        formData.append('source_type', sourceType);
        formData.append('sitemap_url', sitemapUrl);
        formData.append('manual_urls', manualUrls);
        formData.append('post_type', postType);
        formData.append('user_id', userId);
        formData.append('selector_title', selectorTitle);
        formData.append('selector_content', selectorContent);
        formData.append('image_action', imageAction);
        formData.append('crawl_mode', crawlMode);

        // MỚI: Lấy danh sách các checkbox cập nhật dữ liệu được tick
        if (crawlMode === 'partial') {
            const checkedFields = document.querySelectorAll('input[name="update_fields[]"]:checked');
            checkedFields.forEach(chk => {
                formData.append('update_fields[]', chk.value);
            });
        }

        return formData;
    }

    function updateButtonState(button, isDisabled, opacity) {
        button.disabled = isDisabled;
        button.style.opacity = opacity;
    }

    function updateProgressBar(current, total) {
        let percent = Math.round((current / total) * 100);
        if (percent > 100) percent = 100;
        progressBar.style.width = percent + '%';
        progressText.innerText = `${percent}% (${current}/${total})`;
    }

    // 3. HÀM ĐỔ DỮ LIỆU LOGIC VÀO BẢNG PREVIEW
    function renderPreviewTable(data) {
        const el = previewElements;
        
        el.url.href = data.test_url;
        el.url.innerText = data.test_url;
        el.title.innerText = data.title || '[Trống - Kiểm tra lại Selector Title]';
        el.slug.innerText = data.slug;
        el.seoTitle.innerText = data.seo_title || '[Không tìm thấy thẻ title]';
        el.metaDesc.innerText = data.meta_desc || '[Không tìm thấy description]';
        el.excerpt.innerText = data.excerpt || '[Trống]';
        el.content.innerHTML = data.content || '<span style="color:red;">[Không bóc tách được nội dung]</span>';
        el.lang.innerText = data.lang ? data.lang.toUpperCase() : '[Không xác định]';
        el.createdAt.innerText = data.created_at || '[Không bóc tách được ngày tạo]';
        el.updatedAt.innerText = data.updated_at || '[Không bóc tách được ngày cập nhật]';
        // Render Categories
        if (data.categories && data.categories.length > 0) {
            el.category.innerText = data.categories.map(cat => cat.name).join(', ');
        } else {
            el.category.innerText = '[Không bóc tách được Danh mục]';
        }

        // Render Tags (Bổ sung mới)
        if (data.tags && data.tags.length > 0) {
            el.tags.innerText = data.tags.map(tag => tag.name).join(', ');
        } else {
            el.tags.innerText = '[Không có thẻ Tag]';
        }

        // Xử lý Thumbnail ảnh đại diện
        if (data.og_image) {
            el.thumbSrc.src = data.og_image;
            el.thumbSrc.style.display = 'block';
            el.thumbUrl.innerText = data.og_image;
        } else {
            el.thumbSrc.src = '';
            el.thumbSrc.style.display = 'none';
            el.thumbUrl.innerHTML = '<span style="color:orange;">[Không bóc tách được meta og:image hoặc trang đích không có]</span>';
        }

        // Xử lý Bản dịch liên kết
        if (data.translations && Object.keys(data.translations).length > 0) {
            let transHtml = '<ul class="translation-list">';
            // Duyệt qua từng ngôn ngữ trong object translations (en, ja, vi...)
            for (const [langKey, langData] of Object.entries(data.translations)) {
                transHtml += `
                    <li>
                        <strong>[${langKey}]:</strong> 
                        <span>Slug: <code>${langData.slug}</code></span><br>
                        <a href="${langData.url}" target="_blank">🔗 ${langData.url}</a>
                    </li>`;
            }
            transHtml += '</ul>';
            el.translations.innerHTML = transHtml;
        } else {
            el.translations.innerHTML = '<span style="color:gray; font-style: italic;">[Không có bản dịch nào khác]</span>';
        }

        el.container.style.display = 'block';
    }

    // 4. LOGIC XỬ LÝ GỬI REQUEST HTTP (AJAX CORE)
    function handlePreviewCrawl() {
        const formData = getFormData();
        if (!formData) return;

        updateButtonState(previewBtn, true, '0.6');
        statusBox.style.display = 'block';
        statusBox.className = 'status-loading';
        statusBox.innerHTML = `⏳ Đang bóc tách thử nghiệm trang đầu tiên, vui lòng đợi...`;
        previewElements.container.style.display = 'none'; 
        progressContainer.style.display = 'none'; 

        fetch(APP_CONFIG.previewUrl, {
            method: "POST",
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            if (!response.ok) throw new Error('Lỗi kết nối hoặc cấu hình sai sitemap.');
            return response.json();
        })
        .then(res => {
            if (res.status === 'success') {
                statusBox.className = 'status-success';
                statusBox.innerHTML = `✅ Đã tải cấu trúc xem trước thành công!`;
                renderPreviewTable(res.data);
            } else {
                statusBox.className = 'status-error';
                statusBox.innerHTML = `❌ <strong>Lỗi:</strong> ${res.message}`;
            }
        })
        .catch(error => {
            statusBox.className = 'status-error';
            statusBox.innerHTML = `❌ <strong>Lỗi hệ thống:</strong> Không thể hoàn thành xem trước.`;
        })
        .finally(() => {
            updateButtonState(previewBtn, false, '1');
        });
    }

    function executeCrawlBatch(offset) {
        const formData = getFormData(); 
        if (!formData) return;
        
        formData.append('offset', offset);
        formData.append('limit', itemsPerBatch);

        statusBox.innerHTML = `⏳ Đang xử lý phân đoạn bài viết: từ mục số <strong>${offset}</strong> (Đang cào ${itemsPerBatch} bài)...`;

        fetch(APP_CONFIG.executeUrl, {
            method: "POST",
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            if (!response.ok) throw new Error('Lỗi kết nối HTTP hoặc Server bị quá tải thời gian ngắn.');
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                console.log(`[Crawl Batch] Vừa hoàn thành: ${data.processed_titles.join(', ')}`);

                if (data.is_finished) {
                    updateProgressBar(data.total_items, data.total_items);
                    statusBox.className = 'status-success';
                    statusBox.innerHTML = `✅ <strong>Hoàn thành xuất sắc:</strong> Đã hoàn tất xử lý thành công toàn bộ <strong>${data.total_items}</strong> mục dữ liệu từ Sitemap!`;
                    
                    // Trả lại nút bấm nguyên bản
                    currentOffset = 0; // Reset offset về gốc
                    updateButtonState(startBtn, false, '1');
                    startBtn.innerHTML = `🚀 Lưu & Chạy chính thức`; 
                } else {
                    // 🔄 Cập nhật offset mới từ server trả về để chạy đợt tiếp theo
                    currentOffset = data.next_offset;
                    updateProgressBar(currentOffset, data.total_items);

                    statusBox.innerHTML = `<span style="color:#1565c0; font-weight:bold;">Vừa cào xong lô ${offset} -> ${currentOffset}:</span><br><span style="font-size:12px; color:#424242; display:block; margin-top:5px; line-height:1.4;">📝 ${data.processed_titles.join('<br>📝 ')}</span>`;
                    
                    // Gọi lại hàm phân đoạn kế tiếp (nghỉ 300ms)
                    setTimeout(() => {
                        executeCrawlBatch(currentOffset);
                    }, 300);
                }
            } else {
                statusBox.className = 'status-error';
                statusBox.innerHTML = `❌ <strong>Lỗi xử lý tại vị trí ${offset}:</strong> ${data.message}`;
                updateButtonState(startBtn, false, '1');
            }
        })
        .catch(error => {
            statusBox.className = 'status-error';
            statusBox.innerHTML = `❌ <strong>Lỗi kết nối:</strong> Tiến trình bị gián đoạn ở bài thứ ${offset}. Bạn có thể click lại nút bấm để tiếp tục cào cuốn chiếu từ vị trí này.`;
            
            // Kích hoạt lại nút và đổi tên nút trực quan
            updateButtonState(startBtn, false, '1');
            startBtn.innerHTML = `🔄 Tiếp tục tiến trình (từ mục ${offset})`;
        });
    }

    // 5. ĐĂNG KÝ SỰ KIỆN KHỞI CHẠY (LISTENERS)
    previewBtn.addEventListener('click', function (e) {
        e.preventDefault();
        handlePreviewCrawl();
    });

    startBtn.addEventListener('click', function() {
        const sourceType = document.querySelector('input[name="source_type"]:checked').value;
        const sitemapUrl = document.getElementById('sitemap_url').value;
        const manualUrls = document.getElementById('manual_urls').value;

        if (sourceType === 'sitemap' && !sitemapUrl) {
            alert('Vui lòng nhập URL sitemap trước.');
            return;
        }

        if (sourceType === 'manual' && !manualUrls.trim()) {
            alert('Vui lòng nhập ít nhất 1 URL bài viết.');
            return;
        }

        if (!confirm('Bạn đã kiểm tra xem trước và chắc chắn muốn lưu toàn bộ danh sách bài viết này vào DB?')) {
            return;
        }

        if (currentOffset === 0 || startBtn.innerHTML.includes('🚀')) {
            currentOffset = 0;
            statusBox.innerHTML = `⏳ Đang khởi tạo tiến trình cào dữ liệu hàng loạt...`;
            progressBar.style.width = '0%';
            progressText.innerText = '0%';
        } else {
            statusBox.innerHTML = `⏳ Đang khôi phục và tiếp tục tiến trình từ vị trí ${currentOffset}...`;
        }

        updateButtonState(startBtn, true, '0.6');
        statusBox.style.display = 'block';
        statusBox.className = 'status-execute';
        progressContainer.style.display = 'block'; 

        executeCrawlBatch(currentOffset);
    });
});