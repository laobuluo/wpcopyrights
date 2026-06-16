<?php
/**
 * One-off helper: compile .po to .mo using WordPress POMO.
 * Run from site root: php wp-content/plugins/wpcopyrights/languages/compile-mo.php
 */

$wp_load = dirname(__DIR__, 4) . '/wp-load.php';
if (!is_file($wp_load)) {
    fwrite(STDERR, "wp-load.php not found at {$wp_load}\n");
    exit(1);
}

require $wp_load;
require_once ABSPATH . 'wp-includes/pomo/po.php';
require_once ABSPATH . 'wp-includes/pomo/mo.php';

$dir = __DIR__;
foreach (array('zh_CN', 'zh_TW', 'en_US') as $locale) {
    $po_file = $dir . '/wpcopyrights-' . $locale . '.po';
    $mo_file = $dir . '/wpcopyrights-' . $locale . '.mo';

    $po = new PO();
    if (!$po->import_from_file($po_file)) {
        fwrite(STDERR, "Failed to import: {$po_file}\n");
        exit(1);
    }

    $mo = new MO();
    $mo->entries = $po->entries;
    $mo->headers   = $po->headers;
    if (!$mo->export_to_file($mo_file)) {
        fwrite(STDERR, "Failed to export: {$mo_file}\n");
        exit(1);
    }

    echo "Compiled {$mo_file}\n";
}
