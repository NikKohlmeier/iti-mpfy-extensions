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
        $clean['decal_term']   = sanitize_text_field($input['decal_term'] ?? '');
        $clean['holidays']     = sanitize_textarea_field($input['holidays'] ?? '');
        $clean['filter_in_tab_order'] = !empty($input['filter_in_tab_order']) ? '1' : '0';
        return $clean;
    }

    public static function get($key) {
        $config = get_option(self::OPTION_KEY, array());
        if (isset($config[$key]) && $config[$key] !== '') {
            return $config[$key];
        }
        return self::DEFAULTS[$key] ?? '';
    }

    public static function get_all() {
        $config = get_option(self::OPTION_KEY, array());
        return array_merge(self::DEFAULTS, array_filter($config, function($v) {
            return $v !== '';
        }));
    }
}
