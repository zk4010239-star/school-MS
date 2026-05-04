<?php
/**
 * Asset Enqueuing — Loads CSS/JS only on the SMS Portal page.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class SMS_Assets {

    public function __construct() {
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_portal_assets' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
    }

    public function enqueue_portal_assets() {
        if ( ! is_page( SMS_PRO_SLUG ) && ! is_page( get_option( 'sms_pro_portal_page_id' ) ) ) {
            return;
        }
        // Google Fonts — Inter
        wp_enqueue_style(
            'sms-pro-google-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap',
            [],
            null
        );
        // Main App CSS
        wp_enqueue_style(
            'sms-pro-app',
            SMS_PRO_URL . 'assets/css/app.css',
            [ 'sms-pro-google-fonts' ],
            SMS_PRO_VERSION
        );
        // Dashboard CSS
        wp_enqueue_style(
            'sms-pro-dashboard',
            SMS_PRO_URL . 'assets/css/dashboard.css',
            [ 'sms-pro-app' ],
            SMS_PRO_VERSION
        );
        // App JS
        wp_enqueue_script(
            'sms-pro-app-js',
            SMS_PRO_URL . 'assets/js/app.js',
            [ 'jquery' ],
            SMS_PRO_VERSION,
            true
        );
        wp_localize_script( 'sms-pro-app-js', 'SMS_PRO', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'sms_pro_nonce' ),
            'user_id'  => get_current_user_id(),
            'version'  => SMS_PRO_VERSION,
        ] );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'sms-pro' ) === false ) return;
        wp_enqueue_style( 'sms-pro-admin', SMS_PRO_URL . 'assets/css/admin.css', [], SMS_PRO_VERSION );
    }
}

new SMS_Assets();
