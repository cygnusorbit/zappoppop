=== ZapPopPop ===
Contributors: wppoppop
Donate link: https://zappoppop.com
Tags: popup, modal, popup builder, optin, lead generation
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.29
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A flexible, modular real-time responsive popup and form builder for WordPress.

== Description ==

ZapPopPop bringing you multi-layering real-time responsive popups or forms visual builder, designed to create responsive, flexible modals and animated overlays background on your site.

= Key Features =
* Visual builder with real-time responsive canvas preview.
* Precise layout scaling across mobile and desktop displays.
* Customizable trigger options (delay, user interaction).
* Fully modular settings and schema architecture.
* GPL-compliant and privacy focused.

== Installation ==

1. Upload the `zappoppop` folder to the `/wp-content/plugins/` directory, or install directly via the WordPress Plugins menu.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to **ZapPopPop** in your admin sidebar to create your first popup.

= Does ZapPopPop work on multisite? =
Yes. Network activate it and every site gets its own tables and settings; new sites are set up automatically and deleting a site removes its ZapPopPop tables. Super admins can set defaults for new sites under Network Admin > ZapPopPop.

== Frequently Asked Questions ==

= Does ZapPopPop track visitors? =
No. ZapPopPop runs locally on your WordPress installation and does not track personal data without configuration.

= Does ZapPopPop add a "Powered by" credit? =
No, not unless you turn it on. The small "Powered by ZapPopPop" badge is optional and is off by default. It can be switched on or off under ZapPopPop > Settings > General, and its link can be turned off while keeping the text.

= How do I change, hide or restart the builder guide? =
Go to ZapPopPop > Settings > Builder. "Show guide" turns the guided tour on or off for everyone, and "Restart tour" replays it for you the next time you open the builder. The "Guide Steps" tab lets you edit, reorder, hide or add steps. Each admin sees the tour once; the ? button in the builder toolbar relaunches it at any time.

= How do I translate ZapPopPop? =
The plugin is fully internationalized (text domain `zappoppop`, domain path `/languages`). Use `languages/zappoppop.pot` as the template, save your `.po`/`.mo` as `wp-content/languages/plugins/zappoppop-{locale}.po/.mo`, then run `wp i18n make-json wp-content/languages/plugins --no-purge` to create the JSON files used by the JavaScript strings.

= Where does ZapPopPop store additional files? =
Only in `wp-content/uploads/` (resolved with `wp_upload_dir()`): imported template images and automatic template preview pictures under `uploads/zappoppop-templates/`. The plugin never writes to its own folder, so updates never remove your data.

= How do I add an extension module? =
Extension modules ship with ZapPopPop or with companion plugins. Open ZapPopPop > Modules and click Install on a module to turn it on. ZapPopPop does not accept uploaded JavaScript, CSS, HTML or PHP files: a module only runs code that is part of a plugin you installed through WordPress.

= What are add-ons? =
Add-ons are separate plugins listed under ZapPopPop > Modules > Add-ons. The Install & Activate button runs WordPress's own plugin installer (the same one as Plugins > Add New) and then WordPress's own activate link, so WordPress itself downloads, verifies, activates and updates the add-on. Nothing is activated unless you click it. Deactivate and Delete are done on WordPress's Plugins screen. ZapPopPop does not download or run anything on its own and sends no data to any server for this.

= Is there a Pro version? =
ZapPopPop is complete and fully functional on its own. Every feature in this plugin works without a license, with no trial period, usage limits or locked options.

A separate, optional paid plugin, ZapPopPop Pro, is sold and distributed from zappoppop.com. It adds extra elements, triggers and templates. It is not hosted on WordPress.org and is not required to use this plugin.

The plugin shows a few small links to the Pro version. The banners can be closed, and a dismissed notice stays hidden for 14 days. They never block any feature.

== External services ==
ZapPopPop makes no outgoing request on its own and loads no scripts from a CDN. Two optional features contact an outside service, and only when you use them. The first is the "Test webhook" button in the admin: when an administrator clicks it, the plugin sends one small JSON ping (an event name, the time and a test message, signed with the secret the administrator typed) to the webhook URL that administrator entered, so the owner of that URL receives that request. Nothing is sent automatically. The second is the YouTube and Vimeo video layer, described below. The AI & MCP page itself makes no outgoing request from this plugin: it only stores your settings and checks AI specs that you paste on your own site. Sending a prompt to an AI provider is done by the separate ZapPopPop Pro add-on, only when an administrator uses it. The fonts (Inter, Roboto, Montserrat, Poppins, Open Sans, Lato, Nunito, Raleway, DM Sans, Work Sans, Source Sans 3, Oswald, Playfair Display, Merriweather) and the Font Awesome icons are bundled with the plugin and are not loaded from a CDN.

**YouTube and Vimeo video layers (optional).** Only when you add a Video layer that uses a YouTube or Vimeo link, the popup shows that provider's player in an iframe. The visitor's browser then contacts the provider (youtube.com or player.vimeo.com), which receives the visitor's IP address and browser details and may set cookies. While you edit such a layer in the builder, the admin screen also requests the video's preview image (img.youtube.com for YouTube). Nothing is sent to these services when no video layer is used, and the plugin sends no other data to them. YouTube: Terms https://www.youtube.com/t/terms - Privacy https://policies.google.com/privacy. Vimeo: Terms https://vimeo.com/terms - Privacy https://vimeo.com/privacy.


== Third-party libraries ==
* Font Awesome Free 6.5.1 - icons CC BY 4.0, fonts SIL OFL 1.1, code MIT - https://fontawesome.com/license/free (bundled in `assets/vendor/fontawesome/`).
* Air Datepicker 3.5.0 - date picker, MIT - https://github.com/t1m0n/air-datepicker (bundled in `public/vendor/air-datepicker.min.js` and `.css`; full source at the link above, licence copy in `public/vendor/LICENSES/`).
* Ion.RangeSlider 2.3.1 - range slider, MIT - https://github.com/IonDen/ion.rangeSlider (bundled in `public/vendor/ion.rangeSlider.min.js` and `.css`; full source at the link above, licence copy in `public/vendor/LICENSES/`).
* jQuery Mask Plugin 1.14.16 - input masks, MIT - https://github.com/igorescobar/jQuery-Mask-Plugin (bundled in `public/vendor/jquery.mask.min.js`; full source at the link above, licence copy in `public/vendor/LICENSES/`).
* html2canvas 1.4.1 - takes the automatic template preview picture in the builder, MIT - https://github.com/niklasvh/html2canvas (bundled in `assets/vendor/html2canvas/html2canvas.min.js`; full source at the link above, licence copy in `assets/vendor/html2canvas/LICENSE.txt`). It runs only in the builder screen, in your own browser, and sends nothing to any server.
* Inter, Roboto, Montserrat, Poppins, Open Sans, Lato, Nunito, Raleway, DM Sans, Work Sans, Source Sans 3, Oswald, Playfair Display and Merriweather - SIL Open Font License 1.1, latin and latin-ext subsets packaged from Fontsource (bundled in `assets/vendor/fonts/`, one licence file per family in `assets/vendor/fonts/LICENSES/`).

== Changelog ==

= 1.0.29 =
* Tweak: ZapPopPop no longer includes step-by-step setup for connecting an outside AI assistant, and no longer shows or asks for application passwords. The AI & MCP page keeps the on/off switch and the paste-a-spec option.
* Tweak: The ZapPopPop AI tools are no longer offered to MCP bridges by core.

= 1.0.28 =
* New: Autopotamus module built in. Send popup sign-ups to your Autopotamus lead list on the same site, with mail lists, field matching, consent and double opt-in. It is off for each popup until you switch it on.
* New: If the separate ZapPopPop - Autopotamus plugin is active, the built-in module steps aside so no sign-up is sent twice.
* Tweak: Added missing Display Triggers labels to the translation list.

= 1.0.27 =
* New: A pink dot marks Popup Settings sections, and Layer Settings blocks and tabs, that differ from their defaults.
* New: Each sign-up now keeps the page it came from, campaign (UTM) values, device, and the consent wording and time. These are stored on your site with the entry.
* New: Developer hooks for add-ons, covering popup saves, popup views and the consent box.
* New: Free add-on modules can be installed without a Pro licence.
* Tweak: Popup Settings section arrows now match the Layer Settings arrows.

= 1.0.26 =
* New: {{admin-name}} and {{admin-email}} merge tags in the email notification tag menu.

= 1.0.25 =
* Fix: In the builder, element settings now follow the order shown in Settings on sites with no saved layer settings.
* Fix: The Field ID updates as you type the layer name, and older IDs ending in six random characters now follow the name when the layer is selected.

= 1.0.24 =
* New: "Show Inline Only (No Popup)" switch in Popup Settings, so an inline popup never opens as a modal on the front end.
* Tweak: A form field's ID now follows its layer name, with two extra characters only when that ID is already taken. Earlier IDs are remembered so older submissions stay in their column.
* Tweak: Installing an add-on from the Extend page now activates it in the same click.
* Fix: The checkboxes on the Submissions screen are aligned with their rows.

= 1.0.23 =
* Fix: Error messages did not appear when a popup form was submitted with a required field left empty.
* Fix: A required Upload field is now checked, and its error message shows under the upload box.
* Fix: The Upload field in Live Preview and on the site now looks the same as in Edit Mode.
* Fix: The Rounded Ends setting of the Divider element shows only a toggle switch.

= 1.0.22 =
* Fix: The search box on the Extend page now filters the Add-ons cards too, and shows a message when no add-on matches.

= 1.0.21 =
* New: Divider element for the builder, with line style, thickness, colour, width and spacing options.
* New: A file chosen in an Upload field now shows a preview (image thumbnail or file-type tile) and is saved with the lead.
* New: Uploaded images show as thumbnails in the lead details window, and clicking one opens it full size.
* Fix: Multi-step popups now save the answers from every step, not only the last one.
* Tweak: The lead details window lists every popup field in popup order, uses the layer name as the label and shows unanswered fields with a dash.
* Tweak: Data that is not a popup field (IP address, browser) is listed under Other Data, and the form values read top to bottom.
* Tweak: Cleaner layout for the Upload field, and the Resend Notification icon follows the button colour.

= 1.0.19 =
* Fix: With Anonymise IP Addresses on, the new-lead notification email now shows the anonymised IP too, not only the stored copy.
* Tweak: The Extend page installs an add-on through WordPress's own installer and leaves Activate, Deactivate and Delete to the Plugins screen.
* Tweak: The readme licence line matches the plugin header (GPL-2.0-or-later).
* Tweak: The WordPress.org package no longer contains archive or script files.
* Tweak: Text quoted from a pasted AI spec in warnings is cleaned, and markup inside the popup overlay settings is filtered when a preview is staged.

= 1.0.18 =
* New: Show On in Display Triggers lets a popup run on the entire site or only on the pages and posts you pick.
* New: Default Display Location under Settings > Performance sets where popups show when a popup has no choice of its own. It starts as Entire Site.
* Tweak: Color pickers in the Popup Settings drawer, including the ones added by Pro modules, all use the same square picker with opacity.
* Tweak: Gradient Color 1 and Color 2 sit side by side, and the gradient bar uses the full drawer width.
* Tweak: The resize handle at the bottom of the Layers Panel is a single line.
* Tweak: Notification merge tag button and menu now use the theme button colours, matching the Pro modules.

= 1.0.17 =
* Initial release of ZapPopPop.
* New: Drag and drop an image into the Save As Template window to set its preview.
* New: Drag the bottom edge of the Layers Panel to make it taller or shorter.
* New: A Generate with AI button next to the canvas + button. It shows a PRO label until ZapPopPop Pro is active.
* Tweak: Check marks on the Theme, Settings, Tools and Network screens and in the Layer Settings drawer are now slide toggles.
* Tweak: AI & MCP now sits directly above Settings in the menu and has a robot icon.
* Tweak: Builder header buttons share one size, hover colour and tooltip.
* New: AI & MCP has step-by-step setup for Claude Code (Direct HTTP, Node proxy or WP-CLI), Cursor, VS Code Copilot, Claude Desktop, Codex and Gemini CLI, a prompt that lets your assistant set itself up, and a connection check for each.
* New: Remove a template from the Popups Library and bring it back with Restore. Templates you imported can be deleted permanently.
* Tweak: A dismissible hint about the Pro template library on the Popups Library page.
* New: Auto Thumbnail. When you save a popup as a template, a preview picture is made for you. Turn it off under Settings > Builder.
* Tweak: Exported templates now carry a version, the date, and a note on whether they need ZapPopPop Pro. Save As Template and the template editor show a hint when the description or category is missing.
* Tweak: The three free templates no longer show a Download button.
* Fix: The Category list in Save As Template shows its dropdown arrow.

= 1.0.16 - 2026-11-29 =
* New: AI & MCP screen. Connect an AI assistant (Claude Code, Claude Desktop, Cursor, VS Code Copilot, Codex, Gemini CLI or any client that reads an "mcpServers" object) with a ready-to-copy configuration for each.
* New: A starter prompt to paste into your connected assistant, and an AI spec check that reports warnings before a draft is created.
* New: The assistant can create and inspect popups. It always creates an inactive draft, with an Open in builder link.
* New: AI platform settings. Your API key is encrypted before it is stored, only its last characters are shown, and the screen shows a rough cost estimate per popup.
* New: A Generate with AI slot on the Popups Library page (shows a PRO label until ZapPopPop Pro is active).
* New: Library categories Business & Services, Fashion & Retail, Festive & Seasonal, Gaming & Esports, Sports & Fitness and Scenes & Fantasy. Deleted templates can be restored.

= 1.0.15 - 2026-11-28 =
* Tweak: The Extend page explains that an activated add-on appears in the builder under Popup Settings.

= 1.0.14 - 2026-11-28 =
* New: Add-ons can be deactivated from the Extend page, with an Activated / Deactivated status. Network-activated add-ons point you to the Network Plugins screen.
* New: Locked previews of Pro features ("Available in ZapPopPop Pro") with an Upgrade to PRO link and a Not now button to dismiss the note.
* Fix: Module loading fixes.

= 1.0.13 - 2026-11-26 =
* Tweak: More languages added and translations updated.
* Tweak: Internal cleanup of unused builder code.

= 1.0.12 - 2026-11-24 =
* New: Every layer has the same grouped settings: Animation, Effect, Background, Typography, Spacing (margin and padding) and Border & Radius, each with a Reset button.
* New: Video layers: Autoplay, Loop Video and Player Controls.
* New: Header and headline layers have a visual text editor (bold, italic, underline, strikethrough, superscript, subscript, link, clear formatting) with an Edit as HTML mode and a WordPress value picker.
* New: Choose the HTML tag of a text layer (DIV, P, SPAN or H1 to H6), set a text transform, and add HTML attributes.
* New: Form field cleaning and validation: Trim Whitespace, Strip Tags, Alpha Only, Digits Only, Lowercase, Required, RFC Email, Equal Match, In Array and No Duplicates.
* New: Layer styling is rebuilt from validated values only (background, box, spacing, typography, blend mode, transforms and filters).
* Tweak: Reset to default state and ribbon ordering in the builder.

= 1.0.11 - 2026-11-23 =
* New: Translation ready, with 23 languages added and a right-to-left stylesheet.
* New: Keyboard shortcut reference with Mac and Windows keys: undo, save, copy, paste, delete, nudge 1px or 10px, Alt+drag to drop a copy, box select, add or remove one layer, pan and zoom.
* Tweak: Canvas names, Field ID and the Reset Content Settings button are shown in the Layer Settings drawer, and canvas layers can be rearranged.

= 1.0.10 - 2026-11-22 =
* New: Builder Theme page with Night Mode, Day Mode and Midnight Glass presets and 20 colour settings: header and toolbar, content and sidebar, accordion titles and bodies, form fields and buttons, text, muted text, icons, hover, active and toggle-on colours, dividers, workspace stage and checkerboard, Save button, canvas guide lines, selected layer, Update button, ribbon, panel glow, edge rings, Layers Panel and stage background image. Every colour has a live RGBA swatch.

= 1.0.09 - 2026-11-22 =
* New: Extend page with add-ons you can install and activate in place, with Get add-on and View on WordPress.org links.
* New: Fonts: bundled fonts, system fonts and custom fonts (one per line, validated). Popup fonts are packaged with the plugin, so no font files are requested from third-party servers.
* New: Text layers: font family, word spacing, text transform, text shadow (colour, position, offset and blur), inline HTML header content, a WordPress value picker, and a link URL with Open in new tab.
* New: Pick a colour from the screen, and a stage zoom control.
* New: File upload fields. Uploaded files are stored in a protected folder inside the uploads folder.
* Tweak: The date picker, range slider and input mask libraries are packaged locally, each with its licence.
* Tweak: Emptying the trash asks for confirmation.
* Security: Uploading a module .zip is no longer supported. Previously uploaded modules are removed with a notice.

= 1.0.08 - 2026-11-21 =
* New: WooCommerce Cart settings: show a popup by cart contents (has items, empty, minimum items, minimum or maximum subtotal, product IDs and categories), right after an item is added to the cart, or on selected product pages.
* New: Free shipping progress with a threshold you set or one detected from WooCommerce.
* New: Dynamic text for cart total, subtotal, number of items, amount left for free shipping and applied coupon code.
* New: Coupons: apply a coupon when the popup opens or when a button is clicked, with a countdown taken from the coupon's real expiry date.
* New: Upsell: offer a product you choose, or one picked automatically from the cart's cross-sells and upsells. Rules are checked on the server, so they work with full-page caches.

= 1.0.07 - 2026-11-20 =
* New: Layer defaults. Save the current settings of a layer type as the default for new layers, revert it, or remove it. A Hide Field Labels by Default option is included.
* New: Select layers (dropdown fields).

= 1.0.06 - 2026-11-20 =
* New: Keyboard shortcuts in the builder.
* New: Builder Guide tour with its own colours (backdrop, spotlight, step card, buttons and focus ring), a Skip / Don't show again link, and a Day Mode preset you can save.
* New: Disposable and temporary email addresses are rejected on every submission route. Add-ons can extend the list.
* New: Required switch and error message for fields, plus settings for placeholders, field tokens, checkbox labels, file extensions and maximum file size.
* New: Layer settings for button labels, target canvas, payment (amount, currency, gateway), dividers, spin wheel (prize slices, win message), scratch card (secret text, foil colour, percent to reveal), countdown (duration, action on expire) and signature pen.
* New: Link groups, tab blocks, a Content tab and layer ordering controls.

= 1.0.05 - 2026-11-18 =
* New: Modules page to add, manage, delete and restore modules.
* New: Settings screen with a Save Settings button.
* Tweak: Check marks in the settings screens are now slide toggles.

= 1.0.04 - 2026-11-17 =
* New: Stage zoom (Alt + scroll, Ctrl + 0 for 100%, Fit) and Zoom In / Zoom Out.
* New: Snap to Object while dragging (hold Alt to bypass), hide or unhide the Layers Panel, Alt+drag copy, marquee selection and clipboard copy and paste.
* New: An option to turn off the link on the Powered by badge.

= 1.0.03 - 2026-11-17 =
* New: Alpha colour picker with saturation, brightness, opacity and Transparent, plus a colour whitelist shared by the builder and the popup renderer.
* New: Choose an image from the Media Library, set its visibility (0 to 100%), and a Space Starfield background.
* New: Upload a module .zip (module.json plus HTML, CSS and JS).
* New: Drag a template .zip or .json onto the Popups Library page to import it, and tier badges on Library cards.

= 1.0.02 - 2026-11-16 =
* Tweak: Module fine-tuning.

= 1.0.01 - 2026-11-16 =
* Initial release of ZapPopPop.
