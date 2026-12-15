<div class="bm-modal-head">
    <div class="modal-plugin__banner">
        @if(!empty($plugin['banner']))        
            <img src="{{ $plugin['banner'] }}" alt="">
        @else
            <div style="background: grey; width: 100%; height: 250px;"></div>
        @endif
    </div>
    <div class="modal-plugin__title">
        <h3>{{ $plugin['name'] ?? 'Unknown Plugin' }}</h3>
    </div>
    <button class="bm-modal-close" type="button" aria-label="Close">
        <div class="bm-modal-close__icon"></div>
    </button>
    
</div>
<div class="bm-modal-body">
    <div class="bm-form-tabs" data-tabs>
        <!-- Tab Header -->
        <div class="bm-tabs-wrapper">
            <ul class="bm-tabs">
                <li class="bm-tab active" data-tab-target="#desc-tab">Mô tả</li>
                <li class="bm-tab" data-tab-target="#setting-tab">Cài đặt</li>
                <li class="bm-tab" data-tab-target="#change-log-tab">Nhật ký thay đổi</li>
            </ul>
        </div>
        <!-- Tab Body -->
        <div class="bm-tab-content">
            <!-- TAB 1: Mô tả -->
            <div id="desc-tab" data-tab-content class="show">
                {!! $plugin['description'] ?? '' !!}
            </div>
            <!-- TAB 2: Cài đặt -->
            <div id="setting-tab" data-tab-content>
                @if(!empty($plugin['setting']))
                {!! $plugin['setting'] !!}
                @endif
            </div>
            <!-- TAB 3: Nhật ký thay đổi -->
            <div id="change-log-tab" data-tab-content>
                @if(!empty($plugin['change_log']))
                {!! $plugin['change_log'] !!}
                @endif
            </div>
        </div>
    </div>
    <div class="modal-plugin__detail">
        <div class="plugin-meta">
            <p>
                <strong>Phiên bản: </strong>
                {{ $plugin['version'] ?? '1.0' }}
            </p>
            <p>
                <strong>Tác giả: </strong>
                @if(!empty($plugin['author_uri']))
                    <a href="{{ $plugin['author_uri'] }}" target="_blank">{{ $plugin['author'] }}</a>
                @else
                    {{ $plugin['author'] ?? 'Unknown' }}
                @endif
            </p>
            <p>
                <strong>Yêu cầu phiên bản PHP: </strong>
                @if(!empty($plugin['php_required']))
                {{ $plugin['php_required'] }}
                @endif
            </p>
        </div>
    </div>
</div>