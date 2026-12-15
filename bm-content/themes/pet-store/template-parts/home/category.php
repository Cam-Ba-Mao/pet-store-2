<?php
use Illuminate\Support\Facades\DB;

$lang = frontend_locale();
// Lấy danh sách category từ field
$selectedCategoryIds = $data['category_select'] ?? [];

$categories = DB::table('bm_product_categories')
    ->whereIn('id', $selectedCategoryIds)
    ->get();
$productCategoryBase = get_option('product_category_base') ?: 'product-category'; 
?>
<section class="bm-category" id="bm-category">  
    <div class="container">
        <h2 class="bm-title bm-title__medium" data-aos="fade-down" data-aos-duration="600" data-aos-delay="100">
            <?= e($data['category_title'] ?? '') ?>
        </h2>
        <div class="bm-category__row"> 
            <?php foreach ($categories as $category): ?>
                <?php
                    $title = $category->title; // Ví dụ: "Sản phẩm dành cho chó"
                    $words = explode(' ', trim($title));
                    $firstTwo = implode(' ', array_slice($words, 0, 2)); // "Sản phẩm"
                    $rest = implode(' ', array_slice($words, 2));        // "dành cho chó"
                ?>
                <div class="bm-category__item" data-aos="fade" data-aos-duration="500" data-aos-delay="0">
                    <a href="<?= url($productCategoryBase . '/' . $category->slug) ?>">
                        <?= responsiveImage(upload_url($category->thumbnail), [
                            'alt' => e($category->title),
                            'sizes' => [360, 480, 768, 1024], // Tạo 4 phiên bản
                            'sizes_attr' => '(max-width: 480px) 100vw, (max-width: 1024px) 768px, 360px', // Trình duyệt sẽ chọn ảnh gần nhất
                            'class' => 'img-category',
                            'quality' => 80,
                            'placeholder' => get_template_directory_uri() . '/html/dist/images/no-thumbnail.png',
                        ]); ?>
                        <div class="bm-category__item--caption">
                            <div class="bm-category__item--title">
                                <span><?= e($firstTwo) ?></span><?= e($rest) ?>
                            </div>
                            <div class="bm-category__item--button"><?= __('theme::home.buy_now' )?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
