<form class="bm-search-form" action="<?= e($formAction) ?>" method="GET" role="search">
    <input type="text" name="s" value="<?= $s ?>" placeholder="<?= __('theme::header.search_placeholder') ?>" aria-label="<?= __('theme::header.search') ?>" autocomplete="off" required>
    <button class="button-mic" type="button" aria-label="<?= __('theme::header.voice') ?>"><?= petstore_icon('mic') ?></button>
    <button type="submit" aria-label="<?= __('theme::header.search') ?>"><?= petstore_icon('search') ?></button>
</form>
