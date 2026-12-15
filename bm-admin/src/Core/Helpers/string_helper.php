<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

// str_slug
// if(! function_exists('str_slug'))
// {
//     /**
//      * @param: $str
//      */
//     function str_slug($str)
//     {
//         $str = str_replace('/', '-', $str);
//         $str = str_replace('.', '-', $str);
//         return \Illuminate\Support\Str::slug($str);
//     }
// }

if (! function_exists('str_slug')) {
    function str_slug($str)
    {
        // Kiểm tra nếu là dấu # hoặc chuỗi bắt đầu bằng # (ví dụ: #, #about, #contact)
        // thì giữ nguyên và trả về luôn, không cần tạo slug unique.
        if ($str === '#' || (is_string($str) && strpos($str, '#') === 0)) {
            return $str;
        }

        // 1. Chuyển đổi riêng chữ tiếng Việt có dấu thành không dấu trước
        $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/', 'a', $str);
        $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/', 'e', $str);
        $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/', 'i', $str);
        $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/', 'o', $str);
        $str = preg_replace('/(ù|ú|ụ|ủ|ỹ|ư|ừ|ứ|ự|ử|ữ)/', 'u', $str);
        $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/', 'y', $str);
        $str = preg_replace('/(đ)/', 'd', $str);
        
        $str = preg_replace('/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|A|Ằ|Ắ|Ặ|Ẳ|Ẵ)/', 'a', $str);
        $str = preg_replace('/(È|É|Ẹ|Ẻ|E|Ê|Ề|Ế|Ệ|Ể|Ễ)/', 'e', $str);
        $str = preg_replace('/(Ì|Í|Ị|Ỉ|Ĩ)/', 'i', $str);
        $str = preg_replace('/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/', 'o', $str);
        $str = preg_replace('/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/', 'u', $str);
        $str = preg_replace('/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/', 'y', $str);
        $str = preg_replace('/(Đ)/', 'd', $str);

        // 2. 🔴 ĐÃ SỬA: Không thay thế dấu gạch chéo '/' thành '-' nữa, chỉ thay thế dấu chấm '.'
        $str = str_replace(['.'], '-', $str);
        
        // 3. Chuyển chữ hoa thành chữ thường
        $str = mb_strtolower($str, 'UTF-8');
        
        // 4. 🔴 ĐÃ SỬA: Thêm ký tự \/ vào regex để cho phép giữ lại dấu gạch chéo
        $str = preg_replace('/[^\p{L}\p{N}\s\-\/]/u', '', $str);
        
        // 5. Thay khoảng trắng và chuỗi gạch ngang liên tiếp thành 1 dấu gạch ngang
        $str = preg_replace('/[\s\-]+/', '-', $str);
        
        // 6. 🔴 BỔ SUNG: Làm sạch các khoảng trống thừa quanh dấu gạch chéo (ví dụ: "danh-muc / slug" -> "danh-muc/slug")
        $str = preg_replace('/\-?\/━?/', '/', $str);
        $str = preg_replace('/\/━?/', '/', $str);

        return trim($str, '-');
    }
}

// if (! function_exists('str_slug')) {
//     function str_slug($str)
//     {
//         // 1. Chuyển đổi riêng chữ tiếng Việt có dấu thành không dấu trước
//         $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/', 'a', $str);
//         $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/', 'e', $str);
//         $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/', 'i', $str);
//         $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/', 'o', $str);
//         $str = preg_replace('/(ù|ú|ụ|ủ|ỹ|ư|ừ|ứ|ự|ử|ữ)/', 'u', $str);
//         $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/', 'y', $str);
//         $str = preg_replace('/(đ)/', 'd', $str);
        
//         $str = preg_replace('/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|A|Ằ|Ắ|Ặ|Ẳ|Ẵ)/', 'a', $str);
//         $str = preg_replace('/(È|É|Ẹ|Ẻ|E|Ê|Ề|Ế|Ệ|Ể|Ễ)/', 'e', $str);
//         $str = preg_replace('/(Ì|Í|Ị|Ỉ|Ĩ)/', 'i', $str);
//         $str = preg_replace('/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/', 'o', $str);
//         $str = preg_replace('/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/', 'u', $str);
//         $str = preg_replace('/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/', 'y', $str);
//         $str = preg_replace('/(Đ)/', 'd', $str);

//         // 2. Thay thế ký tự phân tách đặc biệt
//         $str = str_replace(['/', '.'], '-', $str);
        
//         // 3. Chuyển chữ hoa thành chữ thường
//         $str = mb_strtolower($str, 'UTF-8');
        
//         // 4. Giữ lại chữ (bao gồm tiếng Nhật đã mb_strtolower), số, khoảng trắng và dấu gạch ngang
//         $str = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $str);
        
//         // 5. Thay khoảng trắng và chuỗi gạch ngang liên tiếp thành 1 dấu gạch ngang
//         $str = preg_replace('/[\s\-]+/', '-', $str);
        
//         return trim($str, '-');
//     }
// }

use Illuminate\Database\Eloquent\Model;

if (!function_exists('generateUniqueSlug')) {
    /**
     * Generate unique slug cho model
     *
     * @param string $title        Tiêu đề hoặc slug gốc
     * @param string|Model $model  Model hoặc tên class Eloquent
     * @param int|null $ignoreId   Bỏ qua id này (dùng khi update)
     * @param string $column       Tên cột slug (mặc định: slug)
     * @return string
     */
    function generateUniqueSlug($title, $model, $ignoreId = null, $column = 'slug')
    {
        // Kiểm tra nếu là dấu # hoặc chuỗi bắt đầu bằng # (ví dụ: #, #about, #contact)
        // thì giữ nguyên và trả về luôn, không cần tạo slug unique.
        if ($title === '#' || (is_string($title) && strpos($title, '#') === 0)) {
            return $title;
        }

        $slug = str_slug($title);
        $baseSlug = $slug;
        $counter = 1;

        $query = $model::where($column, $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        while ($query->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $query = $model::where($column, $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
            $counter++;
        }

        return $slug;
    }
}

// str_number
if(! function_exists('str_number'))
{
    /**
     * @param: $num
     * @param: $sap
     *
     */
    function str_number($num, $sap = ',')
    {
        $sap = str_empty(get_option('num_format'), $sap);
        return strrev(substr(chunk_split(strrev($num), 3, $sap), 0, -1));
    }
}

if (!function_exists('str_random')) {
    /**
     * Tạo chuỗi ngẫu nhiên với độ dài cho trước
     * 
     * @param int $length Độ dài chuỗi cần tạo
     * @return string
     */
    function str_random($length = 16)
    {
        return \Illuminate\Support\Str::random($length);
    }
}