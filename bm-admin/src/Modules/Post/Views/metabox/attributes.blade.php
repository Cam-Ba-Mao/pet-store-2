<div class="metabox" id="post-attributes">
    <div class="metabox__header">
        <h3>{{ __('admin::global.Thuộc tính') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        {{ do_action(SCREEN_ID . '_attributes_fields', isset($post) ? $post : (isset($object) ? $object : [])) }}
        <div class="bm-field-container">
            <div class="bm-form-field">
                <label class="bm-field-label" for="author">{{ __('admin::global.Tác giả') }}</label>
                <select class="bm-form-control" id="author" name="user_id">
                    @foreach($users as $user)
                        <option value="{{ $user->id }}"
                            {{ ((isset($post) && $post->user_id == $user->id) || (isset($object) && $object->user_id == $user->id)) ? 'selected' : '' }}>
                            {{ $user->display_name }} ({{ $user->user_login }})
                        </option>
                    @endforeach
                </select>
            </div>
            <!-- End div.bm-form-field-->
            <div class="bm-form-field">
                <label class="bm-field-label" for="created_at">{{ __('admin::global.Ngày tạo') }}</label>
                <input type="text" name="created_at" 
                    value="{{ old('created_at') ?: ((isset($post) && !empty($post->created_at)) ? (\Carbon\Carbon::hasFormat($post->created_at, 'Y-m-d H:i:s') ? $post->created_at->format('d/m/Y H:i') : $post->created_at) : ((isset($object) && !empty($object->created_at)) ? $object->created_at : '')) }}"
                    class="bm-form-control initDatepicker" data-time="true" 
                    placeholder="DD/MM/YYYY HH:MM">
                @if (\BmAdmin\Core\Services\DatabaseUpgrade::canSchedule() && \BmAdmin\Core\Services\PostPolicy::canPublish(TAXONOMY))
                <p class="bm-description">{{ __('admin::global.Để hẹn giờ, chọn ngày giờ sau này và trạng thái Hẹn giờ đăng. Giờ website hiện tại') }}: {{ now()->format('d/m/Y H:i') }} ({{ config('app.timezone') }}).</p>
                @endif
            </div>
            <!-- End div.bm-form-field-->
            <div class="bm-form-field">
                <label class="bm-field-label" for="display">{{ __('admin::global.Trạng thái') }}</label>
                <select class="bm-form-control" name="status">
                    @php $currentStatus = old('status', $post->status ?? $object->status ?? 'draft'); @endphp
                    @foreach(\BmAdmin\Core\Services\PostPolicy::statuses(TAXONOMY) as $value => $label)
                    <option value="{{ $value }}" {{ $currentStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <!-- End div.bm-form-field-->
            <div class="bm-form-field">
                <label class="bm-field-label" for="post_password">{{ __('post::post.Mật khẩu bài viết') }}</label>
                <input type="text" name="post_password" 
                    value="{{ (isset($post) && $post->post_password) ? $post->post_password : ((isset($object) && $object->post_password) ? $object->post_password : '') }}"
                    class="bm-form-control"
                    placeholder="{{ __('admin::global.Nhập mật khẩu (nếu có)') }}">
            </div>
            <!-- End div.bm-form-field-->
        </div>
    </div>
</div>