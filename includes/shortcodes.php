<?php
class LocationShortcode {
    public function __construct() {
        $this->register_shortcodes();
        add_filter('mpfy_map_location_tooltip_text', array($this, 'process_shortcodes_in_tooltip'), 10, 1);
    }

    private function register_shortcodes() {
        // New shortcode names
        add_shortcode('neumo_location_main', array($this, 'location_main_shortcode'));
        add_shortcode('neumo_location_short_description', array($this, 'location_short_description_shortcode'));
        add_shortcode('neumo_location_tooltip', array($this, 'location_tooltip_shortcode'));

        // Legacy aliases — keep old names working for existing content
        add_shortcode('itimpfy_location_main', array($this, 'location_main_shortcode'));
        add_shortcode('itimpfy_location_short_description', array($this, 'location_short_description_shortcode'));
        add_shortcode('itimpfy_location_tooltip', array($this, 'location_tooltip_shortcode'));
    }

    public function location_main_shortcode($atts) {
        $atts = shortcode_atts(array(
            'name' => '',
            'address' => '',
            'cash' => '',
            'hours' => '',
            'altHours' => '',
            'dlid' => '',
            'template' => '',
        ), $atts, 'itimpfy_location_main');

        // Sanitize attributes
        $name = sanitize_text_field($atts['name']);
        $address = $this->safe_text($atts['address']);
        $cash = $atts['cash'] ? true : false;
        $hours = $this->safe_text($atts['hours']);
        $altHours = $atts['altHours'] ? true : false;
        $template = $this->resolve_template($atts['template'], $atts['dlid']);

        // Create HTML output
        $output = $this->generate_location_main_html($name, $address, $cash, $hours, $altHours, $template);

        return $output;
    }

    public function location_short_description_shortcode($atts) {
        $atts = shortcode_atts(array(
            'address' => '',
            'hours' => '',
        ), $atts, 'itimpfy_location_short_description');

        // Sanitize attributes
        $address = $this->safe_text($atts['address']);
        $hours = $this->safe_text($atts['hours']);

        // Generate output
        $output = $this->generate_short_description_html($address, $hours);

        return $output;
    }

    public function location_tooltip_shortcode($atts) {
        $atts = shortcode_atts(array(
            'address' => '',
            'cash' => '',
        ), $atts, 'itimpfy_location_tooltip');

        // Sanitize attributes
        $address = $this->safe_text($atts['address']);
        $cash = $atts['cash'] ? true : false;

        // Generate output
        $output = $this->generate_tooltip_html($address, $cash,);

        return $output;
    }

    public function process_shortcodes_in_tooltip($text) {
        return do_shortcode($text);
    }

    // Which left-column template a location uses: 'standard', 'dlid' or 'custom'.
    // template="..." on the shortcode wins. Otherwise the State Config choice applies, except that
    // dlid="true"/"false" can still switch one location between standard and DL/ID wording.
    private function resolve_template($template_att, $dlid_att) {
        $template = strtolower(trim($template_att));
        if (in_array($template, array('standard', 'dlid', 'custom'), true)) {
            return $template;
        }
        $mode = StateConfig::template_mode();
        if ($mode === 'custom') {
            return 'custom';
        }
        $dlid_att = strtolower(trim($dlid_att));
        if (in_array($dlid_att, array('true', '1', 'yes'), true)) {
            return 'dlid';
        }
        if (in_array($dlid_att, array('false', '0', 'no'), true)) {
            return 'standard';
        }
        return $mode;
    }

    // Plain-text values dropped into templates: escaped, and brackets neutralised so a store
    // name like "[gallery]" can't be run as a shortcode later.
    private function safe_text($value) {
        return StateConfig::defang_brackets(esc_html($value));
    }

    // Same for a URL placed in an href: only http, https, mailto, tel or relative survive.
    private function safe_url($url) {
        return StateConfig::defang_brackets(esc_url($url, StateConfig::allowed_protocols()));
    }

    // Left column for locations that also renew driver's licenses and IDs.
    // Wording comes from State Config (DL/ID fields); only the store name and address are per location.
    private function generate_dlid_column_html($name, $address, $config) {
        $program_label = $config['program_name']
            ? 'the ' . $this->safe_text($config['program_name'])
            : 'the kiosk';
        $intro    = StateConfig::clean_html($config['dlid_intro']);
        $tags     = StateConfig::clean_html($config['dlid_tags']);
        $renewals = StateConfig::clean_html($config['dlid_renewals']);
        $tagline  = $this->safe_text($config['tagline']);
        $name     = $this->safe_text($name);

        return <<<HTML
    <div class="main-container">
        <div class="column-container">
            <p class="address bold-text">$address</p>
            <p>Located inside the $name, $program_label $intro</p>
            <p>$tags</p>
            <p>$renewals</p>
            <p class="bold-text">$tagline</p>
        </div>
HTML;
    }

    // Left column from the State Config custom template. The template is cleaned with the
    // strict allow-list, {tokens} are swapped for escaped values (one pass, so a value can't
    // introduce another token), and the result is cleaned once more.
    private function generate_custom_column_html($name, $address, $config) {
        $template = StateConfig::clean_html($config['custom_template']);
        $program  = $config['program_name'] ? $config['program_name'] : 'kiosk';
        $tokens = array(
            '{name}'       => $this->safe_text($name),
            '{address}'    => $address,
            '{program}'    => $this->safe_text($program),
            '{tagline}'    => $this->safe_text($config['tagline']),
            '{decal_term}' => $this->safe_text($config['decal_term']),
            '{faq_text}'   => $this->safe_text($config['faq_text']),
            '{faq_url}'    => $this->safe_url($config['faq_url']),
        );
        // Clean AGAIN after the swap. A placeholder inside an attribute (href="{name}") would
        // otherwise let an editor's shortcode value become a javascript: or data: link.
        $body = StateConfig::clean_html(strtr($template, $tokens), false);

        return '    <div class="main-container">
        <div class="column-container">
' . $body . '
        </div>
';
    }

    private function generate_location_main_html($name, $address, $cash, $hours, $altHours, $template = 'standard') {
        $config = StateConfig::get_all();

        $program_label = $config['program_name']
            ? 'the self-service ' . $this->safe_text($config['program_name'])
            : 'the self-service kiosk';
        $description   = $this->safe_text($config['description']);
        $instructions  = $this->safe_text($config['instructions']);
        $tagline       = $this->safe_text($config['tagline']);
        $faq_url       = $this->safe_url($config['faq_url']);
        $faq_text      = $this->safe_text($config['faq_text']);
        $decal_term    = $this->safe_text($config['decal_term']);
        $name          = $this->safe_text($name);

        if ($template === 'custom') {
            $output = $this->generate_custom_column_html($name, $address, $config);
        } elseif ($template === 'dlid') {
            $output = $this->generate_dlid_column_html($name, $address, $config);
        } else {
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
 <strong>credit card</strong> or <strong>debit card</strong>, and your registration form and $decal_term prints immediately.</p>
            <p>Questions? <a href="$faq_url">$faq_text</a></p>
            <p>$tagline</p>
        </div>
HTML;
        }

        $output .= <<<HTML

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
                    $output .= '<li>' . $this->safe_text($holiday) . '</li>';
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

    private function generate_short_description_html($address, $hours) {
        $output = <<<HTML
        <div class="short-description-address bold-text">$address</div>
        <ul>
    HTML;
    
        // Display hours table
        $hours_rows = explode(';', $hours);
        foreach ($hours_rows as $hours) {
            $output .= "<li>$hours</li>";
        }
    
        $output .= <<<HTML
        </ul>
    HTML;
    
        return $output;
    }

    private function generate_tooltip_html($address, $cash) {
        $output = <<<HTML
        <div class="tooltip-address">
            <p>$address</p>
        </div><br>
        <div>
            <p><strong>PAYMENT OPTIONS</strong></p>
            <p>
    HTML;
    
        if ($cash) {
            $output .= 'Cash, ';
        }
    
        $output .= <<<HTML
            Credit & Debit Cards
            </p>
        </div>
        <div class="tooltip-directions">[directions]</div>
    HTML;
    
        return $output;
    }
}