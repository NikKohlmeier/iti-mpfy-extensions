<?php
/*
Plugin Name: Neumo Extensions
Description: Extends Mapify functionality with shortcode templates, accessibility injection, location filtering, and state configuration
Version: 3.0.0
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

        // Add tabs for different sections
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'shortcodes';
        
        echo '<h2 class="nav-tab-wrapper">';
        echo '<a href="?page=neumo-extensions&tab=shortcodes" class="nav-tab ' . ($active_tab == 'shortcodes' ? 'nav-tab-active' : '') . '">Shortcodes</a>';
        echo '<a href="?page=neumo-extensions&tab=location-filter" class="nav-tab ' . ($active_tab == 'location-filter' ? 'nav-tab-active' : '') . '">Location Filter</a>';
        echo '<a href="?page=neumo-extensions&tab=accessibility-injection" class="nav-tab ' . ($active_tab == 'accessibility-injection' ? 'nav-tab-active' : '') . '">Accessibility Injection</a>';
        echo '<a href="?page=neumo-extensions&tab=state-config" class="nav-tab ' . ($active_tab == 'state-config' ? 'nav-tab-active' : '') . '">State Config</a>';
        echo '</h2>';

        echo '<div class="neumo-admin-content">';

        if ($active_tab == 'shortcodes') {
            $this->display_shortcodes_documentation();
        } elseif ($active_tab == 'location-filter') {
            $this->display_location_filter_settings();
        } elseif ($active_tab == 'accessibility-injection') {
            $this->display_accessibility_injection_settings();
        } elseif ($active_tab == 'state-config') {
            $this->display_state_config_settings();
        }

        echo '</div></div>';
    }

    private function display_shortcodes_documentation() {
        $readme_file = plugin_dir_path(__FILE__) . 'README.md';
        if (file_exists($readme_file)) {
            $readme_content = file_get_contents($readme_file);
            echo $this->parsedown->text($readme_content);
        } else {
            echo '<p>Shortcode documentation not found.</p>';
        }
    }

    private function display_location_filter_settings() {
        echo '<form method="post" action="options.php">';
        settings_fields('neumo_extensions_options');
        do_settings_sections('neumo-extensions');
        submit_button();
        echo '</form>';
    }

    private function display_accessibility_injection_settings() {
        $html = <<<HTML
        <h2>Accessibility Injection Notes</h2>
        <h3>Problem</h3>
        <p>
            Mapify does not include form labels, tags, or tabindex attributes for accessibility in some cases.
            Google and other search engines look for these items and they are caught when performing
            accessibility audits. First, this functionality was added to the site through simple js
            into the WP Admin. But, has been moved here for better visibility and consistency
        </p>
        <h3>Purpose</h3>
        <p>To add:</p>
        <ul>
            <li>
                <h4>Form labels</h4>
                <p>
                    Some of Mapify's form elements don't have labels. We needed to create labels and attach them
                    to the form elements. The form was missing a submit button, so that is added too.
                </p>
            </li>
            <li>
                <h4>Tag content</h4>
                <p>
                    Elements such as the hidden kiosk links didn't have text content, so we loop through all of them
                    and give them  the content 'Kiosk'. Google complained about that one in particular.
                </p>
            </li>
            <li>
                <h4>Tabindex</h4>
                <p>
                    Tabindex and keyboard controls are added. The script looks for the popup to load, then focuses 
                    the user there. Then the user can tab through the popup and hit esc as an alternative way to exit. 
                    The form itself was a little tricky because we're applying some row-reverse flex magic, so we define 
                    what the form's order should look like, then loop through and apply tabindex.
                </p>
            </li>
            <em>NOTE: This feature works best when the accordion below the map is enabled via Mapify settings.</em>
        </ul>
    HTML;
        echo $html;        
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
        wp_enqueue_style('neumo-extensions-admin', plugin_dir_url(__FILE__) . 'assets/css/admin-styles.css', array(), '3.0.0');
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