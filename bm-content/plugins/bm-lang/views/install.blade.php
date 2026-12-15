@extends('admin::layouts.admin_layout')
@section('title', 'Gán ngôn ngữ ban đầu')
@section('content')
<div class="bm-admin-title">
    <h1>Gán ngôn ngữ ban đầu</h1>
</div>
<div class="bm-admin-content">
    <div class="pll-wizard-content">
        {!! bm_admin_notice() !!}
        <h4>Nội dung không có ngôn ngữ</h4>
        <p>
            Có bài viết, trang, danh mục hoặc thẻ không có ngôn ngữ.<br>
            Để trang web của bạn hoạt động chính xác, bạn cần gán ngôn ngữ cho tất cả nội dung của bạn.<br>
            Ngôn ngữ được chọn bên dưới sẽ được áp dụng cho tất cả nội dung của bạn mà không có ngôn ngữ được gán.
        </p>
        <form method="POST" action="{{ admin_url(PAGENOW, 'install') }}">
            @csrf
            <div class="bm-field-container">
                <div class="bm-form-field">
                    <label class="bm-field-label" for="lang_list">Chọn ngôn ngữ cần được gán</label>
                    <select class="bm-form-control flag_list" name="lang_list" id="lang_list">
                        @foreach ($languages as $language)
                            <option value="{{ $language->code }}" data-lang-img="{{ plugin_url('bm-lang/assets/images/flags/').$language->icon }}" {{ $language->is_default == 1 ? 'selected="selected"' : '' }}>
                                {{ $language->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <!-- End div.bm-form-field-->
            </div>
            <div class="bm-submit-container">
                <button class="bm-btn-submit" name="submitted" type="submit" value="dosubmit" {{ $total == 0 ? 'disabled' : '' }}>Gán ngôn ngữ</button>
            </div>
        </form>
        @if ($total > 0)
            <div class="pll-breakdown-box">
                <h4>Danh sách nội dung chưa được gán ngôn ngữ</h4>

                <table>
                    <thead>
                        <tr>
                            <th>Loại nội dung</th>
                            <th style="width: 120px; text-align:right;">Số lượng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($breakdown as $type => $num)
                            <tr>
                                <td>
                                    {{ ucfirst(str_replace('_', ' ', $type)) }}

                                    @if ($num > 0)
                                        <a href="{{ admin_url(PAGENOW, 'unassigned', $type) }}"
                                        style="float:right; font-size:12px; color:#0073aa;">
                                            Xem danh sách »
                                        </a>
                                    @endif
                                </td>

                                <td style="text-align:right;">{{ $num }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Tổng</th>
                            <th style="text-align:right;">{{ $total }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="pll-breakdown-box">
                <div class="pll-success">✔ Tất cả nội dung đã được gán ngôn ngữ. Không còn mục nào thiếu.</div>
            </div>
        @endif

    </div>
    <style>
        .pll-wizard-content {
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .13);
            margin: 0 0 20px;
            overflow: hidden;
            padding: 2em;
            text-align: left;
        }

        .pll-wizard-content h4 {
            color: #666;
            font-weight: 500;
            font-size: 16px;
            margin: 0 0 20px;
            padding: 0;
        }

        .pll-wizard-content p {
            color: #666;
            font-size: 1em;
            line-height: 1.75em;
            margin: 20px 0;
        }

        .pll-wizard-content form {
            margin: 20px 0;
        }

        .pll-wizard-content .ss-main {
            max-width: 200px;
        }

        .pll-success {
            background: #e6ffed;
            border: 1px solid #b7f5c7;
            color: #2d662d;
            font-weight: 500;
            padding: 10px;
        }

        .pll-breakdown-box {
            margin-top: 30px;
            background: #fff;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,.1);
        }

        .pll-breakdown-box table {
            width: 100%;
            border-collapse: collapse;
        }

        .pll-breakdown-box table th,
        .pll-breakdown-box table td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
        }

        .pll-breakdown-box table th {
            background: #fafafa;
            font-weight: 600;
        }

    </style>
</div>
@endsection