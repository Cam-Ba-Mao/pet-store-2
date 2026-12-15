@extends('admin::layouts.admin_layout')
@section('title', 'Menu Admin')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Hiển thị khi tìm kiếm - SEO</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        <form class="bm-seo" action="{{ admin_url('bm-seo') }}" method="POST">
            @csrf
            <table class="bm-form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="separator">Dấu ngăn cách</label>
                        </th>
                        <td>
                            <div class="wsseo-radio-block">
                                <input id="separator-sc-dash" type="radio" name="separator" value="sc-dash" @if(isset($seo) && $seo->separator === 'sc-dash') checked @endif>
                                <label for="separator-sc-dash" tooltip="Dấu gạch ngang">-</label>
                                <input id="separator-sc-ndash" type="radio" name="separator" value="sc-ndash" @if(isset($seo) && $seo->separator === 'sc-ndash') checked @endif>
                                <label for="separator-sc-ndash" tooltip="Dấu gạch ngang ngắn">–</label>
                                <input id="separator-sc-mdash" type="radio" name="separator" value="sc-mdash" @if(isset($seo) && $seo->separator === 'sc-mdash') checked @endif>
                                <label for="separator-sc-mdash" tooltip="Dấu gạch ngang dài">—</label>
                                <input id="separator-sc-colon" type="radio" name="separator" value="sc-colon" @if(isset($seo) && $seo->separator === 'sc-colon') checked @endif>
                                <label for="separator-sc-colon" tooltip="Dấu hai chấm">:</label>
                                <input id="separator-sc-middot" type="radio" name="separator" value="sc-middot" @if(isset($seo) && $seo->separator === 'sc-middot') checked @endif>
                                <label for="separator-sc-middot" tooltip="Chấm giữa">·</label>
                                <input id="separator-sc-bull" type="radio" name="separator" value="sc-bull" @if(isset($seo) && $seo->separator === 'sc-bull') checked @endif>
                                <label for="separator-sc-bull" tooltip="Dấu đầu dòng">•</label>
                                <input id="separator-sc-star" type="radio" name="separator" value="sc-star" @if(isset($seo) && $seo->separator === 'sc-star') checked @endif>
                                <label for="separator-sc-star" tooltip="Dấu hoa thị">*</label>
                                <input id="separator-sc-smstar" type="radio" name="separator" value="sc-smstar" @if(isset($seo) && $seo->separator === 'sc-smstar') checked @endif>
                                <label for="separator-sc-smstar" tooltip="Dấu hoa thị thấp">⋆</label>
                                <input id="separator-sc-pipe" type="radio" name="separator" value="sc-pipe" @if(isset($seo) && $seo->separator === 'sc-pipe') checked @endif>
                                <label for="separator-sc-pipe" tooltip="Dấu gạch đứng">|</label>
                                <input id="separator-sc-tilde" type="radio" name="separator" value="sc-tilde" @if(isset($seo) && $seo->separator === 'sc-tilde') checked @endif>
                                <label for="separator-sc-tilde" tooltip="Dấu ngã nhỏ">~</label>
                                <input id="separator-sc-laquo" type="radio" name="separator" value="sc-laquo" @if(isset($seo) && $seo->separator === 'sc-laquo') checked @endif>
                                <label for="separator-sc-laquo" tooltip="Dấu &lt;&lt;">«</label>
                                <input id="separator-sc-raquo" type="radio" name="separator" value="sc-raquo" @if(isset($seo) && $seo->separator === 'sc-raquo') checked @endif>
                                <label for="separator-sc-raquo" tooltip="Dấu &gt;&gt;">»</label>
                                <input id="separator-sc-lt" type="radio" name="separator" value="sc-lt" @if(isset($seo) && $seo->separator === 'sc-lt') checked @endif>
                                <label for="separator-sc-lt" tooltip="Dấu nhỏ hơn"><</label>
                                <input id="separator-sc-gt" type="radio" name="separator" value="sc-gt" @if(isset($seo) && $seo->separator === 'sc-gt') checked @endif>
                                <label for="separator-sc-gt" tooltip="Dấu lớn hơn">></label>
                            </div>
                            <p class="bm-description">Chọn ký tự để làm dấu ngăn cách tiêu đề. Ký tự này sẽ hiển thị, lấy ví dụ, giữa tiêu đề bài viết và tên của trang web. Ký tự sẽ hiển thị với kích cỡ sẽ xuất hiện trong các kết quả tìm kiếm.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="before_title_tag">Tiền tố thẻ Title</label>
                        </th>
                        <td>
                            <div class="group-control-wrap">
                                <label class="switch">
                                    <input type="checkbox" name="before_title_tag" value="1" id="before_title_tag"
                                        @if(isset($seo) && $seo->before_title_tag) checked @endif>
                                    <span class="slider round"></span>
                                </label>
                                <div class="group-control {{ isset($seo) && $seo->before_title_tag ? '' : 'hide' }}">
                                    <input class="bm-form-control regular-text" type="text" name="before_title_tag_text"
                                        value="{{ $seo->before_title_tag_text ?? '' }}" id="before_title_tag_text">
                                    <p class="bm-description">Nội dung sẽ được <code>thêm vào phía trước</code> nội dung <code>thẻ Title</code>.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="after_title_tag">Hậu tố thẻ Title</label>
                        </th>
                        <td>
                            <div class="group-control-wrap">
                                <label class="switch">
                                    <input type="checkbox" name="after_title_tag" value="1" id="after_title_tag" 
                                        @if(isset($seo) && $seo->after_title_tag) checked @endif>
                                    <span class="slider round"></span>
                                </label>
                                <div class="group-control {{ isset($seo) && $seo->after_title_tag ? '' : 'hide' }}">
                                    <input class="bm-form-control regular-text" type="text" name="after_title_tag_text" value="{{ $seo->after_title_tag_text ?? '' }}" id="after_title_tag_text">
                                    <p class="bm-description">Nội dung sẽ được <code>thêm vào phía sau</code>&nbsp;nội dung&nbsp;<code>thẻ Title</code>.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="before_metadesc_tag">Tiền tố thẻ metadesc</label>
                        </th>
                        <td>
                            <div class="group-control-wrap">
                                <label class="switch">
                                    <input type="checkbox" name="before_metadesc_tag" value="1" id="before_metadesc_tag" 
                                        @if(isset($seo) && $seo->before_metadesc_tag) checked @endif>
                                    <span class="slider round"></span>
                                </label>
                                <div class="group-control {{ isset($seo) && $seo->before_metadesc_tag ? '' : 'hide' }}">
                                    <input class="bm-form-control regular-text" type="text" name="before_metadesc_tag_text" value="{{ $seo->before_metadesc_tag_text ?? '' }}" id="before_metadesc_tag_text">
                                    <p class="bm-description">Nội dung sẽ được <code>thêm vào phía trước</code>&nbsp;nội dung&nbsp;<code>thẻ Meta description</code>.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="after_metadesc_tag">Hậu tố thẻ metadesc</label>
                        </th>
                        <td>
                            <div class="group-control-wrap">
                                <label class="switch">
                                    <input type="checkbox" name="after_metadesc_tag" value="1" id="after_metadesc_tag" 
                                        @if(isset($seo) && $seo->after_metadesc_tag) checked @endif>
                                    <span class="slider round"></span>
                                </label>
                                <div class="group-control {{ isset($seo) && $seo->after_metadesc_tag ? '' : 'hide' }}">
                                    <input class="bm-form-control regular-text" type="text" name="after_metadesc_tag_text" value="{{ $seo->after_metadesc_tag_text ?? '' }}" id="after_metadesc_tag_text">
                                    <p class="bm-description">Nội dung sẽ được <code>thêm vào phía sau</code>&nbsp;nội dung&nbsp;<code>thẻ Meta description</code>.</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="urltypes">Các loại đường dẫn</label>
                        </th>
                        <td>
                            <textarea class="bm-form-control large-text" id="urltypes" name="urltypes" cols="40" rows="3" style="height: 72px; overflow: hidden;">{{ $seo->urltypes ?? '' }}</textarea>
                            <p class="bm-description">Cung cấp các loại đường dẫn mà các liên kết nên được đặt. Một loại đường dẫn trên mỗi dòng. Không bắt buộc.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="blacklist">Danh sách đen</label>
                        </th>
                        <td>
                            <textarea class="bm-form-control large-text" id="blacklist" name="blacklist" cols="40" rows="3" style="height: 72px; overflow: hidden;">{{ $seo->blacklist ?? '' }}</textarea>
                            <p class="bm-description">Cung cấp các trang không nên thay đổi. Một url trên mỗi dòng. Không bắt buộc.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <input class="button bm-btn-submit" type="submit" name="form-submitted" value="Lưu thay đổi">
                        </th>
                    </tr>
                </tbody>
            </table>
        </form>
    </div>
@endsection