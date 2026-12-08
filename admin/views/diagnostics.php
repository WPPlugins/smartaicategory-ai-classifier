<?php
declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap smart_ai_category_classifier-wrap">
    <?php
    if (class_exists('smart_ai_category_classifier_Admin_Diagnostics')) {
        smart_ai_category_classifier_Admin_Diagnostics::render_page();
    }
    ?>
</div>