<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class smart_ai_category_classifier_Local_Rules
{
    public static function classify(
        string $title,
        string $content
    ): ?int {
        $rules = get_option(
            'smart_ai_category_classifier_local_rules',
            []
        );

        if (!is_array($rules)) {
            return null;
        }

        usort(
            $rules,
            static function ($a, $b) {
                return ($b['priority'] ?? 0)
                    <=>
                    ($a['priority'] ?? 0);
            }
        );

        $text = mb_strtolower(
            $title . ' ' . $content
        );

        foreach ($rules as $rule) {

            $keyword = mb_strtolower(
                (string) ($rule['keyword'] ?? '')
            );

            if (
                $keyword !== ''
                && str_contains(
                    $text,
                    $keyword
                )
            ) {
                return absint(
                    $rule['category'] ?? 0
                );
            }
        }

        return null;
    }
}
