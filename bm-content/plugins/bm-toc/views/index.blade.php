@extends('admin::layouts.admin_layout')
@section('title', 'BM Table of Contents')
@section('content')
    <div class="bm-admin-title">
        <h1>BM Table of Contents</h1>
    </div>
    <div class="bm-admin-content">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@simonwep/pickr/dist/themes/classic.min.css">
        <script src="https://cdn.jsdelivr.net/npm/@simonwep/pickr"></script>
        {!! bm_admin_notice() !!}
        <form action="" method="post" accept-charset="utf-8">
            @csrf
            <div id="pickr-triggers"></div>
            <table class="bm-form-table">
                <!-- 1. Kích hoạt hỗ trợ Post Types -->
                <tr>
                    <th scope="row">
                        <label>Kích hoạt hỗ trợ</label>
                    </th>
                    <td>
                        @php $savedPosttypes = (array) ($options['posttypes'] ?? []); @endphp
                        <ul class="group-checkbox">
                            <li>
                                <div>
                                    <input id="pt_page" type="checkbox" name="bm_toc_posttypes[]" value="page" {{ in_array('page', $savedPosttypes) ? 'checked' : '' }}>
                                    <label for="pt_page">Trang</label>
                                </div>
                            </li>
                            <li>
                                <div>
                                    <input id="pt_post" type="checkbox" name="bm_toc_posttypes[]" value="post" {{ in_array('post', $savedPosttypes) ? 'checked' : '' }}>
                                    <label for="pt_post">Bài viết</label>
                                </div>
                            </li>
                        </ul>
                        <p class="bm-description">Chọn các loại bài đăng để kích hoạt hỗ trợ cho mục lục.</p>
                    </td>
                </tr>

                <!-- 2. Nhãn tiêu đề -->
                <tr>
                    <th scope="row">
                        <label for="bm_toc_heading_text">Nhãn tiêu đề</label>
                    </th>
                    <td>
                        <div class="inline-group">
                            <div class="inline">
                                <input type="checkbox" name="bm_toc_show_heading_text" value="1" {{ $options['show_heading_text'] ? 'checked' : '' }} id="bm_toc_show_heading_text">
                                <label for="bm_toc_show_heading_text">Hiển thị văn bản tiêu đề phía trên mục lục.</label>
                            </div>
                            <div class="inline">
                                <input class="bm-form-control regular-text" type="text" name="bm_toc_heading_text" value="{{ $options['heading_text'] }}" id="bm_toc_heading_text">
                                <p class="bm-description">Ví dụ: Nội dung, Mục lục, Nội dung trang</p>
                            </div>
                        </div>
                    </td>
                </tr>

                <!-- 3. Hiển thị khi có N tiêu đề -->
                <tr>
                    <th scope="row">
                        <label for="bm_toc_start">Hiển thị khi</label>
                    </th>
                    <td>
                        <div class="inline">
                            <select class="bm-form-control" id="bm_toc_start" name="bm_toc_start">
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" {{ $options['start'] == $i ? 'selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                            <p class="bm-description">hoặc nhiều tiêu đề có mặt.</p>
                        </div>
                    </td>
                </tr>

                <!-- 4. Vị trí hiển thị -->
                <tr>
                    <th scope="row">
                        <label for="bm_toc_position">Vị trí hiển thị</label>
                    </th>
                    <td>
                        <div class="inline">
                            <select class="bm-form-control" id="bm_toc_position" name="bm_toc_position">
                                <option value="top" {{ $options['position'] == 'top' ? 'selected' : '' }}>Bên trên</option>
                                <option value="bottom" {{ $options['position'] == 'bottom' ? 'selected' : '' }}>Bên dưới</option>
                            </select>
                            <p class="bm-description">Chọn nơi bạn muốn hiển thị mục lục.</p>
                        </div>
                    </td>
                </tr>

                <!-- 5. Select Headings (H1 - H6) -->
                <tr>
                    <th scope="row">
                        <label>Headings</label>
                    </th>
                    <td>
                        @php $savedHeadings = (array) ($options['headings'] ?? []); @endphp
                        <ul class="group-checkbox">
                            @for ($h = 1; $h <= 6; $h++)
                                <li>
                                    <div>
                                        <input id="heading_{{ $h }}" type="checkbox" name="bm_toc_headings[]" value="{{ $h }}" {{ in_array($h, $savedHeadings) ? 'checked' : '' }}>
                                        <label for="heading_{{ $h }}">Heading {{ $h }} (h{{ $h }})</label>
                                    </div>
                                </li>
                            @endfor
                        </ul>
                        <p class="bm-description">Chọn tiêu đề cần xem xét khi tạo mục lục. Bỏ chọn một tiêu đề sẽ loại trừ nó.</p>
                    </td>
                </tr>

                <!-- 6. Bộ đếm -->
                <tr>
                    <th scope="row">
                        <label for="bm_toc_counter">Bộ đếm</label>
                    </th>
                    <td>
                        <select class="bm-form-control" id="bm_toc_counter" name="bm_toc_counter">
                            @php
                                $counters = ['none' => 'None', 'disc' => 'Disc', 'circle' => 'Circle', 'square' => 'Square', 'decimal' => 'Decimal'];
                            @endphp
                            @foreach ($counters as $cKey => $cLabel)
                                <option value="{{ $cKey }}" {{ $options['counter'] == $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>

                <!-- 7. Màu sắc -->
                <tr>
                    <th scope="row">
                        <label for="bm_toc_textcolor">Màu chữ</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text input-color" id="bm_toc_textcolor" type="text" name="bm_toc_textcolor" value="{{ $options['textcolor'] }}">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="bm_toc_bgcolor">Màu nền</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text input-color" id="bm_toc_bgcolor" type="text" name="bm_toc_bgcolor" value="{{ $options['bgcolor'] }}">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="bm_toc_bdcolor">Màu viền</label>
                    </th>
                    <td>
                        <input class="bm-form-control regular-text input-color" id="bm_toc_bdcolor" type="text" name="bm_toc_bdcolor" value="{{ $options['bdcolor'] }}">
                    </td>
                </tr>

                <!-- 8. Shortcode -->
                <tr>
                    <th scope="row">
                        <label for="shortcode">Shortcode</label>
                    </th>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <input class="bm-form-control regular-text pull-left" id="shortcode" type="text" value="[bm_toc]" disabled="1">
                            <button class="bm-btn" type="button" tooltip="Copy to clipboard" onclick="BMLib.copyToClipboard('[bm_toc]')">Copy Shortcode</button>
                        </div>
                        <p class="bm-description">Bạn có thể sử dụng mã ngắn trên để hiển thị &quot;Mục lục&quot; trong bài đăng hoặc trang cụ thể của bạn.</p>
                    </td>
                </tr>
            </table>
            <br>
            <input class="bm-btn-submit" type="submit" name="submitted" value="Lưu thay đổi">
        </form>
    </div>
@endsection