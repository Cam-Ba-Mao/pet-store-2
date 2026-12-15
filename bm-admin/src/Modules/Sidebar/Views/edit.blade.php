@extends('admin::layouts.admin_layout')
@section('title', 'Menu Admin')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Sửa menu sidebar</h1>
        <a href="{{ admin_url(TAXONOMY, 'create') }}" class="bm-btn">Thêm menu mới</a>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form action="{{ admin_url(TAXONOMY, 'update', $sidebar->id) }}" method="POST">
            @csrf
            @method('PUT')
            <table class="bm-form-table">
                <tr>
                    <th scope="row">
                        <label for="menu_order">Thứ tự</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="number" name="menu_order" value="{{ old('menu_order', $sidebar->menu_order) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="title">Tiêu đề</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title" value="{{ old('title', $sidebar->title) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="title_en">Tiêu đề Tiếng Anh</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title_en" value="{{ old('title_en', $sidebar->title_en) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="route">Route</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="route" value="{{ old('route', $sidebar->route) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="icon">Icon</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="icon" value="{{ old('icon', $sidebar->icon) }}">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="parent_id">Menu cha</label>
                    </th>
                    <td>
                        <select name="parent_id" class="bm-form-control">
                            <option value="">-- Không có (Menu gốc) --</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}" {{ old('parent_id', $sidebar->parent_id) == $parent->id ? 'selected' : '' }}>
                                    {{ str_repeat('— ', $parent->level) }}{{ $parent->title }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="active">Trạng thái</label>
                    </th>
                    <td>
                        <div class="group-control-wrap">
                            <label class="switch">
                                <input type="checkbox" name="active" value="1" id="active" {{ $sidebar->active ? 'checked' : '' }}>
                                <span class="slider round"></span>
                            </label>							
                        </div>
                    </td>
                </tr>
            </table>
            <button type="submit" class="bm-btn-submit">Cập nhật</button>
        </form>
    </div>
@endsection