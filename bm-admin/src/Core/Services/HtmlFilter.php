<?php
namespace BmAdmin\Core\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMEntityReference;
use DOMText;
use Illuminate\Http\Request;

/**
 * Lọc HTML của người không có quyền đăng HTML tự do, giống wp_kses_post của WordPress.
 * Chỉ giữ thẻ và thuộc tính có trong danh sách, mọi thứ khác bị bỏ.
 */
class HtmlFilter
{
    /** Thẻ được giữ => thuộc tính riêng của thẻ */
    const TAGS = [
        'a' => ['href', 'target', 'rel', 'name', 'download'],
        'img' => ['src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'referrerpolicy'],
        'video' => ['src', 'poster', 'width', 'height', 'controls', 'autoplay', 'muted', 'loop', 'preload', 'playsinline'],
        'audio' => ['src', 'controls', 'autoplay', 'muted', 'loop', 'preload'],
        'source' => ['src', 'srcset', 'sizes', 'type', 'media'],
        'track' => ['src', 'kind', 'srclang', 'label', 'default'],
        'oembed' => ['url'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'align', 'summary'],
        'td' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'headers'],
        'th' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'scope', 'headers'],
        'tr' => ['align', 'valign'], 'col' => ['span', 'width'], 'colgroup' => ['span', 'width'],
        'ol' => ['start', 'type', 'reversed'], 'ul' => ['type'], 'li' => ['value'],
        'blockquote' => ['cite'], 'q' => ['cite'], 'ins' => ['datetime', 'cite'], 'del' => ['datetime', 'cite'], 'time' => ['datetime'],
        'details' => ['open'], 'font' => ['color', 'size', 'face'], 'hr' => ['width', 'align'],
        'p' => ['align'], 'div' => ['align'], 'span' => [], 'br' => [], 'wbr' => [],
        'h1' => ['align'], 'h2' => ['align'], 'h3' => ['align'], 'h4' => ['align'], 'h5' => ['align'], 'h6' => ['align'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [], 'small' => [], 'big' => [],
        'mark' => [], 'sub' => [], 'sup' => [], 'code' => [], 'pre' => [], 'kbd' => [], 'samp' => [], 'var' => [], 'tt' => [],
        'abbr' => [], 'acronym' => [], 'cite' => [], 'dfn' => [], 'address' => [], 'bdi' => [], 'bdo' => [], 'center' => [],
        'dl' => [], 'dt' => [], 'dd' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'caption' => ['align'],
        'figure' => [], 'figcaption' => [], 'picture' => [], 'summary' => [],
        'section' => [], 'article' => [], 'aside' => [], 'header' => [], 'footer' => [], 'nav' => [], 'main' => [],
    ];

    const GLOBAL_ATTRIBUTES = ['class', 'id', 'title', 'style', 'lang', 'dir', 'role'];

    /** Bỏ cả thẻ lẫn nội dung bên trong. Thẻ lạ khác chỉ bỏ thẻ và giữ chữ */
    const DROP = [
        'script', 'style', 'template', 'noscript', 'noembed', 'noframes', 'textarea', 'title', 'xmp', 'plaintext', 'listing',
        'svg', 'math', 'object', 'embed', 'applet', 'frame', 'frameset', 'base', 'link', 'meta', 'param',
        'input', 'select', 'button', 'option', 'optgroup', 'portal', 'slot',
    ];

    const URL_ATTRIBUTES = ['href', 'src', 'poster', 'cite', 'url'];
    const SCHEMES = ['http', 'https', 'mailto', 'tel', 'sms', 'ftp', 'zalo'];

    /** Trang được nhúng bằng iframe. Plugin thêm bằng filter bm_allowed_iframe_hosts */
    const IFRAME_HOSTS = [
        'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.google.com', 'maps.google.com',
        'www.facebook.com', 'www.tiktok.com', 'open.spotify.com', 'w.soundcloud.com',
    ];

    const STYLES = [
        'color', 'background-color', 'font', 'font-size', 'font-family', 'font-style', 'font-weight', 'font-variant',
        'line-height', 'letter-spacing', 'word-spacing', 'text-align', 'text-decoration', 'text-indent', 'text-transform',
        'vertical-align', 'white-space', 'word-break', 'direction', 'float', 'clear',
        'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height', 'aspect-ratio', 'object-fit',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'padding-inline-start',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color', 'border-style', 'border-width',
        'border-radius', 'border-collapse', 'border-spacing', 'list-style', 'list-style-type', 'table-layout',
        'column-count', 'column-gap', 'gap', 'display', 'flex', 'flex-wrap', 'justify-content', 'align-items',
    ];

    /** Ô chỉ chứa chữ, nên bỏ hết thẻ */
    const TEXT_FIELDS = ['title', 'new_title', 'slug', 'new_slug', 'new_tags', 'seo_title', 'meta_desc'];

    /** Ô không phải HTML, để nguyên */
    const SKIP_FIELDS = ['_token', '_method', 'post_password'];

    /** Người sửa được bài của người khác (biên tập viên, quản trị viên) được đăng HTML tự do */
    public static function trusted(string $module): bool
    {
        return (bool) apply_filters('bm_unfiltered_html', PostPolicy::canEditOthers($module), $module);
    }

    /** Lọc mọi ô người dùng gửi lên, kể cả ô của plugin. Gọi trước khi validate và lưu */
    public static function request(Request $request, string $module): void
    {
        if (static::trusted($module)) return;

        // Ô chèn mã (plugin HFCM): bỏ khỏi yêu cầu để mã quản trị viên đã đặt vẫn được giữ
        $codeFields = (array) apply_filters('bm_code_fields', ['snippet']);

        foreach (array_filter([$request->query, $request->request, $request->isJson() ? $request->json() : null]) as $bag) {
            $input = array_diff_key($bag->all(), array_flip($codeFields));
            foreach ($input as $name => $value) {
                if (!in_array($name, self::SKIP_FIELDS, true)) {
                    $input[$name] = static::value($value, in_array($name, self::TEXT_FIELDS, true));
                }
            }
            if (is_string($input['thumbnail'] ?? null)) {
                $input['thumbnail'] = str_replace(['"', "'", '<', '>'], '', $input['thumbnail']);
            }
            $bag->replace($input);
        }
    }

    protected static function value($value, bool $textOnly = false)
    {
        if (is_array($value)) {
            return array_map(fn ($item) => static::value($item, $textOnly), $value);
        }
        if (!is_string($value) || $value === '') return $value;
        if ($textOnly) return static::text($value);

        // Ô chứa JSON: lọc từng giá trị bên trong để không làm hỏng JSON
        if (in_array($value[0], ['{', '['], true) && is_array($json = json_decode($value, true))) {
            $clean = static::value($json);
            return $clean === $json ? $value : json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return static::clean($value);
    }

    /** Có chỗ nào trình duyệt có thể hiểu là thẻ không. "5 < 6" thì không */
    protected static function hasTags(string $text): bool
    {
        return (bool) preg_match('#<[a-z/!?]#i', $text);
    }

    protected static function stripControls(string $text): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
    }

    public static function text(string $text): string
    {
        $text = static::stripControls($text);
        while (static::hasTags($text) && ($next = strip_tags($text)) !== $text) {
            $text = $next;
        }

        return static::hasTags($text) ? str_replace('<', '', $text) : $text;
    }

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') return $html;

        $html = static::stripControls(mb_scrub($html, 'UTF-8'));
        if (!static::hasTags($html)) return $html;

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NONET | LIBXML_PARSEHUGE
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $loaded ? $doc->getElementsByTagName('body')->item(0) : null;
        if (!$body) return static::text($html);

        static::cleanChildren($body);

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    protected static function cleanChildren($parent): void
    {
        for ($node = $parent->firstChild; $node; $node = $next) {
            $next = $node->nextSibling;

            if ($node instanceof DOMComment) {
                // Giữ <!--more--> và <!--nextpage-->
                if (!preg_match('/^\s*(more|nextpage)\s*$/', $node->data)) $parent->removeChild($node);
                continue;
            }
            // DOMCdataSection cũng là DOMText nhưng được in ra không mã hóa
            if ($node->nodeType === XML_TEXT_NODE || $node instanceof DOMEntityReference) continue;
            if (!$node instanceof DOMElement) {
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->nodeName);
            if (in_array($tag, self::DROP, true) || ($tag === 'iframe' && !static::iframeAllowed($node->getAttribute('src')))) {
                $parent->removeChild($node);
                continue;
            }
            if (!isset(self::TAGS[$tag])) {
                // Đưa nội dung ra ngoài rồi lọc tiếp từ đó
                $first = $node->firstChild;
                while ($node->firstChild) $parent->insertBefore($node->firstChild, $node);
                $parent->removeChild($node);
                $next = $first ?: $next;
                continue;
            }

            static::cleanAttributes($node, $tag);
            if ($tag === 'iframe') {
                while ($node->firstChild) $node->removeChild($node->firstChild);
            } else {
                static::cleanChildren($node);
            }
        }
    }

    protected static function cleanAttributes(DOMElement $node, string $tag): void
    {
        foreach (iterator_to_array($node->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = $attribute->value;
            $allowed = in_array($name, self::GLOBAL_ATTRIBUTES, true) || in_array($name, self::TAGS[$tag], true)
                || preg_match('/^aria-[a-z]+$/', $name);

            if ($allowed && in_array($name, self::URL_ATTRIBUTES, true)) {
                $allowed = static::urlAllowed($value, $tag === 'img' && $name === 'src');
            } elseif ($allowed && $name === 'srcset') {
                $allowed = !preg_match('/(javascript|vbscript|data)\s*:/i', $value);
            } elseif ($allowed && $name === 'style') {
                $value = static::style($value);
                $allowed = $value !== '';
            }

            if (!$allowed) {
                $node->removeAttributeNode($attribute);
            } elseif ($value !== $attribute->value) {
                $node->setAttribute($attribute->nodeName, $value);
            }
        }

        if ($tag === 'a' && $node->hasAttribute('target')) {
            $rel = preg_split('/\s+/', strtolower($node->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
            $node->setAttribute('rel', implode(' ', array_unique([...$rel, 'noopener'])));
        }
    }

    protected static function urlAllowed(string $url, bool $isImage = false): bool
    {
        // Trình duyệt bỏ qua khoảng trắng và ký tự điều khiển nằm trong tên giao thức
        $url = preg_replace('/[\x00-\x20\x{7F}-\x{A0}\x{AD}\x{200B}-\x{200F}\x{2028}-\x{202F}\x{FEFF}]+/u', '', $url) ?? 'x:';
        if (!preg_match('#^([^/?\#:]*):#', $url, $match)) return true;

        $scheme = strtolower($match[1]);
        if ($isImage && $scheme === 'data') {
            return (bool) preg_match('#^data:image/(png|jpe?g|gif|webp|avif);base64,[a-z0-9+/=]+$#i', $url);
        }

        return in_array($scheme, self::SCHEMES, true);
    }

    protected static function iframeAllowed(string $src): bool
    {
        $src = trim($src);
        if (!preg_match('#^(https?:)?//([a-z0-9.-]+)(/|$)#i', $src, $match)) return false;

        $host = strtolower($match[2]);
        if (!in_array($host, (array) apply_filters('bm_allowed_iframe_hosts', self::IFRAME_HOSTS), true)) return false;

        // google.com chỉ cho nhúng bản đồ
        return $host !== 'www.google.com' || str_starts_with((string) parse_url($src, PHP_URL_PATH), '/maps/');
    }

    protected static function style(string $css): string
    {
        $out = [];
        foreach (explode(';', $css) as $rule) {
            [$name, $value] = array_map('trim', explode(':', $rule, 2) + [1 => '']);
            if (!in_array(strtolower($name), self::STYLES, true)) continue;
            // Không cho url(), expression(), chú thích và ký tự thoát
            if (!preg_match('#^[\p{L}\p{N}\s\#.,%()\-+*/\'"!]+$#u', $value) || str_contains($value, '/*')) continue;
            if (preg_match_all('/([\w-]*)\(/', $value, $functions)
                && array_diff(array_map('strtolower', $functions[1]), ['rgb', 'rgba', 'hsl', 'hsla', 'calc', 'min', 'max', 'clamp', ''])) continue;
            $out[] = "{$name}: {$value}";
        }

        return implode('; ', $out);
    }
}
