<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ZapPopPop_Sanitizer')) {
    require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
}

/** Library > zip export (template.json + images) and drag & drop / file import (.zip or .json). Admin only. */
class ZapPopPop_Ajax_Template_Bundle {
    public function __construct() {
        add_action('wp_ajax_zappoppop_template_export_zip', array($this, 'export_zip'));
        add_action('wp_ajax_zappoppop_template_import_file', array($this, 'import_file'));
        add_action('wp_ajax_zappoppop_template_preview_file', array($this, 'preview_file'));
    }

    private function guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized action.', 'zappoppop')), 403);
        }
        $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'zappoppop_admin_nonce') && !wp_verify_nonce($nonce, 'zappoppop_builder_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'zappoppop')), 403);
        }
    }

    private function find($id) {
        if ($id === '') {
            return null;
        }
        $all = get_option(ZapPopPop_Ajax_Templates::OPT, array());
        if (is_array($all) && isset($all[$id]) && !empty($all[$id]['data'])) {
            return $all[$id];
        }
        if (strpos($id, 'preset-') === 0) {
            $presets = ZapPopPop_Library_Presets::all();
            if (isset($presets[$id]) && !empty($presets[$id]['data'])) {
                return $presets[$id];
            }
        }
        return null;
    }

    public function export_zip() {
        $this->guard();
        if (!ZapPopPop_Template_Bundle::zip_available()) {
            wp_send_json_error(array('code' => 'no_zip', 'message' => __('The PHP Zip extension is not available on this server.', 'zappoppop')));
        }
        $id = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $t  = $this->find($id);
        if (!$t) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        if (!empty($t['no_download'])) {
            wp_send_json_error(array('message' => __('Download is disabled for this template.', 'zappoppop')), 403);
        }
        $data = json_decode((string) $t['data']);
        if (!is_object($data)) {
            wp_send_json_error(array('message' => __('Template data is damaged.', 'zappoppop')));
        }
        $meta = array(
            'title'       => isset($t['title']) ? (string) $t['title'] : '',
            'description' => isset($t['description']) ? (string) $t['description'] : '',
            'category'    => (isset($t['category']) && $t['category'] !== '') ? (string) $t['category'] : 'custom',
            'image'       => isset($t['image']) ? (string) $t['image'] : '',
            'download'    => false, // exported template.json hides the Download button by default when placed in library-presets/
            'version'     => '1.0.0',          /* ZPP_STORE_READY: the catalog builder reads these two */
            'added'       => gmdate('Y-m-d'),
            'requires'    => ZapPopPop_Template_Bundle::requires($data), /* ZPP_REQUIRES */
        );
        $b    = ZapPopPop_Template_Bundle::bundle($meta, $data);
        $slug = substr(sanitize_title($meta['title']), 0, 60);
        if ($slug === '') {
            $slug = 'template';
        }
        $tmp = ZapPopPop_Template_Bundle::build_zip($slug, $b['meta'], $b['data'], $b['files']);
        if (is_wp_error($tmp)) {
            wp_send_json_error(array('code' => $tmp->get_error_code(), 'message' => $tmp->get_error_message()));
        }

        while (ob_get_level() > 0) {
            /* phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- no output buffer may be active */ @ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $slug . '-zappoppop-template.zip"');
        header('Content-Length: ' . filesize($tmp));
        header('X-Zappoppop-Missing: ' . (int) $b['missing']);
        header('X-Zappoppop-Images: ' . count($b['files']));
        /* phpcs:ignore WordPress.WP.AlternativeFunctions -- reads a local plugin or upload temp file, not a remote URL */ readfile($tmp);
        wp_delete_file($tmp);
        exit;
    }

    public function preview_file() {
        $this->guard();
        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            wp_send_json_error(array('message' => __('No file received.', 'zappoppop')));
        }
        $f = ZapPopPop_Sanitizer::uploaded_file('file');
        if (!isset($f['error'], $f['tmp_name'], $f['name']) || (int) $f['error'] !== 0) {
            wp_send_json_error(array('message' => __('The upload failed or the file is larger than the server allows.', 'zappoppop')));
        }
        if (!is_uploaded_file($f['tmp_name']) || filesize($f['tmp_name']) > ZapPopPop_Template_Bundle::MAX_ZIP) {
            wp_send_json_error(array('message' => __('The file is invalid or too large (max 60 MB).', 'zappoppop')));
        }
        $res = ZapPopPop_Template_Preview::build($f['tmp_name'], sanitize_file_name(wp_unslash($f['name'])));
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }
        wp_send_json_success($res);
    }

    public function import_file() {
        $this->guard();
        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            wp_send_json_error(array('message' => __('No file received.', 'zappoppop')));
        }
        $f = ZapPopPop_Sanitizer::uploaded_file('file');
        if (!isset($f['error'], $f['tmp_name'], $f['name']) || (int) $f['error'] !== 0) {
            wp_send_json_error(array('message' => __('The upload failed or the file is larger than the server allows.', 'zappoppop')));
        }
        if (!is_uploaded_file($f['tmp_name']) || filesize($f['tmp_name']) > ZapPopPop_Template_Bundle::MAX_ZIP) {
            wp_send_json_error(array('message' => __('The file is invalid or too large (max 60 MB).', 'zappoppop')));
        }
        $res = ZapPopPop_Template_Bundle::import($f['tmp_name'], sanitize_file_name(wp_unslash($f['name'])));
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }
        $msg = sprintf(
            /* translators: 1: template title, 2: number of images */
            _n('Imported "%1$s" with %2$d image.', 'Imported "%1$s" with %2$d images.', (int) $res['images'], 'zappoppop'),
            $res['title'],
            (int) $res['images']
        );
        if (!empty($res['skipped'])) {
            $msg .= ' ' . sprintf(/* translators: %d: number of skipped images. */ _n('%d image was skipped (invalid or too large).', '%d images were skipped (invalid or too large).', (int) $res['skipped'], 'zappoppop'), (int) $res['skipped']);
        }
        $res['message'] = $msg;
        wp_send_json_success($res);
    }
}
