<?php
if (!defined('ABSPATH')) {
    exit;
}

class ZapPopPop_Ajax_Element_Gamification {

    public static function register() {
        $types = ['rating', 'slider', 'signature', 'progress'];
        foreach ($types as $t) {
            ZapPopPop_Ajax_Element_Registry::register($t, [__CLASS__, 'sanitize_gamification']);
        }
    }

    public static function sanitize_gamification(array $el, array $clean) {
        if (isset($el['ratingVal']))        $clean['ratingVal']        = intval($el['ratingVal']);
        if (isset($el['maxStars']))         $clean['maxStars']         = intval($el['maxStars']);
        if (isset($el['ratingColor']))      $clean['ratingColor']      = ZapPopPop_Color::sanitize($el['ratingColor'], sanitize_text_field($el['ratingColor']));
        if (isset($el['ratingInactiveColor']) && !is_array($el['ratingInactiveColor'])) { $ric = ZapPopPop_Color::sanitize((string) $el['ratingInactiveColor']); if ($ric) { $clean['ratingInactiveColor'] = $ric; } } /* ZAPPOPPOP_RATING */
        if (isset($el['ratingMax']))        $clean['ratingMax']        = (intval($el['ratingMax']) === 10) ? 10 : 5;
        if (isset($el['ratingShape']))      $clean['ratingShape']      = sanitize_key($el['ratingShape']);
        if (isset($el['sliderVal']))        $clean['sliderVal']        = floatval($el['sliderVal']);
        if (isset($el['sliderColor']))      $clean['sliderColor']      = ZapPopPop_Color::sanitize($el['sliderColor'], sanitize_text_field($el['sliderColor']));
        if (isset($el['sigColor']))         $clean['sigColor']         = ZapPopPop_Color::sanitize($el['sigColor'], sanitize_text_field($el['sigColor']));
        if (isset($el['clearLabel']))       $clean['clearLabel']       = sanitize_text_field($el['clearLabel']);
        if (isset($el['progressVal']))      $clean['progressVal']      = intval($el['progressVal']);
        if (isset($el['progressColor']))    $clean['progressColor']    = ZapPopPop_Color::sanitize($el['progressColor'], sanitize_text_field($el['progressColor']));
        return $clean;
    }
}
