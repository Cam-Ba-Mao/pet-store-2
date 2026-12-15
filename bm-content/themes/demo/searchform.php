<form class="bm-search-form" action="<?= $formAction; ?>" method="GET">
    <div class="bm-search-form__field">
        <?php 
            // Danh sách các câu placeholder đã dịch qua hàm dịch của bạn (ví dụ: __(), lang(), ...)
            $placeholders = [
                __('theme::global.Bạn cần tìm gì..'),
                __('theme::global.Nhập nội dung tìm kiếm..')
            ];
        ?>
        <input 
            type="text" 
            placeholder="<?= __('theme::global.Nội dung tìm kiếm...'); ?>" 
            id="input-search-header" 
            name="s" 
            value="<?php echo $s; ?>" 
            autocomplete="off" 
            required
            data-placeholders='<?= json_encode($placeholders, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>'
        >
    </div>
    <div class="bm-search-form__submit">
        <button class="bm-submit" type="submit">
            <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 512 512">
                <path fill="#ffffff" d="M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z"/>
            </svg>
        </button>
    </div>
</form>