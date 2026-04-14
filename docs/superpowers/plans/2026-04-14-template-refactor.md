# State Config Template Refactor — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace hardcoded per-state shortcode templates with a universal template that reads state-level config from WP options, so plugin updates never overwrite state-specific content.

**Architecture:** State-specific text (program name, description, instructions, tagline, FAQ, holidays) becomes WordPress options stored in the database, configurable from a new admin tab. Shortcode attributes (`name`, `address`, `hours`, `cash`, `altHours`) remain per-location. One universal PHP template reads both sources.

**Tech Stack:** WordPress Settings API, PHP

**Note:** Test suite is deferred. Manual testing steps are provided instead.

---

## File Map

| Action | File | Responsibility |
|--------|------|---------------|
| Create | `includes/state-config.php` | State config class — registers WP options, sanitization, admin settings fields, admin tab rendering |
| Modify | `includes/shortcodes.php` | Refactor templates to read state config from WP options; remove duplicate init code |
| Modify | `iti-mpfy-extensions.php` | Include state-config.php, add State Config admin tab, init StateConfig class |

---

### Task 1: Create state config class — register WP options

**Files:**
- Create: `iti-mpfy/includes/state-config.php`

- [ ] **Step 1: Create the StateConfig class with option registration**

```php
<?php

if (!defined('ABSPATH')) {
    exit;
}

class StateConfig {
    // Option key for all state settings (stored as single serialized array)
    const OPTION_KEY = 'iti_kiosk_state_config';

    // Default values — generic enough to work for any state before configuration
    const DEFAULTS = array(
        'program_name'  => '',
        'description'   => 'the self-service kiosk is a fast, easy way to renew vehicle registration and license plate decals and print them on the spot!',
        'instructions'  => 'Simply scan your registration renewal notice or type in your license plate number, pay your fees via',
        'tagline'       => 'Renew. Print. Go!',
        'faq_url'       => '/faq',
        'faq_text'      => 'Visit our FAQ Page',
        'holidays'      => "New Year's Day\nMLK Jr. Day\nPresident's Day\nMemorial Day\nJuneteenth\nIndependence Day\nLabor Day\nColumbus Day\nVeteran's Day\nThanksgiving\nChristmas Day",
    );

    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function register_settings() {
        register_setting(
            'iti_kiosk_state_config_group',
            self::OPTION_KEY,
            array($this, 'sanitize')
        );
    }

    public function sanitize($input) {
        $clean = array();
        $clean['program_name'] = sanitize_text_field($input['program_name'] ?? '');
        $clean['description']  = sanitize_textarea_field($input['description'] ?? '');
        $clean['instructions'] = sanitize_textarea_field($input['instructions'] ?? '');
        $clean['tagline']      = sanitize_text_field($input['tagline'] ?? '');
        $clean['faq_url']      = esc_url_raw($input['faq_url'] ?? '/faq');
        $clean['faq_text']     = sanitize_text_field($input['faq_text'] ?? '');
        $clean['holidays']     = sanitize_textarea_field($input['holidays'] ?? '');
        return $clean;
    }

    /**
     * Get a single state config value with default fallback.
     */
    public static function get($key) {
        $config = get_option(self::OPTION_KEY, array());
        if (isset($config[$key]) && $config[$key] !== '') {
            return $config[$key];
        }
        return self::DEFAULTS[$key] ?? '';
    }

    /**
     * Get all state config values with defaults merged in.
     */
    public static function get_all() {
        $config = get_option(self::OPTION_KEY, array());
        return array_merge(self::DEFAULTS, array_filter($config, function($v) {
            return $v !== '';
        }));
    }
}
```

- [ ] **Step 2: Commit**

```bash
git add iti-mpfy/includes/state-config.php
git commit -m "feat: add StateConfig class for per-state WP options"
```

---

### Task 2: Build state config admin tab UI

**Files:**
- Modify: `iti-mpfy/iti-mpfy-extensions.php:37-142`

- [ ] **Step 1: Add state-config.php include to main plugin file**

In `iti-mpfy-extensions.php`, after line 20 (`require_once ... accessibility-injection.php`), add:

```php
// Include state configuration
require_once(plugin_dir_path(__FILE__) . 'includes/state-config.php');
```

- [ ] **Step 2: Add State Config tab to the admin nav**

In `iti-mpfy-extensions.php`, in the `display_admin_page` method, add a new tab after line 68 (the accessibility-injection tab):

```php
echo '<a href="?page=iti-mapify-extensions&tab=state-config" class="nav-tab ' . ($active_tab == 'state-config' ? 'nav-tab-active' : '') . '">State Config</a>';
```

- [ ] **Step 3: Add the state-config tab content handler**

In `display_admin_page`, after the accessibility-injection elseif block (line 78), add:

```php
} elseif ($active_tab == 'state-config') {
    $this->display_state_config_settings();
}
```

- [ ] **Step 4: Add the display_state_config_settings method**

Add this method to the `ITIMapifyExtensions` class (after `display_accessibility_injection_settings`):

```php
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
                        placeholder="the self-service kiosk is a fast, easy way to..."><?php echo esc_textarea($config['description']); ?></textarea>
                    <p class="description">Appears after "Located inside the {Store Name}," — describes what the kiosk does.</p>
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
```

- [ ] **Step 5: Initialize StateConfig in the plugin init function**

In `iti-mpfy-extensions.php`, in the `iti_mapify_extensions_init` function (around line 153), add:

```php
new StateConfig();
```

- [ ] **Step 6: Commit**

```bash
git add iti-mpfy/iti-mpfy-extensions.php
git commit -m "feat: add State Config admin tab with form fields"
```

---

### Task 3: Refactor shortcodes to read from state config

**Files:**
- Modify: `iti-mpfy/includes/shortcodes.php`

- [ ] **Step 1: Remove Parsedown dependency from LocationShortcode**

The class imports Parsedown but never uses it. Remove lines 3 and 6:

```php
// Remove:
private $parsedown;
// Remove from constructor:
$this->parsedown = new Parsedown();
```

- [ ] **Step 2: Refactor generate_location_main_html to use StateConfig**

Replace the entire `generate_location_main_html` method (lines 75-150) with:

```php
private function generate_location_main_html($name, $address, $cash, $hours, $altHours) {
    $config = StateConfig::get_all();

    $program_label = $config['program_name']
        ? "the self-service {$config['program_name']} kiosk"
        : "the self-service kiosk";
    $description   = esc_html($config['description']);
    $instructions  = esc_html($config['instructions']);
    $tagline       = esc_html($config['tagline']);
    $faq_url       = esc_url($config['faq_url']);
    $faq_text      = esc_html($config['faq_text']);

    $output = <<<HTML
    <div class="main-container">
        <div class="column-container">
            <p class="address bold-text">$address</p>
            <p>Located inside the $name, $program_label $description</p>
            <p>$instructions
HTML;

    if ($cash) {
        $output .= ' <strong>cash</strong>,';
    }

    $output .= <<<HTML
 <strong>credit card</strong> or <strong>debit card</strong>, and your registration form and license plate decal prints immediately.</p>
            <p>Questions? <a href="$faq_url">$faq_text</a></p>
            <p>$tagline</p>
        </div>
        <div class="kiosk-details-container">
            <h2 class="column-header bold-text">Payment Options</h2>
            <ul>
HTML;

    if ($cash) {
        $output .= '                <li>Cash</li>';
    }

    $output .= <<<HTML
                <li>Credit Card</li>
                <li>Debit Card</li>
            </ul>
            <h2 class="column-header bold-text">Hours of Operation</h2>
            <ul>
HTML;

    $hours_rows = explode(';', $hours);
    foreach ($hours_rows as $row) {
        $output .= "<li>$row</li>";
    }

    $output .= '</ul>';

    if ($altHours) {
        $holidays = array_filter(array_map('trim', explode("\n", $config['holidays'])));
        if (!empty($holidays)) {
            $output .= '<div class="iti-holidays-container">';
            $output .= '<h3>Kiosks in E-Check locations will be closed on the following holidays:</h3>';
            $output .= '<ul>';
            foreach ($holidays as $holiday) {
                $output .= '<li>' . esc_html($holiday) . '</li>';
            }
            $output .= '</ul></div>';
        }
    }

    $output .= <<<HTML
        </div>
    </div>
HTML;

    return $output;
}
```

- [ ] **Step 3: Short description and tooltip stay as-is**

`generate_short_description_html` and `generate_tooltip_html` use only per-location data (address, hours, cash). No changes needed — they already work universally.

- [ ] **Step 4: Remove duplicate init code at bottom of shortcodes.php**

Remove lines 195-207 (the duplicate `iti_mapify_shortcodes_init` function, the duplicate `add_action`, and the duplicate `add_filter`). The main plugin file already handles initialization at line 152 of `iti-mpfy-extensions.php`.

```php
// DELETE everything from line 195 to end of file:
// function iti_mapify_shortcodes_init() { ... }
// add_action('plugins_loaded', ...);
// add_filter('mpfy_map_location_tooltip_text', ...);
```

- [ ] **Step 5: Commit**

```bash
git add iti-mpfy/includes/shortcodes.php
git commit -m "feat: refactor shortcodes to read state config from WP options"
```

---

### Task 4: Manual testing checklist

- [ ] **Step 1: Verify admin UI**
  - Go to WP Admin → ITI Mapify Extensions → State Config tab
  - Confirm all 7 fields render with placeholder text
  - Fill in FL-specific values: Program Name = "Florida MV Express", etc.
  - Save and confirm values persist on reload

- [ ] **Step 2: Verify shortcode rendering with config**
  - View a kiosk location popup
  - Confirm the description uses the configured program name
  - Confirm the instructions text matches what was entered
  - Confirm FAQ link and tagline render correctly
  - Confirm holiday list renders for altHours locations

- [ ] **Step 3: Verify shortcode rendering WITHOUT config (defaults)**
  - On a fresh site with no state config saved, view a location popup
  - Confirm it renders with generic default text (no program name, default description)

- [ ] **Step 4: Verify short description and tooltip still work**
  - View the accordion list — addresses and hours should render
  - Hover a pin — tooltip should show address and payment options

- [ ] **Step 5: Verify a11y fixes still work**
  - Confirm keyboard navigation through map, form, accordion
  - Confirm focus outlines visible
  - Run LevelAccess scan if available
