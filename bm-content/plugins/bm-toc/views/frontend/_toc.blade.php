@php
    // Lấy các cấu hình hiển thị và tiêu đề
    $showHeading = get_option('bm_toc_show_heading_text', 1);
    $headingText = get_option('bm_toc_heading_text', 'Mục lục');

    // Lấy mã màu từ Option (Mặc định thêm dấu # nếu người dùng nhập dạng HEX thô)
    $textColor = get_option('bm_toc_textcolor', '333333');
    $bgColor    = get_option('bm_toc_bgcolor', 'f3f6f9');
    $borderColor = get_option('bm_toc_bdcolor', 'dddddd');

    $textColor   = str_starts_with($textColor, '#') ? $textColor : '#' . $textColor;
    $bgColor     = str_starts_with($bgColor, '#') ? $bgColor : '#' . $bgColor;
    $borderColor = str_starts_with($borderColor, '#') ? $borderColor : '#' . $borderColor;
@endphp

<div class="bm-toc" style="background: {{ $bgColor }}; border: 1px solid {{ $borderColor }}; color: {{ $textColor }};">
    @if ($showHeading)
        <div class="bm-toc__heading">
            <div class="toc-title" style="color: {{ $textColor }};">{{ __('bm-toc::global.' . $headingText) }}</div>
            <div class="bm-toc-toggle">
                <svg style="fill: {{ $textColor }}; color: {{ $textColor }};" xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24" fill="none"> 
                    <path d="M6 6H4v2h2V6zm14 0H8v2h12V6zM4 11h2v2H4v-2zm16 0H8v2h12v-2zM4 16h2v2H4v-2zm16 0H8v2h12v-2z" fill="currentColor"></path> 
                </svg> 
                <svg style="fill: {{ $textColor }}; color: {{ $textColor }};" class="arrow-unsorted-368013" xmlns="http://www.w3.org/2000/svg" width="10px" height="10px" viewBox="0 0 24 24" version="1.2" baseProfile="tiny"> 
                    <path d="M18.2 9.3l-6.2-6.3-6.2 6.3c-.2.2-.3.4-.3.7s.1.5.3.7c.2.2.4.3.7.3h11c.3 0 .5-.1.7-.3.2-.2.3-.5.3-.7s-.1-.5-.3-.7zM5.8 14.7l6.2 6.3 6.2-6.3c.2-.2.3-.5.3-.7s-.1-.5-.3-.7c-.2-.2-.4-.3-.7-.3h-11c-.3 0-.5.1-.7.3-.2.2-.3.5-.3.7s.1.5.3.7z"></path> 
                </svg>
            </div>
        </div>
    @endif
    
    {!! $toc !!}
</div>

<style>
    /* Ép màu cho các thẻ link <a> bên trong ToC tuân theo màu chữ đã cài đặt */
    .bm-toc a {
        color: {{ $textColor }} !important;
        text-decoration: none;
    }
    .bm-toc a:hover {
        opacity: 0.8;
    }
</style>