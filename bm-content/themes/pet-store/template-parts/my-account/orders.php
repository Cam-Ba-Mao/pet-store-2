<h1 class="bm-account__title"><?= __('theme::my-account.my_order') ?></h1>
<ul class="bm-chips bm-account__filter">
    <li><a class="<?= $status === '' ? 'active' : '' ?>" href="<?= $url ?>"><?= __('theme::my-account.all') ?> (<?= $counts->sum() ?>)</a></li>
    <?php foreach (['pending', 'processing', 'completed', 'cancelled', 'failed'] as $key): ?>
    <?php if (!empty($counts[$key]) || $status === $key): ?>
    <li><a class="<?= $status === $key ? 'active' : '' ?>" href="<?= $url . '&status=' . $key ?>"><?= get_order_status_label($key) ?> (<?= $counts[$key] ?? 0 ?>)</a></li>
    <?php endif; ?>
    <?php endforeach; ?>
</ul>
<?php if ($orders->isEmpty()): ?>
<div class="bm-empty">
    <p><?= __('theme::my-account.no_orders') ?></p>
    <p><a class="bm-btn bm-btn-primary" href="<?= woocommerce_page_url('shop') ?>"><?= __('theme::my-account.go_shopping') ?></a></p>
</div>
<?php endif; ?>
<?php foreach ($orders as $order): ?>
<?php $first = $order->items->first(); $more = $order->items->count() - 1; ?>
<article class="bm-order-card">
    <header>
        <div>
            <strong>#<?= e($order->order_code) ?></strong>
            <time><?= $order->created_at->format('d/m/Y H:i') ?></time>
        </div>
        <span class="bm-status is-<?= e($order->status) ?>"><?= get_order_status_label($order->status) ?></span>
    </header>
    <?php if ($first): ?>
    <div class="bm-order-card__item">
        <?php if (!empty($first->product->thumbnail)): ?>
        <img src="<?= upload_url($first->product->thumbnail) ?>" alt="" width="64" height="64" loading="lazy">
        <?php endif; ?>
        <div>
            <div class="bm-order-card__name"><?= e($first->product_title) ?> × <?= (int) $first->quantity ?></div>
            <?php if ($more > 0): ?>
            <div class="bm-order-card__more"><?= __('theme::my-account.more_items', ['count' => $more]) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <footer>
        <strong><?= woocommerce_price($order->total) ?></strong>
        <div>
            <?php if (PageAccount::canPayOnline($order)): ?>
            <a class="bm-btn bm-btn-primary" href="<?= $url . '&order_id=' . $order->id . '&action=pay' ?>"><?= __('theme::my-account.pay_now') ?></a>
            <?php endif; ?>
            <a class="bm-btn bm-btn-outline-primary" href="<?= $url . '&order_id=' . $order->id ?>"><?= __('theme::my-account.view_order') ?></a>
        </div>
    </footer>
</article>
<?php endforeach; ?>
<?php get_template_part('template-parts/common/pagination', ['paginator' => $orders]); ?>
