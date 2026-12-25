@extends('admin::layouts.admin_layout')
@section('title', 'Quản lý vị trí menu')
@section('content')
    @include('menus::partials.head', ['tab' => 'locations'])

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <p>Giao diện của bạn hỗ trợ {{ count($locations) }} vị trí menu. Chọn menu sẽ hiển thị ở mỗi vị trí.</p>

        <form action="{{ admin_url('menus', 'locations') }}" method="POST" class="menu-locations">
            @csrf
            <input type="hidden" name="lang" value="{{ $lang }}">
            <table class="menu-locations__table">
                <thead>
                    <tr><th scope="col">Vị trí của giao diện</th><th scope="col">Menu được chỉ định</th></tr>
                </thead>
                <tbody>
                    @foreach($locations as $location => $name)
                        <tr>
                            <td><label for="location-{{ $location }}">{{ $name }}</label></td>
                            <td>
                                <select class="menu-native-select" data-bm-select-init="1" name="menu_locations[{{ $location }}]" id="location-{{ $location }}">
                                    <option value="">— Chọn một menu —</option>
                                    @foreach($menus as $key => $menu)
                                        <option value="{{ $key }}" {{ $assignments[$location] === (string) $key ? 'selected' : '' }}>{{ $menu['name'] }}</option>
                                    @endforeach
                                </select>
                                <span class="menu-locations__links">
                                    @if($assignments[$location] !== '')
                                        <a href="{{ admin_url('menus', '', ['menu' => $assignments[$location], 'lang' => $lang]) }}">Sửa</a> |
                                    @endif
                                    <a href="{{ admin_url('menus', '', ['menu' => 0, 'use_location' => $location, 'lang' => $lang]) }}">Dùng menu mới</a>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <button type="submit" class="bm-btn-submit">Lưu thay đổi</button>
        </form>
    </div>
@endsection
