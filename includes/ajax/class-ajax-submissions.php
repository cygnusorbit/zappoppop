<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ZapPopPop_Sanitizer')) {
    require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
}

class ZapPopPop_Ajax_Submissions {
    public function __construct() {
        add_action('wp_ajax_zappoppop_export_submissions_csv', [$this, 'export_submissions_csv']);
        add_action('wp_ajax_zappoppop_delete_submission', [$this, 'delete_submission']);
        add_action('wp_ajax_zappoppop_anonymize_submission', [$this, 'anonymize_submission']);
        add_action('wp_ajax_zappoppop_save_table_options', [$this, 'save_table_options']);
        add_action('wp_ajax_zappoppop_get_popup_fields', [$this, 'get_popup_fields']);
        add_action('wp_ajax_zappoppop_assign_sub_labels', [$this, 'assign_sub_labels']);
        add_action('wp_ajax_zappoppop_mark_submission_read', [$this, 'mark_submission_read']);
        add_action('wp_ajax_zappoppop_mark_submission_unread', [$this, 'mark_submission_unread']);
        add_action('wp_ajax_zappoppop_resend_notification', [$this, 'resend_notification']);
    }

    public function save_table_options() {
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'zappoppop')], 403);
        }

        $uid = isset($_POST['popup_uid']) ? sanitize_text_field(wp_unslash($_POST['popup_uid'])) : '';
        $key = ($uid !== '') ? $uid : '_default';
        $raw = ZapPopPop_Sanitizer::request_json('config');
        if (!is_array($raw)) {
            wp_send_json_error(['message' => __('Invalid payload.', 'zappoppop')]);
        }

        // Whitelist: labels
        $labels = [];
        if (!empty($raw['labels']) && is_array($raw['labels'])) {
            foreach (array_slice($raw['labels'], 0, 30) as $l) {
                $id   = isset($l['id']) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $l['id']) : '';
                $name = isset($l['name']) ? mb_substr(sanitize_text_field((string) $l['name']), 0, 40) : '';
                $col  = isset($l['color']) ? sanitize_hex_color((string) $l['color']) : '';
                if ($id === '' || $name === '') {
                    continue;
                }
                $labels[] = ['id' => $id, 'name' => $name, 'color' => $col ? $col : '#f0c330'];
            }
        }

        // Whitelist: columns
        $builtin = ['date', 'popup', 'email', 'country', 'status'];
        $columns = [];
        if (!empty($raw['columns']) && is_array($raw['columns'])) {
            foreach (array_slice($raw['columns'], 0, 40) as $c) {
                $c = sanitize_text_field((string) $c);
                if (in_array($c, $builtin, true) || preg_match('/^field:[A-Za-z0-9_\-\. ]{1,64}$/', $c)) {
                    if (!in_array($c, $columns, true)) {
                        $columns[] = $c;
                    }
                }
            }
        }
        if (empty($columns)) {
            $columns = ['date', 'email', 'popup'];
        }

        $per_page = isset($raw['per_page']) ? intval($raw['per_page']) : 10;
        $per_page = ($per_page <= 0) ? 10 : ($per_page > 25 ? 30 : ($per_page > 15 ? 20 : 10)); // whitelist: 10 / 20 / 30

        $all = get_option('zappoppop_sub_table_options', []);
        if (!is_array($all)) {
            $all = [];
        }
        $all[$key] = ['labels' => $labels, 'columns' => $columns, 'per_page' => $per_page];
        update_option('zappoppop_sub_table_options', $all, false);

        wp_send_json_success(['saved' => $key]);
    }


    public function get_popup_fields() {
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'zappoppop')], 403);
        }
        $uid = isset($_POST['popup_uid']) ? sanitize_text_field(wp_unslash($_POST['popup_uid'])) : '';
        global $wpdb;
        $t = $wpdb->prefix . 'zappoppop_items';
        $out = [];
        if ($uid !== '') {
            /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is built from $wpdb->prefix and every value is prepared */ $raw = $wpdb->get_var($wpdb->prepare("SELECT data FROM {$t} WHERE uid = %s", $uid));
            $out = $this->extract_form_fields($raw ? json_decode($raw, true) : null);
        } else {
            $seen = [];
            /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is built from $wpdb->prefix and the query takes no user input */ foreach ((array) $wpdb->get_results("SELECT data FROM {$t}") as $r) {
                foreach ($this->extract_form_fields($r->data ? json_decode($r->data, true) : null) as $id => $lbl) {
                    $lc = strtolower($lbl);
                    if (isset($seen[$lc])) {
                        continue;   // same label across popups = one column
                    }
                    $seen[$lc] = true;
                    $out[$id] = $lbl;
                }
            }
        }
        wp_send_json_success(['fields' => empty($out) ? new stdClass() : $out]);
    }

    private function extract_form_fields($cfg) {
        $out = [];
        if (!is_array($cfg)) {
            return $out;
        }
        $types = ['text', 'textfield', 'email', 'number', 'phone', 'textarea', 'select', 'dropdown', 'checkbox', 'checkboxes',
            'radio', 'radios', 'checkboxgroup', 'multiselect', 'imageselect', 'tile', 'date', 'time', 'upload', 'file', 'password', 'rating', 'slider', 'signature'];
        $cvs = isset($cfg['canvases']) ? $cfg['canvases'] : (isset($cfg['screens']) ? $cfg['screens'] : []);
        if (empty($cvs) && !empty($cfg['elements']) && is_array($cfg['elements'])) {
            $cvs = [$cfg['elements']];
        }
        if (!is_array($cvs)) {
            return $out;
        }
        foreach ($cvs as $cv) {
            $els = (is_array($cv) && isset($cv['elements']) && is_array($cv['elements'])) ? $cv['elements'] : $cv;
            if (!is_array($els)) {
                continue;
            }
            foreach ($els as $el) {
                if (!is_array($el) || empty($el['type'])) {
                    continue;
                }
                $type = strtolower(trim((string) $el['type']));
                if (!in_array($type, $types, true)) {
                    continue;
                }
                if (isset($el['saveToDb']) && ($el['saveToDb'] === false || $el['saveToDb'] === 'false' || $el['saveToDb'] === 0 || $el['saveToDb'] === '0')) {
                    continue;
                }
                $key = '';
                foreach (['fieldName', 'token', 'field_name', 'fieldId'] as $p) {
                    if (!empty($el[$p])) {
                        $key = sanitize_key((string) $el[$p]);
                        if ($key !== '') {
                            break;
                        }
                    }
                }
                if ($key === '') {
                    $key = sanitize_key($type);
                }
                if ($key === '' || isset($out['field:' . $key]) || !preg_match('/^[A-Za-z0-9_\\-\\. ]{1,64}$/', $key)) {
                    continue;
                }
                $lbl = '';
                foreach (['name', 'label_text', 'label', 'placeholder'] as $p) {
                    if (!empty($el[$p]) && is_string($el[$p])) {
                        $lbl = trim(wp_strip_all_tags($el[$p]));
                        if ($lbl !== '') {
                            break;
                        }
                    }
                }
                if ($lbl === '') {
                    $lbl = ucwords(str_replace(['_', '-'], ' ', $key));
                }
                $out['field:' . $key] = mb_substr($lbl, 0, 60);
            }
        }
        return $out;
    }

    public function assign_sub_labels() {
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false )
            || ( isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'zappoppop_nonce' ) )
            || ( isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'zappoppop_admin' ) );
        if ( ! $zappoppop_verified ) {
            if ( wp_doing_ajax() ) {
                wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            }
            wp_die( esc_html__( 'Invalid security token.', 'zappoppop' ), 403 );
        }

        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'zappoppop')], 403);
        }

        $ids   = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', wp_unslash($_POST['ids'])) : [];
        $label = isset($_POST['label_id']) ? preg_replace('/[^A-Za-z0-9_\-]/', '', sanitize_text_field(wp_unslash($_POST['label_id']))) : '';
        $mode  = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'add';
        if (!in_array($mode, ['add', 'remove', 'clear'], true)) {
            $mode = 'add';
        }
        $ids   = array_slice(array_filter($ids), 0, 500);
        if (empty($ids) || ($mode !== 'clear' && $label === '')) {
            wp_send_json_error(['message' => __('Nothing to update.', 'zappoppop')]);
        }

        $map = get_option('zappoppop_sub_label_map', []);
        if (!is_array($map)) {
            $map = [];
        }
        foreach ($ids as $id) {
            if ($mode === 'clear') {
                unset($map[$id]);
            } elseif ($mode === 'remove') {
                $cur = isset($map[$id]) && is_array($map[$id]) ? $map[$id] : [];
                $cur = array_values(array_diff($cur, [$label]));
                if (empty($cur)) {
                    unset($map[$id]);
                } else {
                    $map[$id] = $cur;
                }
            } else {
                $cur = isset($map[$id]) && is_array($map[$id]) ? $map[$id] : [];
                if (!in_array($label, $cur, true)) {
                    $cur[] = $label;
                }
                $map[$id] = $cur;
            }
        }
        update_option('zappoppop_sub_label_map', $map, false);
        wp_send_json_success(['updated' => count($ids)]);
    }

    private function verify_nonce() {
        $n = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        if (!wp_verify_nonce($n, 'zappoppop_builder_nonce') && !wp_verify_nonce($n, 'zappoppop_admin_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'zappoppop')], 403);
        }
    }

    public function export_submissions_csv() {
        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        global $wpdb;
        $rows = $wpdb->get_results("SELECT s.id, i.title as popup_title, s.email, s.country_code, s.status, s.fields_data, s.created_at 
            FROM {$wpdb->prefix}zappoppop_submissions s LEFT JOIN {$wpdb->prefix}zappoppop_items i ON s.popup_uid = i.uid ORDER BY s.id DESC", ARRAY_A);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=zappoppop-submissions-' . gmdate('Y-m-d') . '.csv');
        /* ZAPPOPPOP_P18_CSV: no stream handle; every line is built by csv_line() and echoed */
        echo $this->csv_line(['ID', 'Popup', 'Email', 'Country', 'Status', __('Form Fields', 'zappoppop'), 'Date']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, every field is quoted by csv_line()
        foreach ($rows as $row) {
            echo $this->csv_line([$row['id'], $row['popup_title'], $row['email'], $row['country_code'], ucfirst($row['status']), $row['fields_data'], $row['created_at']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, every field is quoted by csv_line()
        }
        exit;
    }

    /** One CSV row (same quoting rules as fputcsv), ending in a newline. */
    private function csv_line(array $fields) {
        $cells = [];
        foreach ($fields as $v) {
            $v = (string) $v;
            /* ZAPPOPPOP_P24_CSV_FORMULA: neutralise spreadsheet formulas (=, +, -, @) in exported cells */
            if ($v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) { $v = "'" . $v; }
            if ($v !== '' && (preg_match('/["\r\n\t ]/', $v) || strpos($v, ',') !== false || strpos($v, '\\') !== false)) {
                $v = '"' . str_replace('"', '""', $v) . '"';
            }
            $cells[] = $v;
        }
        return implode(',', $cells) . "\n";
    }

    public function mark_submission_read() {
        $n = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($n, 'zappoppop_builder_nonce') && !wp_verify_nonce($n, 'zappoppop_admin_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'zappoppop')], 403);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')], 403);
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id > 0) {
            global $wpdb;
            $wpdb->update($wpdb->prefix . 'zappoppop_submissions', ['is_read' => 1], ['id' => $id], ['%d'], ['%d']);
        }
        wp_send_json_success(['id' => $id]);
    }

    public function mark_submission_unread() {
        $n = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($n, 'zappoppop_builder_nonce') && !wp_verify_nonce($n, 'zappoppop_admin_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'zappoppop')], 403);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')], 403);
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(['message' => __('Invalid submission.', 'zappoppop')]);
        }
        global $wpdb;
        $ok = $wpdb->update($wpdb->prefix . 'zappoppop_submissions', ['is_read' => 0], ['id' => $id], ['%d'], ['%d']);
        if ($ok === false) {
            wp_send_json_error(['message' => __('Database error while saving.', 'zappoppop')]);
        }
        wp_send_json_success(['id' => $id]);
    }

    public function delete_submission() {
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')]);
        }
        global $wpdb;
        $wpdb->delete($wpdb->prefix . 'zappoppop_submissions', ['id' => isset($_POST['id']) ? intval($_POST['id']) : 0]);
        wp_send_json_success(['message' => __('Record permanently deleted.', 'zappoppop')]);
    }

    public function anonymize_submission() {
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->verify_nonce();
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')]);
        }
        $id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0;
        global $wpdb;
        $wpdb->update($wpdb->prefix . 'zappoppop_submissions', ['email' => 'anonymized_' . $id . '@privacy.local', 'fields_data' => wp_json_encode(['gdpr' => 'anonymized'])], ['id' => $id]);
        wp_send_json_success(['message' => __('PII anonymized.', 'zappoppop')]);
    }

    /** Resend notification emails for one stored lead: target = all | admin | user. */
    public function resend_notification() {
        $n = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($n, 'zappoppop_builder_nonce') && !wp_verify_nonce($n, 'zappoppop_admin_nonce')) {
            wp_send_json_error(['message' => __('Security verification failed.', 'zappoppop')], 403);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')], 403);
        }
        $id     = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $target = isset($_POST['target']) ? sanitize_key(wp_unslash($_POST['target'])) : 'all';
        if (!in_array($target, ['all', 'admin', 'user'], true)) {
            $target = 'all';
        }
        global $wpdb;
        $sub = $id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}zappoppop_submissions WHERE id = %d", $id), ARRAY_A) : null;
        if (!$sub) {
            wp_send_json_error(['message' => __('Submission not found.', 'zappoppop')], 404);
        }
        $item = $wpdb->get_row($wpdb->prepare("SELECT title, data FROM {$wpdb->prefix}zappoppop_items WHERE uid = %s", $sub['popup_uid']), ARRAY_A);
        if (!$item) {
            wp_send_json_error(['message' => __('The popup of this submission no longer exists.', 'zappoppop')], 404);
        }
        $config = json_decode($item['data'], true);
        $config = is_array($config) ? $config : [];
        $fields = json_decode($sub['fields_data'], true);
        require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-field-aliases.php'; /* ZPP_FIELD_ID_NAME */
        $fields = ZapPopPop_Field_Aliases::apply(is_array($fields) ? $fields : [], $sub['popup_uid']);
        $fields = ZapPopPop_Submission_Context::strip($fields); /* ZAPPOPPOP_SUBMISSION_CONTEXT: not form data */
        $email  = (string) $sub['email'];
        $country = (string) $sub['country_code'];
        $anon   = (strpos($email, 'anonymized_') === 0);

        $sent_admin = 0;
        $sent_user  = 0;

        if ($target === 'all' || $target === 'admin') {
            if (!class_exists('ZapPopPop_Notifications')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-notifications.php'; }
            $sent_admin = (int) ZapPopPop_Notifications::dispatch('*', $sub['popup_uid'], $item['title'], $config, $email, $fields, $id, $country);
        }

        if (($target === 'all' || $target === 'user') && !$anon && is_email($email)) {
            if (ZapPopPop_Module_Bridge::resend_user_email($sub, $config, $email, $fields, $id)) { $sent_user++; }
        }

        $total = $sent_admin + $sent_user;
        if ($total < 1) {
            $msg = ($target === 'user')
                ? __('No user email is set up for this popup (enable Autoresponder or Double opt-in), or the address is unavailable.', 'zappoppop')
                : (ZapPopPop_Notifications::module_active() /* ZAPPOPPOP_RESEND_MODULE */
                ? __('Nothing was sent. Check that the popup has an enabled notification whose conditions match.', 'zappoppop')
                : __('Nothing was sent because the Notifications module is turned off in Settings > Modules.', 'zappoppop'));
            wp_send_json_error(['message' => $msg]);
        }
        /* translators: 1: admin emails sent, 2: user emails sent */
        wp_send_json_success(['message' => sprintf(__('Notification resent (admin: %1$d, user: %2$d).', 'zappoppop'), $sent_admin, $sent_user)]);
    }
}
