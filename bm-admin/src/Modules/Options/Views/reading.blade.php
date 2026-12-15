@extends('admin::layouts.admin_layout')
@section('title', __('options::options.Cài đặt hiển thị'))
@section('content')
<div class="bm-admin-title">
    <h1>{{ __('options::options.Cài đặt hiển thị') }}</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    <form method="POST" action="{{ admin_url('options', 'reading') }}">
        @csrf
        <table class="bm-form-table">
            <tr>
                <th scope="row">{{ __('options::options.Trang chủ hiển thị') }}</th>
                <td>
                    <ul class="group-checkbox">
                        <li>
                            <label>
                                <input type="radio" name="show_on_front" value="posts" {{ $showOnFront == 'posts' ? 'checked' : '' }}>
                                <span>{{ __('options::options.Bài viết mới nhất') }}</span>
                            </label>
                        </li>
                        <li>
                            <label>
                                <input type="radio" name="show_on_front" value="page" {{ $showOnFront == 'page' ? 'checked' : '' }}>
                                <span>{{ __('options::options.Một trang tĩnh') }}</span>
                            </label>
                        </li>
                    </ul>
                </td>
            </tr>
            <tr id="front-static-pages" {!! $showOnFront != 'page' ? 'style="display: none;"' : '' !!}>
                <th scope="row">{{ __('options::options.Trang chủ') }}</th>
                <td>
                    <select name="page_on_front" id="page_on_front">
                        <option value="">-- {{ __('options::options.Chọn trang') }} --</option>
                        @foreach($pages as $page)
                            <option value="{{ $page->id }}" {{ $pageOnFront == $page->id ? 'selected' : '' }}>
                                {{ $page->title }}
                            </option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <input class="bm-btn-submit" type="submit" name="submitted" value="{{ __('options::options.Lưu thay đổi') }}">
                </th>
            </tr>
        </table>
    </form>
</div>
@push('bm_admin_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var radios = document.querySelectorAll('input[name="show_on_front"]');
    var frontStaticPages = document.getElementById('front-static-pages');

    function toggleFrontStaticPages() {
        var checkedRadio = document.querySelector('input[name="show_on_front"]:checked');
        if (checkedRadio && checkedRadio.value === 'page') {
            frontStaticPages.style.display = '';
        } else {
            frontStaticPages.style.display = 'none';
        }
    }

    // Gắn sự kiện change cho từng radio
    radios.forEach(function (radio) {
        radio.addEventListener('change', toggleFrontStaticPages);
    });

    // Trigger khi load trang
    toggleFrontStaticPages();
});
</script>
@endpush
@endsection
