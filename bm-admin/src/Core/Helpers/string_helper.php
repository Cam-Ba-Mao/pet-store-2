<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

if (! function_exists('str_slug')) {
    /**
     * Tạo slug: bỏ dấu tiếng Việt, giữ chữ của ngôn ngữ khác (vd: tiếng Nhật) và dấu "/".
     */
    function str_slug($str)
    {
        $str = (string) $str;

        // Neo trong trang (#, #about, #contact): giữ nguyên
        if (str_starts_with($str, '#')) {
            return $str;
        }

        $str = mb_strtolower($str, 'UTF-8');

        $str = preg_replace([
            '/[àáạảãâầấậẩẫăằắặẳẵ]/u',
            '/[èéẹẻẽêềếệểễ]/u',
            '/[ìíịỉĩ]/u',
            '/[òóọỏõôồốộổỗơờớợởỡ]/u',
            '/[ùúụủũưừứựửữ]/u',
            '/[ỳýỵỷỹ]/u',
            '/đ/u',
        ], ['a', 'e', 'i', 'o', 'u', 'y', 'd'], $str);

        $str = str_replace('.', '-', $str);

        // Chỉ giữ chữ, số, khoảng trắng, "-" và "/"
        $str = preg_replace('/[^\p{L}\p{N}\s\-\/]/u', '', $str);

        // Khoảng trắng và gạch ngang liên tiếp thành một dấu "-"
        $str = preg_replace('/[\s\-]+/', '-', $str);

        // "danh-muc / slug" -> "danh-muc/slug"
        $str = preg_replace('/-?\/-?/', '/', $str);

        return trim($str, '-');
    }
}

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