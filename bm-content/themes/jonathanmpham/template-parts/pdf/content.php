<?php 
// Làm sạch URL, loại bỏ các thẻ <p> hoặc khoảng trắng do CKEditor tự chèn vào
$pdfUrl = trim(strip_tags($data['content'] ?? '')); 
?>

<section class="bm-default">
    <div class="container"> 
        <div class="bm-default__head">
            <h1 class="bm-title"><?= htmlspecialchars($data['title'] ?? ''); ?></h1>
        </div>
        <div class="bm-default__content">
            <div class="bm-editor"> 
                <?php if (!empty($pdfUrl)): ?>
                    <object data="<?= htmlspecialchars($pdfUrl); ?>" type="application/pdf" width="100%" height="600px">
                        Unable to display PDF file. <a href="<?= htmlspecialchars($pdfUrl); ?>">Download instead</a>.
                    </object>
                <?php else: ?>
                    <p>Chưa có file PDF nào được tải lên.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>