<?php
/**
 * Template Override — Standalone App Shell
 * Hijacks /sms-portal/ completely from the WordPress theme.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class SMS_Template {

    public function __construct() {
        add_filter( 'template_include', [ $this, 'intercept_portal_template' ], 99 );
        add_filter( 'theme_page_templates', [ $this, 'register_blank_template' ] );
    }

    /**
     * Register the "Blank Canvas" template in the page attributes dropdown.
     */
    public function register_blank_template( $templates ) {
        $templates['sms-blank-canvas'] = 'SMS Pro — Blank Canvas';
        return $templates;
    }

    /**
     * Intercept the portal page and serve our own template.
     */
    public function intercept_portal_template( $template ) {
        if ( ! is_page( SMS_PRO_SLUG ) && ! is_page( get_option( 'sms_pro_portal_page_id' ) ) ) {
            return $template;
        }
        $custom = SMS_PRO_DIR . 'templates/portal.php';
        if ( file_exists( $custom ) ) {
            return $custom;
        }
        return $template;
    }
}

new SMS_Template();
