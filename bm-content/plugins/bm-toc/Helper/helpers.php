<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    
use Illuminate\Support\Str;

/* Table of Content (ToC) */
if (!function_exists('settingHeadingID')) {
    /**
     * Set heading ID for ToC với prefix bm-toc-
     *
     * @param string $content
     * @return string
     */
    function settingHeadingID($content)
    {
        $savedHeadings = (array) get_option('bm_toc_headings', [2, 3]);
        $selectedTags = array_filter(array_map('intval', $savedHeadings));
        if (empty($selectedTags)) return $content;

        // Bối cảnh lấy dải tag chuẩn (2-3)
        $minTag = min($selectedTags);
        $maxTag = max($selectedTags);

        // Pattern chuẩn từ hàm cũ
        $preg = "/<h([" . $minTag . "-" . $maxTag . "])([^<]*)>(.*)<\/h[" . $minTag . "-" . $maxTag . "]>/iU";

        $usedSlugs = [];

        return preg_replace_callback($preg, function ($matches) use (&$usedSlugs) {
            $tag = $matches[1];
            $attributes = $matches[2];
            $titleContent = $matches[3];

            // 1. Tạo slug sạch
            $cleanText = html_entity_decode(strip_tags($titleContent), ENT_QUOTES, 'UTF-8');
            $slug = Str::slug($cleanText);

            if (empty($slug)) {
                $slug = 'section-' . substr(md5($cleanText), 0, 6);
            }

            // 2. Xử lý trùng lặp slug
            $originalSlug = $slug;
            $count = 1;
            while (in_array($slug, $usedSlugs)) {
                $slug = $originalSlug . '-' . $count;
                $count++;
            }
            $usedSlugs[] = $slug;

            // 3. Xóa ID cũ dính trực tiếp trên thẻ H (nếu có)
            $attributes = preg_replace('/\s*id=["\'][^"\']*["\']/i', '', $attributes);

            // 4. Gán ID mới bm-toc-
            return '<h' . $tag . ' id="bm-toc-' . $slug . '"' . $attributes . '>' . $titleContent . '</h' . $tag . '>';
        }, $content);
    }
}

if (!function_exists('getHeadings')) {
    function getHeadings($content)
    {
        $savedHeadings = (array) get_option('bm_toc_headings', [2, 3]);
        $selectedTags = array_filter(array_map('intval', $savedHeadings));
        if (empty($selectedTags)) return [];

        $tagPattern = implode('|', $selectedTags);
        $headings = array();
        
        preg_match_all("/<h(" . $tagPattern . ")([^>]*)>(.*)<\/h[" . $tagPattern . "]>/iU", $content, $matches);

        $usedSlugs = [];

        for ($i = 0; $i < count($matches[1]); $i++) {
            $tag = $matches[1][$i];
            $att_string = $matches[2][$i]; // Chỉ lấy thuộc tính của thẻ H
            $titleContent = $matches[3][$i];
            $name = trim(strip_tags($titleContent));

            // 🟢 Chỉ tìm ID trong $att_string (thuộc tính của thẻ H), KHÔNG tìm trong $titleContent
            preg_match("/id=\"([^\"]*)\"/i", $att_string, $id_matches);

            if (!empty($id_matches[1])) {
                $id = $id_matches[1];
            } else {
                $cleanText = html_entity_decode($name, ENT_QUOTES, 'UTF-8');
                $slug = Str::slug($cleanText);
                if (empty($slug)) {
                    $slug = 'section-' . substr(md5($cleanText), 0, 6);
                }

                $originalSlug = $slug;
                $count = 1;
                while (in_array($slug, $usedSlugs)) {
                    $slug = $originalSlug . '-' . $count;
                    $count++;
                }
                $usedSlugs[] = $slug;
                $id = 'toc-' . $slug;
            }

            $headings[] = [
                'tag'  => $tag,
                'id'   => $id,
                'name' => $name,
            ];
        }

        return $headings;
    }
}

if (!function_exists('getToc')) {
    /**
    * Render Table of Contents (ToC) lồng nhau theo chuẩn H2 (cấp 1) và H3 (cấp 2 - sub-menu)
    *
    * @param string $content
    * @return string
    */
    function getToc($content)
    {
        $headings = getHeadings($content);
        if (empty($headings)) return '';

        $tree = [];
        $currentH2Index = -1;

        foreach ($headings as $heading) {
            $tag = (int) $heading['tag'];
            
            if ($tag === 2) {
                $tree[] = [
                    'id'       => $heading['id'] ?? '',
                    'name'     => $heading['name'] ?? '',
                    'children' => []
                ];
                $currentH2Index = count($tree) - 1;
            } elseif ($tag === 3) {
                if ($currentH2Index >= 0) {
                    $tree[$currentH2Index]['children'][] = [
                        'id'   => $heading['id'] ?? '',
                        'name' => $heading['name'] ?? ''
                    ];
                } else {
                    $tree[] = [
                        'id'       => $heading['id'] ?? '',
                        'name'     => $heading['name'] ?? '',
                        'children' => []
                    ];
                }
            }
        }

        if (empty($tree)) return '';

        // Lấy Option counter từ Admin (decimal, lower-alpha, upper-roman, disc, v.v.)
        $counterType = get_option('bm_toc_counter', 'decimal');

        // Tạo CSS Variable để CSS nhận diện kiểu đếm
        $counterStyle = ' style="--toc-counter: ' . $counterType . ';"';

        // Truyền $counterStyle vào thẻ UL chính và sub-menu
        $html = '<ul class="bm-toc__list"' . $counterStyle . '>';
        foreach ($tree as $item) {
            $hasChildren = !empty($item['children']);
            $liClass = $hasChildren ? ' class="has-children"' : '';

            $html .= '<li' . $liClass . '>';
            $html .= '<a href="#' . $item['id'] . '" target="_self">' . $item['name'] . '</a>';

            if ($hasChildren) {
                $html .= '<ul class="sub-menu"' . $counterStyle . '>';
                foreach ($item['children'] as $child) {
                    $html .= '<li>';
                    $html .= '<a href="#' . $child['id'] . '" target="_self">' . $child['name'] . '</a>';
                    $html .= '</li>';
                }
                $html .= '</ul>';
            }

            $html .= '</li>';
        }
        $html .= '</ul>';

        return $html;
    }
}

// Table of Contents hiển thị theo dạng lồng nhau (nested list) dựa trên cấp độ h2, h3
if (!function_exists('parseToc')) {
    /**
     * Recursive function to parse the ToC
     *
     * @param array $headings
     * @param int $index
     * @param int $recursive_counter
     */
    function parseToc($headings, $index, $recursive_counter)
    {
        // prevent errors

        if ($recursive_counter > 60 || !count($headings)) return;

        // get all needed elements
        $last_element = $index > 0 ? $headings[$index - 1] : NULL;
        $current_element = $headings[$index];
        $next_element = NULL;
        if ($index < count($headings) && isset($headings[$index + 1]))
        {
            $next_element = $headings[$index + 1];
        }

        // end recursive calls
        if ($current_element == NULL) return;

        // get all needed variables
        $tag = intval($headings[$index]["tag"]);

        $id = $headings[$index]["id"];

        $classes = !empty($headings[$index]["classes"]) ? $headings[$index]["classes"] : array();
        $name = $headings[$index]["name"];

        // element not in toc
        if (!empty($current_element["classes"]) && in_array("nitoc", $current_element["classes"]))
        {
            parseToc($headings, $index + 1, $recursive_counter + 1);
            return;
        }

        // parse toc begin or toc subpart begin
        if ($last_element == NULL) echo "<ul class='bm-toc__list'>";

        if ($last_element != NULL && $last_element["tag"] < $tag)
        {
            for ($i = 0; $i < $tag - $last_element["tag"]; $i++)
            {
                echo "<ul>";
            }
        }

        // build li class
        $active_class = "toc-active";
        $li_classes = $index  === 0 ? "class='main " . $active_class . "'" : "class='main'";

        if (!empty($current_element["classes"]) && in_array($active_class, $current_element["classes"]))
            $li_classes = " class='" . $active_class . "'";

        // parse line begin

        echo "<li " . $li_classes . ">";

        // only parse name, when li is not bold
        if (isset($current_element["classes"]) && $current_element["classes"] && in_array($active_class, $current_element["classes"]))
        {
            echo $name;
        }
        else
        {
            echo "<a href='#" . $id . "'>" . $name . "</a>";
        }

        if ($next_element && intval($next_element["tag"]) > $tag)
        {
            parseToc($headings, $index + 1, $recursive_counter + 1);
        }

        // parse line end
        echo "</li>";

        // parse next line
        if ($next_element && intval($next_element["tag"]) == $tag)
        {
            parseToc($headings, $index + 1, $recursive_counter + 1);
        }

        // parse toc end or toc subpart end
        if ($next_element == NULL || ($next_element && $next_element["tag"] < $tag))
        {
            echo "</ul>";
            if ($next_element && $tag - intval($next_element["tag"]) >= 2)
            {
                echo "</li>";
                for ($i = 1; $i < $tag - intval($next_element["tag"]); $i++)
                {
                    echo "</ul>";
                }
            }
        }

        // parse top subpart
        if ($next_element != NULL && $next_element["tag"] < $tag)
        {
            parseToc($headings, $index + 1, $recursive_counter + 1);
        }
    }
}



