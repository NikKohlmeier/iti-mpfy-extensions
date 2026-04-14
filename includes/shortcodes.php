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
        ), $atts, 'itimpfy_location_main');

        // Sanitize attributes
        $name = sanitize_text_field($atts['name']);
        $address = esc_html($atts['address']);
        $cash = $atts['cash'] ? true : false;
        $hours = esc_html($atts['hours']);
        $altHours = $atts['altHours'] ? true : false;

        // Create HTML output
        $output = $this->generate_location_main_html($name, $address, $cash, $hours, $altHours);

        return $output;
    }

    public function location_short_description_shortcode($atts) {
        $atts = shortcode_atts(array(
            'address' => '',
            'hours' => '',
        ), $atts, 'itimpfy_location_short_description');

        // Sanitize attributes
        $address = esc_html($atts['address']);
        $hours = esc_html($atts['hours']);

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
        $address = esc_html($atts['address']);
        $cash = $atts['cash'] ? true : false;

        // Generate output
        $output = $this->generate_tooltip_html($address, $cash,);

        return $output;
    }

    public function process_shortcodes_in_tooltip($text) {
        return do_shortcode($text);
    }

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
        $decal_term    = esc_html($config['decal_term']);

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