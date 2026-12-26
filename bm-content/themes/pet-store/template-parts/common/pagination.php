<?php
/** 
 * Biến bắt buộc: $paginator 
 * @var \Illuminate\Pagination\LengthAwarePaginator $paginator
 */
// dd(get_class($paginator)); // Kết quả phải là: Illuminate\Pagination\LengthAwarePaginator
?>
<?php if ($paginator->hasPages()): ?>
    <ul class="page-numbers">
        <!-- Previous page -->
        <li>
            <?php if ($paginator->onFirstPage()): ?>
                <span class="prev page-numbers disabled">
                    <svg role="img"><use xlink:href="#icon-arrow-prev"></use></svg>
                </span>
            <?php else: ?>
                <a class="prev page-numbers" href="<?= $paginator->previousPageUrl() ?>">
                    <svg role="img"><use xlink:href="#icon-arrow-prev"></use></svg>
                </a>
            <?php endif; ?>
        </li>

        <!-- Page numbers -->
        <?php for ($page = 1; $page <= $paginator->lastPage(); $page++): ?>
            <?php if ($page == $paginator->currentPage()): ?>
                <li><span class="page-numbers current"><?= $page ?></span></li>
            <?php else: ?>
                <li><a class="page-numbers" href="<?= $paginator->url($page) ?>"><?= $page ?></a></li>
            <?php endif; ?>
        <?php endfor; ?>

        <!-- Next page -->
        <li>
            <?php if ($paginator->hasMorePages()): ?>
                <a class="next page-numbers" href="<?= $paginator->nextPageUrl() ?>">
                    <svg role="img"><use xlink:href="#icon-arrow-next"></use></svg>
                </a>
            <?php else: ?>
                <span class="next page-numbers disabled">
                    <svg role="img"><use xlink:href="#icon-arrow-next"></use></svg>
                </span>
            <?php endif; ?>
        </li>
    </ul>
<?php endif; ?>