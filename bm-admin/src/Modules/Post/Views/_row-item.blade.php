@php
    $link = '';
    $postSingleBase = get_option('post_slug');
    $postSlug = $item->slug ?? '' ;
    
    if($postSingleBase) {
        $link = url($postSingleBase . '/' . $postSlug);
    } else {
        $link = url($postSlug . '/');
    }
@endphp
@php
    $lockService = new \BmAdmin\Core\Services\MetaLockService(PAGENOW);
    $lockInfo = $lockService->getLockInfo($item->id);
@endphp
<tr class="row-item" id="row_{{ $item->id }}">
    <td class="column-checkbox">
        @if(!$lockInfo['is_locked'])
        <input class="checkbox" type="checkbox" name="ids[]" value="{{ $item->id }}">
        @endif
    </td>
    <td class="column-title">
        <span>
            @php
                $states = getContentStates($post, PAGENOW);
            @endphp
            <a class="title-link-edit {{ $lockInfo['is_locked'] ? 'text-muted' : '' }}" href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}">
                {{ $item->title }}
                @if (!empty($states))
                    <span class="post-state">{{ implode(', ', $states) }}</span>
                @endif
            </a>
            @if($lockInfo['is_locked'])
                <div class="post-lock-info" style="color: #cc0000; font-size: 12px; margin-top: 3px;">
                    <i class="fa fa-lock"></i>
                    Đang chỉnh sửa bởi  {{ $lockInfo['locking_user']->display_name ?? 'người dùng khác' }}
                </div>
            @endif
            <div class="row-actions">
                <ul>
                    @if($item->status === 'trash')
                        <li>
                            <a class="row-action row-action-restore" 
                            href="{{ admin_url(TAXONOMY, 'action', ['do' => 'restore', 'id' => $item->id]) }}">
                            Khôi phục
                            </a>
                        </li>
                        <li>
                            <a class="row-action row-action-delete"
                                href="{{ admin_url(TAXONOMY,'delete', $item->id) }}"
                                onclick="event.preventDefault(); 
                                            if(confirm('Bạn sắp Xóa Bài viết này vĩnh viễn? \nHành động này không thể hoàn tác')) {
                                                document.getElementById('delete-form-{{ $item->id }}').submit();
                                            }">
                                Xóa vĩnh viễn
                            </a>      
                        </li>
                    @else
                    <li>
                        <a class="row-action row-action-edit" href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}">Chỉnh sửa</a>
                    </li>
                    <li>
                        <a href="{{ admin_url(TAXONOMY, 'action', ['do' => 'editjs', 'id' => $item->id]) }}" 
                            class="row-action row-action-editjs">
                            Sửa nhanh
                        </a>
                    </li>
                        @if($item->status == 'publish')
                        <li>
                            <a class="row-action do-action row-action-hidden" href="{{ admin_url(TAXONOMY, 'action', ['do' => 'draft', 'id' => $item->id]) }}">Bản nháp</a>
                        </li>
                        @else
                            @if(!$lockInfo['is_locked'])
                            <li>
                                <a class="row-action do-action row-action-display" href="{{ admin_url(TAXONOMY, 'action', ['do' => 'publish', 'id' => $item->id]) }}">Xuất bản</a>
                            </li>
                            @endif
                        @endif
                        @if(!$lockInfo['is_locked'])
                        <li>
                            <a class="row-action row-action-delete" href="{{ admin_url(TAXONOMY, 'action', ['do' => 'trash', 'id' => $item->id]) }}">Thùng rác</a>
                        </li>
                        @endif
                        @php 
                            $lang = $item->lang ?? app()->getLocale(); // bài viết, không phải $page
                            $postSingleBase = get_option('post_slug'); // ví dụ: "tin-tuc"
                            $baseSlug = $postSingleBase ? $postSingleBase.'/'.$item->slug : $item->slug;

                            // Chỉ thêm prefix "en" nếu là tiếng Anh
                            if ($lang === 'en') {
                                $postSlug = url('en/' . $baseSlug); // dùng $baseSlug chứ không phải $page->slug
                            } else {
                                $postSlug = url($baseSlug);
                            }                                                

                            // Nếu là bản nháp thì thêm ?preview=true
                            if ($item->status !== 'publish') {
                                $postSlug .= '?preview=true';
                            }
                        @endphp
                        <li>
                            <a class="preview-link" href="{{ $postSlug }}" target="_blank">
                                {{ $item->status == 'publish' ? 'Xem' : 'Xem thử' }}
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </span>
    </td>
    <td class="column-picture">
        <img src="{{ $item->thumbnail ? upload_url($item->thumbnail) : upload_url('no-thumbnail.png') }}" width="50" alt="">
    </td>
    <td class="column-categories">
        @foreach($item->categories as $category)
            <a href="{{ admin_url(TAXONOMY, 'index', ['cat_id' => $category->id]) }}">{{ $category->title }}</a>{{ !$loop->last ? ',' : '' }}
        @endforeach
    </td>
    <td class="column-author">
        <a href="{{ $item->author ? admin_url(TAXONOMY, 'index', ['author' => $item->author->id]) : '#' }}">
            {{ $item->author->user_login ?? '-' }}
        </a>
    </td>
    <td class="column-lang">
        @php
            $linkedPage = null;
            $linkedUrl = null; // ✅ reset ở đây

            if (!empty($item->translation_group)) {
                $group = $translationMap->get($item->translation_group) ?? collect();
                $linkedPage = $group->firstWhere('id', '!=', $item->id);
            }

            if (!empty($linkedPage)) {
                $linkedUrl = admin_url(TAXONOMY, 'edit', $linkedPage->id);
            }
        @endphp
        <div class="lang-inner" style="display: flex; align-items: center; gap: 10px">
            @if ($item->lang == 'vi')
                <a href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}" title="Sửa bài viết">
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAALCAMAAABBPP0LAAAATlBMVEX+AAD2AADvAQH/eXn+cXL9amr8YmL9Wlr8UlL7TkvoAAD8d0f6Pz/3ODf2Ly/0KSf6R0f6wTv60T31IBz6+jr4+Cv3QybzEhL4bizhAADgATv8AAAAW0lEQVR4AQXBgU3DQBRAMb+7jwKVUPefkQEQTYJqByBENpKUGoZslXoN5LPONH8G9WWZ7pGlOn6XZmaGRce1J/seei4dl+7dPWDqkk7+58e3+igdlySPcYbwBG+lPhCjrtt9EgAAAABJRU5ErkJggg==" alt="Tiếng Việt" width="16" height="11">
                </a>
            @else
                <a href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}" title="Sửa bài viết">
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAALCAMAAABBPP0LAAAAmVBMVEViZsViZMJiYrf9gnL8eWrlYkjgYkjZYkj8/PujwPybvPz4+PetraBEgfo+fvo3efkydfkqcvj8Y2T8UlL8Q0P8MzP9k4Hz8/Lu7u4DdPj9/VrKysI9fPoDc/EAZ7z7IiLHYkjp6ekCcOTk5OIASbfY/v21takAJrT5Dg6sYkjc3Nn94t2RkYD+y8KeYkjs/v7l5fz0dF22YkjWvcOLAAAAgElEQVR4AR2KNULFQBgGZ5J13KGGKvc/Cw1uPe62eb9+Jr1EUBFHSgxxjP2Eca6AfUSfVlUfBvm1Ui1bqafctqMndNkXpb01h5TLx4b6TIXgwOCHfjv+/Pz+5vPRw7txGWT2h6yO0/GaYltIp5PT1dEpLNPL/SdWjYjAAZtvRPgHJX4Xio+DSrkAAAAASUVORK5CYII=" alt="English" width="16" height="11">
                </a>
            @endif
            @if(!empty($linkedUrl))
                <a href="{{ $linkedUrl }}" title="Chỉnh sửa bản dịch">
                    <i class="fa-regular fa-pen-to-square fa-lg" style="color: var(--bm-admin-theme-color);"></i>
                </a>
            @else 
                <a href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}" title="Thêm bản dịch">
                    <i class="fa-solid fa-plus fa-lg" style="color: var(--bm-admin-theme-color);"></i>
                </a>
            @endif
        </div>
    </td>
    <td class="column-date">{{ $item->created_at->format('d/m/Y H:i') }}</td>
    <td class="column-action">
        <span>
            <div class="row_action">
                <a class="btn-action action-edit" href="{{ admin_url(TAXONOMY, 'edit', $item->id) }}" tooltip="Chỉnh sửa">
                    <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') }}" alt="Chỉnh sửa">
                </a>
                @if ($item->status == 'publish')
                    <a class="btn-action action-publish" href="{{ admin_url(TAXONOMY, 'action/draft', $item->id) }}" tooltip="Bản nháp">
                        <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') }}" alt="Xuất bản">
                    </a>
                @elseif ($item->status == 'draft')
                    <a class="btn-action action-hidden" href="{{ admin_url(TAXONOMY, 'action/publish', $item->id) }}" tooltip="Xuất bản">
                        <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') }}" alt="Bản nháp">
                    </a>
                @elseif ($item->status == 'trash')
                    <a class="btn-action action-delete" tooltip="Xóa bỏ"
                        href="{{ admin_url(TAXONOMY,'delete', $item->id) }}"
                        onclick="event.preventDefault(); 
                                    if(confirm('Bạn sắp Xóa Bài viết này vĩnh viễn? \nHành động này không thể hoàn tác')) {
                                        document.getElementById('delete-form-{{ $item->id }}').submit();
                                    }">
                        <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') }}" alt="Xóa bỏ">
                    </a>    
                @endif
            </div>
        </span>
    </td>
</tr>