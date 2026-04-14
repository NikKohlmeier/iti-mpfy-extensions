<?php
/*
Plugin Name: Neumo Extensions
Description: Extends Mapify functionality with shortcode templates, accessibility injection, location filtering, and state configuration
Version: 2.3.2
Version_note: GitHub & Auto-Updates - Test 2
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
    'iti-mpfy'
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
            'dashicons-location-alt',
            99
        );
    }

    public function display_admin_page() {
        echo '<div class="wrap">';
        echo '<h1>Neumo Extensions</h1>';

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
        ?>
        <h2>State Configuration</h2>
        <p>Configure the state-specific text used in kiosk location templates. These values apply to all locations on this site.</p>
        <form method="post" action="options.php">
            <?php settings_fields('iti_kiosk_state_config_group'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="program_name">Program Name</label></th>
                    <td>
                        <input type="text" id="program_name"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[program_name]"
                            value="<?php echo esc_attr($config['program_name']); ?>"
                            class="regular-text"
                            placeholder="e.g. Florida MV Express" />
                        <p class="description">Used in: "the self-service <strong>{Program Name}</strong> kiosk". Leave blank for generic "the self-service kiosk".</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="description">Kiosk Description</label></th>
                    <td>
                        <textarea id="description"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[description]"
                            rows="3" class="large-text"
                            placeholder="is a fast, easy way to renew vehicle registration..."><?php echo esc_textarea($config['description']); ?></textarea>
                        <p class="description">Appears after "Located inside the {Store Name}, the self-service {Program Name} kiosk" — do not include "the self-service kiosk" here.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="instructions">Usage Instructions</label></th>
                    <td>
                        <textarea id="instructions"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[instructions]"
                            rows="3" class="large-text"
                            placeholder="Simply scan your registration renewal notice..."><?php echo esc_textarea($config['instructions']); ?></textarea>
                        <p class="description">How-to text. Payment methods (cash/credit/debit) are appended automatically based on the location.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="tagline">Tagline</label></th>
                    <td>
                        <input type="text" id="tagline"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[tagline]"
                            value="<?php echo esc_attr($config['tagline']); ?>"
                            class="regular-text"
                            placeholder="Renew. Print. Go!" />
                    </td>
                </tr>
                <tr>
                    <th><label for="faq_url">FAQ Page URL</label></th>
                    <td>
                        <input type="text" id="faq_url"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[faq_url]"
                            value="<?php echo esc_attr($config['faq_url']); ?>"
                            class="regular-text"
                            placeholder="/faq" />
                    </td>
                </tr>
                <tr>
                    <th><label for="faq_text">FAQ Link Text</label></th>
                    <td>
                        <input type="text" id="faq_text"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[faq_text]"
                            value="<?php echo esc_attr($config['faq_text']); ?>"
                            class="regular-text"
                            placeholder="Visit our FAQ Page" />
                    </td>
                </tr>
                <tr>
                    <th><label for="decal_term">Registration Term</label></th>
                    <td>
                        <input type="text" id="decal_term"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[decal_term]"
                            value="<?php echo esc_attr($config['decal_term']); ?>"
                            class="regular-text"
                            placeholder="license plate decal" />
                        <p class="description">What this state calls the registration output — e.g. "license plate decal", "registration sticker", "decal".</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="holidays">Holiday Closures</label></th>
                    <td>
                        <textarea id="holidays"
                            name="<?php echo StateConfig::OPTION_KEY; ?>[holidays]"
                            rows="6" class="large-text"
                            placeholder="New Year's Day&#10;MLK Jr. Day&#10;..."><?php echo esc_textarea($config['holidays']); ?></textarea>
                        <p class="description">One holiday per line. Shown for locations with altHours enabled.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <?php
    }

    public function enqueue_admin_styles() {
        wp_enqueue_style('neumo-extensions-admin', plugin_dir_url(__FILE__) . 'assets/css/admin-styles.css');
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