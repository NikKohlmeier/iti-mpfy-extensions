<?php
/*
Plugin Name: Neumo Extensions
Description: Extends Mapify functionality with shortcode templates, accessibility injection, location filtering, and state configuration
Version: 3.0.2
Author: N.Kohlmeier
*/

// Include Parsedown library
require_once(plugin_dir_path(__FILE__) . 'vendor/Parsedown/Parsedown.php');

// Include existing shortcode functionality
require_once(plugin_dir_path(__FILE__) . 'includes/shortcodes.php');

// Include location filter functionality
require_once(plugin_dir_path(__FILE__) . 'includes/location-filter.php');

// Include accessibility injection
require_once(plugin_dir_path(__FILE__) . 'includes/accessibility-injection.php');

// Include state configuration
require_once(plugin_dir_path(__FILE__) . 'includes/state-config.php');

// Include the plugin update checker library
require_once(plugin_dir_path(__FILE__) . 'vendor/plugin-update-checker/plugin-update-checker.php');

// Use the correct namespace for the update checker factory
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$update_checker = PucFactory::buildUpdateChecker(
    'https://github.com/NikKohlmeier/iti-mpfy-extensions',
    __FILE__,
    'neumo-extensions'
);

$update_checker->setBranch('main');

// Main plugin class
class NeumoExtensions {
    private $parsedown;

    public function __construct() {
        $this->parsedown = new Parsedown();
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
    }

    public function add_admin_menu() {
        add_menu_page(
            'Neumo Extensions',
            'Neumo Extensions',
            'manage_options',
            'neumo-extensions',
            array($this, 'display_admin_page'),
            plugin_dir_url(__FILE__) . 'assets/img/neumo-icon.svg',
            99
        );
    }

    public function display_admin_page() {
        $icon_url = plugin_dir_url(__FILE__) . 'assets/img/neumo-icon.svg';
        echo '<div class="wrap">';
        echo '<div class="neumo-page-header"><img src="' . esc_url($icon_url) . '" alt="Neumo" class="neumo-header-icon" /><h1>Neumo Extensions</h1></div>';

        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'about';

        echo '<div class="neumo-tabs">';
        echo '<a href="?page=neumo-extensions&tab=about" class="neumo-tab ' . ($active_tab == 'about' ? 'neumo-tab-active' : '') . '">About</a>';
        echo '<a href="?page=neumo-extensions&tab=state-config" class="neumo-tab ' . ($active_tab == 'state-config' ? 'neumo-tab-active' : '') . '">State Config</a>';
        echo '<a href="?page=neumo-extensions&tab=location-filter" class="neumo-tab ' . ($active_tab == 'location-filter' ? 'neumo-tab-active' : '') . '">Location Filter</a>';
        echo '</div>';

        echo '<div class="neumo-admin-content">';

        if ($active_tab == 'about') {
            $this->display_about_page();
        } elseif ($active_tab == 'state-config') {
            $this->display_state_config_settings();
        } elseif ($active_tab == 'location-filter') {
            $this->display_location_filter_settings();
        }

        echo '</div></div>';
    }

    private function display_about_page() {
        $version = '3.0.2';
        ?>
        <div class="neumo-about">
            <div class="neumo-about-hero">
                <div class="neumo-about-hero-text">
                    <h2>Neumo Extensions <span class="neumo-version">v<?php echo $version; ?></span></h2>
                    <p>Extends Mapify with state-configurable templates, accessibility compliance, and location filtering across all kiosk sites.</p>
                </div>
            </div>

            <div class="neumo-features-grid">
                <div class="neumo-feature-card">
                    <span class="neumo-feature-icon dashicons dashicons-admin-generic"></span>
                    <h3>State Configuration</h3>
                    <p>Configure program name, descriptions, instructions, taglines, and holiday closures per state from the <a href="?page=neumo-extensions&tab=state-config">State Config</a> tab. Content is stored in the database — plugin updates never overwrite it.</p>
                </div>

                <div class="neumo-feature-card">
                    <span class="neumo-feature-icon dashicons dashicons-universal-access-alt"></span>
                    <h3>Accessibility</h3>
                    <p>Automatically injects ARIA roles, labels, keyboard navigation, and focus management into Mapify's map interface. Fixes contrast issues, heading hierarchy, and ensures LevelAccess / WCAG 2.2 AA compliance.</p>
                </div>

                <div class="neumo-feature-card">
                    <span class="neumo-feature-icon dashicons dashicons-editor-code"></span>
                    <h3>Shortcode Templates</h3>
                    <p>Three shortcodes generate consistent HTML for kiosk locations, replacing manual HTML entry in the editor. State-specific content is pulled from State Config automatically.</p>
                </div>

                <div class="neumo-feature-card">
                    <span class="neumo-feature-icon dashicons dashicons-location-alt"></span>
                    <h3>Location Filter</h3>
                    <p>Filter map locations by category (Location Tag) to display county or store-specific locations on individual pages while maintaining a single shared map. Configure in the <a href="?page=neumo-extensions&tab=location-filter">Location Filter</a> tab.</p>
                </div>
            </div>

            <div class="neumo-docs-section">
                <h2>Shortcode Reference</h2>

                <div class="neumo-doc-card">
                    <h3>neumo_location_main</h3>
                    <p>Generates the full kiosk detail view (popup content). Reads state-specific text from State Config.</p>
                    <table class="neumo-params-table">
                        <thead><tr><th>Parameter</th><th>Description</th><th>Example</th></tr></thead>
                        <tbody>
                            <tr><td><code>name</code></td><td>Store/location name</td><td><code>name="Publix Plaza"</code></td></tr>
                            <tr><td><code>address</code></td><td>Full address, comma-separated</td><td><code>address="123 Main St., Tampa, FL 33601"</code></td></tr>
                            <tr><td><code>hours</code></td><td>Hours separated by semicolons</td><td><code>hours="Mon-Fri: 7am-9pm;Sat-Sun: 8am-6pm"</code></td></tr>
                            <tr><td><code>cash</code></td><td>Location accepts cash (presence = true)</td><td><code>cash</code></td></tr>
                            <tr><td><code>altHours</code></td><td>Show holiday closure list (presence = true)</td><td><code>altHours="true"</code></td></tr>
                        </tbody>
                    </table>
                    <div class="neumo-code-block"><code>[neumo_location_main name="Publix Plaza" address="123 Main St., Tampa, FL 33601" hours="Mon-Sun: 7am-9pm" cash altHours="true"]</code></div>
                    <p class="neumo-doc-note">Legacy shortcode name <code>itimpfy_location_main</code> still works.</p>
                </div>

                <div class="neumo-doc-card">
                    <h3>neumo_location_short_description</h3>
                    <p>Generates the accordion list view — address and hours.</p>
                    <table class="neumo-params-table">
                        <thead><tr><th>Parameter</th><th>Description</th></tr></thead>
                        <tbody>
                            <tr><td><code>address</code></td><td>Full address, comma-separated</td></tr>
                            <tr><td><code>hours</code></td><td>Hours separated by semicolons</td></tr>
                        </tbody>
                    </table>
                    <div class="neumo-code-block"><code>[neumo_location_short_description address="123 Main St., Tampa, FL 33601" hours="Mon-Sun: 7am-9pm"]</code></div>
                </div>

                <div class="neumo-doc-card">
                    <h3>neumo_location_tooltip</h3>
                    <p>Generates the map pin hover tooltip — address and payment options.</p>
                    <table class="neumo-params-table">
                        <thead><tr><th>Parameter</th><th>Description</th></tr></thead>
                        <tbody>
                            <tr><td><code>address</code></td><td>Full address</td></tr>
                            <tr><td><code>cash</code></td><td>Location accepts cash (presence = true)</td></tr>
                        </tbody>
                    </table>
                    <div class="neumo-code-block"><code>[neumo_location_tooltip address="123 Main St., Tampa, FL 33601" cash]</code></div>
                </div>
            </div>

            <div class="neumo-docs-section">
                <h2>Location Filter Setup</h2>
                <div class="neumo-doc-card">
                    <h3>How it works</h3>
                    <p>The location filter lets you show a subset of map locations on specific pages (e.g., show only Miami-Dade kiosks on the Miami page) while all locations share a single Mapify map.</p>
                    <ol class="neumo-steps">
                        <li>
                            <strong>Create Location Tags</strong> — In <em>MapifyPro &gt; Location Tags</em>, create tags for each group (e.g., "Miami-Dade", "Broward"). Each tag needs a Title, Slug, and Description. The Description appears in the filter dropdown on the front end.
                        </li>
                        <li>
                            <strong>Tag your locations</strong> — Edit each Map Location and assign the appropriate Location Tag in the sidebar.
                        </li>
                        <li>
                            <strong>Create pages</strong> — Create a WordPress page for each filtered view (e.g., "Miami Kiosks"). The Mapify map shortcode goes on each page.
                        </li>
                        <li>
                            <strong>Map pages to tags</strong> — In the <a href="?page=neumo-extensions&tab=location-filter">Location Filter</a> tab, pair each page with its Location Tag.
                        </li>
                        <li>
                            <strong>Filter runs automatically</strong> — When a visitor hits a mapped page, the plugin automatically selects the correct tag in Mapify's filter, showing only the matching locations.
                        </li>
                    </ol>
                </div>
            </div>
        </div>
        <?php
    }

    private function display_location_filter_settings() {
        echo '<form method="post" action="options.php">';
        settings_fields('neumo_extensions_options');
        do_settings_sections('neumo-extensions');
        echo '<div class="neumo-filter-actions">';
        submit_button('Save Changes', 'primary', 'submit', false);
        echo '</div>';
        echo '</form>';
    }

    private function display_state_config_settings() {
        $config = StateConfig::get_all();
        $key = StateConfig::OPTION_KEY;
        ?>
        <div class="neumo-state-config">
            <div class="neumo-config-header">
                <h2>State Configuration</h2>
                <p>Configure state-specific text for kiosk location templates. The preview below updates as you type.</p>
            </div>

            <div class="neumo-config-layout">
                <!-- Live Preview -->
                <div class="neumo-preview-panel">
                    <div class="neumo-preview-label">Live Preview</div>
                    <div class="neumo-preview-card">
                        <p class="neumo-preview-address">123 Main St., Anytown, ST 12345</p>
                        <p>Located inside the Sample Store,
                            <span class="neumo-token" data-field="program_name" title="Program Name">the self-service <span id="preview-program-name"><?php echo esc_html($config['program_name'] ?: 'kiosk'); ?></span></span>
                            <span class="neumo-token" data-field="description" title="Description"><span id="preview-description"><?php echo esc_html($config['description']); ?></span></span>
                        </p>
                        <p><span class="neumo-token" data-field="instructions" title="Instructions"><span id="preview-instructions"><?php echo esc_html($config['instructions']); ?></span></span>
                            <strong>credit card</strong> or <strong>debit card</strong>, and your registration form and
                            <span class="neumo-token" data-field="decal_term" title="Registration Term"><span id="preview-decal-term"><?php echo esc_html($config['decal_term']); ?></span></span>
                            prints immediately.</p>
                        <p>Questions? <a href="#"><span class="neumo-token" data-field="faq_text" title="FAQ Link Text"><span id="preview-faq-text"><?php echo esc_html($config['faq_text']); ?></span></span></a></p>
                        <p><strong><span class="neumo-token" data-field="tagline" title="Tagline"><span id="preview-tagline"><?php echo esc_html($config['tagline']); ?></span></span></strong></p>
                    </div>
                    <p class="neumo-preview-hint">Highlighted sections correspond to the fields on the right. Per-location data (store name, address, hours, payment methods) comes from shortcode attributes.</p>
                </div>

                <!-- Form Fields -->
                <div class="neumo-form-panel">
                    <form method="post" action="options.php">
                        <?php settings_fields('iti_kiosk_state_config_group'); ?>

                        <div class="neumo-field-group">
                            <label for="program_name">Program Name</label>
                            <input type="text" id="program_name" name="<?php echo $key; ?>[program_name]"
                                value="<?php echo esc_attr($config['program_name']); ?>"
                                placeholder="e.g. Florida MV Express kiosk"
                                data-preview="preview-program-name" data-fallback="kiosk" />
                        </div>

                        <div class="neumo-field-group">
                            <label for="description">Kiosk Description</label>
                            <textarea id="description" name="<?php echo $key; ?>[description]" rows="2"
                                placeholder="is a fast, easy way to renew vehicle registration..."
                                data-preview="preview-description"><?php echo esc_textarea($config['description']); ?></textarea>
                            <span class="neumo-field-hint">Follows "the self-service {Program Name} kiosk" — don't repeat that here.</span>
                        </div>

                        <div class="neumo-field-group">
                            <label for="instructions">Usage Instructions</label>
                            <textarea id="instructions" name="<?php echo $key; ?>[instructions]" rows="2"
                                placeholder="Simply scan your registration renewal notice..."
                                data-preview="preview-instructions"><?php echo esc_textarea($config['instructions']); ?></textarea>
                            <span class="neumo-field-hint">Payment methods (cash/credit/debit) are appended automatically per location.</span>
                        </div>

                        <div class="neumo-field-group">
                            <label for="decal_term">Registration Term</label>
                            <input type="text" id="decal_term" name="<?php echo $key; ?>[decal_term]"
                                value="<?php echo esc_attr($config['decal_term']); ?>"
                                placeholder="license plate decal"
                                data-preview="preview-decal-term" />
                            <span class="neumo-field-hint">e.g. "license plate decal", "registration sticker", "decal"</span>
                        </div>

                        <div class="neumo-field-group">
                            <label for="tagline">Tagline</label>
                            <input type="text" id="tagline" name="<?php echo $key; ?>[tagline]"
                                value="<?php echo esc_attr($config['tagline']); ?>"
                                placeholder="Renew. Print. Go!"
                                data-preview="preview-tagline" />
                        </div>

                        <div class="neumo-field-row">
                            <div class="neumo-field-group neumo-field-half">
                                <label for="faq_url">FAQ Page URL</label>
                                <input type="text" id="faq_url" name="<?php echo $key; ?>[faq_url]"
                                    value="<?php echo esc_attr($config['faq_url']); ?>"
                                    placeholder="/faq" />
                            </div>
                            <div class="neumo-field-group neumo-field-half">
                                <label for="faq_text">FAQ Link Text</label>
                                <input type="text" id="faq_text" name="<?php echo $key; ?>[faq_text]"
                                    value="<?php echo esc_attr($config['faq_text']); ?>"
                                    placeholder="Visit our FAQ Page"
                                    data-preview="preview-faq-text" />
                            </div>
                        </div>

                        <div class="neumo-field-group">
                            <label for="holidays">Holiday Closures</label>
                            <textarea id="holidays" name="<?php echo $key; ?>[holidays]" rows="5"
                                placeholder="New Year's Day&#10;MLK Jr. Day&#10;..."><?php echo esc_textarea($config['holidays']); ?></textarea>
                            <span class="neumo-field-hint">One holiday per line. Shown for locations with alternate hours enabled.</span>
                        </div>

                        <div class="neumo-field-group">
                            <label for="filter_in_tab_order">
                                <input type="checkbox" id="filter_in_tab_order" name="<?php echo $key; ?>[filter_in_tab_order]" value="1"
                                    <?php checked($config['filter_in_tab_order'], '1'); ?> />
                                Include category filter in keyboard navigation
                            </label>
                            <span class="neumo-field-hint">Turn on for sites whose map shows the category filter dropdown, so keyboard users can Tab to it.</span>
                        </div>

                        <?php submit_button('Save Configuration'); ?>
                    </form>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-preview]').forEach(function(input) {
                var targetId = input.getAttribute('data-preview');
                var fallback = input.getAttribute('data-fallback') || '';
                var target = document.getElementById(targetId);
                if (!target) return;

                input.addEventListener('input', function() {
                    target.textContent = input.value || fallback;
                });
            });

            // Highlight corresponding token when a field is focused
            document.querySelectorAll('.neumo-field-group input, .neumo-field-group textarea').forEach(function(input) {
                input.addEventListener('focus', function() {
                    var previewId = input.getAttribute('data-preview');
                    if (!previewId) return;
                    var token = document.querySelector('.neumo-token[data-field="' + input.id + '"]');
                    if (token) token.classList.add('neumo-token-active');
                });
                input.addEventListener('blur', function() {
                    document.querySelectorAll('.neumo-token-active').forEach(function(t) {
                        t.classList.remove('neumo-token-active');
                    });
                });
            });
        });
        </script>
        <?php
    }

    public function enqueue_admin_styles() {
        wp_enqueue_style('neumo-extensions-admin', plugin_dir_url(__FILE__) . 'assets/css/admin-styles.css', array(), '3.0.2');
    }
}

// Initialize the plugin
function neumo_extensions_init() {
    new NeumoExtensions();
    new LocationShortcode();  // From existing functionality
    new LocationFilter();     // New class for location filtering
    new StateConfig();
}

add_action('plugins_loaded', 'neumo_extensions_init');