@php
    $currentPage = isset($page) ? $page : (isset($object) ? $object : null);
    
    // Lấy danh sách $allPages và $templates nếu chưa được truyền sang
    if (!isset($allPages)) {
        $allPages = \BmAdmin\Modules\Page\Models\PageModel::orderBy('title')->get();
    }
    if (!isset($templates)) {
        $templates = function_exists('bm_get_available_templates') ? bm_get_available_templates() : [];
    }
    if (!isset($users)) {
        $users = \BmAdmin\Modules\User\Models\BmUser::all();
    }
@endphp

<div class="metabox" id="post-attributes">
    <div class="metabox__header">
        <h3>{{ __('admin::global.Thuộc tính') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        {{ do_action(SCREEN_ID . '_attributes_fields', $currentPage ?? []) }}
        <div class="bm-field-container">
            {{-- Tác giả --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="author">{{ __('admin::global.Tác giả') }}</label>
                <select class="bm-form-control" id="author" name="user_id">
                    @foreach($users as $user)
                        <option value="{{ $user->id }}"
                            {{ (isset($currentPage->user_id) && $currentPage->user_id == $user->id) ? 'selected' : '' }}>
                            {{ $user->display_name }} ({{ $user->user_login }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Ngày tạo --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="created_at">{{ __('admin::global.Ngày tạo') }}</label>
                <input type="text" name="created_at" 
                    value="{{ old('created_at') ?: ((isset($currentPage) && !empty($currentPage->created_at)) ? (is_object($currentPage->created_at) ? $currentPage->created_at->format('d/m/Y H:i') : $currentPage->created_at) : '') }}"
                    class="bm-form-control initDatepicker" data-time="true" 
                    placeholder="DD/MM/YYYY HH:MM">
                @if (\BmAdmin\Core\Services\DatabaseUpgrade::canSchedule() && \BmAdmin\Core\Services\PostPolicy::canPublish(TAXONOMY))
                <p class="bm-description">{{ __('admin::global.Để hẹn giờ, chọn ngày giờ sau này và trạng thái Hẹn giờ đăng. Giờ website hiện tại') }}: {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }}).</p>
                @endif
            </div>

            {{-- Trạng thái --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="status">{{ __('admin::global.Trạng thái') }}</label>
                <select class="bm-form-control" id="status" name="status">
                    @php $currentStatus = old('status', $currentPage->status ?? 'draft'); @endphp
                    @foreach(\BmAdmin\Core\Services\PostPolicy::statuses(TAXONOMY) as $value => $label)
                    <option value="{{ $value }}" {{ $currentStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            {{-- Mật khẩu Trang --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="post_password">{{ __('page::page.Mật khẩu Trang') }}</label>
                <input type="text" name="post_password" 
                    value="{{ isset($currentPage->post_password) ? $currentPage->post_password : '' }}"
                    class="bm-form-control"
                    placeholder="{{ __('admin::global.Nhập mật khẩu (nếu có)') }}">
            </div>

            {{-- Cha mẹ --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="parent_id">{{ __('admin::global.Cha mẹ') }}</label>
                <select name="parent_id" id="parent_id" class="bm-form-control">
                    <option value="" selected="selected">-- {{ __('admin::global.Không có cha mẹ') }} --</option>
                    @foreach($allPages as $p)
                        @if(!isset($currentPage->id) || $currentPage->id !== $p->id)
                            <option value="{{ $p->id }}" {{ old('parent_id', $currentPage->parent_id ?? '') == $p->id ? 'selected' : '' }}>
                                {{ $p->title }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>

            {{-- Giao diện (Template) --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="template">{{ __('admin::global.Giao diện') }}</label>
                <select class="bm-form-control @error('template') is-invalid @enderror" id="template" name="template" required>
                    <option value="default" selected="selected">{{ __('admin::global.Giao diện mặc định') }}</option>
                    @foreach($templates as $key => $label)
                        <option value="{{ $key }}" 
                            {{ old('template', $currentPage->template ?? '') == $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('template')
                <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            {{-- Thứ tự --}}
            <div class="bm-form-field">
                <label class="bm-field-label" for="menu_order">{{ __('admin::global.Thứ tự') }}</label>
                <input class="bm-form-control" type="text" name="menu_order" 
                    value="{{ old('menu_order', $currentPage->menu_order ?? 0) }}" 
                    id="menu_order" onkeypress="return is_num(event)">
            </div>
        </div>
    </div>
</div>