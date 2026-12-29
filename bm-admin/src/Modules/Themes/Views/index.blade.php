@extends('admin::layouts.admin_layout')
@section('title', __('themes::themes.Giao diện'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('themes::themes.Giao diện') }}</h1>
    <span class="title-count theme-count">{{ $themeCount ?? '' }}</span>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @include('admin::components.package-upload', ['kind' => 'themes'])
    <div class="bm-theme-browser">
        @foreach ($themes as $i => $t)
            <div class="bm-theme-item {{ $t['is_active'] ? 'active' : '' }}" data-index="{{ $i }}">
                <div class="bm-theme-item__screenshot">
                    <img src="{{ $t['screenshot'] }}" alt="">
                    <button class="bm-theme-item__more-detail" type="button">
                        {{ __('themes::themes.Thông tin về giao diện') }}
                    </button>
                </div>

                <div class="bm-theme-item__bottom">
                    <div class="bm-theme-item__bottom--name">
                        @if ($t['is_active'])
                        <span>{{ __('themes::themes.Đang kích hoạt') }}: </span>
                        @endif
                        {{ $t['name'] }}
                    </div>

                    <div class="bm-theme-item__bottom--group">
                        @if (!$t['is_active'])
                            <form action="{{ admin_url('themes', 'active') }}" method="POST">
                                @csrf
                                <input type="hidden" name="theme" value="{{ $t['slug'] }}">
                                <button class="bm-theme-item__bottom--btn bm-btn" type="submit">
                                    {{ __('themes::themes.Kích hoạt') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="bm-single-theme">
        <div class="bm-single-theme-content">
            <div class="bm-single-theme__head">
                <div class="bm-single-theme__arrow">
                    <div class="bm-single-theme__arrow--prev">
                        <svg xmlns="http://www.w3.org/2000/svg" height="20" width="17.5" viewBox="0 0 448 512">
                            <path fill="#787c82" d="M9.4 233.4c-12.5 12.5-12.5 32.8 0 45.3l160 160c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L109.2 288 416 288c17.7 0 32-14.3 32-32s-14.3-32-32-32l-306.7 0L214.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-160 160z"/>
                        </svg>
                    </div>
                    <div class="bm-single-theme__arrow--next">
                        <svg xmlns="http://www.w3.org/2000/svg" height="20" width="17.5" viewBox="0 0 448 512">
                            <path fill="#787c82" d="M438.6 278.6c12.5-12.5 12.5-32.8 0-45.3l-160-160c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L338.8 224 32 224c-17.7 0-32 14.3-32 32s14.3 32 32 32l306.7 0L233.4 393.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0l160-160z"/>
                        </svg>
                    </div>
                </div>
                <div class="bm-single-theme__close">
                    <svg xmlns="http://www.w3.org/2000/svg" height="20" width="15" viewBox="0 0 384 512">
                        <path fill="#787c82" d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/>
                    </svg>
                </div>
            </div>
            <div class="bm-single-theme__body">
                <div class="theme-screenshots">
                    <img src="{{ $t['screenshot'] }}" alt="{{ $t['name'] }}">
                </div>
                <div class="theme-info">
                    <span class="current-label">{{ __('themes::themes.Giao diện đang kích hoạt') }}</span>
                    <h2 class="theme-name">Pet Store - Giao diện bán hàng thú cưng hiện đại<span class="theme-version">Phiên bản: 1.0</span></h2>
                    <div class="theme-author">Bởi&nbsp;<a href="#">Cầm Bá Mão</a></div>
                    <div class="theme-description">
                        <p>Pet Store là giao diện thiết kế tối ưu cho các cửa hàng bán sản phẩm thú cưng. Với phong cách trẻ trung, bố cục rõ ràng và màu sắc tươi sáng, theme giúp bạn dễ dàng giới thiệu các sản phẩm như đồ ăn, thuốc, phụ kiện cho chó mèo. </p>
                        <p>Giao diện hỗ trợ trải nghiệm mượt mà trên mọi thiết bị, tối ưu tốc độ tải trang và tích hợp các nút liên hệ nhanh như Zalo và hotline, giúp khách hàng dễ dàng tương tác và mua sắm.</p>
                        <p>Phù hợp cho các shop thú cưng, spa cho thú cưng, hoặc các doanh nghiệp kinh doanh sản phẩm chăm sóc thú cưng.</p>
                    </div>
                </div>
            </div>
            <div class="bm-single-theme__bottom">
                <div class="bm-btn">{{ __('themes::themes.Kích hoạt') }}</div>
            </div>
        </div>
    </div>
</div>
<script>
    window.themeData = @json($themes);
</script>
@endsection