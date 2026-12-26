<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (!function_exists('local_image_path')) {
    /** Đổi địa chỉ ảnh của website thành đường dẫn trên ổ đĩa. Không phải địa chỉ thì giữ nguyên */
    function local_image_path($source)
    {
        // Không dùng FILTER_VALIDATE_URL vì nó loại tên file có dấu cách hoặc tiếng Việt
        if (!preg_match('~^https?://~i', $source)) {
            return $source;
        }

        $path = rawurldecode((string) parse_url($source, PHP_URL_PATH));
        $uploadsPos = strpos($path, '/uploads/');

        return base_path(ltrim($uploadsPos !== false ? substr($path, $uploadsPos) : $path, '/'));
    }
}

/**
 * Resize image - preserve ratio of width and height.
 * @param string $sourceImage URL hoặc path cục bộ
 * @param int|null $maxWidth maximum width of final image (optional)
 * @param int|null $maxHeight maximum height of final image (optional)
 * @param array $options additional options (e.g., webp, quality, filename)
 *      - 'webp' (bool): convert to webp format if true (default: false)
 *      - 'quality' (int): quality of final image (0-100, default: 80)
 *      - 'filename' (string): optional filename for the output image
 * @return string|false URL ảnh resized hoặc false nếu lỗi
 */
if (!function_exists('resizeImage')) {
    function resizeImage($sourceImage, $maxWidth = 0, $maxHeight = 0, $options = [])
    {
        // Nếu không có source
        if (empty($sourceImage)) {
            return false; // hoặc trả về placeholder URL
        }

        // Root path
        $rootPath = base_path();

        $uploadsDir = 'uploads/resize'; // Thư mục lưu ảnh kết quả
        $baseUrl = url(''); // URL gốc mặc định nếu cần
        
        // Các giá trị mặc định cho $options
        $defaults = [
            'webp' => true,
            'quality' => 90,
            'filename' => '',
            'placeholder' => '', // URL placeholder nếu cần
        ];
        // Gộp các giá trị mặc định với giá trị truyền vào
        $options = array_merge($defaults, $options);

        $webp = $options['webp'];
        $quality = $options['quality'];
        $filename = $options['filename'];
        $placeholder = $options['placeholder'];

        $sourceImage = local_image_path($sourceImage);

        // Kiểm tra file tồn tại và đọc được
        if (!file_exists($sourceImage) || !is_file($sourceImage) || !is_readable($sourceImage)) {
            return $placeholder ?: false;
        }

        // Lấy thông tin ảnh gốc
        $info = getimagesize($sourceImage);
        if (!$info) {
            return $placeholder ?: false;
        }
        list($origWidth, $origHeight, $type) = $info;

        $supportedTypes = [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (!in_array($type, $supportedTypes)) {
            return $placeholder ?: false;
        }

        // Xử lý đường dẫn tệp và tên file
        $sourceInfo = pathinfo($sourceImage);
        // \Log::debug($sourceInfo);
        $fileName = $filename ? $filename : $sourceInfo['filename'];

        // Thêm kích thước vào tên file (vd: myimage-300x200.webp)
        $suffix = '';
        if (!empty($maxWidth) || !empty($maxHeight)) {
            $suffix = '-' . ($maxWidth ?: 'auto') . 'x' . ($maxHeight ?: 'auto');
        }

        $ext = $webp ? 'webp' : $sourceInfo['extension'];
        // Mã theo vị trí và phiên bản ảnh gốc: ảnh trùng tên ở thư mục khác, hoặc ảnh vừa được thay, không dùng nhầm bản cũ
        $version = substr(md5(implode('|', [realpath($sourceImage), filemtime($sourceImage), filesize($sourceImage)])), 0, 8);
        $finalName = $fileName . $suffix . '-' . $version . '.' . $ext;

        $targetPath = $rootPath . "/$uploadsDir/$finalName";
        $targetUrl  = "$baseUrl/$uploadsDir/" . rawurlencode($finalName);

        // Nếu đã resize rồi
        if (file_exists($targetPath)) {
            return $targetUrl;
        }

        // Tạo thư mục nếu chưa tồn tại
        if (!is_dir(dirname($targetPath))) {
            @mkdir(dirname($targetPath), 0777, true);
        }

        // Mở ảnh gốc
        switch ($type) {
            case IMAGETYPE_GIF: $image = imagecreatefromgif($sourceImage); break;
            case IMAGETYPE_JPEG: $image = imagecreatefromjpeg($sourceImage); break;
            case IMAGETYPE_PNG: $image = imagecreatefrompng($sourceImage); break;
            case IMAGETYPE_WEBP: $image = imagecreatefromwebp($sourceImage); break;
            default: return $placeholder ?: false; // Không hỗ trợ định dạng này
        }
    
        // Nếu không truyền $maxWidth, $maxHeight thì sử dụng kích thước gốc
        if (empty($maxWidth) && empty($maxHeight)) {
            $maxWidth = $origWidth;
            $maxHeight = $origHeight;
        } elseif (empty($maxWidth) && !empty($maxHeight) && $origHeight > 0) {
            $maxWidth = (int) round(($maxHeight / $origHeight) * $origWidth);
        } elseif (!empty($maxWidth) && empty($maxHeight) && $origWidth > 0) {
            $maxHeight = (int) round(($maxWidth / $origWidth) * $origHeight);
        }        

        // Tính kích thước mới
        $widthRatio = $maxWidth / $origWidth;
        $heightRatio = $maxHeight / $origHeight;
        $ratio = min($widthRatio, $heightRatio);
        
        // Chia 2 để tạo ra một số nhỏ hơn để dễ làm tròn lên và nhân lại với 2 để giữ số chẵn.
        $newWidth = (int) ceil($origWidth * $ratio / 2) * 2;
        $newHeight = (int) ceil($origHeight * $ratio / 2) * 2;

        // dd([$maxWidth, $maxHeight, $widthRatio, $heightRatio, $ratio, $newWidth, $newHeight, $origWidth, $origHeight]);

        // Tạo ảnh mới
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF || $type == IMAGETYPE_WEBP) {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 0, 0, 0, 127);
            imagefill($newImage, 0, 0, $transparent);
        }

        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        // Lưu ảnh mới
        if ($webp && function_exists('imagewebp')) {
            imagewebp($newImage, $targetPath, $quality);
        } else {
            // Nếu hệ thống thiếu imagewebp, tự đổi đuôi file về jpg/png để không bị vỡ đường dẫn
            $fallbackExt = ($type == IMAGETYPE_PNG) ? 'png' : 'jpg';
            $targetPath  = preg_replace('/\.webp$/i', '.' . $fallbackExt, $targetPath);
            $targetUrl   = preg_replace('/\.webp$/i', '.' . $fallbackExt, $targetUrl);

            if ($type == IMAGETYPE_PNG) {
                imagepng($newImage, $targetPath, (int)round((100 - $quality) / 10)); // GD PNG dùng thang 0-9
            } else {
                imagejpeg($newImage, $targetPath, $quality);
            }
        }

        // Giải phóng bộ nhớ
        imagedestroy($image);
        imagedestroy($newImage);

        return $targetUrl; // Trả về URL kết quả
    }
}

if (!function_exists('responsiveImage')) {
    function responsiveImage($sourceImage, $options = [])
    {
        $defaults = [
            'sizes' => [480, 768, 1024, 1440, 1920],
            'alt' => '',
            'class' => '',
            'loading' => 'lazy',
            'placeholder' => '',
            'quality' => 90,
            'webp' => true,
            'sizes_attr' => '(max-width: 1024px) 100vw, 1024px',
            'fetchpriority' => 'auto',
        ];
        $opt = array_merge($defaults, $options);

        if (empty($sourceImage)) {
            return false; // hoặc trả về placeholder URL
        }

        $localPath = local_image_path($sourceImage);

        // SVG phóng to thu nhỏ không vỡ nên dùng thẳng ảnh gốc
        if (strtolower(pathinfo($localPath, PATHINFO_EXTENSION)) === 'svg' && is_file($localPath)) {
            return '<img src="' . e($sourceImage) . '" alt="' . e($opt['alt']) . '"'
                . ($opt['class'] ? ' class="' . e($opt['class']) . '"' : '')
                . ($opt['loading'] ? ' loading="' . e($opt['loading']) . '"' : '') . ' decoding="async">';
        }

        $info = @getimagesize($localPath);
        if (!$info) {
            return $opt['placeholder']
                ? '<img src="' . e($opt['placeholder']) . '" alt="' . e($opt['alt']) . '">'
                : '';
        }

        list($origW, $origH) = $info;

        $srcset = [];
        foreach ($opt['sizes'] as $w) {
            if ($w > $origW) continue;
            $url = resizeImage($sourceImage, $w, 0, [
                'webp' => $opt['webp'],
                'quality' => $opt['quality'],
            ]);
            if ($url) $srcset[] = "{$url} {$w}w";
        }

        $largest = 0;
        foreach ($opt['sizes'] as $w) {
            if ($w <= $origW) $largest = $w;
        }
        $mainUrl = resizeImage($sourceImage, $largest ?: $origW, 0, [
            'webp' => $opt['webp'],
            'quality' => $opt['quality'],
        ]);

        if (!$mainUrl) {
            return $opt['placeholder']
                ? '<img src="' . e($opt['placeholder']) . '" alt="' . e($opt['alt']) . '">'
                : '';
        }

        if (empty($srcset)) $srcset[] = "{$mainUrl} {$origW}w";

        $html = '<img src="' . e($mainUrl) . '"';
        $html .= ' srcset="' . e(implode(', ', $srcset)) . '"';
        $html .= ' sizes="' . e($opt['sizes_attr']) . '"';
        $html .= ' alt="' . e($opt['alt']) . '"';
        if ($opt['class']) $html .= ' class="' . e($opt['class']) . '"';
        if ($opt['loading']) $html .= ' loading="' . e($opt['loading']) . '"';
        if (!empty($opt['fetchpriority'])) {
            $html .= ' fetchpriority="' . e($opt['fetchpriority']) . '"';
        }
        $html .= ' width="' . intval($origW) . '" height="' . intval($origH) . '" decoding="async">';
        return $html;
    }

}