@php
    $isPage = (isset($taxonomy) && $taxonomy === 'page') || (defined('SCREEN_ID') && SCREEN_ID === 'page');
    $objectId = $object->id ?? $page->id ?? null;
    $status = $isPage ? ($page->status ?? 'publish') : ($object->status ?? 'publish');
    $currentSlug = $isPage ? ($page->slug ?? '') : ($object->slug ?? '');

    if ($isPage) {
        // --- LOGIC CHO PAGE ---
        $pageSlug = apply_filters('page_permalink', home_url($currentSlug), $page ?? null);
        if ($status !== 'publish') {
            $pageSlug .= '?preview=true';
        }
        $rootUrl = rtrim(url('/'), '/') . '/';
        $link = $pageSlug;
        $displayBase = $rootUrl;
        $slugDisplay = str_replace($rootUrl, '', $pageSlug);
        $trailingSlash = '';
        $queryString = '';
    } else {
        // --- LOGIC CHO POST / TAXONOMY ---
        $structure = get_option('permalink_structure', '/%postname%/');
        $shouldHaveTrailingSlash = str_ends_with(rtrim($structure, ' '), '/');
        $postSingleBase = get_option('post_slug');
        $trailingSlash = $shouldHaveTrailingSlash ? '/' : '';

        if (!empty($objectId)) {
            // Trang Edit
            $rawUrl = get_permalink($object, TAXONOMY ?? 'post');
            $link = apply_filters((TAXONOMY ?? 'post') . '_permalink', $rawUrl, $object ?? null);

            $baseUrl = strtok($link, '?#');
            $queryString = substr($link, strlen($baseUrl));

            if ($status !== 'publish' && empty($queryString)) {
                $queryString = '?preview=true';
                $link = rtrim($baseUrl, '/') . $trailingSlash . $queryString;
            }

            if (!empty($currentSlug) && preg_match('#^(.*\/)' . preg_quote($currentSlug, '#') . '(\/)?$#', $baseUrl, $matches)) {
                $displayBase = $matches[1];
            } else {
                $displayBase = url('/') . '/';
            }
        } else {
            // Trang Create
            $queryString = '';
            if ($postSingleBase) {
                $link = url(trim($postSingleBase, '/') . '/' . $currentSlug . $trailingSlash);
                $displayBase = url(trim($postSingleBase, '/')) . '/';
            } else {
                $link = url(($currentSlug ? $currentSlug : '') . $trailingSlash);
                $displayBase = url('/') . '/';
            }
        }
        $slugDisplay = $currentSlug;
    }
@endphp

<div id="edit-slug-box" style="z-index: {{ !empty($objectId) ? '1' : '-1' }}">
    <strong>{{ __('admin::global.Đường dẫn') }}:</strong>
    <span id="sample-permalink">
        <a href="{{ $link }}" target="_blank">{!! $displayBase !!}<span id="editable-post-name">{{ $slugDisplay }}</span>{{ $trailingSlash }}{{ $queryString }}</a>
        <input class="post-slug bm-form-control" type="hidden" name="slug" value="{{ $currentSlug }}" autocomplete="off">
    </span>
    <span id="edit-slug-buttons">
        <button class="edit-slug bm-btn" type="button">{{ __('admin::global.Chỉnh sửa') }}</button>
    </span>
</div>