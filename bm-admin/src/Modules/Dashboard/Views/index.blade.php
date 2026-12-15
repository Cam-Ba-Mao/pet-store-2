@extends('admin::layouts.admin_layout')
@section('title', __('dashboard::dashboard.Bảng tin'))
@section('content')
<div class="bm-admin-title"> 
    <h1>{{ __('dashboard::dashboard.Bảng tin') }}</h1>
</div>
<div class="bm-admin-content">
    <section class="bm-home-welcome">{{ __('dashboard::dashboard.Chào mừng') }} <strong>{{ $userName  }}</strong> 
        @if($date && $time)
        {{ __('dashboard::dashboard.Lần đăng nhập gần đây vào lúc') }}: {{ $time }}, <span>{{ $date }}</span>
        @endif
    </section>
    <section class="bm-home-count">
        @foreach($statItems as $key => $item)
            <div class="bm-home-count__box {{ $item['bg_class'] ?? 'bg-aqua' }}">
                <div class="bm-home-count__box--inner">
                    <h3>{{ $item['count'] }}</h3>
                    <p>{{ $item['label'] }}</p>
                </div>
                <div class="bm-home-count__box--icon">
                    <i class="{{ $item['icon'] }}"></i>
                </div>
                <a class="small-box-footer" href="{{ $item['url'] }}">
                    <span>{{ __('dashboard::dashboard.Xem chi tiết') }}</span>
                    <i class="fa fa-arrow-circle-right"></i>
                </a>
            </div>
        @endforeach    
    </section>
    @php
        $dates = $visitStats->pluck('date')->map(function($d) {
            return \Carbon\Carbon::parse($d)->format('d-m');
        });

        $guests = $visitStats->pluck('guest');
        $visits = $visitStats->pluck('visit');
    @endphp
    <section class="bm-home-chart metabox">
        <div class="metabox__header">
            <h3>{{ __('dashboard::dashboard.Thống kê truy cập') }}</h3>
            <div class="metabox__actions">
                <div class="metabox__btn down"></div>
            </div>
        </div>
        <div class="metabox__inside">
            <script src="{{ bm_admin_directory_uri('html/dist/js/chart.js') }}"></script>    
            <div class="bm-home-chart__box">
                <div class="bm-home-chart__chart">
                    <canvas id="areaChartHits" style="height: 500px; display: block;"></canvas>
                    <div id="visitor-chart" 
                        data-dates='{!! json_encode($dates) !!}'
                        data-guests='{!! json_encode($guests) !!}'
                        data-visits='{!! json_encode($visits) !!}'>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="bm-home-visitors metabox">
        <div class="metabox__header">
            <h3>{{ __('dashboard::dashboard.Khách truy cập nhiều') }}</h3>
            <div class="metabox__actions">
                <div class="metabox__btn down"></div>
            </div>
        </div>
        <div class="metabox__inside">
            <div class="bm-table-responsive">
                <table class="bm-table-list">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard::dashboard.Thứ tự') }}</th>
                            <th>{{ __('dashboard::dashboard.Lượt') }}</th>
                            <th>{{ __('dashboard::dashboard.Trình duyệt') }}</th>
                            <th>{{ __('dashboard::dashboard.Hệ điều hành') }}</th>
                            <th>{{ __('dashboard::dashboard.Phiên bản') }}</th>
                            <th class="column-action">{{ __('dashboard::dashboard.Địa chỉ IP') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topVisitors as $index => $visitor)
                            <tr class="row-{{ $index + 1 }} row-item">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $visitor->total_visit }}</td>
                                <td>{{ $visitor->browser }}</td>
                                <td>{{ $visitor->os }}</td>
                                <td>{{ $visitor->version }}</td>
                                <td class="column-action">{{ $visitor->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <section class="bm-home-adminlogs metabox">
        <div class="metabox__header">
            <h3>{{ __('dashboard::dashboard.Hoạt động gần đây') }}</h3>
            <div class="metabox__actions">
                <div class="metabox__btn down"></div>
            </div>
        </div>
        <div class="metabox__inside">
            <div class="bm-table-responsive">
                <table class="bm-table-list">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard::dashboard.Tên đăng nhập') }}</th>
                            <th>{{ __('dashboard::dashboard.Thời gian') }}</th>
                            <th>{{ __('dashboard::dashboard.Địa chỉ IP') }}</th>
                            <th>{{ __('dashboard::dashboard.Trang') }}</th>
                            <th>{{ __('dashboard::dashboard.Tác vụ') }}</th>
                            <th class="column-action">Name / ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($adminLog as $index => $log)
                        <tr class="row-item row-{{ $index + 1 }}">
                            <td class="text-bold">{{ $log->username }}</td>
                            <td>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $log->ip_address }}</td>
                            <td>{{ $log->page }}</td>
                            <td>{{ $log->action }}</td>
                            <td class="column-action">{{ $log->name_id }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <section class="bm-home-system metabox">
        <div class="metabox__header">
            <h3>{{ __('dashboard::dashboard.Thông tin hệ thống') }}</h3>
            <div class="metabox__actions">
                <div class="metabox__btn down"></div>
            </div>
        </div>
        <div class="metabox__inside">
            
            <!-- NHÓM 1: MÔI TRƯỜNG MÁY CHỦ -->
            <div class="bm-system-group">
                <h4 class="bm-system-group__title"><i class="fa fa-server"></i> Môi trường Server</h4>
                <div class="bm-system-grid">
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-globe"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Domain</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['domain'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-code"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">PHP Version</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['php_version'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-database"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">MySQL Version</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['mysql_version'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-cogs"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Server Software</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['server_software'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NHÓM 2: CẤU HÌNH & GIỚI HẠN PHP -->
            <div class="bm-system-group">
                <h4 class="bm-system-group__title"><i class="fa fa-sliders-h"></i> Cấu hình PHP & Tài nguyên</h4>
                <div class="bm-system-grid">
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-memory"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Memory Limit</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['memory_limit'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-clock"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Max Execution Time</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['max_execution_time'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-upload"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Upload Max Filesize</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['upload_max_filesize'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-file-upload"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Post Max Size</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['post_max_size'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NHÓM 3: KẾT NỐI & THIẾT BỊ -->
            <div class="bm-system-group">
                <h4 class="bm-system-group__title"><i class="fa fa-network-wired"></i> Mạng & Người dùng</h4>
                <div class="bm-system-grid">
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-ethernet"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Server IP</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['server_ip'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-network-wired"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Client IP</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['client_ip'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fab fa-chrome"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Client Browser</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['client_browser'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fab fa-windows"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Hệ điều hành (OS)</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['os'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NHÓM 4: FRAMEWORK & MÔI TRƯỜNG ỨNG DỤNG -->
            <div class="bm-system-group">
                <h4 class="bm-system-group__title"><i class="fa fa-cubes"></i> Framework & Môi trường</h4>
                <div class="bm-system-grid">
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fab fa-laravel"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Laravel Version</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['laravel_version'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-layer-group"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Environment</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['app_env'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-clock"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Timezone</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['timezone'] }}</strong>
                        </div>
                    </div>
                    <div class="bm-system-card">
                        <div class="bm-system-card__icon bg-blue-light"><i class="fa fa-hdd"></i></div>
                        <div class="bm-system-card__info">
                            <span class="bm-system-card__label">Ổ cứng trống (Disk)</span>
                            <strong class="bm-system-card__value">{{ $serverInfo['disk_free'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection