@php
    $user = \BmAdmin\Core\Services\BmAuth::user();
@endphp
<div class="bm-adminbar">
    <div class="bm-adminbar__left">
        <ul dropdown>
            <li>
                <a class="bm-collapse-menu-mobile d-md-none" href="javascript:void(0)">
                    <i class="fa-solid fa-bars"></i>
                </a>
            </li>
            <li>
                <a href="{{ url('/') }}" class="site-name">
                    @if (!empty(get_option('favicon')))
                        <img src="{{ upload_url(get_option('favicon')) }}" alt="Favicon">
                    @else
                        <i class="fa-solid fa-home"></i>
                    @endif
                    <span class="title">{{ get_option('blogname') }}</span>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="{{ admin_url() }}">{{ __('admin::global.Bảng tin') }}</a>
                    </li>
                    <li>
                        <a href="{{ admin_url('themes') }}">{{ __('admin::global.Giao diện') }}</a>
                    </li>
                    <li>
                        <a href="{{ admin_url('menus'); }}">Menus</a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="#"> 
                    <i class="fa-solid fa-plus"></i>
                    <span class="title">{{ __('admin::global.Tạo Mới') }}</span>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="{{ admin_url('page', 'create'); }}">{{ __('admin::global.Trang') }}</a>
                    </li>
                    <li>
                        <a href="{{ admin_url('post', 'create'); }}">{{ __('admin::global.Bài viết') }}</a>
                    </li>
                </ul>
            </li>
            @if($user && $user->role->role_key === 'administrator')
                {{ do_action('bm_admin_bar'); }}
            @endif
        </ul>
    </div>
    <div class="bm-adminbar__right">
        <ul dropdown>
            <li>
                <a href="#">
                    {{ __('admin::global.Chào') }}, {{ $user ? $user->display_name : session('user_name')  }}
                    <img width="25" src="{{ $user && $user->avatar ? upload_url($user->avatar) : bm_admin_directory_uri('html/dist/images/default-avatar.png') }}" alt="{{ $user ? $user->display_name : '' }}">
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="{{ admin_url('profile') }}">
                            <i class="fa fa-user"></i>{{ __('admin::global.Sửa hồ sơ') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ url('bm-logout') }}">
                            <i class="fa fa-sign-out"></i>{{ __('admin::global.Đăng xuất') }}
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</div>