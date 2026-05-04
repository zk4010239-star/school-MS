<?php
/**
 * Shortcode: [sms_main_dashboard]
 * Renders the full standalone App Shell.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class SMS_Shortcode {
    public function __construct() {
        add_shortcode( 'sms_main_dashboard', [ $this, 'render' ] );
    }
    public function render() {
        if ( ! is_user_logged_in() ) {
            return '<div class="sms-login-wall"><p>Please <a href="' . wp_login_url( get_permalink() ) . '">login</a> to access the School Portal.</p></div>';
        }
        ob_start();
        include SMS_PRO_DIR . 'templates/portal.php';
        return ob_get_clean();
    }
}
new SMS_Shortcode();
