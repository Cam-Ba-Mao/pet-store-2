<?php
namespace BmContent\Plugins\InternalLinks\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

/**
 * Gắn link vào HTML theo danh sách từ khóa.
 * Chỉ sửa phần chữ giữa các thẻ, mọi thẻ và shortcode giữ nguyên từng ký tự.
 */
class Linker
{
    // Không bao giờ gắn link bên trong các thẻ này
    const SKIP_TAGS = [
        'a', 'button', 'script', 'style', 'textarea', 'select', 'pre', 'code', 'iframe', 'svg', 'noscript',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    ];

    const VOID_TAGS = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    protected array $rules = [];
    protected array $excludes = [];
    protected array $used = [];
    protected ?int $remaining;
    protected bool $bold;
    protected bool $skipManual;
    protected string $currentUrl;

    /**
     * @param iterable    $links      Các dòng của bảng bm_internal_link
     * @param object|null $setting    Dòng của bảng bm_internal_link_setting
     * @param string      $currentUrl URL trang đang xem, để không tự link về chính nó
     */
    public function __construct(iterable $links, $setting = null, string $currentUrl = '')
    {
        $max = (int) ($setting->post_max_links ?? 1);

        $this->remaining  = $max > 0 ? $max : null; // 0: không giới hạn
        $this->bold       = !empty($setting->bold_links);
        $this->skipManual = !empty($setting->exclude_links);
        $this->currentUrl = $currentUrl;

        foreach (self::lines($setting->exclude_tags ?? '', ',') as $selector) {
            if ($parsed = self::parseSelector($selector)) {
                $this->excludes[] = $parsed;
            }
        }

        foreach ($links as $link) {
            $pattern = self::buildPattern($link);
            $url     = trim((string) $link->url);

            if ($pattern && $url !== '' && !preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
                $this->rules[$link->id] = ['link' => $link, 'pattern' => $pattern];
            }
        }
    }

    /** Tách nhiều dòng (hoặc tab) thành mảng, bỏ dòng trống. */
    public static function lines($text, string $extra = ''): array
    {
        $parts = preg_split('/[\r\n\t' . preg_quote($extra, '/') . ']+/', (string) $text);

        return array_values(array_unique(array_filter(array_map('trim', $parts), fn ($v) => $v !== '')));
    }

    /** Đưa URL về dạng so sánh được: bỏ tên miền của site, query, neo và "/" cuối. */
    public static function normalizeUrl(string $url): string
    {
        $parts = parse_url(html_entity_decode(trim($url)));
        if ($parts === false) {
            return trim($url);
        }

        $host    = preg_replace('/^www\./', '', strtolower($parts['host'] ?? ''));
        $ownHost = preg_replace('/^www\./', '', strtolower((string) parse_url(url('/'), PHP_URL_HOST)));
        $path    = '/' . trim(rawurldecode($parts['path'] ?? ''), '/');

        return ($host === '' || $host === $ownHost ? '' : $host) . $path;
    }

    protected static function buildPattern($link): ?string
    {
        $keywords = self::lines($link->keywords);
        usort($keywords, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a)); // cụm dài được ưu tiên

        $keywords = array_map(function ($keyword) {
            $keyword = preg_quote(htmlspecialchars($keyword, ENT_NOQUOTES, 'UTF-8', false), '/');

            return preg_replace('/\s+/u', '(?:\s|&nbsp;)+', $keyword);
        }, $keywords);

        if (!$keywords) {
            return null;
        }

        $pattern = '(?:' . implode('|', $keywords) . ')';
        if (!$link->partly_match) {
            $pattern = '(?<![\p{L}\p{M}\p{N}_])' . $pattern . '(?![\p{L}\p{M}\p{N}_])';
        }

        // Bỏ qua ký hiệu như &amp; để từ khóa "amp" không cắt nhầm vào giữa
        $pattern = '/' . $pattern . '|&#?\w+;(*SKIP)(*FAIL)/u' . ($link->case_sensitive ? '' : 'i');

        return @preg_match($pattern, '') === false ? null : $pattern;
    }

    /** Hỗ trợ: tag, .class, #id và kết hợp như div.box#main */
    protected static function parseSelector(string $selector): ?array
    {
        if (!preg_match('/^([a-z][\w-]*)?((?:[.#][\w-]+)*)$/i', $selector, $m) || $selector === '') {
            return null;
        }

        preg_match_all('/([.#])([\w-]+)/', $m[2] ?? '', $extra, PREG_SET_ORDER);
        $parsed = ['tag' => strtolower($m[1] ?? ''), 'id' => null, 'classes' => []];

        foreach ($extra as [, $type, $name]) {
            if ($type === '#') {
                $parsed['id'] = $name;
            } else {
                $parsed['classes'][] = $name;
            }
        }

        return $parsed;
    }

    protected function isExcluded(string $tag, string $html): bool
    {
        if (in_array($tag, self::SKIP_TAGS, true)) {
            return true;
        }

        foreach ($this->excludes as $rule) {
            if ($rule['tag'] !== '' && $rule['tag'] !== $tag) {
                continue;
            }
            if ($rule['id'] !== null && self::attribute($html, 'id') !== $rule['id']) {
                continue;
            }
            if (array_diff($rule['classes'], preg_split('/\s+/', self::attribute($html, 'class')))) {
                continue;
            }

            return true;
        }

        return false;
    }

    protected static function attribute(string $html, string $name): string
    {
        return preg_match('/\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $html, $m) ? end($m) : '';
    }

    public function apply(string $content): string
    {
        $rules = $this->activeRules($content);
        if (!$rules || $this->remaining === 0) {
            return $content;
        }

        // Tách thành: chữ | ghi chú, thẻ HTML, shortcode
        $tokens = preg_split(
            '/(<!--.*?-->|<(?:script|style)\b.*?<\/(?:script|style)\s*>|<\/?[a-z](?:[^<>"\']|"[^"]*"|\'[^\']*\')*>|\[\/?\w[^\]<>]*\])/is',
            $content,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );
        if ($tokens === false) {
            return $content;
        }

        $stack = []; // các thẻ đang mở: [tên, có bị loại trừ]

        foreach ($tokens as $i => $token) {
            if ($i % 2 === 0) {
                if (trim($token) !== '' && !in_array(true, array_column($stack, 1), true)) {
                    $tokens[$i] = $this->linkText($token, $rules);
                }
                continue;
            }

            if (!preg_match('/^<(\/?)([a-z][\w:-]*)/i', $token, $m) || preg_match('/^<(script|style)\b/i', $token)) {
                continue;
            }

            $tag = strtolower($m[2]);
            if ($m[1] === '/') {
                // Đóng tới thẻ mở gần nhất cùng tên, bỏ qua thẻ đóng bị dư
                $names = array_column($stack, 0);
                $open  = array_keys($names, $tag, true);
                if ($open) {
                    $stack = array_slice($stack, 0, end($open));
                }
            } elseif (!in_array($tag, self::VOID_TAGS, true) && !str_ends_with($token, '/>')) {
                $stack[] = [$tag, $this->isExcluded($tag, $token)];
            }
        }

        return implode('', $tokens);
    }

    /** Link dùng được trên trang này. */
    protected function activeRules(string $content): array
    {
        $current = $this->currentUrl !== '' ? self::normalizeUrl($this->currentUrl) : null;
        $manual  = [];

        if ($this->skipManual && preg_match_all('/<a\b[^>]*>/i', $content, $m)) {
            foreach ($m[0] as $tag) {
                $manual[self::normalizeUrl(self::attribute($tag, 'href'))] = true;
            }
        }

        return array_filter($this->rules, function ($rule) use ($current, $manual) {
            $url = self::normalizeUrl($rule['link']->url);

            return $url !== $current && !isset($manual[$url]);
        });
    }

    protected function linkText(string $text, array $rules): string
    {
        $output = '';
        $offset = 0;

        while ($this->remaining !== 0) {
            $best = null;

            foreach ($rules as $id => $rule) {
                $limit = max(1, (int) $rule['link']->num_of_links);
                if (($this->used[$id] ?? 0) >= $limit) {
                    continue;
                }

                if (preg_match($rule['pattern'], $text, $m, PREG_OFFSET_CAPTURE, $offset) && $m[0][0] !== '') {
                    [$word, $position] = $m[0];

                    // Lấy từ xuất hiện trước; cùng vị trí thì lấy cụm dài hơn
                    if (!$best || $position < $best[1] || ($position === $best[1] && strlen($word) > strlen($best[0]))) {
                        $best = [$word, $position, $id];
                    }
                }
            }

            if (!$best) {
                break;
            }

            [$word, $position, $id] = $best;
            $output .= substr($text, $offset, $position - $offset) . $this->render($rules[$id]['link'], $word);
            $offset  = $position + strlen($word);

            $this->used[$id] = ($this->used[$id] ?? 0) + 1;
            if ($this->remaining !== null) {
                $this->remaining--;
            }
        }

        return $output . substr($text, $offset);
    }

    protected function render($link, string $word): string
    {
        $rel = array_filter([
            $link->follow ? '' : 'nofollow',
            $link->target === '_blank' ? 'noopener' : '',
        ]);

        $attributes = [
            'href'    => trim($link->url),
            'title'   => $link->notitle ? null : ($link->link_title ?: $link->title),
            'target'  => $link->target === '_blank' ? '_blank' : null,
            'rel'     => $rel ? implode(' ', $rel) : null,
            'data-il' => $link->id,
        ];

        $html = '<a' . _stringify_attributes($attributes) . '>' . $word . '</a>';

        return $this->bold ? '<strong>' . $html . '</strong>' : $html;
    }
}
