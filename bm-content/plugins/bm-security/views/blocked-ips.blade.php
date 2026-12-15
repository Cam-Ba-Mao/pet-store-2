@extends('admin::layouts.admin_layout')
@section('title', 'Danh sách IP bị khóa')

@section('content')
    <div class="bm-admin-title"> 
        <h1><i class="fa-solid fa-ban"></i> Quản lý IP bị chặn</h1>
    </div>

    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}

        <div class="row" style="display: flex; gap: 20px;">
            {{-- Form khóa IP thủ công --}}
            <div style="flex: 1; max-width: 350px; background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd; height: fit-content;">
                <h3 style="margin-top: 0; margin-bottom: .5rem; font-size: 16px;"><i class="fa-solid fa-lock"></i> Khóa IP thủ công</h3>
                <form action="{{ admin_url(TAXONOMY, 'block-manual') }}" method="POST">
                    @csrf
                    <div class="bm-field-container">
                        <div class="bm-form-field">
                            <label class="bm-field-label" for="ip_address">Địa chỉ IP:</label>
                            <input class="bm-form-control" type="text" name="ip_address" value="" id="ip_address" placeholder="192.168.1.1" required>
                        </div>
                        <!-- End div.bm-form-field-->
                        <div class="bm-form-field">
                            <label class="bm-field-label" for="hours">Thời gian khóa (Giờ):</label>
                            <input class="bm-form-control" type="number" name="hours" value="24" id="hours" min="1" required>
                        </div>
                        <!-- End div.bm-form-field-->
                    </div>
                    <div class="bm-submit-container">
                        <button type="submit" class="bm-btn-submit" style="width: 100%; background: #dc3545; color: #fff; border: none;">
                            <i class="fa-solid fa-shield-virus"></i> Thêm vào danh sách Cấm
                        </button>
                    </div>
                </form>
            </div>

            {{-- Bảng danh sách IP đang bị khóa --}}
            <div style="flex: 2; background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3 style="margin: 0; font-size: 16px;"><i class="fa-solid fa-list"></i> Danh sách IP đang bị chặn</h3>
                    <a href="{{ admin_url(TAXONOMY, 'index') }}" class="bm-btn"><i class="fa-solid fa-arrow-left"></i> Quay lại Nhật ký</a>
                </div>

                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="padding: 10px; border-bottom: 2px solid #ddd;">Địa chỉ IP</th>
                            <th style="padding: 10px; border-bottom: 2px solid #ddd;">Lý do khóa</th>
                            <th style="padding: 10px; border-bottom: 2px solid #ddd;">Bắt đầu khóa</th>
                            <th style="padding: 10px; border-bottom: 2px solid #ddd;">Khóa đến khi</th>
                            <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blockedIps as $item)
                            <tr>
                                <td style="padding: 10px;"><code>{{ $item->ip_address }}</code></td>
                                <td style="padding: 10px;">{{ $item->reason }}</td>
                                <td style="padding: 10px; color: #666;">
                                    {{ $item->created_at ? $item->created_at->format('d/m/Y H:i') : 'N/A' }}
                                </td>
                                <td style="padding: 10px; color: #d9534f; font-weight: 600;">
                                    {{ $item->blocked_until ? $item->blocked_until->format('d/m/Y H:i') : 'Vĩnh viễn' }}
                                </td>
                                <td style="padding: 10px; text-align: right;">
                                    <form action="{{ admin_url(TAXONOMY, 'unblock/' . $item->id) }}" method="POST" onsubmit="return confirm('Bạn có muốn mở khóa cho IP này?');" style="display: inline-block;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bm-btn" style="background: #28a745; color: #fff; border: none; padding: 4px 8px; border-radius: 4px;" tooltip="Mở khóa IP">
                                            <i class="fa-solid fa-lock-open"></i> Mở khóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px; color: #777;">
                                    Hiện tại không có IP nào bị khóa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div style="margin-top: 15px;">
                    {{ $blockedIps->onEachSide(0)->links('admin::components.pagination') }}
                </div>
            </div>
        </div>
    </div>
@endsection