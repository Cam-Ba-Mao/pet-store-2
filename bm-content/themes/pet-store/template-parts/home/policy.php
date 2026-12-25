<?php
    $items = [];
    foreach (is_array($data['policy_items'] ?? null) ? $data['policy_items'] : [] as $item) {
        $items[] = [
            'image' => !empty($item['image']) ? upload_url($item['image']) : '',
            'title' => $item['title'] ?? '',
            'desc' => $item['description'] ?? '',
        ];
    }

    if (!$items) {
        for ($i = 1; $i <= 4; $i++) {
            $items[] = [
                'image' => petstore_dist("images/home/policy$i.webp"),
                'title' => __("theme::home.policy{$i}_title"),
                'desc' => __("theme::home.policy{$i}_desc"),
            ];
        }
    }
?>
<section class="bm-policy">
    <div class="container bm-policy__row">
        <?php foreach ($items as $item): ?>
        <div class="bm-policy__item">
            <?php if ($item['image']): ?>
            <span class="bm-policy__icon"><img src="<?= $item['image'] ?>" alt="" width="28" height="28" loading="lazy"></span>
            <?php endif; ?>
            <div>
                <div class="bm-policy__title"><?= $item['title'] ?></div>
                <p class="bm-policy__desc"><?= $item['desc'] ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
