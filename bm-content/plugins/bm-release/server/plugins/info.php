<?php
require __DIR__ . '/../common.php';

$info = bm_cms_info(bm_cms_catalog(), $_GET['slug'] ?? '');
bm_cms_reply($info ?? ['message' => 'Không có plugin này.'], $info ? 200 : 404);
