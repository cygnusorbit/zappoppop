<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}
$ai_on       = ZapPopPop_Ai_Spec::enabled();
$ai_stats    = ZapPopPop_Ai_Spec::stats();
$ai_api      = ZapPopPop_Ai_Abilities::available();
$ai_adapter  = ZapPopPop_Admin_Ai::adapter_present();
$ai_count    = ZapPopPop_Admin_Ai::registered_abilities();
$ai_url      = ZapPopPop_Admin_Ai::mcp_url();
$ai_user     = wp_get_current_user();
$ai_login    = $ai_user && $ai_user->exists() ? $ai_user->user_login : 'your-username';
$ai_https    = is_ssl() || (0 === strpos(home_url(), 'https://'));
$ai_apppw    = admin_url('profile.php#application-passwords-section');
$ai_prompt   = "Connect to the ZapPopPop MCP server. First call zappoppop/get-spec-guide, then zappoppop/list-templates so you do not repeat an existing concept. Design a popup, check it with zappoppop/validate-popup-spec, fix every warning, then create it with zappoppop/create-popup-draft. Brief: ";
$ai_clients  = ZapPopPop_Admin_Ai::clients($ai_url, $ai_login, $ai_prompt); /* ZPP_AI_CLIENTS */
$ai_local    = ZapPopPop_Admin_Ai::is_local_site();
$ai_conn     = ZapPopPop_Admin_Ai::connections(); /* ZPP_AI_GUIDE */
$ai_health   = array(
    array(__('Secure connection', 'zappoppop'), $ai_https, $ai_https ? __('Served over HTTPS.', 'zappoppop') : __('This site is served over HTTP. Most AI clients refuse to connect to anything but HTTPS.', 'zappoppop')),
    array(__('Abilities API', 'zappoppop'), $ai_api, $ai_api ? __('Provided by WordPress core.', 'zappoppop') : __('Needs WordPress 6.9 or newer.', 'zappoppop')),
    array(__('MCP adapter', 'zappoppop'), $ai_adapter, $ai_adapter ? __('The WordPress MCP adapter is active.', 'zappoppop') : __('Not detected. Install the WordPress MCP adapter plugin to connect an assistant. The paste option below works without it.', 'zappoppop')),
    array(__('Registered tools', 'zappoppop'), $ai_count > 0, $ai_count > 0 ? sprintf(/* translators: %d: number of tools */ _n('%d ZapPopPop tool is registered.', '%d ZapPopPop tools are registered.', $ai_count, 'zappoppop'), $ai_count) : __('No tools registered yet.', 'zappoppop')),
    array(__('Application passwords', 'zappoppop'), $ai_conn['available'], $ai_conn['available'] ? __('Available. Clients connect with one of your application passwords.', 'zappoppop') : __('Not available. WordPress needs HTTPS (or a local environment) to offer application passwords.', 'zappoppop')),
    array(__('Your capabilities', 'zappoppop'), current_user_can('manage_options'), __('Tools run as the signed-in user and need the manage_options capability.', 'zappoppop')),
);
$bar_title = __('AI & MCP', 'zappoppop');
$bar_icon  = 'zpp-ico-robot';
?>
<div class="wrap zappoppop-dash zappoppop-ai-wrap">
    <h1 class="screen-reader-text"><?php esc_html_e('AI & MCP', 'zappoppop'); ?></h1>
    <?php include ZAPPOPPOP_PATH . 'templates/partials/dash-bar.php'; ?>

    <div class="zappoppop-card-box zpp-ai-master">
        <div class="zpp-ai-master-text">
            <h3><?php esc_html_e('Enable AI access', 'zappoppop'); ?> <span class="zpp-ai-pill <?php echo $ai_on ? 'is-on' : 'is-off'; ?>" id="zpp-ai-pill"><?php echo $ai_on ? esc_html__('Active', 'zappoppop') : esc_html__('Off', 'zappoppop'); ?></span></h3>
            <p><?php esc_html_e('Let AI assistants such as Claude, Codex, Gemini CLI and Cursor design popups for you over the Model Context Protocol, or paste an AI-written spec below. Every action runs as the signed-in user, only creates inactive drafts, and never publishes, deletes or changes settings. Switch this off and every AI request is refused.', 'zappoppop'); ?></p>
        </div>
        <label class="zappoppop-switch-bld" title="<?php esc_attr_e('Enable AI access', 'zappoppop'); ?>">
            <input type="checkbox" id="zpp-ai-enable" <?php checked($ai_on); ?> aria-label="<?php esc_attr_e('Enable AI access', 'zappoppop'); ?>">
            <span class="trk"></span>
        </label>
    </div>

    <div class="zpp-ai-stats">
        <div class="zappoppop-card-box"><span class="zpp-ai-stat-k"><?php esc_html_e('Server status', 'zappoppop'); ?></span><strong id="zpp-ai-status"><?php echo $ai_on ? esc_html__('Active', 'zappoppop') : esc_html__('Off', 'zappoppop'); ?></strong></div>
        <div class="zappoppop-card-box"><span class="zpp-ai-stat-k"><?php esc_html_e('Registered tools', 'zappoppop'); ?></span><strong><?php echo (int) $ai_count; ?></strong></div>
        <div class="zappoppop-card-box"><span class="zpp-ai-stat-k"><?php esc_html_e('Drafts created by AI', 'zappoppop'); ?></span><strong><?php echo (int) $ai_stats['created']; ?></strong></div>
        <div class="zappoppop-card-box"><span class="zpp-ai-stat-k"><?php esc_html_e('Last activity', 'zappoppop'); ?></span><strong><?php echo $ai_stats['last'] ? esc_html(human_time_diff($ai_stats['last'], time()) . ' ' . __('ago', 'zappoppop')) : esc_html__('Never', 'zappoppop'); ?></strong></div>
    </div>

    <nav class="zpp-ai-ptabs" role="tablist" aria-label="<?php esc_attr_e('AI & MCP sections', 'zappoppop'); ?>"><?php /* ZPP_AI_TABS */ ?>
        <button type="button" class="zpp-ai-ptab is-active" role="tab" id="zpp-ai-ptab-platform" aria-controls="zpp-ai-ppane-platform" aria-selected="true" data-zpp-ptab="platform"><?php esc_html_e('AI Platform', 'zappoppop'); ?></button>
        <button type="button" class="zpp-ai-ptab" role="tab" id="zpp-ai-ptab-mcp" aria-controls="zpp-ai-ppane-mcp" aria-selected="false" data-zpp-ptab="mcp"><?php esc_html_e('MCP', 'zappoppop'); ?></button>
        <button type="button" class="zpp-ai-ptab" role="tab" id="zpp-ai-ptab-paste" aria-controls="zpp-ai-ppane-paste" aria-selected="false" data-zpp-ptab="paste"><?php esc_html_e('Paste a spec', 'zappoppop'); ?></button>
    </nav>

    <div class="zpp-ai-ppane" role="tabpanel" id="zpp-ai-ppane-platform" aria-labelledby="zpp-ai-ptab-platform" data-zpp-ppane="platform">
    <?php
    $ai_plat   = ZapPopPop_Ai_Providers::settings();
    $ai_provs  = ZapPopPop_Ai_Providers::all();
    $ai_cur    = isset($ai_provs[$ai_plat['provider']]) ? $ai_provs[$ai_plat['provider']] : array('custom' => false, 'models' => array(), 'docs' => '');
    $ai_ks     = ZapPopPop_Ai_Providers::key_state($ai_plat['provider']);
    ?>
    <div class="zappoppop-card-box" id="zpp-ai-platform">
        <h3><?php esc_html_e('AI platform & API key', 'zappoppop'); ?></h3>
        <p class="description"><?php esc_html_e('Choose the AI service that writes popups for you. The key is stored encrypted on your site, is never shown again and is billed to your own account. ZapPopPop makes no AI request by itself: this choice is used by Generate with AI (ZapPopPop Pro) and by add-ons that use the zappoppop_ai_providers filter.', 'zappoppop'); ?></p>
        <?php if (!ZapPopPop_Ai_Providers::crypto_ok()) : ?>
            <div class="notice notice-warning inline"><p><?php esc_html_e('This server cannot encrypt keys (the PHP sodium extension is missing), so keys cannot be saved.', 'zappoppop'); ?></p></div>
        <?php endif; ?>
        <div class="zpp-ai-rows">
            <div class="zpp-ai-row">
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('AI platform', 'zappoppop'); ?></strong><span><?php esc_html_e('The model list and key field adapt to your choice.', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field">
                    <select id="zpp-ai-provider">
                        <?php foreach ($ai_provs as $slug => $pr) : ?>
                            <option value="<?php echo esc_attr($slug); ?>" <?php selected($ai_plat['provider'], $slug); ?>><?php echo esc_html($pr['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="zpp-ai-row">
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('API key', 'zappoppop'); ?></strong><span id="zpp-ai-key-help"><a id="zpp-ai-docs" <?php echo !empty($ai_cur['docs']) ? '' : 'hidden'; ?> href="<?php echo esc_url($ai_cur['docs']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get a key from your provider', 'zappoppop'); ?></a></span></div>
                <div class="zpp-ai-row-field">
                    <input type="password" id="zpp-ai-key" autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr($ai_ks['has'] ? '•••• •••• ' . $ai_ks['last4'] : __('Paste your API key', 'zappoppop')); ?>">
                    <p class="zpp-ai-keystate" id="zpp-ai-keystate"><?php echo $ai_ks['has'] ? esc_html(sprintf(/* translators: %s: last 4 characters of the saved key */ __('A key ending in %s is saved.', 'zappoppop'), $ai_ks['last4'])) : esc_html__('No key saved yet.', 'zappoppop'); ?>
                        <button type="button" class="button-link zpp-ai-clearkey" id="zpp-ai-clearkey" <?php echo $ai_ks['has'] ? '' : 'hidden'; ?>><?php esc_html_e('Remove key', 'zappoppop'); ?></button></p>
                </div>
            </div>
            <div class="zpp-ai-row" id="zpp-ai-row-model">
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('Model', 'zappoppop'); ?></strong><span><?php esc_html_e('Prices are USD per 1M tokens (input / output). They are estimates, so check your provider for current rates. Usage is billed to your own key.', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field">
                    <select id="zpp-ai-model" <?php echo !empty($ai_cur['custom']) ? 'hidden' : ''; ?>>
                        <?php foreach ((array) $ai_cur['models'] as $mid => $mlabel) : ?>
                            <option value="<?php echo esc_attr($mid); ?>" <?php selected($ai_plat['model'], $mid); ?>><?php echo esc_html(ZapPopPop_Ai_Providers::option_label($ai_cur, $mid)); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" id="zpp-ai-model-text" value="<?php echo esc_attr($ai_plat['model']); ?>" placeholder="<?php echo esc_attr__('Model name, e.g. llama-3.1-70b', 'zappoppop'); ?>" <?php echo !empty($ai_cur['custom']) ? '' : 'hidden'; ?>>
                    <p class="zpp-ai-cost" id="zpp-ai-cost" hidden><span id="zpp-ai-cost-text"></span> <a id="zpp-ai-pricing" href="#" target="_blank" rel="noopener noreferrer" hidden><?php esc_html_e('Pricing page', 'zappoppop'); ?></a><span class="zpp-ai-cost-note" id="zpp-ai-cost-note"></span></p>
                </div>
            </div>
            <div class="zpp-ai-row zpp-ai-custom" <?php echo !empty($ai_cur['custom']) ? '' : 'hidden'; ?>>
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('Base URL', 'zappoppop'); ?></strong><span><?php esc_html_e('Any OpenAI-compatible service (DeepSeek, Groq, Mistral, OpenRouter, Ollama...). Must be https.', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field"><input type="url" id="zpp-ai-base" value="<?php echo esc_attr($ai_plat['base_url']); ?>" placeholder="https://api.example.com/v1"></div>
            </div>
            <div class="zpp-ai-row zpp-ai-custom" <?php echo !empty($ai_cur['custom']) ? '' : 'hidden'; ?>>
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('Local model', 'zappoppop'); ?></strong><span><?php esc_html_e('Allow http://localhost (Ollama, LM Studio). The key becomes optional.', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field">
                    <label class="zappoppop-switch-bld" title="<?php esc_attr_e('Local model', 'zappoppop'); ?>">
                        <input type="checkbox" id="zpp-ai-local" <?php checked(!empty($ai_plat['local'])); ?> aria-label="<?php esc_attr_e('Local model', 'zappoppop'); ?>">
                        <span class="trk"></span>
                    </label>
                </div>
            </div>
            <div class="zpp-ai-row">
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('Maximum tokens per popup', 'zappoppop'); ?></strong><span><?php esc_html_e('Caps the length of each AI reply (256 to 8000).', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field"><input type="number" id="zpp-ai-maxtokens" min="256" max="8000" step="100" value="<?php echo (int) $ai_plat['max_tokens']; ?>"></div>
            </div>
            <div class="zpp-ai-row">
                <div class="zpp-ai-row-label"><strong><?php esc_html_e('Requests per hour', 'zappoppop'); ?></strong><span><?php esc_html_e('Limit per user, so a loop can never run up your bill (1 to 120).', 'zappoppop'); ?></span></div>
                <div class="zpp-ai-row-field"><input type="number" id="zpp-ai-hourly" min="1" max="120" step="1" value="<?php echo (int) $ai_plat['hourly_limit']; ?>"></div>
            </div>
        </div>
        <p class="zpp-ai-save"><button type="button" class="button button-primary" id="zpp-ai-platform-save"><?php esc_html_e('Save', 'zappoppop'); ?></button> <span id="zpp-ai-platform-msg" aria-live="polite"></span></p>
    </div>

    <p class="zpp-ai-libnote"><?php /* ZPP_AI_LIB_NOTE */ /* translators: %s: URL of the Popups Library page */ echo wp_kses(sprintf(__('Want a popup written for you from a short brief? <a href="%s">Generate with AI</a> is on the Popups Library page (ZapPopPop Pro).', 'zappoppop'), esc_url(admin_url('admin.php?page=zappoppop-library'))), array('a' => array('href' => array()))); ?></p>
    </div>

    <div class="zpp-ai-ppane" role="tabpanel" id="zpp-ai-ppane-mcp" aria-labelledby="zpp-ai-ptab-mcp" data-zpp-ppane="mcp" hidden>
    <div class="zappoppop-card-box zpp-ai-guide" id="zpp-ai-guide"><?php /* ZPP_AI_GUIDE */ ?>
        <div class="zpp-ai-guide-head">
            <div>
                <h3><?php esc_html_e('Add ZapPopPop to your client', 'zappoppop'); ?></h3>
                <p class="description"><?php esc_html_e('Pick your assistant below. Each guide has the exact command or file to copy. Assistants connect through the WordPress MCP adapter with an application password and act as you.', 'zappoppop'); ?></p>
            </div>
            <a class="button" href="<?php echo esc_url($ai_apppw); ?>"><?php esc_html_e('Create an application password', 'zappoppop'); ?></a>
        </div>
        <?php if ($ai_local) : ?>
            <p class="zpp-ai-localnote"><?php esc_html_e('This site is on a local address. Apps on this computer (Claude Code, Cursor, VS Code, Codex, Gemini CLI) can connect to it; cloud assistants and web chat apps cannot reach it.', 'zappoppop'); ?></p>
        <?php endif; ?>
        <div class="zpp-ai-guide-body">
            <div class="zpp-ai-tl" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e('AI tools', 'zappoppop'); ?>">
                <span class="zpp-ai-tl-h"><?php esc_html_e('Pick your tool', 'zappoppop'); ?></span>
                <?php $ai_first = true; foreach ($ai_clients as $ai_slug => $ai_c) : ?>
                    <button type="button" class="zpp-ai-tl-item<?php echo $ai_first ? ' is-active' : ''; ?>" role="tab" id="zpp-ai-tl-<?php echo esc_attr($ai_slug); ?>" aria-controls="zpp-ai-tp-<?php echo esc_attr($ai_slug); ?>" aria-selected="<?php echo $ai_first ? 'true' : 'false'; ?>" data-zpp-tool="<?php echo esc_attr($ai_slug); ?>">
                        <span class="zpp-ai-tl-name"><?php echo esc_html($ai_c['label']); ?></span>
                        <?php if ($ai_c['badge'] !== '') : ?><span class="zpp-ai-badge"><?php echo esc_html($ai_c['badge']); ?></span><?php endif; ?>
                    </button>
                <?php $ai_first = false; endforeach; ?>
            </div>
            <div class="zpp-ai-tdetail">
                <?php $ai_first = true; foreach ($ai_clients as $ai_slug => $ai_c) : ?>
                    <div class="zpp-ai-tpane<?php echo $ai_first ? ' is-active' : ''; ?>" role="tabpanel" id="zpp-ai-tp-<?php echo esc_attr($ai_slug); ?>" aria-labelledby="zpp-ai-tl-<?php echo esc_attr($ai_slug); ?>" data-zpp-tpane="<?php echo esc_attr($ai_slug); ?>">
                        <div class="zpp-ai-tpane-head">
                            <h4><?php echo esc_html($ai_c['label']); ?></h4>
                            <?php if ($ai_c['badge'] !== '') : ?><span class="zpp-ai-badge"><?php echo esc_html($ai_c['badge']); ?></span><?php endif; ?>
                        </div>
                        <?php if ($ai_c['hint'] !== '') : ?><p class="description"><?php echo esc_html($ai_c['hint']); ?></p><?php endif; ?>
                        <?php if (count($ai_c['methods']) > 1) : ?>
                            <div class="zpp-ai-mtabs" role="tablist" aria-label="<?php esc_attr_e('Connection method', 'zappoppop'); ?>">
                                <?php foreach ($ai_c['methods'] as $ai_mi => $ai_m) : ?>
                                    <button type="button" class="zpp-ai-mtab<?php echo 0 === $ai_mi ? ' is-active' : ''; ?>" role="tab" aria-selected="<?php echo 0 === $ai_mi ? 'true' : 'false'; ?>" data-zpp-method="<?php echo (int) $ai_mi; ?>"><?php echo esc_html($ai_m['label']); ?><?php if ($ai_m['tag'] !== '') : ?> <small><?php echo esc_html($ai_m['tag']); ?></small><?php endif; ?></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($ai_c['methods'] as $ai_mi => $ai_m) : ?>
                            <div class="zpp-ai-mpane<?php echo 0 === $ai_mi ? ' is-active' : ''; ?>" data-zpp-mpane="<?php echo (int) $ai_mi; ?>">
                                <?php foreach ($ai_m['blocks'] as $ai_bi => $ai_b) : $ai_id = 'zpp-ai-code-' . $ai_slug . '-' . $ai_mi . '-' . $ai_bi; ?>
                                    <?php if ($ai_b['label'] !== '') : ?><span class="zpp-ai-label"><?php echo esc_html($ai_b['label']); ?></span><?php endif; ?>
                                    <div class="zpp-ai-codewrap">
                                        <pre class="zpp-ai-code" id="<?php echo esc_attr($ai_id); ?>"><?php echo esc_html($ai_b['code']); ?></pre>
                                        <button type="button" class="button" data-zpp-copy="#<?php echo esc_attr($ai_id); ?>"><?php esc_html_e('Copy', 'zappoppop'); ?></button>
                                    </div>
                                <?php endforeach; ?>
                                <?php if ($ai_m['steps']) : ?>
                                    <span class="zpp-ai-label"><?php esc_html_e('How to', 'zappoppop'); ?></span>
                                    <ol class="zpp-ai-steps">
                                        <?php foreach ($ai_m['steps'] as $ai_st) : ?><li><?php echo esc_html($ai_st); ?></li><?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php $ai_first = false; endforeach; ?>
            </div>
        </div>
        <p class="zpp-ai-endpoint"><span class="zpp-ai-label"><?php esc_html_e('Server URL', 'zappoppop'); ?></span> <code id="zpp-ai-url"><?php echo esc_html($ai_url); ?></code> <button type="button" class="button" data-zpp-copy="#zpp-ai-url"><?php esc_html_e('Copy', 'zappoppop'); ?></button></p>
    </div>

    <div class="zappoppop-card-box zpp-ai-conns" id="zpp-ai-conns">
        <div class="zpp-ai-guide-head">
            <div>
                <h3><?php esc_html_e('Connections', 'zappoppop'); ?> <span class="zpp-ai-pill <?php echo $ai_conn['items'] ? 'is-on' : 'is-off'; ?>"><?php echo (int) count($ai_conn['items']); ?></span></h3>
                <p class="description"><?php esc_html_e('Clients that connect with an application password act as you. A recent "last used" time shows that a client is really connected. Revoke a password on your profile page to cut that client off at once.', 'zappoppop'); ?></p>
            </div>
            <a class="button" href="<?php echo esc_url($ai_apppw); ?>"><?php esc_html_e('Manage application passwords', 'zappoppop'); ?></a>
        </div>
        <?php if (!$ai_conn['available']) : ?>
            <p class="zpp-ai-localnote"><?php esc_html_e('Application passwords are not available on this site. WordPress needs HTTPS (or a local environment) and a user who may use them.', 'zappoppop'); ?></p>
        <?php elseif (!$ai_conn['items']) : ?>
            <p class="zpp-ai-empty"><strong><?php esc_html_e('No application passwords yet', 'zappoppop'); ?></strong><span><?php esc_html_e('Create one, add it to a client above, and it appears here.', 'zappoppop'); ?></span></p>
        <?php else : ?>
            <table class="widefat striped zpp-ai-conn-table">
                <thead><tr><th><?php esc_html_e('Name', 'zappoppop'); ?></th><th><?php esc_html_e('Created', 'zappoppop'); ?></th><th><?php esc_html_e('Last used', 'zappoppop'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ($ai_conn['items'] as $ai_cn) : ?>
                        <tr>
                            <td><?php echo esc_html($ai_cn['name'] !== '' ? $ai_cn['name'] : __('(no name)', 'zappoppop')); ?></td>
                            <td><?php echo $ai_cn['created'] ? esc_html(wp_date(get_option('date_format'), $ai_cn['created'])) : '&ndash;'; ?></td>
                            <td><?php echo $ai_cn['last_used'] ? esc_html(human_time_diff($ai_cn['last_used'], time()) . ' ' . __('ago', 'zappoppop')) : esc_html__('Never', 'zappoppop'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="zappoppop-card-box">
        <h3><?php esc_html_e('Connection health', 'zappoppop'); ?></h3>
        <ul class="zpp-ai-health">
            <?php foreach ($ai_health as $hr) : ?>
                <li class="<?php echo $hr[1] ? 'is-ok' : 'is-warn'; ?>"><span class="dashicons <?php echo $hr[1] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span><div><strong><?php echo esc_html($hr[0]); ?></strong><span><?php echo esc_html($hr[2]); ?></span></div></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php do_action('zappoppop_ai_mcp_sections'); /* ZPP_AI_MCP_SECTIONS */ ?>

    </div>

    <div class="zpp-ai-ppane" role="tabpanel" id="zpp-ai-ppane-paste" aria-labelledby="zpp-ai-ptab-paste" data-zpp-ppane="paste" hidden>
    <div class="zappoppop-card-box">
        <h3><?php esc_html_e('No MCP? Use any AI chat', 'zappoppop'); ?></h3>
        <p class="description"><?php esc_html_e('Copy the AI brief into ChatGPT, Claude or any assistant, ask it for a popup, and paste the JSON it returns here. The spec is checked for out-of-bounds layers, text that does not fit and overlapping layers, then saved as an inactive draft.', 'zappoppop'); ?></p>
        <p>
            <button type="button" class="button" id="zpp-ai-copy-brief"><?php esc_html_e('Copy AI brief', 'zappoppop'); ?></button>
            <button type="button" class="button" id="zpp-ai-load-example"><?php esc_html_e('Load example', 'zappoppop'); ?></button>
        </p>
        <textarea id="zpp-ai-spec" rows="12" spellcheck="false" placeholder="<?php echo esc_attr__('Paste the JSON spec from your AI here', 'zappoppop'); ?>"></textarea>
        <p>
            <button type="button" class="button" id="zpp-ai-validate"><?php esc_html_e('Validate', 'zappoppop'); ?></button>
            <button type="button" class="button button-primary" id="zpp-ai-create"><?php esc_html_e('Create draft popup', 'zappoppop'); ?></button>
        </p>
        <div id="zpp-ai-result" class="zpp-ai-result" aria-live="polite"></div>
    </div>
    </div>

    <?php do_action('zappoppop_ai_page_sections'); ?>
</div>
