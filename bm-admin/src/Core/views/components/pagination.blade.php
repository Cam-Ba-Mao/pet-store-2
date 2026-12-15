@if ($paginator->hasPages())
    <ul class="pagination">
        {{-- Trang đầu («) --}}
        @if ($paginator->onFirstPage())
            <li class="disabled"><span><i class="fa fa-angle-double-left"></i></span></li>
        @else
            <li><a href="{{ $paginator->url(1) }}" title="{{ __('admin::global.Trang đầu') }}"><i class="fa fa-angle-double-left"></i></a></li>
        @endif

        {{-- Trang trước (‹) --}}
        @if ($paginator->onFirstPage())
            <li class="disabled"><span><i class="fa fa-angle-left"></i></span></li>
        @else
            <li><a href="{{ $paginator->previousPageUrl() }}" title="{{ __('admin::global.Trang trước') }}"><i class="fa fa-angle-left"></i></a></li>
        @endif

        {{-- Ô nhập số trang hiện tại --}}
        <li class="paging-input-item">
            <div class="paging-input">
                <input class="current-page" id="current-page-selector" type="text" inputmode="numeric" pattern="[0-9]*" name="paged" value="{{ $paginator->currentPage() }}" size="2" />
                <span class="paging-text">{{ __('admin::global.trên') }} {{ $paginator->lastPage() }}</span>
            </div>
        </li>

        {{-- Trang sau (›) --}}
        @if ($paginator->hasMorePages())
            <li><a href="{{ $paginator->nextPageUrl() }}" title="{{ __('admin::global.Trang sau') }}"><i class="fa fa-angle-right"></i></a></li>
        @else
            <li class="disabled"><span><i class="fa fa-angle-right"></i></span></li>
        @endif

        {{-- Trang cuối (») --}}
        @if ($paginator->currentPage() == $paginator->lastPage())
            <li class="disabled"><span><i class="fa fa-angle-double-right"></i></span></li>
        @else
            <li><a href="{{ $paginator->url($paginator->lastPage()) }}" title="{{ __('admin::global.Trang cuối') }}"><i class="fa fa-angle-double-right"></i></a></li>
        @endif
    </ul>

    {{-- Script xử lý lọc số, bôi đen và nhấn Enter chuyển trang --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pageInput = document.getElementById('current-page-selector');
            if (pageInput) {
                // 1. Chặn tuyệt đối chữ cái, chỉ cho phép giữ lại số khi gõ hoặc dán (paste)
                pageInput.addEventListener('input', function () {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });

                // 2. Tự động bôi đen toàn bộ số khi click vào để người dùng gõ đè số mới cho nhanh
                pageInput.addEventListener('focus', function () {
                    this.select();
                });

                // 3. Xử lý khi nhấn phím Enter
                pageInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        let page = parseInt(this.value);
                        let maxPage = {{ $paginator->lastPage() }};
                        
                        if (isNaN(page) || page < 1) page = 1;
                        if (page > maxPage) page = maxPage;

                        const url = new URL(window.location.href);
                        url.searchParams.set('page', page);
                        window.location.href = url.toString();
                    }
                });
            }
        });
    </script>
@endif