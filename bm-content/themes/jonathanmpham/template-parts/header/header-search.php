<div class="bm-modal" id="searchModal">
    <div class="bm-modal-content">
        <div class="bm-modal-head">
            <div class="bm-title"><?= __('theme::global.Tìm kiếm' ) ?></div>
            <div class="bm-close">
                <div class="bm-close__icon"></div>
            </div>
        </div>
        <div class="bm-modal-body">
            <?php get_search_form(); ?>
        </div>
    </div>
</div>