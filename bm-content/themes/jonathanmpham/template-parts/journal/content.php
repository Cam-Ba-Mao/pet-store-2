<section class="bm-default">
    <div class="container"> 
        <div class="bm-default__head">
            <h1 class="bm-title"><?= $data['title']; ?></h1>
        </div>
        <div class="bm-default__content">
            <div class="bm-editor"> 
                <?= bm_the_content($data['content']); ?>
            </div>
            <?php if(!empty($data['journal_items_1']) && is_array($data['journal_items_1'])): ?>
            <div class="bm-newsletter-row row-2"> 
                <?php foreach( $data['journal_items_1'] as $item ): ?>
                <div class="bm-newsletter-col"> 
                    <div class="bm-newsletter-item"> 
                        <div class="bm-editor"> 
                            <h2 style="text-align: center;">
                                <strong><?= $item['title'] ?? ''; ?></strong>
                            </h2>
                            <?php if($item['topic']): ?>
                            <p style="text-align: center;">
                                <?= __('theme::global.Chủ đề') ?>: <strong><?= $item['topic'] ?? ''; ?></strong>
                            </p>
                            <?php endif; ?>
                            <?php if($item['url']): ?>
                            <p style="text-align: center;">
                                <em>
                                    <a style="color: #0000ff;" href="<?= $item['url']; ?>" target="_blank" rel="noopener"><?= __('theme::global.Download tại đây') ?></a>
                                </em>
                            </p>
                            <?php endif; ?>
                            <p style="text-align: center;">
                                <a href="<?= $item['url'] ?? '#'; ?>" target="_blank" rel="noopener">
                                    <img src="<?= upload_url($item['image'] ?? 'no-thumbnail.png'); ?>" alt="">
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if(!empty($data['journal_items_2']) && is_array($data['journal_items_2'])): ?>
            <div class="bm-newsletter-row row-4"> 
                <?php foreach( $data['journal_items_2'] as $item ): ?>
                <div class="bm-newsletter-col"> 
                    <div class="bm-newsletter-item"> 
                        <div class="bm-editor"> 
                            <h2 style="text-align: center;">
                                <strong><?= $item['title'] ?? ''; ?></strong>
                            </h2>
                            <?php if($item['topic']): ?>
                            <p style="text-align: center;">
                                <?= __('theme::global.Chủ đề') ?>: <strong><?= $item['topic'] ?? ''; ?></strong>
                            </p>
                            <?php endif; ?>
                            <?php if($item['url']): ?>
                            <p style="text-align: center;">
                                <em>
                                    <a style="color: #0000ff;" href="<?= $item['url']; ?>" target="_blank" rel="noopener"><?= __('theme::global.Download tại đây') ?></a>
                                </em>
                            </p>
                            <?php endif; ?>
                            <p style="text-align: center;">
                                <a href="<?= $item['url'] ?? '#'; ?>" target="_blank" rel="noopener">
                                    <img src="<?= upload_url($item['image'] ?? 'no-thumbnail.png'); ?>" alt="">
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if(!empty($data['journal_items_3']) && is_array($data['journal_items_3'])): ?>
            <div class="bm-newsletter-row row-3"> 
                <?php foreach( $data['journal_items_3'] as $item ): ?>
                <div class="bm-newsletter-col"> 
                    <div class="bm-newsletter-item"> 
                        <div class="bm-editor"> 
                            <h2 style="text-align: center;">
                                <strong><?= $item['title'] ?? ''; ?></strong>
                            </h2>
                            <?php if($item['topic']): ?>
                            <p style="text-align: center;">
                                <?= __('theme::global.Chủ đề') ?>: <strong><?= $item['topic'] ?? ''; ?></strong>
                            </p>
                            <?php endif; ?>
                            <?php if($item['url']): ?>
                            <p style="text-align: center;">
                                <em>
                                    <a style="color: #0000ff;" href="<?= $item['url']; ?>" target="_blank" rel="noopener"><?= __('theme::global.Download tại đây') ?></a>
                                </em>
                            </p>
                            <?php endif; ?>
                            <p style="text-align: center;">
                                <a href="<?= $item['url'] ?? '#'; ?>" target="_blank" rel="noopener">
                                    <img src="<?= upload_url($item['image'] ?? 'no-thumbnail.png'); ?>" alt="">
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>