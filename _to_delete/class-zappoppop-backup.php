<?php
/**
 * ZapPopPop Database Backup and Restore Engine
 * Self-contained isolated handler.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ZapPopPop_Backup {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'register_admin_menu'], 30);
        add_action('admin_post_zappoppop_export_db', [__CLASS__, 'handle_export_db']);
        add_action('admin_post_zappoppop_restore_db', [__CLASS__, 'handle_restore_db']);
    }

    public static function register_admin_menu() {
        add_submenu_page(
            'zappoppop',
            __('Database Backup & Restore', 'zappoppop'),
            __('DB Backup / Restore', 'zappoppop'),
            'manage_options',
            'zappoppop-db-backup',
            [__CLASS__, 'render_backup_page']
        );
    }

    private static function get_target_tables() {
        global $wpdb;
        $prefix = $wpdb->prefix . 'zappoppop_';
        $results = /* phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching */ $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'zappoppop_' ) . '%' ) );
        return !empty($results) ? $results : [$wpdb->prefix . 'zappoppop_items'];
    }

    public static function handle_export_db() {
        if (!current_user_can('manage_options')) {
            wp_die( esc_html__( 'Unauthorized action', "zappoppop" ) );
        }
        check_admin_referer('zappoppop_export_db_nonce');

        global $wpdb;
        $tables = self::get_target_tables();
        $backup = [
            'generator'  => 'ZapPopPop Database Backup Engine',
            'version'    => get_option('zappoppop_db_version', '1.0.0'),
            'created_at' => current_time('mysql'),
            'tables'     => [],
            'options'    => [
                'zappoppop_settings'   => get_option('zappoppop_settings', []),
                'zappoppop_db_version' => get_option('zappoppop_db_version', '1.0.0'),
            ]
        ];

        foreach ($tables as $table) {
            $short_name = str_replace($wpdb->prefix, '', $table);
            $rows = /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching */ $wpdb->get_results("SELECT * FROM `{$table}`", ARRAY_A);
            $backup['tables'][$short_name] = $rows ?: [];
        }

        $filename = 'zappoppop-backup-' . gmdate('Y-m-d-His') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo wp_json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function handle_restore_db() {
        if (!current_user_can('manage_options')) {
            wp_die( esc_html__( 'Unauthorized action', "zappoppop" ) );
        }
        check_admin_referer('zappoppop_restore_db_nonce');

        $redirect_url = admin_url('admin.php?page=zappoppop-db-backup');

        $tmp_file = isset($_FILES['backup_file']['tmp_name']) ? sanitize_text_field(wp_unslash($_FILES['backup_file']['tmp_name'])) : '';
        $up_error = isset($_FILES['backup_file']['error']) ? (int) $_FILES['backup_file']['error'] : UPLOAD_ERR_NO_FILE;

        if ($tmp_file === '' || $up_error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp_file)) {
            wp_safe_redirect( add_query_arg('error', 'no_file', $redirect_url) ); exit;
        }

        /* phpcs:ignore WordPress.WP.AlternativeFunctions -- reads a local plugin or upload temp file, not a remote URL */ $content = file_get_contents($tmp_file);
        $data = json_decode($content, true);

        if (!$data || !isset($data['tables']) || !is_array($data['tables'])) {
            wp_safe_redirect( add_query_arg('error', 'invalid_format', $redirect_url) ); exit;
            exit;
        }

        global $wpdb;

        // Restore Options
        if (!empty($data['options']) && is_array($data['options'])) {
            self::restore_options($data['options']); /* ZAPPOPPOP_P34_RESTORE */
        }

        // Restore Tables
        foreach ($data['tables'] as $short_name => $rows) {
            if (strpos($short_name, 'zappoppop_') !== 0) {
                continue;
            }
            $table_name = $wpdb->prefix . $short_name;
            $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
            if (!$table_exists) {
                continue;
            }

            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->query("TRUNCATE TABLE `{$table_name}`");
            $columns = self::table_columns($table_name);
            if (!empty($rows) && is_array($rows)) {
                foreach ($rows as $row) {
                    $clean = self::clean_row($short_name, $row, $columns);
                    if ($clean) {
                        $wpdb->insert($table_name, $clean);
                    }
                }
            }
        }

        wp_safe_redirect( add_query_arg('status', 'restored', $redirect_url) ); exit;
        exit;
    }

    /** Only the options this backup engine exports may be restored, and each value is validated first. */
    private static function restore_options($options) {
        if (isset($options['zappoppop_settings']) && is_array($options['zappoppop_settings']) && class_exists('ZapPopPop_Admin_Settings')) {
            $existing = get_option('zappoppop_settings', []);
            $incoming = $options['zappoppop_settings'];
            $incoming['cookie_epoch'] = is_array($existing) && isset($existing['cookie_epoch']) ? (int) $existing['cookie_epoch'] : (int) get_option('zappoppop_cookie_epoch', 1);
            update_option('zappoppop_settings', ZapPopPop_Admin_Settings::sanitize_settings($incoming));
        }
        if (isset($options['zappoppop_db_version']) && is_string($options['zappoppop_db_version']) && preg_match('/^[0-9]+(\.[0-9]+){0,3}$/', $options['zappoppop_db_version'])) {
            update_option('zappoppop_db_version', $options['zappoppop_db_version']);
        }
    }

    /** Real column names of a table, so a crafted backup cannot name other columns. */
    private static function table_columns($table_name) {
        global $wpdb;
        $cols = /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table name is built from $wpdb->prefix and was checked with SHOW TABLES */ $wpdb->get_col("SHOW COLUMNS FROM `{$table_name}`", 0);
        return is_array($cols) ? $cols : [];
    }

    /** Keeps known columns with scalar values; popup definitions go through the popup sanitiser. */
    private static function clean_row($short_name, $row, $columns) {
        if (!is_array($row) || !$columns) {
            return [];
        }
        if (!class_exists('ZapPopPop_Sanitizer')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
        }
        $out = [];
        foreach ($row as $col => $val) {
            if (!is_string($col) || !in_array($col, $columns, true)) {
                continue;
            }
            if ($val === null) {
                $out[$col] = null;
            } elseif (is_bool($val) || is_int($val) || is_float($val)) {
                $out[$col] = (int) $val;
            } elseif (is_string($val)) {
                $out[$col] = sanitize_textarea_field($val);
            }
        }
        if (substr($short_name, -6) === '_items') {
            if (isset($row['data']) && is_string($row['data'])) {
                $obj = json_decode($row['data']);
                if (!is_object($obj) && !is_array($obj)) {
                    return [];
                }
                $enc = wp_json_encode(ZapPopPop_Sanitizer::anim_payload(ZapPopPop_Sanitizer::popup_payload($obj)));
                if (!is_string($enc) || $enc === '') {
                    return [];
                }
                $out['data'] = $enc;
            }
            if (isset($out['status']) && !in_array($out['status'], ['publish', 'draft', 'trash'], true)) {
                $out['status'] = 'draft';
            }
            if (isset($out['uid'])) {
                $out['uid'] = sanitize_key($out['uid']);
            }
        }
        return $out;
    }

    public static function render_backup_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $tables = self::get_target_tables();
        $status = sanitize_text_field(wp_unslash($_GET['status'] ?? ''));
        $error  = sanitize_text_field(wp_unslash($_GET['error'] ?? ''));
        ?>
        <div class="wrap" style="max-width: 900px;">
            <h1><?php esc_html_e('ZapPopPop Database Backup & Restore', 'zappoppop'); ?></h1>
            <p><?php esc_html_e('Create a standalone snapshot of all ZapPopPop database tables and options, or restore a prior backup.', 'zappoppop'); ?></p>

            <?php if ($status === 'restored'): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong><?php esc_html_e('Database restored successfully! All items, popups, and settings have been restored.', 'zappoppop'); ?></strong></p>
                </div>
            <?php elseif ($error): ?>
                <div class="notice notice-error is-dismissible">
                    <p><strong><?php esc_html_e('Restore failed: Please verify the backup file format.', 'zappoppop'); ?></strong></p>
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                <div style="background: #fff; padding: 24px; border: 1px solid #ccd0d4; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                    <h2><?php esc_html_e('1. Export Database', 'zappoppop'); ?></h2>
                    <p><?php esc_html_e('Generates a clean JSON file containing all data from the following tables:', 'zappoppop'); ?></p>
                    <ul style="list-style: disc; margin-left: 20px; color: #555;">
                        <?php foreach ($tables as$tbl): ?>
                            <li><code><?php echo esc_html($tbl); ?></code></li>
                        <?php endforeach; ?>
                        <li><code>wp_options (zappoppop_*)</code></li>
                    </ul>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top: 20px;">
                        <input type="hidden" name="action" value="zappoppop_export_db">
                        <?php wp_nonce_field('zappoppop_export_db_nonce'); ?>
                        <button type="submit" class="button button-primary button-hero">
                            <?php esc_html_e('Download DB Backup (.json)', 'zappoppop'); ?>
                        </button>
                    </form>
                </div>

                <div style="background: #fff; padding: 24px; border: 1px solid #ccd0d4; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                    <h2><?php esc_html_e('2. Restore Database', 'zappoppop'); ?></h2>
                    <p style="color: #d63638;"><strong><?php esc_html_e('Warning:', 'zappoppop'); ?></strong> <?php esc_html_e('Restoring will replace the current ZapPopPop database contents with the uploaded snapshot. WordPress posts and users remain untouched.', 'zappoppop'); ?></p>
                    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('Are you sure you want to restore? Current ZapPopPop database records will be overwritten.');" style="margin-top: 20px;">
                        <input type="hidden" name="action" value="zappoppop_restore_db">
                        <?php wp_nonce_field('zappoppop_restore_db_nonce'); ?>
                        <div style="margin-bottom: 15px;">
                            <input type="file" name="backup_file" accept=".json" required>
                        </div>
                        <button type="submit" class="button button-secondary button-hero">
                            <?php esc_html_e('Restore from JSON', 'zappoppop'); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}

ZapPopPop_Backup::init();
