<section class="bm-search">
    <div class="container">
        <div class="bm-search__head">
            <h1 class="bm-title">Kết quả tìm kiếm cho: “<?= htmlentities($keyword) ?>”</h1>
            <div class="bm-search__form" id="search-popup">
                <form class="bm-search-form" action="<?= get_page_link($id); ?>" method="GET">
                    <div class="bm-field-container">
                        <div class="bm-field">
                            <input class="bm-form-control" type="text" placeholder="Nội dung tìm kiếm..." id="input-search" name="s" value="<?php echo isset($_GET['s']) ? htmlspecialchars($_GET['s']) : ''; ?>" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="bm-submit-container">
                        <button class="button-mic" type="button">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24" width="18" viewBox="0 0 384 512">
                                <path d="M192 0C139 0 96 43 96 96l0 160c0 53 43 96 96 96s96-43 96-96l0-160c0-53-43-96-96-96zM64 216c0-13.3-10.7-24-24-24s-24 10.7-24 24l0 40c0 89.1 66.2 162.7 152 174.4l0 33.6-48 0c-13.3 0-24 10.7-24 24s10.7 24 24 24l72 0 72 0c13.3 0 24-10.7 24-24s-10.7-24-24-24l-48 0 0-33.6c85.8-11.7 152-85.3 152-174.4l0-40c0-13.3-10.7-24-24-24s-24 10.7-24 24l0 40c0 70.7-57.3 128-128 128s-128-57.3-128-128l0-40z"/>
                            </svg>
                        </button>
                        <button class="bm-submit" type="submit">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24" width="24" viewBox="0 0 512 512">
                                <path fill="#ffffff" d="M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="bm-search__result">
            <!-- <div class="bm-product__list d-none">
                <?php
                    $products = [
                        [
                            "img" => "suatamcho",
                            "title" => "Sữa tắm chó",
                            "price" => "150,000"
                        ],
                        [
                            "img" => "thucan",
                            "title" => "Thức ăn",
                            "price" => "200,000"
                        ],
                        [
                            "img" => "tuinguchomeo",
                            "title" => "Túi ngủ cho mèo",
                            "price" => "250,000"
                        ],
                        [
                            "img" => "taymeo",
                            "title" => "Tay Mèo",
                            "price" => "180,000"
                        ],
                        [
                            "img" => "dohop",
                            "title" => "Đồ hộp",
                            "price" => "120,000"
                        ],
                        [
                            "img" => "dochocho",
                            "title" => "Đồ cho chó",
                            "price" => "300,000"
                        ],
                        [
                            "img" => "ban-chai-danh-toi-long-cho-cho-meo",
                            "title" => "Bàn chải đánh tơi lông cho Chó Mèo",
                            "price" => "80,000"
                        ],
                        [
                            "img" => "balo-phi-thuyen",
                            "title" => "Balo phi thuyền",
                            "price" => "350,000"
                        ],
                    ];
                ?>
                <?php foreach($products as $product): ?>
                    <?php // get_template_part('template-parts/common/product-item', ['product' => $product]); ?>
                <?php endforeach; ?>
            </div> -->
            <div class="bm-blog__list">
                <?php if(!empty($posts) && count($posts)): ?>
                    <?php foreach ($posts as $post): ?>
                    <a class="bm-blog__item" href="<?= get_post_link($post['id']); ?>">
                        <div class="bm-blog__item--image bm-img-drop">
                            <img src="<?= upload_url($post['thumbnail']) ?>" alt="<?= $post['title'] ?>">
                        </div>
                        <div class="bm-blog__item--date"><?= $post['created_at']->format('d/m/Y') ?></div>
                        <h3 class="bm-blog__item--title"><?= $post->title ?></h3>
                        <div class="bm-blog__item--desc"><?= Str::limit(strip_tags($post->content), 100) ?></div>
                    </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Không tìm thấy bài viết nào</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="bm-pagination">
            <?php get_template_part('template-parts/common/pagination', ['paginator' => $posts]); ?>
        </div>
    </div>
</section>