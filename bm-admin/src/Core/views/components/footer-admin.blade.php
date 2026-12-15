<footer class="bm-admin-footer">
    <div class="bm-admin-footer__left">
        <span>© {{ date('Y') }}  </span>
        <a href="#" target="_blank">BM CMS</a>
    </div>
    <div class="bm-admin-footer__right">
        {{ __('admin::global.Phiên bản') }} {{ get_core_version() }}
    </div>
</footer>