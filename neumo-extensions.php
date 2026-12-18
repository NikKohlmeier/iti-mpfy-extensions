<?php
/*
Plugin Name: Neumo Extensions
Description: Extends Mapify functionality with shortcode templates, accessibility injection, location filtering, and state configuration
Version: 3.1.0-beta.1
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
        $version = '3.1.0-beta.1';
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
                            <tr><td><code>cash</code></td><td>Location accepts cash. Use <code>cash="true"</code> (a bare <code>cash</code> is ignored, and any value, even <code>"false"</code>, turns it on)</td><td><code>cash="true"</code></td></tr>
                            <tr><td><code>altHours</code></td><td>Show the holiday closure list. Known issue: WordPress lowercases attribute names, so this is not being read yet</td><td><code>altHours="true"</code></td></tr>
                            <tr><td><code>dlid</code></td><td>Switch one location to the driver's license / ID wording (<code>"true"</code>) or back to standard (<code>"false"</code>). Left off, the State Config choice applies. Ignored while the Custom message is picked, unless <code>template</code> is also set</td><td><code>dlid="true"</code></td></tr>
                            <tr><td><code>template</code></td><td>Pick the wording for one location: <code>standard</code>, <code>dlid</code> or <code>custom</code>. Overrides every State Config switch</td><td><code>template="custom"</code></td></tr>
                        </tbody>
                    </table>
                    <div class="neumo-code-block"><code>[neumo_location_main name="Publix Plaza" address="123 Main St., Tampa, FL 33601" hours="Mon-Sun: 7am-9pm" cash="true" altHours="true"]</code></div>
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
                            <tr><td><code>cash</code></td><td>Location accepts cash: <code>cash="true"</code></td></tr>
                        </tbody>
                    </table>
                    <div class="neumo-code-block"><code>[neumo_location_tooltip address="123 Main St., Tampa, FL 33601" cash="true"]</code></div>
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
        $key    = StateConfig::OPTION_KEY;
        $mode   = StateConfig::template_mode();

        // Text boxes show typographic characters rather than entities such as &mdash;
        $edit = function ($field) use ($config) {
            return esc_textarea(StateConfig::for_editing($config[$field]));
        };
        $sample = 'name="Sample Store" address="123 Main St., Anytown, ST 12345" hours="Mon-Sun: 7am-9pm"';
        $saved_preview = function ($template) use ($sample) {
            return do_shortcode('[neumo_location_main ' . $sample . ' template="' . $template . '"]');
        };
        $modes = array(
            'standard' => array(
                'title' => 'Standard',
                'desc'  => 'Registration-renewal kiosks. Visitors read the Standard wording below, with payment methods added for each location.',
            ),
            'dlid' => array(
                'title' => 'Driver\'s license / ID',
                'desc'  => 'Kiosks that also renew driver\'s licenses and IDs (Georgia). Visitors read the Driver\'s license / ID wording below, instead of the Standard wording.',
            ),
            'custom' => array(
                'title' => 'Custom message',
                'desc'  => 'One message you write yourself, with the words in any order. Visitors read the Custom message below.',
            ),
        );
        $placeholders = array(
            '{name}'       => array('The store name from the shortcode', 'Sample Store'),
            '{address}'    => array('The address from the shortcode', '123 Main St., Anytown, ST 12345'),
            '{program}'    => array('Program Name (section 1), or "kiosk" if empty. No "the" is added, so write "the {program}"', $config['program_name'] ?: 'kiosk'),
            '{tagline}'    => array('Tagline (section 1)', $config['tagline']),
            '{decal_term}' => array('Registration Term (edit it in the Standard wording panel)', $config['decal_term']),
            '{faq_text}'   => array('FAQ Link Text (edit it in the Standard wording panel)', $config['faq_text']),
            '{faq_url}'    => array('FAQ Page URL (edit it in the Standard wording panel). Use it inside a link: href="{faq_url}"', $config['faq_url']),
        );
        ?>
        <div class="neumo-state-config">
            <div class="neumo-config-header">
                <h2>State Configuration</h2>
                <p>The words visitors read in each kiosk location's popup. Per-location details (store name, address, hours, cash) come from each location's shortcode.</p>
            </div>

            <form method="post" action="options.php" class="neumo-config-form">
                <?php settings_fields('iti_kiosk_state_config_group'); ?>

                <!-- 1. Shared by every wording -->
                <section class="neumo-section" aria-labelledby="neumo-sec-shared">
                    <h3 id="neumo-sec-shared">1. For every location</h3>
                    <p class="neumo-section-intro">Used by the Standard and Driver's license / ID wordings. A Custom message uses them only where you insert <code>{program}</code> or <code>{tagline}</code>.</p>

                    <div class="neumo-field-group">
                        <label for="program_name">Program Name</label>
                        <input type="text" id="program_name" name="<?php echo $key; ?>[program_name]"
                            value="<?php echo esc_attr($config['program_name']); ?>"
                            placeholder="e.g. Georgia MV Express Tag Kiosk"
                            data-preview="preview-program-name" data-fallback="kiosk" aria-describedby="program_name_hint" />
                        <span class="neumo-field-hint" id="program_name_hint">The kiosk's name, e.g. "Georgia MV Express Tag Kiosk". Sentences read "the {Program Name}".</span>
                    </div>

                    <div class="neumo-field-group">
                        <label for="tagline">Tagline</label>
                        <input type="text" id="tagline" name="<?php echo $key; ?>[tagline]"
                            value="<?php echo esc_attr($config['tagline']); ?>"
                            placeholder="Renew. Print. Go!"
                            data-preview="preview-tagline" aria-describedby="tagline_hint" />
                        <span class="neumo-field-hint" id="tagline_hint">The short closing line at the end of the text. It is bold in the Driver's license / ID wording.</span>
                    </div>

                    <div class="neumo-field-group">
                        <label for="holidays">Holiday Closures</label>
                        <textarea id="holidays" name="<?php echo $key; ?>[holidays]" rows="5" aria-describedby="holidays_hint"
                            placeholder="New Year's Day&#10;MLK Jr. Day&#10;..."><?php echo esc_textarea($config['holidays']); ?></textarea>
                        <span class="neumo-field-hint" id="holidays_hint">One holiday per line, listed beside the hours for locations with alternate hours. Known issue: the <code>altHours</code> switch on shortcodes is not being read yet, so this list does not show on the site for now.</span>
                    </div>
                </section>

                <!-- 2. Pick the wording -->
                <section class="neumo-section" aria-labelledby="neumo-sec-mode">
                    <h3 id="neumo-sec-mode">2. Which wording do your locations use?</h3>
                    <fieldset class="neumo-mode-group">
                        <legend class="screen-reader-text">Which wording do your locations use?</legend>
                        <?php foreach ($modes as $value => $m) : ?>
                            <label class="neumo-mode-option" for="template_mode_<?php echo esc_attr($value); ?>">
                                <input type="radio" id="template_mode_<?php echo esc_attr($value); ?>" name="<?php echo $key; ?>[template_mode]"
                                    value="<?php echo esc_attr($value); ?>" <?php checked($mode, $value); ?> data-panel="neumo-panel-<?php echo esc_attr($value); ?>" />
                                <span class="neumo-mode-text">
                                    <strong><?php echo esc_html($m['title']); ?></strong>
                                    <span class="neumo-mode-desc"><?php echo esc_html($m['desc']); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <p class="neumo-section-note">Your choice applies to every location. To make one location different, add <code>template="standard"</code>, <code>template="dlid"</code> or <code>template="custom"</code> to its shortcode. (<code>dlid="true"</code> or <code>dlid="false"</code> also switches a location to or from the Driver's license / ID wording, except while Custom message is picked.) You can edit all three wordings below; only the one you picked is shown to visitors.</p>
                </section>

                <!-- 3. The wordings -->
                <section class="neumo-section" aria-labelledby="neumo-sec-wording">
                    <h3 id="neumo-sec-wording">3. The wording</h3>
                    <p class="neumo-section-intro">Open a wording to edit it. All three are kept, but visitors only see the one you picked in step 2. A Custom message can still pull in values typed in the other boxes (its table says where each comes from).</p>

                    <details class="neumo-panel" id="neumo-panel-standard" <?php echo $mode === 'standard' ? 'open' : ''; ?>>
                        <summary><span class="neumo-panel-title">Standard wording</span> <span class="neumo-badge" data-badge="standard"><?php echo $mode === 'standard' ? 'In use' : 'Not in use'; ?></span></summary>
                        <div class="neumo-panel-body">
                            <p class="neumo-panel-intro">Read in order, visitors see: <em>"Located inside the {store}, the self-service {Program Name} <strong>{Kiosk Description}</strong>"</em>, then <em>"<strong>{Usage Instructions}</strong> cash, credit card or debit card, and your registration form and <strong>{Registration Term}</strong> prints immediately."</em>, then the FAQ link and the Tagline.</p>

                            <div class="neumo-preview-label" aria-hidden="true">Live preview (updates as you type)</div>
                            <div class="neumo-preview-card" aria-hidden="true">
                                <p class="neumo-preview-address">123 Main St., Anytown, ST 12345</p>
                                <p>Located inside the Sample Store,
                                    <span class="neumo-token" data-field="program_name" title="Program Name">the self-service <span id="preview-program-name"><?php echo esc_html($config['program_name'] ?: 'kiosk'); ?></span></span>
                                    <span class="neumo-token" data-field="description" title="Kiosk Description"><span id="preview-description"><?php echo esc_html($config['description']); ?></span></span>
                                </p>
                                <p><span class="neumo-token" data-field="instructions" title="Usage Instructions"><span id="preview-instructions"><?php echo esc_html($config['instructions']); ?></span></span>
                                    <strong>credit card</strong> or <strong>debit card</strong>, and your registration form and
                                    <span class="neumo-token" data-field="decal_term" title="Registration Term"><span id="preview-decal-term"><?php echo esc_html($config['decal_term']); ?></span></span>
                                    prints immediately.</p>
                                <p>Questions? <a href="#" tabindex="-1"><span class="neumo-token" data-field="faq_text" title="FAQ Link Text"><span id="preview-faq-text"><?php echo esc_html($config['faq_text']); ?></span></span></a></p>
                                <p><span class="neumo-token" data-field="tagline" title="Tagline"><span id="preview-tagline"><?php echo esc_html($config['tagline']); ?></span></span></p>
                            </div>

                            <div class="neumo-field-group">
                                <label for="description">Kiosk Description</label>
                                <textarea id="description" name="<?php echo $key; ?>[description]" rows="3" aria-describedby="description_hint"
                                    placeholder="is a fast, easy way to renew vehicle registration..."
                                    data-preview="preview-description"><?php echo esc_textarea($config['description']); ?></textarea>
                                <span class="neumo-field-hint" id="description_hint">Finishes the first sentence, after "the self-service {Program Name}". Start with a verb ("is a fast, easy way to…").</span>
                            </div>

                            <div class="neumo-field-group">
                                <label for="instructions">Usage Instructions</label>
                                <textarea id="instructions" name="<?php echo $key; ?>[instructions]" rows="3" aria-describedby="instructions_hint"
                                    placeholder="Simply scan your registration renewal notice..."
                                    data-preview="preview-instructions"><?php echo esc_textarea($config['instructions']); ?></textarea>
                                <span class="neumo-field-hint" id="instructions_hint">Start of the second sentence. End it mid-sentence ("…pay your fees via"), because the plugin adds the payment methods after it: credit card and debit card, plus cash for locations marked <code>cash="true"</code>.</span>
                            </div>

                            <div class="neumo-field-group">
                                <label for="decal_term">Registration Term</label>
                                <input type="text" id="decal_term" name="<?php echo $key; ?>[decal_term]"
                                    value="<?php echo esc_attr($config['decal_term']); ?>"
                                    placeholder="license plate decal"
                                    data-preview="preview-decal-term" aria-describedby="decal_term_hint" />
                                <span class="neumo-field-hint" id="decal_term_hint">What prints at the kiosk: "…and your registration form and <em>{this}</em> prints immediately." e.g. "license plate decal", "sticker".</span>
                            </div>

                            <div class="neumo-field-row">
                                <div class="neumo-field-group neumo-field-half">
                                    <label for="faq_url">FAQ Page URL</label>
                                    <input type="text" id="faq_url" name="<?php echo $key; ?>[faq_url]"
                                        value="<?php echo esc_attr($config['faq_url']); ?>"
                                        placeholder="/faq" aria-describedby="faq_hint" />
                                </div>
                                <div class="neumo-field-group neumo-field-half">
                                    <label for="faq_text">FAQ Link Text</label>
                                    <input type="text" id="faq_text" name="<?php echo $key; ?>[faq_text]"
                                        value="<?php echo esc_attr($config['faq_text']); ?>"
                                        placeholder="Visit our FAQ Page"
                                        data-preview="preview-faq-text" aria-describedby="faq_hint" />
                                </div>
                            </div>
                            <span class="neumo-field-hint neumo-hint-after-row" id="faq_hint">The "Questions? …" link under the text. Also available as <code>{faq_url}</code> and <code>{faq_text}</code> in the Custom message.</span>
                        </div>
                    </details>

                    <details class="neumo-panel" id="neumo-panel-dlid" <?php echo $mode === 'dlid' ? 'open' : ''; ?>>
                        <summary><span class="neumo-panel-title">Driver's license / ID wording</span> <span class="neumo-badge" data-badge="dlid"><?php echo $mode === 'dlid' ? 'In use' : 'Not in use'; ?></span></summary>
                        <div class="neumo-panel-body">
                            <p class="neumo-panel-intro">Read in order, visitors see: <em>"Located inside the {store}, the {Program Name} <strong>{Description}</strong>"</em>, then the <strong>Tag renewal</strong> paragraph, then the <strong>License / ID renewal</strong> paragraph, then the Tagline in bold. This wording does not use the Standard boxes above.</p>

                            <div class="neumo-field-group">
                                <label for="dlid_intro">Description</label>
                                <textarea id="dlid_intro" name="<?php echo $key; ?>[dlid_intro]" rows="3" aria-describedby="dlid_intro_hint"><?php echo $edit('dlid_intro'); ?></textarea>
                                <span class="neumo-field-hint" id="dlid_intro_hint">Finishes the first sentence, after "the {Program Name}". Start with a verb ("is a convenient solution…").</span>
                            </div>

                            <div class="neumo-field-group">
                                <label for="dlid_tags">Tag renewal paragraph</label>
                                <textarea id="dlid_tags" name="<?php echo $key; ?>[dlid_tags]" rows="3" aria-describedby="dlid_tags_hint"><?php echo $edit('dlid_tags'); ?></textarea>
                                <span class="neumo-field-hint" id="dlid_tags_hint">A paragraph on its own, about renewing vehicle tags. <?php echo $this->formatting_hint(); ?></span>
                            </div>

                            <div class="neumo-field-group">
                                <label for="dlid_renewals">License / ID renewal paragraph</label>
                                <textarea id="dlid_renewals" name="<?php echo $key; ?>[dlid_renewals]" rows="3" aria-describedby="dlid_renewals_hint"><?php echo $edit('dlid_renewals'); ?></textarea>
                                <span class="neumo-field-hint" id="dlid_renewals_hint">A paragraph on its own, about renewing driver's licenses and IDs. <?php echo $this->formatting_hint(); ?></span>
                            </div>

                            <div class="neumo-preview-label">Saved preview (updates after you click Save)</div>
                            <div class="neumo-preview-card neumo-saved-preview"><?php echo $saved_preview('dlid'); // built by LocationShortcode from sanitized, escaped parts ?></div>
                        </div>
                    </details>

                    <details class="neumo-panel" id="neumo-panel-custom" <?php echo $mode === 'custom' ? 'open' : ''; ?>>
                        <summary><span class="neumo-panel-title">Custom message</span> <span class="neumo-badge" data-badge="custom"><?php echo $mode === 'custom' ? 'In use' : 'Not in use'; ?></span></summary>
                        <div class="neumo-panel-body">
                            <p class="neumo-panel-intro">Write the whole message yourself and put each piece where you want it. Everything you type here replaces the Standard and Driver's license / ID wording. Payment options and hours still appear beside it.</p>

                            <div class="neumo-field-group">
                                <label for="custom_template">Message</label>
                                <textarea id="custom_template" class="neumo-code-textarea" name="<?php echo $key; ?>[custom_template]" rows="8" aria-describedby="custom_template_hint"><?php echo $edit('custom_template'); ?></textarea>
                                <span class="neumo-field-hint" id="custom_template_hint">Type your text, and press a placeholder button below to drop it in at the cursor. Leave empty to restore the default. <?php echo $this->formatting_hint(); ?></span>
                            </div>

                            <table class="neumo-params-table neumo-placeholder-table">
                                <caption class="screen-reader-text">Placeholders you can insert into the message</caption>
                                <thead><tr><th scope="col">Insert</th><th scope="col">Fills in</th><th scope="col">Right now</th></tr></thead>
                                <tbody>
                                <?php foreach ($placeholders as $token => $info) : ?>
                                    <tr>
                                        <td><button type="button" class="button neumo-insert" data-insert="<?php echo esc_attr($token); ?>" aria-label="Insert <?php echo esc_attr($token); ?> into the message"><code><?php echo esc_html($token); ?></code></button></td>
                                        <td><?php echo esc_html($info[0]); ?></td>
                                        <td class="neumo-now"><?php echo esc_html($info[1]); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>

                            <p id="neumo-insert-status" class="screen-reader-text" role="status" aria-live="polite"></p>
                            <div class="neumo-preview-label">Saved preview (updates after you click Save)</div>
                            <div class="neumo-preview-card neumo-saved-preview"><?php echo $saved_preview('custom'); // built by LocationShortcode from sanitized, escaped parts ?></div>
                        </div>
                    </details>
                </section>

                <!-- 4. Accessibility -->
                <section class="neumo-section" aria-labelledby="neumo-sec-a11y">
                    <h3 id="neumo-sec-a11y">4. Keyboard navigation</h3>
                    <div class="neumo-field-group">
                        <label for="filter_in_tab_order" class="neumo-check-label">
                            <input type="checkbox" id="filter_in_tab_order" name="<?php echo $key; ?>[filter_in_tab_order]" value="1"
                                <?php checked($config['filter_in_tab_order'], '1'); ?> aria-describedby="filter_hint" />
                            Include the category filter in keyboard navigation
                        </label>
                        <span class="neumo-field-hint" id="filter_hint">Turn on for sites whose map shows the category filter dropdown, so keyboard users can Tab to it. Nothing to do with the wording above.</span>
                    </div>
                </section>

                <?php submit_button('Save Configuration'); ?>
            </form>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Live preview for the Standard wording
            document.querySelectorAll('[data-preview]').forEach(function(input) {
                var target = document.getElementById(input.getAttribute('data-preview'));
                var fallback = input.getAttribute('data-fallback') || '';
                if (!target) return;
                input.addEventListener('input', function() { target.textContent = input.value || fallback; });
            });
            document.querySelectorAll('.neumo-field-group input, .neumo-field-group textarea').forEach(function(input) {
                input.addEventListener('focus', function() {
                    var token = document.querySelector('.neumo-token[data-field="' + input.id + '"]');
                    if (token) token.classList.add('neumo-token-active');
                });
                input.addEventListener('blur', function() {
                    document.querySelectorAll('.neumo-token-active').forEach(function(t) { t.classList.remove('neumo-token-active'); });
                });
            });

            // Picking a wording opens its panel and updates the "In use" labels
            var radios = document.querySelectorAll('input[name$="[template_mode]"]');
            function syncPanels() {
                radios.forEach(function(r) {
                    var panel = document.getElementById(r.getAttribute('data-panel'));
                    var badge = document.querySelector('[data-badge="' + r.value + '"]');
                    if (badge) badge.textContent = r.checked ? 'In use' : 'Not in use';
                    if (panel && r.checked) panel.open = true;
                });
            }
            radios.forEach(function(r) { r.addEventListener('change', syncPanels); });

            // Placeholder buttons insert at the cursor in the Custom message. Focus stays on the
            // button, so several can be pressed in a row, and a status line announces each insert.
            var box = document.getElementById('custom_template');
            var status = document.getElementById('neumo-insert-status');
            var caret = box ? box.value.length : 0;
            if (box) {
                ['keyup', 'click', 'select', 'blur'].forEach(function(ev) {
                    box.addEventListener(ev, function() { caret = box.selectionEnd; });
                });
            }
            document.querySelectorAll('.neumo-insert').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (!box) return;
                    var text = btn.getAttribute('data-insert');
                    var pos = Math.min(caret, box.value.length);
                    box.focus();
                    box.setSelectionRange(pos, pos);
                    // insertText keeps the browser's undo history; fall back for older browsers
                    if (!document.execCommand || !document.execCommand('insertText', false, text)) {
                        box.setRangeText(text, pos, pos, 'end');
                    }
                    caret = box.selectionEnd;
                    btn.focus();
                    if (status) status.textContent = 'Inserted ' + text + ' into the message';
                });
            });
        });
        </script>
        <?php
    }

    // One-line reminder of what formatting the HTML wording boxes accept.
    private function formatting_hint() {
        return '<br>Bold: &lt;strong&gt;text&lt;/strong&gt; &nbsp;·&nbsp; Italic: &lt;em&gt;text&lt;/em&gt; &nbsp;·&nbsp; Link: &lt;a href="/page"&gt;text&lt;/a&gt; &nbsp;·&nbsp; Other HTML is removed when you save.';
    }

    public function enqueue_admin_styles() {
        wp_enqueue_style('neumo-extensions-admin', plugin_dir_url(__FILE__) . 'assets/css/admin-styles.css', array(), '3.1.0-beta.1');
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