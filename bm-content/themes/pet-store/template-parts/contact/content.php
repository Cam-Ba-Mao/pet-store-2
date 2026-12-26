<?php if(!empty($data['contact_title'])): ?>
<section class="bm-contact">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="bm-contact__inner">
                    <div class="bm-contact__title"><?= $data['contact_title'] ?? $data['title']; ?></div>
                    <div class="bm-contact__desc"><?= bm_the_content($data['content']); ?></div>
                </div>
                <div class="bm-contact__info">
                    <ul>
                        <li>
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 384 512">
                                    <path fill="#212121" d="M215.7 499.2C267 435 384 279.4 384 192C384 86 298 0 192 0S0 86 0 192c0 87.4 117 243 168.3 307.2c12.3 15.3 35.1 15.3 47.4 0zM192 128a64 64 0 1 1 0 128 64 64 0 1 1 0-128z"/>
                                </svg>
                            </span>
                            <p> <strong><?= __('theme::contact.address_label'); ?></strong><br><b><?= __('theme::contact.address_label'); ?>: </b><a href="https://maps.app.goo.gl/n4RD534B4htNJceQ9" target="_blank"><?= __('theme::contact.address'); ?></a></p>
                        </li>
                        <li>
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 512 512">
                                    <path fill="#212121" d="M64 112c-8.8 0-16 7.2-16 16l0 22.1L220.5 291.7c20.7 17 50.4 17 71.1 0L464 150.1l0-22.1c0-8.8-7.2-16-16-16L64 112zM48 212.2L48 384c0 8.8 7.2 16 16 16l384 0c8.8 0 16-7.2 16-16l0-171.8L322 328.8c-38.4 31.5-93.7 31.5-132 0L48 212.2zM0 128C0 92.7 28.7 64 64 64l384 0c35.3 0 64 28.7 64 64l0 256c0 35.3-28.7 64-64 64L64 448c-35.3 0-64-28.7-64-64L0 128z"/>
                                </svg>
                            </span>
                            <p> <strong>Email</strong><br><a href="mailto: petstore@gmail.com" target="_blank">petstore@gmail.com</a></p>
                        </li>
                        <li>
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 512 512">
                                    <path fill="#212121" d="M164.9 24.6c-7.7-18.6-28-28.5-47.4-23.2l-88 24C12.1 30.2 0 46 0 64C0 311.4 200.6 512 448 512c18 0 33.8-12.1 38.6-29.5l24-88c5.3-19.4-4.6-39.7-23.2-47.4l-96-40c-16.3-6.8-35.2-2.1-46.3 11.6L304.7 368C234.3 334.7 177.3 277.7 144 207.3L193.3 167c13.7-11.2 18.4-30 11.6-46.3l-40-96z"/>
                                </svg>
                            </span>
                            <p> <strong><?= __('theme::contact.phone_label'); ?></strong><br><a href="tel: 0988.004.089" target="_blank">0988.004.089</a></p>
                        </li>
                        <li>
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 512 512">
                                    <path fill="#212121" d="M464 256A208 208 0 1 1 48 256a208 208 0 1 1 416 0zM0 256a256 256 0 1 0 512 0A256 256 0 1 0 0 256zM232 120l0 136c0 8 4 15.5 10.7 20l96 64c11 7.4 25.9 4.4 33.3-6.7s4.4-25.9-6.7-33.3L280 243.2 280 120c0-13.3-10.7-24-24-24s-24 10.7-24 24z"/>
                                </svg>
                            </span>
                            <p> <strong><?= __('theme::contact.working_time_label'); ?></strong><br><?= __('theme::contact.working_time'); ?></p>
                        </li>
                    </ul>
                </div>
                <div class="bm-contact__social">
                    <a href="#">
                        <img src="<?= get_template_directory_uri() . '/html/dist/images/contact/logo-facebook.svg'; ?>">
                    </a>
                    <a href="#">
                        <img src="<?= get_template_directory_uri() . '/html/dist/images/contact/logo-youtube.svg'; ?>">
                    </a>
                    <a href="#">
                        <img src="<?= get_template_directory_uri() . '/html/dist/images/contact/logo-instagram.svg'; ?>">
                    </a>
                    <a href="#"> 
                        <img src="<?= get_template_directory_uri() . '/html/dist/images/contact/logo-shopee.svg'; ?>">
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <?php if(!empty($data['contact_shortcode_form'])): ?>
                <div class="bm-contact__form">
                    <?= do_shortcode($data['contact_shortcode_form']); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if(!empty($data['contact_iframe_map'])): ?>
        <div class="bm-contact__map">
            <iframe src="<?= $data['contact_iframe_map']; ?>" width="100%" height="100%" style="border:0; border-radius: 8px;" allowfullscreen="" loading="lazy"></iframe>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>