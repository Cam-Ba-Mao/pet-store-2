<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Truy cập bị từ chối</title>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            color: #333;
        }
        .container {
            text-align: center;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            max-width: 480px;
            width: 90%;
        }
        .icon {
            font-size: 64px;
            color: #dc3545;
            margin-bottom: 15px;
        }
        h1 {
            font-size: 22px;
            margin-bottom: 10px;
            color: #111;
        }
        p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .info-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            text-align: left;
            font-size: 13px;
            color: #495057;
            margin-bottom: 20px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .info-item:last-child {
            margin-bottom: 0;
        }
        .info-label {
            font-weight: 600;
            color: #6c757d;
        }
        .info-value {
            font-family: monospace;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">🚫</div>
        <h1>Truy cập bị tạm khóa (403)</h1>
        <p>Hệ thống ghi nhận lưu lượng bất thường từ thiết bị của bạn nhằm bảo vệ tài nguyên máy chủ.</p>

        <div class="info-box">
            <div class="info-item">
                <span class="info-label">Địa chỉ IP:</span>
                <span class="info-value">{{ $ip }}</span>
            </div>
            @if(!empty($blockedUntil))
                <div class="info-item">
                    <span class="info-label">Tự động mở khóa:</span>
                    <span class="info-value" style="color: #dc3545;">{{ $blockedUntil }}</span>
                </div>
            @endif
        </div>

        <small style="color: #8c98a4; font-size: 12px;">Nếu bạn cho rằng đây là sự nhầm lẫn, vui lòng liên hệ với Quản trị viên hệ thống.</small>
    </div>
</body>
</html>