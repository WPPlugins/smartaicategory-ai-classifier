<?php
declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap smart_ai_category_classifier-wrap">
    <?php smart_ai_category_classifier_Admin_Weights::render_page(); ?>
</div>
