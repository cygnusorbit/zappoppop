<?php
/* ZPP_FIELD_ID_NAME: submissions saved under a field's earlier ID are read under its current ID. */
if (!defined('ABSPATH')) { exit; }

class ZapPopPop_Field_Aliases {
    private static $cache = [];

    public static function apply($fields, $popup_uid) {
        if (!is_array($fields)) {
            return $fields;
        }
        foreach (self::map((string) $popup_uid) as $current => $old_ids) {
            foreach (array_reverse($old_ids) as $old) {
                foreach ([$old, 'fields' . $old, 'fields_' . $old] as $key) {
                    if (!isset($fields[$key])) {
                        continue;
                    }
                    if (!isset($fields[$current]) || $fields[$current] === '') {
                        $fields[$current] = $fields[$key];
                        unset($fields[$key]);
                    }
                }
            }
        }
        return $fields;
    }

    private static function map($uid) {
        if (isset(self::$cache[$uid])) {
            return self::$cache[$uid];
        }
        global $wpdb;
        $raw = $wpdb->get_var($wpdb->prepare("SELECT data FROM {$wpdb->prefix}zappoppop_items WHERE uid = %s", $uid)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $map = [];
        self::collect($raw ? json_decode($raw, true) : null, $map);
        self::$cache[$uid] = $map;
        return $map;
    }

    private static function collect($node, &$map) {
        if (!is_array($node)) {
            return;
        }
        if (!empty($node['fieldAliases']) && is_array($node['fieldAliases']) && !empty($node['fieldName'])) {
            $map[sanitize_key($node['fieldName'])] = array_map('sanitize_key', $node['fieldAliases']);
        }
        foreach ($node as $child) {
            self::collect($child, $map);
        }
    }
}
