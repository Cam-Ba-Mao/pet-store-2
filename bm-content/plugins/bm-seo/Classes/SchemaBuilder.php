<?php
namespace BmContent\Plugins\BmSEO\Classes;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Str;

class SchemaBuilder
{
    public static function generate($context)
    {
        $baseUrl = home_url();
        $siteName = get_option('blogname');
        $publisherName = get_option('bm_seo_schema_org_name') ?: $siteName;
        $publisherType = get_option('bm_seo_schema_site_type', 'Organization');
        
        $customLogo = get_option('bm_seo_schema_org_logo');
        $publisherLogo = !empty($customLogo) 
            ? (Str::startsWith($customLogo, ['http://', 'https://']) ? $customLogo : upload_url($customLogo))
            : upload_url(get_option('logo', 'images/default-logo.png'));

       
        // DỰNG CANONICAL URL ĐÚNG THEO CONTEXT & PERMALINK STRUCTURE
        $canonicalUrl = $baseUrl;
        if (!empty($context->data) && is_object($context->data)) {
            if (($context->type ?? '') === 'post') {
                $canonicalUrl = get_permalink($context->data, 'post');
            } elseif (($context->type ?? '') === 'page') {
                $canonicalUrl = get_permalink($context->data, 'page');
            } elseif (in_array(($context->type ?? ''), ['category', 'post_category'])) {
                $canonicalUrl = get_category_link($context->data);
            } elseif (in_array(($context->type ?? ''), ['tag', 'post_tag'])) {
                $canonicalUrl = get_tag_link($context->data);
            }
        }

        // Fallback nếu không lấy được permalink từ $context->data
        if (empty($canonicalUrl) || $canonicalUrl === $baseUrl) {
            $requestUri = explode('?', $_SERVER['REQUEST_URI'] ?? '')[0];
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $canonicalUrl = "{$scheme}://{$host}{$requestUri}";
        }

        // Fallback nếu không lấy được permalink từ $context->data
        if (empty($canonicalUrl) || $canonicalUrl === $baseUrl) {
            $requestUri = explode('?', $_SERVER['REQUEST_URI'] ?? '')[0];
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $canonicalUrl = "{$scheme}://{$host}{$requestUri}";
        }

        $schemas = [];

        // ==========================================
        // 1. ENTITY PUBLISHER (PERSON / ORGANIZATION)
        // ==========================================
        $publisherId = rtrim($baseUrl, '/') . ($publisherType === 'Person' ? '/#person' : '/#organization');

        if ($publisherType === 'Person') {
            $sameAsOptions = get_option('bm_seo_schema_person_same_as', '');
            $sameAsList = is_array($sameAsOptions) 
                ? $sameAsOptions 
                : array_filter(array_map('trim', explode("\n", str_replace("\r", "", $sameAsOptions))));

            $altNames   = get_option('bm_seo_schema_person_alt_names', []);
            $knowsAbout = get_option('bm_seo_schema_person_knows_about', []);
            $languages  = get_option('bm_seo_schema_person_languages', []);

            $personEntity = [
                '@context'        => 'https://schema.org',
                '@type'           => 'Person',
                '@id'             => $publisherId,
                'name'            => $publisherName,
                'additionalName'  => !empty($altNames) ? array_values($altNames) : [],
                'description'     => get_option('bm_seo_schema_person_bio', get_option('blogdescription')),
                'url'             => $baseUrl,
                'sameAs'          => array_values($sameAsList),
                'knowsAbout'      => !empty($knowsAbout) ? array_values($knowsAbout) : ['Web Development', 'PHP', 'Laravel', 'SEO'],
                'knowsLanguage'   => !empty($languages) ? array_values($languages) : ['English', 'Vietnamese'],
                'image'           => [$publisherLogo],
                'brand'           => [
                    '@type'       => 'Brand',
                    'name'        => $publisherName,
                    'logo'        => [
                        '@type'   => 'ImageObject',
                        'url'     => $publisherLogo,
                        'caption' => $publisherName
                    ],
                    'slogan'      => get_option('bm_seo_schema_person_slogan', ''),
                    'description' => get_option('bm_seo_schema_person_brand_desc', '')
                ]
            ];

            if ($birthDate = get_option('bm_seo_schema_person_birth_date')) {
                $personEntity['birthDate'] = $birthDate;
            }
            if ($jobTitle = get_option('bm_seo_schema_person_job_title')) {
                $personEntity['jobTitle'] = $jobTitle;
            }

            $schemas[] = $personEntity;
        }

        // ==========================================
        // 2. SCHEMA WEBSITE
        // ==========================================
        $publisherData = [
            '@type' => $publisherType,
            '@id'   => $publisherId,
            'name'  => $publisherName,
            'url'   => $baseUrl,
        ];

        if ($publisherType === 'Person') {
            $publisherData['image'] = ['@type' => 'ImageObject', 'url' => $publisherLogo];
        } else {
            $publisherData['logo']  = ['@type' => 'ImageObject', 'url' => $publisherLogo];
        }

        $schemas[] = [
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            '@id'             => rtrim($baseUrl, '/') . '/#website',
            'url'             => $baseUrl,
            'name'            => $publisherName,
            'publisher'       => $publisherData,
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => rtrim($baseUrl, '/') . '/?s={search_term_string}'
                ],
                'query-input' => 'required name=search_term_string'
            ]
        ];

        // ==========================================
        // 3. SCHEMA WEBPAGE / COLLECTIONPAGE
        // ==========================================
        $pageType = 'WebPage';
        if (($context->type ?? '') === 'category' || ($context->type ?? '') === 'archive') {
            $pageType = 'CollectionPage';
        } elseif (($context->type ?? '') === 'page' && isset($context->data->slug) && in_array($context->data->slug, ['about', 'about-me', 'gioi-thieu'])) {
            $pageType = ['WebPage', 'AboutPage'];
        }

        $webPageSchema = [
            '@context'   => 'https://schema.org',
            '@type'      => $pageType,
            '@id'        => rtrim($canonicalUrl, '/') . '/#webpage',
            'url'        => $canonicalUrl,
            'name'       => $context->data->title ?? $context->data->name ?? $siteName,
            'isPartOf'   => ['@id' => rtrim($baseUrl, '/') . '/#website'],
        ];

        // CHỈ THÊM BREADCRUMB LIÊN KẾT NẾU KHÔNG PHẢI TRANG CHỦ
        if (!is_front_page()) {
            $webPageSchema['breadcrumb'] = ['@id' => rtrim($canonicalUrl, '/') . '/#breadcrumb'];
        }

        if (!empty($context->data->excerpt) || !empty($context->data->content)) {
            $webPageSchema['description'] = $context->data->excerpt ?? Str::limit(strip_tags($context->data->content), 160);
        }

        $schemas[] = $webPageSchema;
    
        // ==========================================
        // 4. SCHEMA BREADCRUMBLIST
        // ==========================================
        if (!empty($context->type) && !is_front_page()) {
            $breadcrumbItems = [
                [
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Trang chủ',
                    'item'     => $baseUrl
                ]
            ];
            
            if ($context->type === 'page' && !empty($context->data)) {
                $breadcrumbItems[] = [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => $context->data->title ?? $context->data->name ?? '',
                    'item'     => $canonicalUrl
                ];
            }
            elseif ($context->type === 'post' && !empty($context->data)) {
                $primaryCat = get_primary_category($context->data->id);
                if ($primaryCat && !empty($primaryCat->slug)) {
                    $breadcrumbItems[] = [
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => $primaryCat->title ?? $primaryCat->name ?? 'Danh mục',
                        'item'     => get_category_link($primaryCat)
                    ];
                }
                $breadcrumbItems[] = [
                    '@type'    => 'ListItem',
                    'position' => count($breadcrumbItems) + 1,
                    'name'     => $context->data->title ?? '',
                    'item'     => $canonicalUrl
                ];
            }
            elseif (in_array($context->type, ['category', 'post_category']) && !empty($context->data)) {
                $breadcrumbItems[] = [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => $context->data->title ?? $context->data->name ?? '',
                    'item'     => $canonicalUrl
                ];
            }
            elseif (in_array($context->type, ['tag', 'post_tag']) && !empty($context->data)) {
                $breadcrumbItems[] = [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => $context->data->name ?? $context->data->title ?? '',
                    'item'     => $canonicalUrl
                ];
            }

            if (count($breadcrumbItems) > 1) {
                $schemas[] = [
                    '@context'        => 'https://schema.org',
                    '@type'           => 'BreadcrumbList',
                    '@id'             => rtrim($canonicalUrl, '/') . '/#breadcrumb',
                    'itemListElement' => $breadcrumbItems
                ];
            }
        }

        // ==========================================
        // 5. SCHEMA BLOGPOSTING / ARTICLE
        // ==========================================
        if (!empty($context->data) && is_object($context->data) && ($context->type ?? '') === 'post') {
            $post = $context->data;

            $image = url('images/default.jpg');
            if (!empty($post->thumbnail)) {
                $image = Str::startsWith($post->thumbnail, ['http://', 'https://']) 
                    ? $post->thumbnail 
                    : upload_url($post->thumbnail);
            }

            $authorName = $publisherName;
            if (!empty($post->author->name)) {
                $authorName = $post->author->name;
            } elseif (!empty($post->user_id)) {
                $user = \BmAdmin\Modules\User\Models\BmUser::find($post->user_id);
                if ($user && !empty($user->name)) {
                    $authorName = $user->name;
                }
            }
            
            $schemas[] = [
                '@context'         => 'https://schema.org',
                '@type'            => 'BlogPosting',
                '@id'              => rtrim($canonicalUrl, '/') . '/#article',
                'isPartOf'         => ['@id' => rtrim($canonicalUrl, '/') . '/#webpage'],
                'headline'         => $post->title ?? '',
                'description'      => $post->excerpt ?? Str::limit(strip_tags($post->content ?? ''), 160),
                'image'            => [$image],
                'datePublished'    => isset($post->created_at) ? date('c', strtotime($post->created_at)) : null,
                'dateModified'     => isset($post->updated_at) ? date('c', strtotime($post->updated_at)) : null,
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id'   => $canonicalUrl
                ],
                'author'           => [
                    '@type' => 'Person',
                    'name'  => $authorName,
                    '@id'   => $publisherId
                ],
                'publisher'        => [
                    '@type' => $publisherType,
                    '@id'   => $publisherId
                ]
            ];
        }

        // Hook filter
        $schemas = apply_filters('bm_seo_schemas', $schemas, $context);

        if (empty($schemas)) {
            return '';
        }

        return '<script type="application/ld+json">' . "\n" 
            . json_encode($schemas, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) 
            . "\n" . '</script>';
    }
}