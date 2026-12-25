<?php
/** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
if (!$paginator->hasPages()) {
    return;
}

$current = $paginator->currentPage();
$last = $paginator->lastPage();
// Trang đầu, trang cuối và các trang quanh trang đang xem
$pages = array_filter(range(1, $last), fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1);
$previous = 0;
?>
<nav class="bm-pagination" aria-label="<?= __('theme::home.pagination') ?>">
    <ul>
        <?php if ($current > 1): ?>
        <li><a href="<?= $paginator->previousPageUrl() ?>" rel="prev" aria-label="<?= __('theme::home.prev_page') ?>">‹</a></li>
        <?php endif; ?>
        <?php foreach ($pages as $page): ?>
        <?php if ($page - $previous > 1): ?>
        <li><span class="dots">…</span></li>
        <?php endif; ?>
        <li>
            <?php if ($page === $current): ?>
            <span class="current" aria-current="page"><?= $page ?></span>
            <?php else: ?>
            <a href="<?= $paginator->url($page) ?>"><?= $page ?></a>
            <?php endif; ?>
        </li>
        <?php $previous = $page; ?>
        <?php endforeach; ?>
        <?php if ($paginator->hasMorePages()): ?>
        <li><a href="<?= $paginator->nextPageUrl() ?>" rel="next" aria-label="<?= __('theme::home.next_page') ?>">›</a></li>
        <?php endif; ?>
    </ul>
</nav>
