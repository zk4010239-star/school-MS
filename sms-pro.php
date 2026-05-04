<?php
/**
 * Plugin Name:       SMS Pro - Ultimate School Management SaaS
 * Plugin URI:        https://sikandar.dev/sms-pro
 * Description:       A high-end, SaaS-ready School Management System with multi-branch support, academic intelligence, financial suite, and a stunning standalone frontend portal.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sikandar Hayat Baba
 * Author URI:        https://sikandar.dev
 * License:           GPL v2 or later
 * Text Domain:       sms-pro
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// ─────────────────────────────────────────────────────────────────────────────
// CONSTANTS
// ─────────────────────────────────────────────────────────────────────────────
define( 'SMS_PRO_VERSION',   '1.0.0' );
define( 'SMS_PRO_DIR',       plugin_dir_path( __FILE__ ) );
define( 'SMS_PRO_URL',       plugin_dir_url( __FILE__ ) );
define( 'SMS_PRO_SLUG',      'sms-portal' );
define( 'SMS_PRO_DB_VERSION','1.0' );

// ─────────────────────────────────────────────────────────────────────────────
// ACTIVATION HOOK — Zero-Touch Setup
// ─────────────────────────────────────────────────────────────────────────────
register_activation_hook( __FILE__, 'sms_pro_activate' );
function sms_pro_activate() {
    sms_pro_create_tables();
    sms_pro_create_portal_page();
    sms_pro_seed_defaults();
    update_option( 'sms_pro_db_version', SMS_PRO_DB_VERSION );
    flush_rewrite_rules();
}

// ─────────────────────────────────────────────────────────────────────────────
// DEACTIVATION HOOK
// ─────────────────────────────────────────────────────────────────────────────
register_deactivation_hook( __FILE__, 'sms_pro_deactivate' );
function sms_pro_deactivate() {
    flush_rewrite_rules();
}

// ─────────────────────────────────────────────────────────────────────────────
// DATABASE: Create Custom Tables
// ─────────────────────────────────────────────────────────────────────────────
function sms_pro_create_tables() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // Schools / Branches
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_schools (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name        VARCHAR(255)    NOT NULL,
        branch_code VARCHAR(50)     NOT NULL UNIQUE,
        address     TEXT,
        phone       VARCHAR(30),
        email       VARCHAR(100),
        logo_url    VARCHAR(500),
        status      TINYINT(1)      NOT NULL DEFAULT 1,
        created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;" );

    // Classes
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_classes (
        id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id  BIGINT UNSIGNED NOT NULL DEFAULT 1,
        name       VARCHAR(100)    NOT NULL,
        section    VARCHAR(50),
        capacity   INT             NOT NULL DEFAULT 40,
        class_teacher_id BIGINT UNSIGNED,
        created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;" );

    // Subjects
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_subjects (
        id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id  BIGINT UNSIGNED NOT NULL DEFAULT 1,
        class_id   BIGINT UNSIGNED NOT NULL,
        name       VARCHAR(150)    NOT NULL,
        code       VARCHAR(30),
        credit_hrs TINYINT         NOT NULL DEFAULT 1,
        PRIMARY KEY (id)
    ) $charset;" );

    // Students
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_students (
        id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id       BIGINT UNSIGNED NOT NULL DEFAULT 1,
        roll_number     VARCHAR(30)     NOT NULL UNIQUE,
        first_name      VARCHAR(100)    NOT NULL,
        last_name       VARCHAR(100)    NOT NULL,
        dob             DATE,
        gender          ENUM('male','female','other'),
        class_id        BIGINT UNSIGNED,
        guardian_name   VARCHAR(200),
        guardian_phone  VARCHAR(30),
        guardian_email  VARCHAR(100),
        address         TEXT,
        photo_url       VARCHAR(500),
        birth_cert_url  VARCHAR(500),
        cnic_url        VARCHAR(500),
        sibling_id      BIGINT UNSIGNED,
        status          ENUM('active','inactive','graduated','expelled') NOT NULL DEFAULT 'active',
        enrolled_at     DATE,
        created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_class (class_id),
        KEY idx_school (school_id)
    ) $charset;" );

    // Staff
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_staff (
        id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id      BIGINT UNSIGNED NOT NULL DEFAULT 1,
        wp_user_id     BIGINT UNSIGNED,
        employee_code  VARCHAR(30)     NOT NULL UNIQUE,
        first_name     VARCHAR(100)    NOT NULL,
        last_name      VARCHAR(100)    NOT NULL,
        role           ENUM('teacher','admin','accountant','librarian','counselor','other') NOT NULL DEFAULT 'teacher',
        phone          VARCHAR(30),
        email          VARCHAR(100),
        base_salary    DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
        joining_date   DATE,
        status         ENUM('active','inactive','resigned') NOT NULL DEFAULT 'active',
        created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;" );

    // Timetable
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_timetable (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        class_id    BIGINT UNSIGNED NOT NULL,
        subject_id  BIGINT UNSIGNED NOT NULL,
        staff_id    BIGINT UNSIGNED NOT NULL,
        day_of_week TINYINT NOT NULL COMMENT '1=Mon,2=Tue,3=Wed,4=Thu,5=Fri,6=Sat',
        start_time  TIME    NOT NULL,
        end_time    TIME    NOT NULL,
        room        VARCHAR(50),
        term        VARCHAR(30),
        PRIMARY KEY (id),
        KEY idx_class_day (class_id, day_of_week)
    ) $charset;" );

    // Attendance
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_attendance (
        id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id      BIGINT UNSIGNED NOT NULL DEFAULT 1,
        student_id     BIGINT UNSIGNED,
        staff_id       BIGINT UNSIGNED,
        record_type    ENUM('student','staff') NOT NULL DEFAULT 'student',
        date           DATE            NOT NULL,
        status         ENUM('present','absent','late','early_departure','leave') NOT NULL,
        remarks        VARCHAR(255),
        marked_by      BIGINT UNSIGNED,
        created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_attendance (student_id, staff_id, date, record_type),
        KEY idx_date (date),
        KEY idx_student (student_id)
    ) $charset;" );

    // Fee Challans
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_fees (
        id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id     BIGINT UNSIGNED NOT NULL DEFAULT 1,
        student_id    BIGINT UNSIGNED NOT NULL,
        challan_no    VARCHAR(50)     NOT NULL UNIQUE,
        fee_type      ENUM('monthly','term','admission','exam','transport','other') NOT NULL DEFAULT 'monthly',
        due_date      DATE            NOT NULL,
        amount        DECIMAL(12,2)   NOT NULL,
        discount      DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
        discount_reason VARCHAR(255),
        paid_amount   DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
        paid_at       DATETIME,
        payment_method ENUM('cash','bank','online','cheque') DEFAULT 'cash',
        status        ENUM('unpaid','partial','paid','overdue') NOT NULL DEFAULT 'unpaid',
        notes         TEXT,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_student_fee (student_id),
        KEY idx_due (due_date)
    ) $charset;" );

    // Payroll
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_payroll (
        id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id    BIGINT UNSIGNED NOT NULL DEFAULT 1,
        staff_id     BIGINT UNSIGNED NOT NULL,
        month_year   VARCHAR(10)     NOT NULL COMMENT 'YYYY-MM',
        base_salary  DECIMAL(12,2)   NOT NULL,
        allowances   DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
        deductions   DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
        net_salary   DECIMAL(12,2)   NOT NULL,
        paid_at      DATETIME,
        status       ENUM('pending','paid') NOT NULL DEFAULT 'pending',
        PRIMARY KEY (id),
        UNIQUE KEY uniq_payroll (staff_id, month_year)
    ) $charset;" );

    // Expenses
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_expenses (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        category    VARCHAR(100)    NOT NULL,
        description TEXT,
        amount      DECIMAL(12,2)   NOT NULL,
        expense_date DATE           NOT NULL,
        receipt_url VARCHAR(500),
        added_by    BIGINT UNSIGNED,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;" );

    // Exams
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_exams (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        class_id    BIGINT UNSIGNED NOT NULL,
        subject_id  BIGINT UNSIGNED NOT NULL,
        exam_name   VARCHAR(150)    NOT NULL,
        exam_date   DATE            NOT NULL,
        start_time  TIME,
        total_marks DECIMAL(6,2)    NOT NULL DEFAULT 100,
        pass_marks  DECIMAL(6,2)    NOT NULL DEFAULT 40,
        term        VARCHAR(30),
        room        VARCHAR(50),
        PRIMARY KEY (id)
    ) $charset;" );

    // Marks / Gradebook
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_marks (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        exam_id     BIGINT UNSIGNED NOT NULL,
        student_id  BIGINT UNSIGNED NOT NULL,
        marks       DECIMAL(6,2),
        grade       VARCHAR(5),
        remarks     VARCHAR(255),
        PRIMARY KEY (id),
        UNIQUE KEY uniq_exam_student (exam_id, student_id)
    ) $charset;" );

    // Library
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_library (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        isbn        VARCHAR(30),
        title       VARCHAR(255)    NOT NULL,
        author      VARCHAR(200),
        category    VARCHAR(100),
        quantity    INT             NOT NULL DEFAULT 1,
        available   INT             NOT NULL DEFAULT 1,
        PRIMARY KEY (id)
    ) $charset;" );

    // Library Issues
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_library_issues (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        book_id     BIGINT UNSIGNED NOT NULL,
        student_id  BIGINT UNSIGNED,
        staff_id    BIGINT UNSIGNED,
        issue_date  DATE            NOT NULL,
        due_date    DATE            NOT NULL,
        return_date DATE,
        fine        DECIMAL(8,2)    NOT NULL DEFAULT 0.00,
        status      ENUM('issued','returned','overdue') NOT NULL DEFAULT 'issued',
        PRIMARY KEY (id)
    ) $charset;" );

    // Settings
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_settings (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        option_key  VARCHAR(191)    NOT NULL,
        option_value LONGTEXT,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_setting (school_id, option_key)
    ) $charset;" );

    // Notifications Log
    dbDelta( "CREATE TABLE {$wpdb->prefix}sms_notifications (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        school_id   BIGINT UNSIGNED NOT NULL DEFAULT 1,
        type        ENUM('sms','whatsapp','email','push') NOT NULL,
        recipient   VARCHAR(200)    NOT NULL,
        subject     VARCHAR(255),
        message     TEXT            NOT NULL,
        status      ENUM('sent','failed','pending') NOT NULL DEFAULT 'pending',
        sent_at     DATETIME,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;" );
}

// ─────────────────────────────────────────────────────────────────────────────
// Create Portal Page on Activation
// ─────────────────────────────────────────────────────────────────────────────
function sms_pro_create_portal_page() {
    $slug = SMS_PRO_SLUG;
    $existing = get_page_by_path( $slug );
    if ( ! $existing ) {
        $page_id = wp_insert_post( [
            'post_title'     => 'SMS Pro Portal',
            'post_name'      => $slug,
            'post_content'   => '[sms_main_dashboard]',
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'comment_status' => 'closed',
        ] );
        if ( $page_id && ! is_wp_error( $page_id ) ) {
            update_post_meta( $page_id, '_wp_page_template', 'sms-blank-canvas' );
            update_option( 'sms_pro_portal_page_id', $page_id );
        }
    } else {
        update_option( 'sms_pro_portal_page_id', $existing->ID );
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Seed Demo / Default Data
// ─────────────────────────────────────────────────────────────────────────────
function sms_pro_seed_defaults() {
    global $wpdb;
    $school_table = $wpdb->prefix . 'sms_schools';
    $count = $wpdb->get_var( "SELECT COUNT(*) FROM $school_table" );
    if ( (int) $count === 0 ) {
        $wpdb->insert( $school_table, [
            'name'        => 'SMS Pro Academy',
            'branch_code' => 'MAIN-001',
            'address'     => '123 Education Lane, Knowledge City',
            'phone'       => '+92-300-0000000',
            'email'       => 'admin@smspro.dev',
        ] );
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// LOAD MODULES
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', 'sms_pro_load_modules' );
function sms_pro_load_modules() {
    $modules = [
        'includes/class-sms-assets.php',
        'includes/class-sms-template.php',
        'includes/class-sms-ajax.php',
        'includes/class-sms-shortcode.php',
        'includes/class-sms-pdf.php',
    ];
    foreach ( $modules as $module ) {
        $path = SMS_PRO_DIR . $module;
        if ( file_exists( $path ) ) {
            require_once $path;
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN MENU
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'admin_menu', 'sms_pro_admin_menu' );
function sms_pro_admin_menu() {
    add_menu_page(
        'SMS Pro',
        'SMS Pro',
        'manage_options',
        'sms-pro-dashboard',
        'sms_pro_admin_dashboard',
        'dashicons-welcome-learn-more',
        2
    );
    add_submenu_page( 'sms-pro-dashboard', 'Portal Link', 'Open Portal', 'manage_options', 'sms-pro-portal-link', 'sms_pro_portal_redirect_admin' );
}

function sms_pro_admin_dashboard() {
    $portal_url = home_url( '/' . SMS_PRO_SLUG . '/' );
    echo '<div class="wrap"><h1>SMS Pro — Control Panel</h1>';
    echo '<p>Your school portal is live at: <a href="' . esc_url( $portal_url ) . '" target="_blank">' . esc_html( $portal_url ) . '</a></p>';
    echo '<a href="' . esc_url( $portal_url ) . '" target="_blank" class="button button-primary">Open SMS Portal &rarr;</a></div>';
}

function sms_pro_portal_redirect_admin() {
    wp_redirect( home_url( '/' . SMS_PRO_SLUG . '/' ) );
    exit;
}
