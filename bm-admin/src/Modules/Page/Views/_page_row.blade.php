@php
    $lockService = new \BmAdmin\Core\Services\MetaLockService(TAXONOMY);
    $lockInfo = $lockService->getLockInfo($page->id);
@endphp
<tr class="row-item" id="row_{{ $loop->iteration }}">
    <td class="column-cb" data-colname="cb">
        @if(!$lockInfo['is_locked'])
        <input class="checkbox" type="checkbox" name="ids[]" value="{{ $page->id }}">
        @endif
    </td>
    <td class="column-title" data-colname="title">
        @php
            $states = getContentStates($page, TAXONOMY);
        @endphp
        <a class="title-link-edit {{ $lockInfo['is_locked'] ? 'text-muted' : '' }}" href="{{ url($page->slug) }}">
            {!! str_repeat('— ', $page->level) !!}
            {{ $page->title }}
            @if (!empty($states))
                <span class="post-state">{{ implode(', ', $states) }}</span>
            @endif
            @if($lockInfo['is_locked'])
                <div class="post-lock-info" style="color: #cc0000; font-size: 12px; margin-top: 3px;">
                    <i class="fa fa-lock"></i>
                    Đang chỉnh sửa bởi  {{ $lockInfo['locking_user']->display_name ?? 'người dùng khác' }}
                </div>
            @endif
        </a>
        <div class="row-actions">
            <ul>
                @if($page->status === 'trash')
                    <li>
                        <a class="row-action row-action-restore" 
                        href="{{ admin_url('page', 'action/restore', $page->id) }}">
                        Khôi phục
                        </a>
                    </li>
                    <li>
                        <a class="row-action row-action-delete"
                            href="{{ admin_url('page', 'delete', $page->id) }}"
                            onclick="event.preventDefault(); 
                                        if(confirm('Bạn sắp Xóa Trang này vĩnh viễn? \nHành động này không thể hoàn tác')) {
                                            document.getElementById('delete-form-{{ $page->id }}').submit();
                                        }">
                            Xóa vĩnh viễn
                        </a>      
                    </li>
                @else
                    <li>
                        <a class="row-action row-action-edit" href="{{ admin_url('page', 'edit', $page->id) }}">Chỉnh sửa</a>
                    </li>
                    @if($page->status == 'publish')
                        @if(!$lockInfo['is_locked'])
                        <li>
                            <a class="row-action do-action row-action-hidden" href="{{ admin_url('page', 'action/draft', $page->id) }}">Bản nháp</a>
                        </li>
                        @endif
                    @else
                        @if(!$lockInfo['is_locked'])
                        <li>
                            <a class="row-action do-action row-action-display" href="{{ admin_url('page', 'action/publish', $page->id) }}">Xuất bản</a>
                        </li>
                        @endif
                    @endif
                        @if(!$lockInfo['is_locked'])
                        <li>
                            <a class="row-action row-action-delete" href="{{ admin_url('page', 'action/trash', $page->id) }}">Thùng rác</a>
                        </li>
                        @endif
                    @php 
                        $lang = $page->lang ?? app()->getLocale();
                        
                        // Chỉ thêm prefix "en" nếu là tiếng Anh
                        if ($lang === 'en') {
                            $pageSlug = url('en/' . $page->slug);
                        } else {
                            $pageSlug = url($page->slug);
                        }
                        
                        // Nếu là bản nháp thì thêm ?preview=true
                        if ($page->status !== 'publish') {
                            $pageSlug .= '?preview=true';
                        }
                    @endphp
                    <li>
                        <a class="preview-link" href="{{ $pageSlug }}" target="_blank">
                            {{ $page->status == 'publish' ? 'Xem' : 'Xem thử' }}
                        </a>
                    </li>
                @endif
            </ul>
        </div>
    </td>
    <td class="column-picture" data-colname="picture">
        <img src="{{ $page->thumbnail ? upload_url($page->thumbnail) : upload_url('no-thumbnail.png') }}" width="50" alt="">
    </td>
    <td class="column-slug" data-colname="slug">{{ $page->display_slug }}</td>
    {{-- <td class="column-template" data-colname="template">{{ $page->template }}</td> --}}
    <td class="column-author">
        <a href="{{ $page->author ? admin_url(TAXONOMY, 'index', ['author' => $page->author->id]) : '#' }}">
            {{ $page->author->user_login ?? '-' }}
        </a>
    </td>
    <td class="column-lang">
        @php
            $linkedPage = null;
            $linkedUrl = null; // ✅ reset ở đây

            if (!empty($page->translation_group)) {
                $group = $translationMap->get($page->translation_group) ?? collect();
                $linkedPage = $group->firstWhere('id', '!=', $page->id);
            }

            if (!empty($linkedPage)) {
                $linkedUrl = admin_url(TAXONOMY, 'edit', $linkedPage->id);
            }
        @endphp
        <div class="lang-inner" style="display: flex; align-items: center; gap: 10px">
            @if ($page->lang == 'vi')
                <a href="{{ admin_url('page', 'edit', $page->id) }}" title="Sửa trang">
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAALCAMAAABBPP0LAAAATlBMVEX+AAD2AADvAQH/eXn+cXL9amr8YmL9Wlr8UlL7TkvoAAD8d0f6Pz/3ODf2Ly/0KSf6R0f6wTv60T31IBz6+jr4+Cv3QybzEhL4bizhAADgATv8AAAAW0lEQVR4AQXBgU3DQBRAMb+7jwKVUPefkQEQTYJqByBENpKUGoZslXoN5LPONH8G9WWZ7pGlOn6XZmaGRce1J/seei4dl+7dPWDqkk7+58e3+igdlySPcYbwBG+lPhCjrtt9EgAAAABJRU5ErkJggg==" alt="Tiếng Việt" width="16" height="11">
                </a>
            @else
                <a href="{{ admin_url('page', 'edit', $page->id) }}" title="Sửa trang">
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAALCAMAAABBPP0LAAAAmVBMVEViZsViZMJiYrf9gnL8eWrlYkjgYkjZYkj8/PujwPybvPz4+PetraBEgfo+fvo3efkydfkqcvj8Y2T8UlL8Q0P8MzP9k4Hz8/Lu7u4DdPj9/VrKysI9fPoDc/EAZ7z7IiLHYkjp6ekCcOTk5OIASbfY/v21takAJrT5Dg6sYkjc3Nn94t2RkYD+y8KeYkjs/v7l5fz0dF22YkjWvcOLAAAAgElEQVR4AR2KNULFQBgGZ5J13KGGKvc/Cw1uPe62eb9+Jr1EUBFHSgxxjP2Eca6AfUSfVlUfBvm1Ui1bqafctqMndNkXpb01h5TLx4b6TIXgwOCHfjv+/Pz+5vPRw7txGWT2h6yO0/GaYltIp5PT1dEpLNPL/SdWjYjAAZtvRPgHJX4Xio+DSrkAAAAASUVORK5CYII=" alt="English" width="16" height="11">
                </a>
            @endif
            @if(!empty($linkedUrl))
                <a href="{{ $linkedUrl }}" title="Chỉnh sửa bản dịch">
                    <i class="fa-regular fa-pen-to-square fa-lg" style="color: var(--bm-admin-theme-color);"></i>
                </a>
            @else 
                <a href="{{ admin_url('page', 'edit', $page->id) }}" title="Thêm bản dịch">
                    <i class="fa-solid fa-plus fa-lg" style="color: var(--bm-admin-theme-color);"></i>
                </a>
            @endif
        </div>
    </td>
    <td class="column-date" data-colname="date">{{ $page->created_at->format('d/m/Y H:i') }}</td>
    <td class="column-action" data-colname="action">
        <div class="row_action">
            <a class="btn-action action-edit" href="{{ admin_url('page', 'edit', $page->id) }}" tooltip="Chỉnh sửa">
                <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-edit.svg') }}" alt="Chỉnh sửa">
            </a>
            @if ($page->status == 'publish')
                <a class="btn-action action-publish" href="{{ admin_url('page', 'action/draft', $page->id) }}" tooltip="Bản nháp">
                    <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-publish.svg') }}" alt="Xuất bản">
                </a>
            @elseif ($page->status == 'draft')
                <a class="btn-action action-hidden" href="{{ admin_url('page', 'action/publish', $page->id) }}" tooltip="Xuất bản">
                    <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-hidden.svg') }}" alt="Bản nháp">
                </a>
            @elseif ($page->status == 'trash')
                <a class="btn-action action-delete" tooltip="Xóa bỏ"
                    href="{{ admin_url('page', 'delete', $page->id) }}"
                    onclick="event.preventDefault(); 
                                if(confirm('Bạn sắp Xóa Trang này vĩnh viễn? \nHành động này không thể hoàn tác')) {
                                    document.getElementById('delete-form-{{ $page->id }}').submit();
                                }">
                    <img src="{{ bm_admin_directory_uri('html/dist/images/button-action/icon-delete.svg') }}" alt="Xóa bỏ">
                </a>    
            @endif
        </div>
    </td>
</tr>
@if(!empty($page->childrenRecursive))
    @foreach($page->childrenRecursive as $child)
        @include('page::_page_row', ['page' => $child])
    @endforeach
@endif