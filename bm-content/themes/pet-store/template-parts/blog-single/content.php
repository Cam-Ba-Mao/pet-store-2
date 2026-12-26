<script id="ws-comment-ext-js" language="javascript">
    var is_vote=1;
    post_id=<?= $post->id; ?>;
    post_slug="<?= $post->slug; ?>";
    post_type="post"
</script>
<section class="bm-blog-single">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="bm-title"><?= $post->title ?></h1>
                <div class="bm-blog-single__box-author">
                    <div class="bm-blog-single__date">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 4H16.5V3C16.5 2.724 16.276 2.5 16 2.5C15.724 2.5 15.5 2.724 15.5 3V4H8.5V3C8.5 2.724 8.276 2.5 8 2.5C7.724 2.5 7.5 2.724 7.5 3V4H6C3.71 4 2.5 5.21 2.5 7.5V18C2.5 20.29 3.71 21.5 6 21.5H18C20.29 21.5 21.5 20.29 21.5 18V7.5C21.5 5.21 20.29 4 18 4ZM6 5H7.5V6C7.5 6.276 7.724 6.5 8 6.5C8.276 6.5 8.5 6.276 8.5 6V5H15.5V6C15.5 6.276 15.724 6.5 16 6.5C16.276 6.5 16.5 6.276 16.5 6V5H18C19.729 5 20.5 5.771 20.5 7.5V8.5H3.5V7.5C3.5 5.771 4.271 5 6 5ZM18 20.5H6C4.271 20.5 3.5 19.729 3.5 18V9.5H20.5V18C20.5 19.729 19.729 20.5 18 20.5ZM8.75 13C8.75 13.415 8.41591 13.75 8.00391 13.75C7.59291 13.75 7.25 13.415 7.25 13C7.25 12.585 7.57701 12.25 7.98901 12.25H8.00391C8.41591 12.25 8.75 12.585 8.75 13ZM12.75 13C12.75 13.415 12.4159 13.75 12.0039 13.75C11.5929 13.75 11.25 13.415 11.25 13C11.25 12.585 11.577 12.25 11.989 12.25H12.0039C12.4159 12.25 12.75 12.585 12.75 13ZM16.75 13C16.75 13.415 16.4159 13.75 16.0039 13.75C15.5929 13.75 15.25 13.415 15.25 13C15.25 12.585 15.577 12.25 15.989 12.25H16.0039C16.4159 12.25 16.75 12.585 16.75 13ZM8.75 17C8.75 17.415 8.41591 17.75 8.00391 17.75C7.59291 17.75 7.25 17.415 7.25 17C7.25 16.585 7.57701 16.25 7.98901 16.25H8.00391C8.41591 16.25 8.75 16.585 8.75 17ZM12.75 17C12.75 17.415 12.4159 17.75 12.0039 17.75C11.5929 17.75 11.25 17.415 11.25 17C11.25 16.585 11.577 16.25 11.989 16.25H12.0039C12.4159 16.25 12.75 16.585 12.75 17ZM16.75 17C16.75 17.415 16.4159 17.75 16.0039 17.75C15.5929 17.75 15.25 17.415 15.25 17C15.25 16.585 15.577 16.25 15.989 16.25H16.0039C16.4159 16.25 16.75 16.585 16.75 17Z" fill="#212121"></path>
                        </svg>
                        <span><?= $post['created_at']->format('d/m/Y') ?></span>
                    </div>
                    <div class="bm-blog-single__author"><?= __('theme::post.posted_by') ?> <?= $post->author->display_name; ?></div>
                </div>
                <div class="bm-blog-single__banner">
                    <img src="<?= upload_url($post['thumbnail']) ?>" alt="<?= $post->title ?>" style="max-width: 100%; height: auto;">                  
                </div>
                <?php
                    $contentWithIDs = settingHeadingID($post->content); 
                    $toc = getToc($contentWithIDs);
                ?>
                <?php if(!empty($toc)): ?>
                <div class="d-block d-lg-none">
                    <div class="bm-toc">
                        <div class="bm-toc__heading">
                            <div class="toc-title"><?= __('theme::post.toc_label') ?></div>
                        </div>
                       
                        <?php echo $toc; ?>
                    </div>
                </div>
                <?php endif; ?>
                <div class="bm-blog-single__content">
                    <?= bm_the_content($contentWithIDs); ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bm-blog-single__inner">
                    <?php if(!empty($toc)): ?>
                    <div class="bm-blog-single__sidebar d-none d-lg-block">
                        <div class="bm-toc">
                            <div class="bm-toc__heading">
                                <div class="toc-title"><?= __('theme::post.toc_label') ?></div>
                            </div>
                            <?php echo $toc; ?>
                            <!-- <ul class="bm-toc__list">
                                <li class="main toc-active"><a href="#loi_ich_cua_nem_nam_cho_cho_meo_chat_luong" target="_self">Lợi ích của nệm nằm cho chó mèo chất lượng</a></li>
                                <li class="subheading"><a href="#cai_thien_suc_khoe_va_giac_ngu" target="_self">Cải thiện sức khỏe và giấc ngủ</a></li>
                                <li class="subheading"><a href="#tang_cuong_su_thoai_mai" target="_self">Tăng cường sự thoải mái</a></li>
                                <li class="subheading"><a href="#ngan_ngua_cac_van_de_ve_da_va_long" target="_self">Ngăn ngừa các vấn đề về da và lông</a></li>
                                <li class="subheading"><a href="#de_dang_ve_sinh" target="_self">Dễ dàng vệ sinh</a></li>
                                <li class="main"><a href="#ket_luan" target="_self">Kết luận</a></li>
                            </ul> -->
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="bm-blog-single__social-media">
                        <h3 class="bm-social-media-title"><?= __('theme::post.follow_us') ?></h3>
                        <div class="bm-blog-single__social-media-group">
                            <a href="#facebook">
                                <img src="<?= get_template_directory_uri() . '/html/dist/images/blog-single/facebook.svg' ?>" alt="facebook">
                                <div class="bm-blog-single__social-media-title">Facebook</div>
                            </a>
                            <a href="#instagram">
                                <img src="<?= get_template_directory_uri() . '/html/dist/images/blog-single/instagram.svg' ?>" alt="instagram">
                                <div class="bm-blog-single__social-media-title">Instagram</div>
                            </a>
                            <a href="#youtube">
                                <img src="<?= get_template_directory_uri() . '/html/dist/images/blog-single/youtube.svg' ?>" alt="youtube">
                                <div class="bm-blog-single__social-media-title">Youtube</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
            $comments = get_comments([
                'post_id' => $post->id,
            ]);

            get_template_part('template-parts/comment/content', [
                'comments' => $comments,
                'post_id' => $post->id,
                'post_slug' => $post->slug,
                'post_type' => 'post',
            ]);
        ?>
    </div>
</section>
