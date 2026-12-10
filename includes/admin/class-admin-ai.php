<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * "AI & MCP" admin page: let a connected AI assistant (MCP) or a pasted AI spec create draft popups.
 * Core, free. Pro may add a built-in generator through the zappoppop_ai_page_sections action.
 */
class ZapPopPop_Admin_Ai {
    const PAGE  = 'zappoppop-ai';
    const NONCE = 'zappoppop_ai';

    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_menu', array($this, 'register_menu'), 99);
        add_filter('zappoppop_bar_links', array($this, 'bar_link'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue'), 20);
        add_action('wp_ajax_zappoppop_ai_toggle', array($this, 'ajax_toggle'));
        add_action('wp_ajax_zappoppop_ai_spec', array($this, 'ajax_spec'));
        add_action('wp_ajax_zappoppop_ai_platform_save', array($this, 'ajax_platform')); /* ZPP_AI_PROV */
        add_action('wp_ajax_zappoppop_ai_dismiss_pro', array($this, 'ajax_dismiss_pro')); /* ZPP_AI_PRO_LABEL */
        add_action('zappoppop_library_ai_slot', array($this, 'render_library_hint')); /* ZPP_AI_LIB */
        add_action('admin_enqueue_scripts', array($this, 'enqueue_library'));
    }

    public function register_settings() {
        register_setting('zappoppop_ai', ZapPopPop_Ai_Spec::OPT_ACCESS, array(
            'type' => 'boolean', 'default' => 1, 'sanitize_callback' => array('ZapPopPop_Ai_Spec', 'sanitize_access'), 'show_in_rest' => false,
        ));
        register_setting('zappoppop_ai', ZapPopPop_Ai_Spec::OPT_STATS, array(
            'type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Spec', 'sanitize_stats'), 'show_in_rest' => false,
        ));
        register_setting('zappoppop_ai', ZapPopPop_Ai_Providers::OPT_PLATFORM, array('type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Providers', 'sanitize_settings'), 'show_in_rest' => false)); /* ZPP_AI_PROV_REG */
        register_setting('zappoppop_ai', ZapPopPop_Ai_Providers::OPT_KEYS, array('type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Providers', 'sanitize_keys'), 'show_in_rest' => false));
    }

    public function register_menu() {
        add_submenu_page('zappoppop-dashboard', __('AI & MCP', 'zappoppop'), __('AI & MCP', 'zappoppop'), 'manage_options', self::PAGE, array($this, 'render'));
    }

    public function bar_link($links) {
        $out = array();
        foreach ((array) $links as $l) {
            $out[] = $l;
            if (isset($l[0]) && $l[0] === 'zappoppop-theme') {
                $out[] = array(self::PAGE, __('AI & MCP', 'zappoppop'), 'zpp-ico-robot');
            }
        }
        return $out;
    }

    public function render() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'zappoppop'));
        }
        include ZAPPOPPOP_PATH . 'templates/ai-view.php';
    }

    /* ------------------------------------------------------------------ data for the view */
    /* ZPP_AI_CLIENTS / ZPP_AI_GUIDE: setup guides per AI client. Filter zappoppop_ai_clients lets add-ons add more.
       Row = label, badge, hint, methods[ label, tag, blocks[ label, code ], steps[] ]. The older shape (label, hint, blocks) still works. */
    public static function clients($url, $login, $prompt = '') {
        $url   = (string) $url;
        $login = (string) $login;
        $pkg   = '@automattic/mcp-wordpress-remote@latest';
        $env   = array('WP_API_URL' => $url, 'WP_API_USERNAME' => $login, 'WP_API_PASSWORD' => 'YOUR_APPLICATION_PASSWORD');
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES;
        $std   = array('command' => 'npx', 'args' => array('-y', $pkg), 'env' => $env);
        $q = function ($v) { return preg_match('/^[A-Za-z0-9_.:\/@=-]+$/', $v) ? $v : "'" . str_replace("'", "'\\''", $v) . "'"; };
        $cli_env = '';
        $toml_env = array();
        foreach ($env as $k => $v) {
            $cli_env .= ' --env ' . $k . '=' . $q($v);
            $toml_env[] = $k . ' = ' . wp_json_encode($v, JSON_UNESCAPED_SLASHES);
        }
        $mcp_json   = wp_json_encode(array('mcpServers' => array('zappoppop' => $std)), $flags);
        $vsc_json   = wp_json_encode(array('servers' => array('zappoppop' => array_merge(array('type' => 'stdio'), $std))), $flags);
        $json_label = __('MCP server JSON', 'zappoppop');
        $cmd_label  = __('Command', 'zappoppop');
        /* HTTP Basic header built by the shell, so nobody has to base64 by hand (macOS / Linux). */
        $b64   = '$(printf \'%s\' ' . $q($login . ':YOUR_APPLICATION_PASSWORD') . ' | base64 | tr -d \'\\n\')';
        $auth  = '"Authorization: Basic ' . $b64 . '"';
        $cc_http  = 'claude mcp add --transport http zappoppop ' . $url . ' --header ' . $auth;
        $gem_http = 'gemini mcp add --transport http -H ' . $auth . ' zappoppop ' . $url;
        $cc_proxy = 'claude mcp add zappoppop' . $cli_env . ' -- npx -y ' . $pkg;
        $cc_wpcli = 'claude mcp add zappoppop -- wp mcp-adapter serve --user=' . $q($login) . ' --server=mcp-adapter-default-server --path=' . $q(untrailingslashit(ABSPATH));
        $cx_cmd   = 'codex mcp add zappoppop' . $cli_env . ' -- npx -y ' . $pkg;
        $cx_toml  = "[mcp_servers.zappoppop]\ncommand = \"npx\"\nargs = [\"-y\", \"" . $pkg . "\"]\nenv = { " . implode(', ', $toml_env) . ' }';

        $b = function ($label, $code) { return array('label' => $label, 'code' => $code); };
        $m = function ($label, $tag, $blocks, $steps) { return array('label' => $label, 'tag' => $tag, 'blocks' => $blocks, 'steps' => $steps); };
        $s_pw   = __('Create an application password: Users > Profile > Application Passwords (the button above opens it). Copy it once, WordPress will not show it again.', 'zappoppop');
        $s_put  = __('Put the password where the text says YOUR_APPLICATION_PASSWORD.', 'zappoppop');
        $s_ok   = __('Ask the assistant to call zappoppop/get-spec-guide. If it answers with the popup guide, you are connected.', 'zappoppop');
        $s_mcp  = __('Run /mcp in Claude Code and check that zappoppop shows as connected.', 'zappoppop');
        $s_node = __('Needs Node.js on this computer.', 'zappoppop');

        $list = array(
            'claude-code' => array('label' => __('Claude Code', 'zappoppop'), 'badge' => __('CLI', 'zappoppop'),
                'hint' => __('Add the server from your terminal, then ask Claude to use it.', 'zappoppop'),
                'methods' => array(
                    $m(__('Direct HTTP', 'zappoppop'), __('Recommended', 'zappoppop'), array($b($cmd_label, $cc_http)), array(
                        $s_pw,
                        __('Copy the command, replace YOUR_APPLICATION_PASSWORD, and run it in your terminal (macOS or Linux; on Windows use the Node proxy tab).', 'zappoppop'),
                        $s_mcp, $s_ok)),
                    $m(__('Node proxy', 'zappoppop'), '', array($b($cmd_label, $cc_proxy)), array($s_pw, $s_put . ' ' . $s_node, __('Run the command in your terminal. It works on every operating system.', 'zappoppop'), $s_mcp, $s_ok)),
                    $m(__('WP-CLI (same computer)', 'zappoppop'), '', array($b($cmd_label, $cc_wpcli)), array(
                        __('Use this when Claude Code runs on the same computer as the site and WP-CLI is installed. No application password is needed.', 'zappoppop'),
                        __('It does not work for sites that run in Docker (for example wp-env). Use Direct HTTP there.', 'zappoppop'),
                        __('Run the command in your terminal.', 'zappoppop'), $s_mcp, $s_ok)),
                )),
            'cursor' => array('label' => __('Cursor', 'zappoppop'), 'badge' => __('Editor', 'zappoppop'),
                'hint' => __('Add the server to Cursor\'s MCP file, then ask the agent to use it.', 'zappoppop'),
                'methods' => array($m(__('Node proxy', 'zappoppop'), '', array($b($json_label, $mcp_json)), array(
                    $s_pw,
                    __('Open ~/.cursor/mcp.json (all projects) or .cursor/mcp.json (one project). Create the file if it does not exist.', 'zappoppop'),
                    __('Paste the JSON. If the file already has an "mcpServers" object, add only the "zappoppop" entry inside it.', 'zappoppop') . ' ' . $s_put . ' ' . $s_node,
                    __('Open the MCP section of Cursor\'s settings and check that zappoppop is enabled.', 'zappoppop'), $s_ok))),
            ),
            'vscode' => array('label' => __('VS Code (Copilot)', 'zappoppop'), 'badge' => __('Editor', 'zappoppop'),
                'hint' => __('VS Code uses a "servers" key, not "mcpServers".', 'zappoppop'),
                'methods' => array($m(__('Node proxy', 'zappoppop'), '', array($b($json_label, $vsc_json)), array(
                    $s_pw,
                    __('Create .vscode/mcp.json in your project and paste the JSON. If the file exists, add only the "zappoppop" entry inside "servers".', 'zappoppop') . ' ' . $s_put . ' ' . $s_node,
                    __('Open the Command Palette, run MCP: List Servers, choose zappoppop and start it.', 'zappoppop'),
                    __('Open Copilot Chat in Agent mode, then:', 'zappoppop') . ' ' . $s_ok))),
            ),
            'claude-desktop' => array('label' => __('Claude Desktop & JSON clients', 'zappoppop'), 'badge' => __('JSON', 'zappoppop'),
                'hint' => __('Works for Claude Desktop and for other clients that read an "mcpServers" object.', 'zappoppop'),
                'methods' => array($m(__('Node proxy', 'zappoppop'), '', array($b($json_label, $mcp_json)), array(
                    $s_pw,
                    __('In Claude Desktop open Settings > Developer > Edit Config. That opens claude_desktop_config.json. Other clients: check their documentation for the file location.', 'zappoppop'),
                    __('Paste the JSON. If the file already has an "mcpServers" object, add only the "zappoppop" entry inside it.', 'zappoppop') . ' ' . $s_put . ' ' . $s_node,
                    __('Save the file and restart the app.', 'zappoppop'), $s_ok))),
            ),
            'codex' => array('label' => __('Codex (OpenAI)', 'zappoppop'), 'badge' => __('CLI', 'zappoppop'),
                'hint' => __('Add the server with one command, or edit the config file. Codex uses TOML, not JSON.', 'zappoppop'),
                'methods' => array(
                    $m(__('Command', 'zappoppop'), __('Recommended', 'zappoppop'), array($b($cmd_label, $cx_cmd)), array($s_pw, $s_put . ' ' . $s_node, __('Run the command in your terminal.', 'zappoppop'), $s_ok)),
                    $m(__('config.toml', 'zappoppop'), '', array($b(__('config.toml', 'zappoppop'), $cx_toml)), array($s_pw, __('Open ~/.codex/config.toml and add the block.', 'zappoppop') . ' ' . $s_put, __('Restart Codex.', 'zappoppop'), $s_ok)),
                )),
            'gemini-cli' => array('label' => __('Gemini CLI', 'zappoppop'), 'badge' => __('CLI', 'zappoppop'),
                'hint' => __('Add the server from your terminal, or edit the settings file.', 'zappoppop'),
                'methods' => array(
                    $m(__('Direct HTTP', 'zappoppop'), __('Recommended', 'zappoppop'), array($b($cmd_label, $gem_http)), array($s_pw, __('Copy the command, replace YOUR_APPLICATION_PASSWORD, and run it in your terminal (macOS or Linux; on Windows use the settings.json tab).', 'zappoppop'), __('Run gemini mcp list and check that zappoppop is listed.', 'zappoppop'), $s_ok)),
                    $m(__('settings.json', 'zappoppop'), '', array($b($json_label, $mcp_json)), array($s_pw, __('Open ~/.gemini/settings.json and paste the JSON. If the file already has an "mcpServers" object, add only the "zappoppop" entry inside it.', 'zappoppop') . ' ' . $s_put . ' ' . $s_node, __('Restart Gemini CLI.', 'zappoppop'), $s_ok)),
                )),
            'setup-prompt' => array('label' => __('Ask your AI to set it up', 'zappoppop'), 'badge' => __('Prompt', 'zappoppop'),
                'hint' => __('For agents that can edit their own configuration (Claude Code, Cursor agent, Codex and similar).', 'zappoppop'),
                'methods' => array($m('', '', array($b(__('Prompt', 'zappoppop'), "Add an MCP server named zappoppop for my WordPress site.\nServer URL: " . $url . "\nIt uses HTTP Basic authentication with my WordPress username " . $login . " and an application password that I will give you when you ask. Never write the password into a file that is committed to git.\nIf you cannot connect over HTTP directly, use the Node proxy " . $pkg . " with WP_API_URL, WP_API_USERNAME and WP_API_PASSWORD.\nWhen it is connected, call zappoppop/get-spec-guide to confirm, then tell me what you can do with it.")), array(
                    $s_pw,
                    __('Copy the prompt and paste it into your assistant.', 'zappoppop'),
                    __('Give it the application password when it asks, and approve the configuration change.', 'zappoppop'),
                    __('Wait for it to confirm the connection.', 'zappoppop')))),
            ),
            'prompt' => array('label' => __('Starter prompt', 'zappoppop'), 'badge' => __('Prompt', 'zappoppop'),
                'hint' => __('Use this once your assistant is connected.', 'zappoppop'),
                'methods' => array($m('', '', array($b(__('Prompt', 'zappoppop'), (string) $prompt)), array(
                    __('Copy the prompt and paste it into your connected assistant.', 'zappoppop'),
                    __('Finish the sentence with the popup you want, for example: a 300x600 sneaker drop popup with a countdown and an email field.', 'zappoppop'),
                    __('The assistant validates the design and creates an inactive draft. Open it from the Popups list.', 'zappoppop')))),
            ),
            'cloud' => array('label' => __('Claude web & ChatGPT', 'zappoppop'), 'badge' => __('Not yet', 'zappoppop'),
                'hint' => __('Cloud chat apps cannot connect to ZapPopPop yet.', 'zappoppop'),
                'methods' => array($m('', '', array(), array(
                    __('Claude on the web and ChatGPT connect to a public HTTPS server with OAuth sign-in. ZapPopPop connects with application passwords, so these apps cannot connect yet.', 'zappoppop'),
                    __('Use Claude Code, Claude Desktop, Cursor, VS Code, Codex or Gemini CLI from this list.', 'zappoppop'),
                    __('Any chat app works without a connection: open the Paste a spec tab, copy the AI brief, and paste the JSON the assistant writes.', 'zappoppop')))),
            ),
        );
        $list = apply_filters('zappoppop_ai_clients', $list, array('url' => $url, 'login' => $login));
        $out = array();
        foreach ((array) $list as $slug => $row) {
            $slug = sanitize_key($slug);
            if ($slug === '' || !is_array($row) || empty($row['label'])) { continue; }
            $methods_in = (isset($row['methods']) && is_array($row['methods']))
                ? $row['methods']
                : array(array('label' => '', 'tag' => '', 'blocks' => isset($row['blocks']) ? $row['blocks'] : array(), 'steps' => isset($row['steps']) ? $row['steps'] : array()));
            $methods = array();
            foreach ($methods_in as $mm) {
                if (!is_array($mm)) { continue; }
                $blocks = array();
                foreach ((array) (isset($mm['blocks']) ? $mm['blocks'] : array()) as $bb) {
                    if (is_array($bb) && isset($bb['code']) && is_string($bb['code'])) { $blocks[] = array('label' => sanitize_text_field(isset($bb['label']) ? (string) $bb['label'] : ''), 'code' => $bb['code']); }
                }
                $steps = array();
                foreach ((array) (isset($mm['steps']) ? $mm['steps'] : array()) as $st) {
                    if (is_string($st) && trim($st) !== '') { $steps[] = sanitize_text_field($st); }
                }
                if ($blocks || $steps) {
                    $methods[] = array('label' => sanitize_text_field(isset($mm['label']) ? (string) $mm['label'] : ''), 'tag' => sanitize_text_field(isset($mm['tag']) ? (string) $mm['tag'] : ''), 'blocks' => $blocks, 'steps' => $steps);
                }
            }
            if ($methods) {
                $out[$slug] = array('label' => sanitize_text_field((string) $row['label']), 'badge' => isset($row['badge']) ? sanitize_text_field((string) $row['badge']) : '', 'hint' => isset($row['hint']) ? sanitize_text_field((string) $row['hint']) : '', 'methods' => $methods);
            }
        }
        return $out;
    }

    /* ZPP_AI_GUIDE: the current user's application passwords (name, created, last used). Read only; WordPress owns the data. */
    public static function connections() {
        $out = array('available' => false, 'items' => array());
        $uid = get_current_user_id();
        if (!$uid || !class_exists('WP_Application_Passwords') || !function_exists('wp_is_application_passwords_available_for_user') || !wp_is_application_passwords_available_for_user($uid)) {
            return $out;
        }
        $out['available'] = true;
        foreach (array_slice((array) WP_Application_Passwords::get_user_application_passwords($uid), 0, 20) as $row) {
            if (!is_array($row)) { continue; }
            $out['items'][] = array(
                'name'      => sanitize_text_field(isset($row['name']) ? (string) $row['name'] : ''),
                'created'   => isset($row['created']) ? (int) $row['created'] : 0,
                'last_used' => !empty($row['last_used']) ? (int) $row['last_used'] : 0,
            );
        }
        return $out;
    }

    /** True for localhost / .local / .test sites: cloud assistants and web chat apps cannot reach them. */
    public static function is_local_site() {
        $h = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        return in_array($h, array('localhost', '127.0.0.1', '::1', '[::1]'), true) || (bool) preg_match('/\.(local|test|localhost)$/', $h);
    }

    public static function mcp_url() {
        return rest_url('mcp/mcp-adapter-default-server');
    }

    public static function adapter_present() {
        return class_exists('WP\\MCP\\Core\\McpAdapter');
    }

    public static function registered_abilities() {
        if (!function_exists('wp_get_abilities')) { return 0; }
        $n = 0;
        foreach ((array) wp_get_abilities() as $a) {
            $name = is_object($a) && method_exists($a, 'get_name') ? $a->get_name() : '';
            if ($name !== '' && strpos($name, 'zappoppop/') === 0) { $n++; }
        }
        return $n;
    }

    /* ZPP_AI_LIB_METHODS: Popups Library > "Generate with AI" slot (Pro supplies the real card; core shows a dismissible PRO hint). */
    public function render_library_hint() {
        if (!current_user_can('manage_options') || ZapPopPop_Pro_API::is_active() || get_user_meta(get_current_user_id(), 'zappoppop_ai_pro_hint', true)) { return; }
        ?>
        <div class="zpp-ai-slot-card zpp-ai-pro-hint" id="zpp-ai-pro-hint">
            <button type="button" class="zpp-ai-pro-dismiss" id="zpp-ai-pro-dismiss" aria-label="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>" title="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>"><span class="dashicons dashicons-no-alt"></span></button>
            <h3><?php esc_html_e('Generate with AI', 'zappoppop'); ?> <span class="zpp-pro-bullet"><?php esc_html_e('PRO', 'zappoppop'); ?></span></h3>
            <p class="description"><?php esc_html_e('Describe a popup in your own words and let your AI platform design it as a draft, with an automatic layout check. This needs ZapPopPop Pro. Connecting an assistant over MCP and pasting an AI spec stay free.', 'zappoppop'); ?></p>
            <p><a class="button" href="https://zappoppop.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn about ZapPopPop Pro', 'zappoppop'); ?></a>
                <a class="button-link" href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE)); ?>"><?php esc_html_e('AI & MCP settings', 'zappoppop'); ?></a></p>
        </div>
        <?php
    }

    public function enqueue_library($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page slug only
        if ($page !== 'zappoppop-library') { return; }
        $ver = defined('ZAPPOPPOP_VERSION') ? ZAPPOPPOP_VERSION : '1.0';
        if (defined('WP_DEBUG') && WP_DEBUG) { $ver .= '.' . time(); }
        wp_enqueue_style('zappoppop-library-ai-css', ZAPPOPPOP_URL . 'admin/css/library/ai-slot.css', array('zappoppop-library-css'), $ver);
        wp_enqueue_script('zappoppop-library-ai-js', ZAPPOPPOP_URL . 'admin/js/library/library-ai.js', array('jquery'), $ver, true);
        wp_localize_script('zappoppop-library-ai-js', 'zappoppopLibAi', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce(self::NONCE)));
    }

    public function enqueue($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page slug only
        if ($page !== self::PAGE) { return; }
        $ver = defined('ZAPPOPPOP_VERSION') ? ZAPPOPPOP_VERSION : '1.0';
        if (defined('WP_DEBUG') && WP_DEBUG) { $ver .= '.' . time(); }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('zappoppop-dashboard-css', ZAPPOPPOP_URL . 'admin/css/dashboard.css', array(), $ver);
        wp_enqueue_style('zappoppop-overview-css', ZAPPOPPOP_URL . 'admin/css/overview.css', array(), $ver);
        wp_enqueue_style('zappoppop-bar-actions-css', ZAPPOPPOP_URL . 'admin/css/bar-actions.css', array('zappoppop-dashboard-css', 'zappoppop-overview-css'), $ver);
        wp_enqueue_style('zappoppop-ai-css', ZAPPOPPOP_URL . 'admin/css/ai.css', array('zappoppop-bar-actions-css', 'zappoppop-theme-global-css'), $ver);
        wp_enqueue_script('zappoppop-overview-js', ZAPPOPPOP_URL . 'admin/js/overview.js', array('jquery'), $ver, true);
        wp_enqueue_script('zappoppop-ai-js', ZAPPOPPOP_URL . 'admin/js/ai.js', array('jquery'), $ver, true);
        wp_localize_script('zappoppop-ai-js', 'zappoppopAi', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce(self::NONCE),
            'guide'    => ZapPopPop_Ai_Spec::guide(),
            'providers' => ZapPopPop_Ai_Providers::for_js(), /* ZPP_AI_PROV_JS */
            'example'  => wp_json_encode(ZapPopPop_Ai_Spec::example(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'i18n'     => array(
                'copied'   => __('Copied', 'zappoppop'),
                'copyfail' => __('Copy failed. Select the text and copy it manually.', 'zappoppop'),
                'empty'    => __('Paste the AI spec first.', 'zappoppop'),
                'valid'    => __('The spec is valid.', 'zappoppop'),
                'created'  => __('Draft popup created.', 'zappoppop'),
                'open'     => __('Open in builder', 'zappoppop'),
                'saved'    => __('Saved.', 'zappoppop'),
                'error'    => __('Something went wrong. Please try again.', 'zappoppop'),
                'warnings' => __('Warnings', 'zappoppop'),
                /* translators: %s: last characters of the saved API key. */
                'keyEnding' => __('A key ending in %s is saved.', 'zappoppop'), /* ZPP_AI_PROV_I18N */
                /* translators: %s: estimated cost in US dollars. */
                'estCost' => __('About %s per popup (rough estimate: ~4,000 tokens in, ~2,000 out).', 'zappoppop'), /* ZPP_AI_PRICES */
                'recommended' => __('Recommended', 'zappoppop'),
                'noKey'    => __('No key saved yet.', 'zappoppop'),
                'pasteKey' => __('Paste your API key', 'zappoppop'),
            ),
        ));
    }

    /* ------------------------------------------------------------------ AJAX */
    protected function guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized action.', 'zappoppop')), 403);
        }
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'zappoppop')), 403);
        }
    }

    public function ajax_toggle() {
        $this->guard();
        $on = isset($_POST['enabled']) ? ZapPopPop_Ai_Spec::sanitize_access(sanitize_text_field(wp_unslash($_POST['enabled']))) : 0;
        update_option(ZapPopPop_Ai_Spec::OPT_ACCESS, $on);
        wp_send_json_success(array('enabled' => (int) $on));
    }

    public function ajax_spec() {
        $this->guard();
        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'validate';
        $raw  = ZapPopPop_Sanitizer::post_text('spec'); /* ZAPPOPPOP_P47 */
        if (!is_string($raw) || $raw === '') {
            wp_send_json_error(array('message' => __('Paste the AI spec first.', 'zappoppop')));
        }
        $r = ZapPopPop_Ai_Spec::create_draft($raw, $mode !== 'create');
        $zappoppop_errs  = array_map('sanitize_text_field', array_map('strval', (array) $r['errors']));
        $zappoppop_warns = array_map('sanitize_text_field', array_map('strval', (array) $r['warnings']));
        if (!$r['ok']) {
            wp_send_json_error(array('message' => implode(' ', $zappoppop_errs), 'errors' => $zappoppop_errs, 'warnings' => $zappoppop_warns));
        }
        wp_send_json_success(array('warnings' => $zappoppop_warns, 'uid' => $r['uid'], 'edit_url' => esc_url_raw((string) $r['edit_url'])));
    }

    /* ZPP_AI_PROV_AJAX: save platform, model, custom URL and (optionally) the API key. The key is encrypted and never returned. */
    public function ajax_platform() {
        $this->guard();
        $raw = array(
            'provider'     => isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : '',
            'model'        => isset($_POST['model']) ? sanitize_text_field(wp_unslash($_POST['model'])) : '',
            'base_url'     => isset($_POST['base_url']) ? trim(esc_url_raw(wp_unslash($_POST['base_url']), array('https', 'http'))) : '',
            'local'        => isset($_POST['local']) ? sanitize_text_field(wp_unslash($_POST['local'])) : '0',
            'max_tokens'   => isset($_POST['max_tokens']) ? absint(wp_unslash($_POST['max_tokens'])) : 0,
            'hourly_limit' => isset($_POST['hourly_limit']) ? absint(wp_unslash($_POST['hourly_limit'])) : 0,
        );
        $all = ZapPopPop_Ai_Providers::all();
        if (!isset($all[$raw['provider']])) {
            wp_send_json_error(array('message' => __('Choose an AI platform first.', 'zappoppop')));
        }
        $s = ZapPopPop_Ai_Providers::sanitize_settings($raw);
        if (!empty($all[$s['provider']]['custom']) && $raw['base_url'] !== '' && $s['base_url'] === '') {
            wp_send_json_error(array('message' => __('The base URL must be https (or http://localhost with Local model on) and must not contain a login, query or fragment.', 'zappoppop')));
        }
        if (!empty($all[$s['provider']]['custom']) && $s['model'] === '') {
            wp_send_json_error(array('message' => __('Enter a model name.', 'zappoppop')));
        }
        $key = isset($_POST['key']) ? trim((string) wp_unslash($_POST['key'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked by ZapPopPop_Ai_Providers::valid_key()
        if (!empty($_POST['clear_key'])) {
            ZapPopPop_Ai_Providers::clear_key($s['provider']);
        } elseif ($key !== '') {
            if (!ZapPopPop_Ai_Providers::crypto_ok()) {
                wp_send_json_error(array('message' => __('This server cannot encrypt keys (PHP sodium is missing).', 'zappoppop')));
            }
            if (!ZapPopPop_Ai_Providers::valid_key($key) || !ZapPopPop_Ai_Providers::save_key($s['provider'], $key)) {
                wp_send_json_error(array('message' => __('That does not look like a valid API key.', 'zappoppop')));
            }
        }
        update_option(ZapPopPop_Ai_Providers::OPT_PLATFORM, $s);
        $ks = ZapPopPop_Ai_Providers::key_state($s['provider']);
        wp_send_json_success(array('settings' => $s, 'has_key' => $ks['has'], 'last4' => $ks['last4']));
    }

    /* ZPP_AI_PRO_LABEL_AJAX: remember (per user) that the Pro hint was dismissed. */
    public function ajax_dismiss_pro() {
        $this->guard();
        update_user_meta(get_current_user_id(), 'zappoppop_ai_pro_hint', 1);
        wp_send_json_success();
    }
}
