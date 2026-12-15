<?php

if (!defined('ABSPATH')) {
    exit;
}

class StateConfig {
    const OPTION_KEY = 'iti_kiosk_state_config';

    const DEFAULTS = array(
        'program_name'  => '',
        'description'   => 'is a fast, easy way to renew vehicle registration and license plate decals and print them on the spot!',
        'instructions'  => 'Simply scan your registration renewal notice or type in your license plate number, pay your fees via',
        'tagline'       => 'Renew. Print. Go!',
        'faq_url'       => '/faq',
        'faq_text'      => 'Visit our FAQ Page',
        'decal_term'    => 'license plate decal',
        'holidays'      => "New Year's Day\nMLK Jr. Day\nPresident's Day\nMemorial Day\nJuneteenth\nIndependence Day\nLabor Day\nColumbus Day\nVeteran's Day\nThanksgiving\nChristmas Day",
        'filter_in_tab_order' => '0',
        // Which wording locations use: 'standard', 'dlid' or 'custom'. Empty = work it out from the
        // two older on/off keys below (builds 3.0.4 and early 3.0.5 saved those instead).
        'template_mode' => '',
        'dlid_all'      => '0',
        'custom_enabled'  => '0',
        'custom_template' => "<p class=\"address bold-text\">{address}</p>\n<p>Located inside the {name}, the {program} is a convenient solution for renewing vehicle registrations and license plate decals, plus driver's licenses and IDs—all in one place.</p>\n<p class=\"bold-text\">{tagline}</p>",
        'dlid_intro'    => "is a convenient solution for renewing vehicle registrations and license plate decals, plus driver's licenses and IDs—all in one place. Simply follow the on-screen instructions (with voice assistance if needed) and complete the process with ease.",
        'dlid_tags'     => "<strong>Renew your tags</strong> by scanning the barcode on your renewal notice or driver's license or by manually entering your license plate number. After paying your taxes and fees, your new registration card and sticker are printed immediately!",
        'dlid_renewals' => "<strong>For driver's license and ID renewals</strong>, you can scan your DL or ID card, or manually enter the required information on the touchscreen. After payment, a receipt prints immediately. Your new card will be mailed to your address on file.",
    );

    // Max length of any HTML wording field
    const MAX_HTML_LEN = 5000;

    // class="" is the one attribute that can change how a page behaves (theme and Mapify styles
    // can position, hide or overlay content), so only these class names survive.
    public static function allowed_classes() {
        return array('bold-text', 'address', 'column-header');
    }

    // Tags allowed in the HTML wording fields. No headings (they would break the page's
    // heading order), no style/id/data/on* attributes, no media, forms, scripts or frames.
    public static function allowed_html() {
        return array(
            'p'      => array('class' => array()),
            'span'   => array('class' => array()),
            'strong' => array(),
            'em'     => array(),
            'b'      => array(),
            'i'      => array(),
            'br'     => array(),
            'ul'     => array(),
            'ol'     => array(),
            'li'     => array(),
            'a'      => array('href' => array(), 'title' => array()),
        );
    }

    // Only these URL schemes survive in links. Blocks javascript:, data:, vbscript: and the
    // encoded/whitespace-obfuscated variants (wp_kses normalizes them before checking).
    public static function allowed_protocols() {
        return array('http', 'https', 'mailto', 'tel');
    }

    // Square brackets as entities WordPress will NOT turn back into brackets. Core's
    // do_shortcode() finishes with unescape_invalid_shortcodes(), which reverts &#91; and &#93;,
    // so the hex forms are used. Nothing the plugin prints can then run as a [shortcode].
    public static function defang_brackets($text) {
        return str_replace(array('[', ']'), array('&#x5B;', '&#x5D;'), $text);
    }

    // Which wording locations use unless a shortcode says otherwise.
    public static function template_mode() {
        $mode = self::get('template_mode');
        if (in_array($mode, array('standard', 'dlid', 'custom'), true)) {
            return $mode;
        }
        if (self::get('custom_enabled') === '1') {
            return 'custom';
        }
        return self::get('dlid_all') === '1' ? 'dlid' : 'standard';
    }

    // Shows a few typographic entities as the real character inside the admin text boxes, so
    // people see "—" rather than "&mdash;". They are saved back as characters; output is the same.
    public static function for_editing($html) {
        $map = array('&mdash;' => '—', '&ndash;' => '–', '&rsquo;' => '’', '&lsquo;' => '‘',
                     '&rdquo;' => '”', '&ldquo;' => '“', '&hellip;' => '…');
        return strtr((string) $html, $map);
    }

    // The one sanitizer for every HTML wording field. Runs on save AND again on output, so a
    // value written straight into the database is cleaned before it reaches a visitor.
    public static function clean_html($html, $truncate = true) {
        $html = is_string($html) ? $html : '';
        $html = str_replace("\0", '', $html);
        if ($truncate) {
            $html = function_exists('mb_substr')
                ? mb_substr($html, 0, self::MAX_HTML_LEN)
                : substr($html, 0, self::MAX_HTML_LEN);
        }
        // Comments, doctypes, CDATA and processing instructions have no use here. Removing them
        // also avoids a wp_kses hang on some malformed comments in WordPress 6.6 and 6.7.
        for ($i = 0; $i < 5; $i++) {
            $before = $html;
            $html = preg_replace('/<!--.*?-->/s', '', $html);
            $html = preg_replace('/<[!?][^>]*>?/', '', $html);
            if ($html === $before) {
                break;
            }
        }
        $html = wp_kses($html, self::allowed_html(), self::allowed_protocols());
        $html = preg_replace_callback('/\sclass=(["\'])(.*?)\1/is', function ($m) {
            $keep = array_intersect(preg_split('/\s+/', trim($m[2])), StateConfig::allowed_classes());
            return $keep ? ' class="' . implode(' ', $keep) . '"' : '';
        }, $html);
        return self::defang_brackets($html);
    }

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
        $input = is_array($input) ? $input : array();
        // A crafted request can send arrays or other non-text values; treat those as empty.
        $text = function ($key, $default = '') use ($input) {
            return (isset($input[$key]) && is_string($input[$key])) ? $input[$key] : $default;
        };
        $clean = array();
        $clean['program_name'] = sanitize_text_field($text('program_name'));
        $clean['description']  = sanitize_textarea_field($text('description'));
        $clean['instructions'] = sanitize_textarea_field($text('instructions'));
        $clean['tagline']      = sanitize_text_field($text('tagline'));
        $clean['faq_url']      = esc_url_raw($text('faq_url', '/faq'), self::allowed_protocols());
        $clean['faq_text']     = sanitize_text_field($text('faq_text'));
        $clean['decal_term']   = sanitize_text_field($text('decal_term'));
        $clean['holidays']     = sanitize_textarea_field($text('holidays'));
        $clean['filter_in_tab_order'] = !empty($input['filter_in_tab_order']) ? '1' : '0';
        // Wording choice. Older forms posted two checkboxes instead of the radio group.
        $mode = $text('template_mode');
        if (!in_array($mode, array('standard', 'dlid', 'custom'), true)) {
            $mode = !empty($input['custom_enabled']) ? 'custom' : (!empty($input['dlid_all']) ? 'dlid' : 'standard');
        }
        $clean['template_mode'] = $mode;
        $clean['dlid_all']      = '0';
        $clean['dlid_intro']    = self::clean_html($text('dlid_intro'));
        $clean['dlid_tags']     = self::clean_html($text('dlid_tags'));
        $clean['dlid_renewals'] = self::clean_html($text('dlid_renewals'));
        $clean['custom_enabled']  = '0';
        $clean['custom_template'] = self::clean_html($text('custom_template'));
        return $clean;
    }

    public static function get($key) {
        $config = self::stored();
        if (isset($config[$key]) && $config[$key] !== '') {
            return $config[$key];
        }
        return self::DEFAULTS[$key] ?? '';
    }

    public static function get_all() {
        return array_merge(self::DEFAULTS, array_filter(self::stored(), function($v) {
            return $v !== '';
        }));
    }

    // The saved option, limited to known keys holding text. Arrays, objects and other
    // non-text values (only possible through a direct database write) are ignored.
    private static function stored() {
        $config = get_option(self::OPTION_KEY, array());
        $out = array();
        if (is_array($config)) {
            foreach (self::DEFAULTS as $key => $default) {
                if (isset($config[$key]) && (is_string($config[$key]) || is_int($config[$key]))) {
                    $out[$key] = (string) $config[$key];
                }
            }
        }
        return $out;
    }
}
