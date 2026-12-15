@extends('admin::layouts.admin_layout')
@section('title', 'Menu Admin')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Thêm menu sidebar</h1>
    </div>
    <div class="bm-admin-content">
        <form action="{{ admin_url(TAXONOMY, 'store') }}" method="POST">
            @csrf
            <table class="bm-form-table">
                <tr>
                    <th scope="row">
                        <label for="menu_order">Thứ tự</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="number" name="menu_order" value="{{ old('menu_order', 1) }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="title">Tiêu đề</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title" value="{{ old('title') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="title_en">Tiêu đề Tiếng Anh</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="title_en" value="{{ old('title_en') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="route">Route</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="route" value="{{ old('route') }}" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="icon">Icon</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text" type="text" name="icon" value="{{ old('icon') }}">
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
                                <option value="{{ $parent->id }}" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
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
                                <input type="checkbox" name="active" value="1" id="active">
                                <span class="slider round"></span>
                            </label>							
                        </div>
                    </td>
                </tr>
            </table>
            <button type="submit" class="bm-btn-submit">Lưu</button>
        </form>
    </div>
@endsection