@php
    $menus = bm_admin_menu();
    $currentPath = rtrim(parse_url(request()->fullUrl(), PHP_URL_PATH), '/');
    $adminRootPath = rtrim(parse_url(admin_url('/'), PHP_URL_PATH), '/');
    $pendingCommentCount = \Illuminate\Support\Facades\DB::table('bm_comments')->where('status', 'pending')->count();

    // 🚀 Lấy thông tin update Core từ Class Admin sẵn có
    $coreUpdate = \BmAdmin\Modules\UpdateCore\Classes\Admin::getUpdateInfo();
    $hasCoreUpdate = $coreUpdate['has_update'] ?? false;
@endphp

<div class="bm-admin-sidebar" id="app">
    <ul>
        @foreach($menus as $menu)
            @if($menu)
                @php
                    $icon         = $menu->icon ?? '';
                    $title        = menu_title($menu);
                    $link         = admin_url($menu->route);  
                    $parentPath   = rtrim(parse_url($link, PHP_URL_PATH), '/');
                    $parentModule = $menu->route ?? PAGENOW;

                    $isActiveParent = false;

                    // 1. Kiểm tra xem URL hiện tại có khớp với bất kỳ submenu con nào không
                    if (!empty($menu->children)) {
                        foreach ($menu->children as $child) {
                            $childObj   = (object) $child;
                            $childRoute = $childObj->route ?? '';

                            if (strpos($childRoute, 'id') !== false) {
                                $childRoute = str_replace('{id}', session('user_id'), $childRoute);
                            }

                            $childLink = admin_url($childRoute);
                            $childPath = rtrim(parse_url($childLink, PHP_URL_PATH), '/');

                            $isChildRoot = ($childPath === $adminRootPath);
                            if ($isChildRoot) {
                                if ($currentPath === $childPath) {
                                    $isActiveParent = true;
                                    break;
                                }
                            } else {
                                if ($currentPath === $childPath || str_starts_with($currentPath, $childPath . '/')) {
                                    $isActiveParent = true;
                                    break;
                                }
                            }
                        }
                    }

                    // 2. Nếu không thuộc submenu nào (hoặc chưa active), kiểm tra với chính route của menu cha
                    if (!$isActiveParent) {
                        if ($menu->route === '/' || $menu->route === 'dashboard') {
                            if ($currentPath === $parentPath || PAGENOW === 'dashboard') {
                                $isActiveParent = true;
                            }
                        } else {
                            if ($currentPath === $parentPath || str_starts_with($currentPath, $parentPath . '/')) {
                                $isActiveParent = true;
                            }
                        }
                    }

                    $isActiveParent = apply_filters('admin_menu_active', $isActiveParent, $menu);
                @endphp

                <li id="menu-{{ is_object($menu) ? $menu->route : $menu['route'] }}" class="{{ $isActiveParent ? 'active' : '' }}">
                    <a href="{{ $link }}">
                        <div class="bm-admin-sidebar__icon">
                            @if($icon)
                                {!! admin_menu_icon($icon) !!}
                            @endif
                        </div>
                        <span class="bm-admin-sidebar__title">{{ $title }}</span>
                        {{-- Badge Bình luận --}}
                        @if(($menu->route ?? '') == 'comment' && $pendingCommentCount > 0)
                            <small class="bm-badge">{{ $pendingCommentCount }}</small>
                        @endif
                        {{-- Badge Update Core (Hiển thị ở menu 'Bảng tin' hoặc menu 'Update Core') --}}
                        @if((($menu->route ?? '') == 'dashboard' || ($menu->route ?? '') == 'update-core') && $hasCoreUpdate)
                            <small class="bm-badge bm-badge-warning">1</small>
                        @endif
                    </a>

                    @if(!empty($menu->children) || has_filter('admin_sub_menu_' . $menu->route))
                        @php
                            // Cho phép plugin/theme hook thêm bớt submenu item của menu parent này
                            $children = apply_filters('admin_sub_menu_' . $menu->route, $menu->children, $menu);
                        @endphp
                        <ul class="sub-menu">
                            <li class="bm-submenu-head">{{ $title }}</li>
                            @php
                                // 1. Thu thập tất cả path của danh sách submenu con
                                $childPaths = array_map(function($item) {
                                    $itemObj = (object) $item;
                                    $r = $itemObj->route ?? '';
                                    if (strpos($r, 'id') !== false) {
                                        $r = str_replace('{id}', session('user_id'), $r);
                                    }
                                    return rtrim(parse_url(admin_url($r), PHP_URL_PATH), '/');
                                }, $children);

                                // 2. Tìm path khớp nhất (dài nhất) với URL hiện tại
                                $matchedBestPath = null;
                                $maxLen = -1;

                                foreach ($childPaths as $cp) {
                                    $isRootPath = ($cp === $adminRootPath);

                                    $isMatch = $isRootPath 
                                        ? ($currentPath === $cp) 
                                        : ($currentPath === $cp || str_starts_with($currentPath, $cp . '/'));

                                    if ($isMatch) {
                                        if (strlen($cp) > $maxLen) {
                                            $maxLen = strlen($cp);
                                            $matchedBestPath = $cp;
                                        }
                                    }
                                }
                            @endphp

                            @foreach($children as $child)
                                @php
                                    $childObj   = (object) $child;
                                    $childTitle = menu_title($childObj);
                                    $childRoute = $childObj->route;

                                    if (strpos($childRoute, 'id') !== false) {
                                        $childRoute = str_replace('{id}', session('user_id'), $childRoute);
                                    } 

                                    $linkChild = admin_url($childRoute);
                                    $pathChild = rtrim(parse_url($linkChild, PHP_URL_PATH), '/');

                                    // Active submenu nếu path của nó chính là path khớp nhất/cụ thể nhất với URL
                                    $isActiveChild = ($matchedBestPath !== null && $pathChild === $matchedBestPath);
                                    $isActiveChild = apply_filters('admin_menu_active', $isActiveChild, $childObj);
                                @endphp
                                <li class="{{ $isActiveChild ? 'active' : '' }}">
                                    <a href="{{ $linkChild }}">{{ $childTitle }}</a>
                                </li>
                            @endforeach

                            @php do_action('admin_sub_menu_end_' . $menu->route, $menu); @endphp
                        </ul>
                    @endif
                </li>
            @endif
        @endforeach

        <li class="line"><span></span></li>
        <a class="bm-collapse-admin-menu" href="#">
            <i class="fa-solid fa-arrow-circle-left"></i>
            <span class="bm-collapse-admin-menu__title">{{ __('admin::global.Thu gọn Menu') }}</span>
        </a>
    </ul>
</div>