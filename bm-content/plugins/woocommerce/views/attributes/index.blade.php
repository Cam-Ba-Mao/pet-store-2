@extends('admin::layouts.admin_layout')
@section('title', 'Thuộc tính sản phẩm')
@section('content')
<div class="bm-admin-title"> 
    <h1>Thuộc tính sản phẩm</h1>
</div>
<div class="bm-admin-content">
    {!! bm_admin_notice() !!}
    @php
        $columns = [
            'checkbox' => '<input type="checkbox" name="checkall" value="">',
            'name' => 'Tên',
            'slug' => 'Đường dẫn',
            'value' => 'Giá trị',
        ];
        $sortable_columns = [
            'name' => 'name',
            'slug' => 'slug',
            'value' => 'value',
        ];
        $order = request()->get('order', 'asc');
    @endphp
    <div class="bm-row"> 
        <div class="bm-column">
            <h3 style="font-weight: 500; font-size: 16px; margin-bottom: 1rem;">Thêm thuộc tính mới</h3>
            <form method="POST" action="{{ admin_url(TAXONOMY, 'store') }}" id="add-taxonomy">
                @csrf
                <div class="bm-field-container">
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="name">Tên</label>
                        <input class="bm-form-control" type="text" name="name" value="" id="name">
                        <p class="bm-description">Tên riêng sẽ hiển thị trên trang mạng của bạn.</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="slug">Nhãn hiển thị</label>
                        <input class="bm-form-control" id="label" type="text" name="label" value="" required="1">
                        <p class="bm-description">Hiển thị ngoài frontend</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    <div class="bm-form-field">
                        <label class="bm-field-label" for="slug">Đường dẫn</label>
                        <input class="bm-form-control" type="text" name="slug" value="" id="slug">
                        <p class="bm-description">Chuỗi cho đường dẫn tĩnh là phiên bản của tên hợp chuẩn với Đường dẫn (URL). Chuỗi này bao gồm chữ cái thường, số và dấu gạch ngang (-).</p>
                    </div>
                    <!-- End div.bm-form-field-->
                    {{ do_action(TAXONOMY . '_add_form_fields') }}
                </div>
                <div class="bm-submit-container">
                    <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit">Thêm thuộc tính</button>
                </div>
            </form>
        </div>
        <div class="bm-column">
            <form action="{{ admin_url(TAXONOMY) }}" name="manage" method="POST">
                @csrf
                <input type="hidden" name="action" value="">
                {{ admin_table_list($data) }}
            </form>
            @foreach($data as $row)
            <form id="delete-form-{{ $row->id }}" 
                action="{{ admin_url(TAXONOMY, 'delete', $row->id) }}" 
                method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>   
            @endforeach
        </div>
    </div>
</div>
@endsection
