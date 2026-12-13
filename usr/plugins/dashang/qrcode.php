<?php
/**
 * dashang for Typecho — 本地二维码生成端点
 * 用法：qrcode.php?url=<urlencoded 的收款链接>
 * 将收款链接（wxp://、alipays://、https:// 等）转为二维码图片输出。
 */
require_once __DIR__ . '/include/phpqrcode.php';

$url = isset($_GET['url']) ? trim((string)$_GET['url']) : '';

if ($url === '' || strlen($url) > 1024) {
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: text/plain; charset=utf-8');
    exit('invalid url');
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
QRcode::png($url, false, QR_ECLEVEL_M, 5, 2);
