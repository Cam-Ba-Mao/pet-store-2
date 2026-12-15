<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    function make_field_name_from_label($label)
    {
        if (!$label) return null;

        // Bỏ dấu tiếng Việt
        $str = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label);

        // lowercase + thay ký tự đặc biệt bằng _
        $str = strtolower($str);
        $str = preg_replace('/[^a-z0-9]+/', '_', $str);

        return trim($str, '_');
    }

    if (!function_exists('google_recaptcha_verify_form')) {
        function google_recaptcha_verify_form($locale = null) {
            do_action('google_recaptcha_before_form');

            if (get_option('bm_forms_g_recaptcha_enable') == 1) {

                $ver = get_option('bm_forms_g_recaptcha_ver', 'v2');

                // Lấy site key theo version
                $siteKey = $ver === 'v2' 
                    ? get_option('bm_forms_g_recaptcha_site_key_v2') 
                    : get_option('bm_forms_g_recaptcha_site_key_v3');

                if (!$locale) {
                    $locale = frontend_locale();
                }

                // Cho phép plugin/theme override
                $locale = apply_filters('google_recaptcha_locale', $locale);

                // === reCAPTCHA v2 ===
                if ($ver == 'v2') {
                    echo '<div class="g-recaptcha" data-sitekey="' . e($siteKey) . '"></div>';
                    echo '<script src="https://www.google.com/recaptcha/api.js?hl=' . e($locale) . '" async defer></script>';
                }

                // === reCAPTCHA v3 ===
                if ($ver === 'v3') {
                    echo "
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const form = document.querySelector('.bm-frontend-form');
                        if (!form) return;

                        // Load script reCAPTCHA
                        const script = document.createElement('script');
                        script.src = 'https://www.google.com/recaptcha/api.js?render={$siteKey}&hl={$locale}';
                        script.async = true;
                        script.defer = true;
                        document.head.appendChild(script);

                        // Move badge vào div .bm-captcha
                        function moveBadge() {
                            const badge = document.querySelector('.grecaptcha-badge');
                            if (badge) {
                                badge.style.position = 'static';
                                const captchaContainer = form.querySelector('.bm-field.bm-captcha');
                                if (captchaContainer) captchaContainer.appendChild(badge);
                            } else {
                                setTimeout(moveBadge, 500);
                            }
                        }
                        moveBadge();

                        // Thay thế cơ chế submit
                        const submitBtn = form.querySelector('.bm-submit');
                        if (!submitBtn) return;

                        submitBtn.addEventListener('click', function(e) {
                            e.preventDefault();

                            if (!validateForm(form)) return;

                            grecaptcha.ready(function() {
                                grecaptcha.execute('{$siteKey}', {action: 'submit'}).then(function(token) {
                                    let input = document.createElement('input');
                                    input.type = 'hidden';
                                    input.name = 'g-recaptcha-response';
                                    input.value = token;
                                    form.appendChild(input);
                                    form.submit();
                                });
                            });
                        });
                    });
                    </script>
                    ";
                }
                
            }

            do_action('google_recaptcha_after_form');
            return apply_filters('google_recaptcha_verify', false);
        }
    }

    if (!function_exists('google_recaptcha_verify')) {
        function google_recaptcha_verify() {

            // Nếu tắt recaptcha thì luôn trả true
            if (get_option('bm_forms_g_recaptcha_enable') != 1) {
                return true;
            }

            $ver = get_option('bm_forms_g_recaptcha_ver', 'v2');

            // Lấy secret key theo version
            $secretKey = $ver === 'v2' 
                ? get_option('bm_forms_g_recaptcha_secret_key_v2') 
                : get_option('bm_forms_g_recaptcha_secret_key_v3');

            $recaptchaResponse = request('g-recaptcha-response');

            if (!$recaptchaResponse) {
                $result = false;
            } else {
                $response = file_get_contents(
                    "https://www.google.com/recaptcha/api/siteverify?secret={$secretKey}&response={$recaptchaResponse}"
                );
                $json = json_decode($response, true);

                if ($ver == 'v2') {
                    $result = !empty($json['success']);
                }

                if ($ver == 'v3') {
                    $result = !empty($json['success'])           // xác nhận site verify OK
                        && isset($json['score']) && $json['score'] >= 0.5   // kiểm tra score
                        && (!isset($json['action']) || $json['action'] === 'submit'); // kiểm tra action nếu muốn
                }

            }

            // Allow override
            $result = apply_filters('google_recaptcha_verify', $result);

            // Fire a log/debug hook
            do_action('google_recaptcha_verified', $result);

            return $result;
        }
    }