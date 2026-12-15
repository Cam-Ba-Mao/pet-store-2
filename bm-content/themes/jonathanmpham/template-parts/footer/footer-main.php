<!-- START FOOTER-->
<footer class="bm-footer">
    <div class="container"> 
        <div class="bm-footer__row"> 
            <div class="bm-footer__col">
                <a class="brand-logo" href="<?= home_url(); ?>" aria-label="logo-footer">
                    <img src="<?= upload_url(get_option('logo')); ?>" alt="<?= get_option('blogname') ?? ''; ?>" width="214" height="86">
                </a>
            </div>
            <div class="bm-footer__col">
                <?= bm_nav_menu([
                    'theme_location' => 'menu-footer-1'
                ]); ?>
                <?= bm_nav_menu([
                    'theme_location' => 'menu-footer-2'
                ]); ?>
                <?= bm_nav_menu([
                    'theme_location' => 'menu-footer-3'
                ]); ?>
                <?php 
                    $all_settings = get_fields('option', 'footer-settings');
                ?>
                <div class="bm-footer__social"> 
                    <div class="bm-footer__social--title"><?= __('theme::global.Kết nối với tôi'); ?></div>
                    <ul> 
                        <?php if (!empty($all_settings['footer_social_facebook_url'])): ?>
                            <li><a class="facebook" href="<?php echo htmlspecialchars($all_settings['footer_social_facebook_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_facebook"><i class="fa-brands fa-facebook-f"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_instagram_url'])): ?>
                            <li><a class="instagram" href="<?php echo htmlspecialchars($all_settings['footer_social_instagram_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_instagram"><i class="fa-brands fa-instagram"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_twitter_url'])): ?>
                            <li><a class="twitter" href="<?php echo htmlspecialchars($all_settings['footer_social_twitter_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_twitter"><i class="fa-brands fa-twitter"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_email'])): ?>
                            <li><a class="email" href="<?php echo htmlspecialchars($all_settings['footer_social_email'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="social_email"><i class="fa-regular fa-envelope"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_pinterest_url'])): ?>
                            <li><a class="pinterest" href="<?php echo htmlspecialchars($all_settings['footer_social_pinterest_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_pinterest"><i class="fa-brands fa-pinterest"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_linkedin_url'])): ?>
                            <li><a class="linkedin" href="<?php echo htmlspecialchars($all_settings['footer_social_linkedin_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_linkedin"><i class="fa-brands fa-linkedin"></i></a></li>
                        <?php endif; ?>

                        <?php if (!empty($all_settings['footer_social_youtube_url']) && $all_settings['footer_social_youtube_url'] !== '#'): ?>
                            <li><a class="youtube" href="<?php echo htmlspecialchars($all_settings['footer_social_youtube_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" aria-label="social_youtube"><i class="fa-brands fa-youtube"></i></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="bm-footer__copyright">                 
        <div class="container"> 
            <div class="bm-footer__copyright--text">
                <p>
                    <?php printf('Copyright © %s', date('Y')); ?> <strong>Jonathan M. Pham. All Rights Reserved.</strong>
                </p>
                <div class="bm-footer__copyright--after">
                    <!-- HOOK 1: Nằm ngay dưới dòng copyright (BÊN TRONG thanh màu xám) -->
                    <?php do_action('bm_footer_copyright_after'); ?>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- CLOSE FOOTER-->