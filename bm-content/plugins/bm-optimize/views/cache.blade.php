@extends('admin::layouts.admin_layout')
@section('title', 'BM-Optimize')
@section('content')
<div class="bm-admin-title">
    <h1>BM-Optimize</h1>
</div>
<div class="bm-admin-content">
    <div class="bm-optimize">
        {!! bm_admin_notice() !!}
        <div class="bm-optimize__tab" data-tabs> 
            <div class="bm-tabs-wrapper">
                <ul class="bm-tabs">
                    <li class="bm-tab active" data-tab-target="#page-cache">Page cache</li>
                    <li class="bm-tab" data-tab-target="#aditional-information">Gzip compression</li>
                    <li class="bm-tab" data-tab-target="#reviews">Static file headers</li>
                </ul>
            </div>
            <div class="bm-tab-content">
                <div class="show fade-in" id="page-cache" data-tab-content>
                    <div class="bmo-fieldgroup">
                        <h3>Xóa bộ nhớ đệm</h3>
                        <form action="{{ admin_url('bm-optimize/clear-cache') }}" method="post">
                            @csrf
                            <button type="submit" class="bm-btn">Xóa bộ nhớ cache</button>
                        </form>
                        <div class="bm-description">Xóa toàn bộ nội dung bộ nhớ cache nhưng vẫn giữ cho bộ nhớ cache trang được kích hoạt.</div>
                    </div> 
                    <form action="{{ admin_url(TAXONOMY, 'cache') }}" method="post" accept-charset="utf-8">
                    @csrf
                    <div class="bmo-fieldgroup">
                        <label class="switch">
                            <input type="checkbox"
                                name="bm_optimaze_cache_enable"
                                value="1"
                                {{ get_option('bm_optimaze_cache_enable') == 1 ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                        <span>Enable page caching</span>
                        <div class="bm-description">Khi bật tùy chọn này toàn bộ trang sẽ được cache</div>
                    </div>
                    <div class="bmo-fieldgroup">
                        <h3>Các URL cần loại trừ khỏi bộ nhớ đệm</h3>
                        <p>
                            <label for="bm_optimaze_cache_exception_urls">Liệt kê các đường dẫn (ví dụ: <code>/product/green-beans</code>) không nên được lưu vào bộ nhớ cache (mỗi dòng một đường dẫn). </label>
                            <textarea name="bm_optimaze_cache_exception_urls" rows="6" id="bm_optimaze_cache_exception_urls" class="bm-form-control" placeholder="/members/*">{{ get_option('bm_optimaze_cache_exception_urls') ?? '' }}</textarea>
                        </p>
                        <div class="bm-description">Sử dụng ký tự đại diện * để loại trừ các URL con. Ví dụ: <code>/shop/*</code> hoặc <code>*sample-path*</code> </div>
                    </div>
                    <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
                    </form> 
                </div>
                <div id="aditional-information" data-tab-content>
                    <h3>Gzip compression settings</h3>
                    <div class="bm-description">Tùy chọn này giúp cải thiện hiệu suất trang web của bạn và giảm thời gian tải. Khi khách truy cập gửi yêu cầu, máy chủ sẽ nén tài nguyên được yêu cầu trước khi gửi đi, dẫn đến kích thước tệp nhỏ hơn và tốc độ tải nhanh hơn.</div>
                    @if($compressionEnabled === 'brotli')
                        <div class="bmo-fieldgroup bmo-gzip-already-enable">
                            ✔ Brotli compression đã được bật (TỐT NHẤT)
                        </div>
                    @elseif($compressionEnabled === 'gzip')
                        <div class="bmo-fieldgroup bmo-gzip-already-enable">
                            ✔ Gzip compression đã được bật
                        </div>
                    @else
                        <div class="bmo-fieldgroup">
                            ❌ Chưa bật nén (Gzip / Brotli)
                        </div>
                    @endif
                </div>
                <div id="reviews" data-tab-content>
                    <h3>Browser static file caching settings (via headers)</h3>
                    <div class="bm-description">Browser static file caching uses HTTP response headers to advise a visitor's browser to cache non-changing files for a while, so that it doesn't attempt to retrieve them upon every visit. <a href="https://developer.mozilla.org/en-US/docs/Web/HTTP/Caching">Follow this link to get more information.</a></div>
                    @if($browserCacheEnabled)
                    <div class="bmo-fieldgroup">
                        ✔ Browser static file caching headers đang bật
                    </div>
                    @else
                    <div class="bmo-fieldgroup">
                        ❌ Browser static file caching headers chưa bật
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .bmo-fieldgroup {
        background: #ffffff;
        border-radius: 8px;
        padding: 20px;
    }

    .bmo-fieldgroup:not(:last-child) {
        margin-bottom: 2em;
    }

    .bmo-fieldgroup h3 {
        margin-bottom: 1rem;
        font-size: 20px;
        color: #1d2327;
    }

    .bmo-fieldgroup label {
        margin-bottom: 1rem;
    }

    .bm-optimize .bm-description {
        margin-bottom: 1rem;
    }
</style>
@endsection