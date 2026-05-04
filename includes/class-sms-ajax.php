<?php
/**
 * AJAX Handlers — All wp_ajax_ actions with nonce verification.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class SMS_Ajax {

    public function __construct() {
        $actions = [
            'sms_get_dashboard_stats', 'sms_save_student', 'sms_get_students',
            'sms_delete_student', 'sms_save_staff', 'sms_get_staff',
            'sms_save_class', 'sms_get_classes', 'sms_save_timetable',
            'sms_get_timetable', 'sms_mark_attendance', 'sms_get_attendance',
            'sms_generate_fee_challan', 'sms_pay_fee', 'sms_get_fees',
            'sms_save_exam', 'sms_save_marks', 'sms_get_marks',
            'sms_get_report_data', 'sms_save_expense', 'sms_get_expenses',
            'sms_issue_book', 'sms_return_book', 'sms_get_library',
        ];
        foreach ( $actions as $action ) {
            add_action( 'wp_ajax_' . $action, [ $this, $action ] );
        }
    }

    private function verify() {
        if ( ! check_ajax_referer( 'sms_pro_nonce', 'nonce', false ) ) {
            wp_send_json_error( [ 'msg' => 'Security check failed.' ], 403 );
        }
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'msg' => 'Login required.' ], 401 );
        }
    }

    // ── Dashboard Stats ──────────────────────────────────────────────────────
    public function sms_get_dashboard_stats() {
        $this->verify();
        global $wpdb;
        $stats = [
            'students'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sms_students WHERE status='active'" ),
            'staff'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sms_staff WHERE status='active'" ),
            'classes'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sms_classes" ),
            'fees_due'   => (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount-paid_amount),0) FROM {$wpdb->prefix}sms_fees WHERE status IN('unpaid','partial')" ),
            'fees_collected' => (float) $wpdb->get_var( "SELECT COALESCE(SUM(paid_amount),0) FROM {$wpdb->prefix}sms_fees WHERE MONTH(paid_at)=MONTH(NOW())" ),
            'attendance_today' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sms_attendance WHERE date=CURDATE() AND status='present'" ),
        ];
        wp_send_json_success( $stats );
    }

    // ── Students ─────────────────────────────────────────────────────────────
    public function sms_save_student() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $table = $wpdb->prefix . 'sms_students';

        // Auto-generate roll number
        if ( empty( $d['roll_number'] ) ) {
            $last = (int) $wpdb->get_var( "SELECT MAX(id) FROM $table" );
            $d['roll_number'] = 'STU-' . str_pad( $last + 1, 5, '0', STR_PAD_LEFT );
        }

        $data = [
            'first_name'     => sanitize_text_field( $d['first_name'] ?? '' ),
            'last_name'      => sanitize_text_field( $d['last_name'] ?? '' ),
            'dob'            => sanitize_text_field( $d['dob'] ?? '' ),
            'gender'         => sanitize_text_field( $d['gender'] ?? 'male' ),
            'class_id'       => (int) ( $d['class_id'] ?? 0 ),
            'guardian_name'  => sanitize_text_field( $d['guardian_name'] ?? '' ),
            'guardian_phone' => sanitize_text_field( $d['guardian_phone'] ?? '' ),
            'guardian_email' => sanitize_email( $d['guardian_email'] ?? '' ),
            'roll_number'    => sanitize_text_field( $d['roll_number'] ),
            'status'         => 'active',
            'enrolled_at'    => current_time( 'Y-m-d' ),
        ];

        if ( ! empty( $d['id'] ) ) {
            $wpdb->update( $table, $data, [ 'id' => (int) $d['id'] ] );
            wp_send_json_success( [ 'msg' => 'Student updated.', 'id' => (int) $d['id'] ] );
        } else {
            $wpdb->insert( $table, $data );
            wp_send_json_success( [ 'msg' => 'Student added.', 'id' => $wpdb->insert_id, 'roll' => $data['roll_number'] ] );
        }
    }

    public function sms_get_students() {
        $this->verify();
        global $wpdb;
        $class_id = (int) ( $_POST['class_id'] ?? 0 );
        $where = $class_id ? $wpdb->prepare( "WHERE s.class_id=%d", $class_id ) : '';
        $rows = $wpdb->get_results(
            "SELECT s.*, c.name as class_name FROM {$wpdb->prefix}sms_students s
             LEFT JOIN {$wpdb->prefix}sms_classes c ON s.class_id=c.id
             $where ORDER BY s.first_name ASC LIMIT 200"
        );
        wp_send_json_success( $rows );
    }

    public function sms_delete_student() {
        $this->verify();
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized', 403 );
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'sms_students', [ 'status' => 'inactive' ], [ 'id' => (int) $_POST['id'] ] );
        wp_send_json_success( 'Student deactivated.' );
    }

    // ── Staff ─────────────────────────────────────────────────────────────────
    public function sms_save_staff() {
        $this->verify();
        global $wpdb;
        $d = $_POST; $table = $wpdb->prefix . 'sms_staff';
        if ( empty( $d['employee_code'] ) ) {
            $last = (int) $wpdb->get_var( "SELECT MAX(id) FROM $table" );
            $d['employee_code'] = 'EMP-' . str_pad( $last + 1, 4, '0', STR_PAD_LEFT );
        }
        $data = [
            'first_name'    => sanitize_text_field( $d['first_name'] ?? '' ),
            'last_name'     => sanitize_text_field( $d['last_name'] ?? '' ),
            'role'          => sanitize_text_field( $d['role'] ?? 'teacher' ),
            'phone'         => sanitize_text_field( $d['phone'] ?? '' ),
            'email'         => sanitize_email( $d['email'] ?? '' ),
            'base_salary'   => floatval( $d['base_salary'] ?? 0 ),
            'joining_date'  => sanitize_text_field( $d['joining_date'] ?? '' ),
            'employee_code' => sanitize_text_field( $d['employee_code'] ),
        ];
        if ( ! empty( $d['id'] ) ) {
            $wpdb->update( $table, $data, [ 'id' => (int) $d['id'] ] );
            wp_send_json_success( 'Staff updated.' );
        } else {
            $wpdb->insert( $table, $data );
            wp_send_json_success( [ 'msg' => 'Staff added.', 'id' => $wpdb->insert_id ] );
        }
    }

    public function sms_get_staff() {
        $this->verify();
        global $wpdb;
        $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sms_staff WHERE status='active' ORDER BY first_name ASC LIMIT 200" );
        wp_send_json_success( $rows );
    }

    // ── Classes ───────────────────────────────────────────────────────────────
    public function sms_save_class() {
        $this->verify();
        global $wpdb;
        $d = $_POST; $table = $wpdb->prefix . 'sms_classes';
        $data = [
            'name'     => sanitize_text_field( $d['name'] ?? '' ),
            'section'  => sanitize_text_field( $d['section'] ?? '' ),
            'capacity' => (int) ( $d['capacity'] ?? 40 ),
        ];
        if ( ! empty( $d['id'] ) ) {
            $wpdb->update( $table, $data, [ 'id' => (int) $d['id'] ] ); wp_send_json_success( 'Updated.' );
        } else {
            $wpdb->insert( $table, $data ); wp_send_json_success( [ 'id' => $wpdb->insert_id ] );
        }
    }

    public function sms_get_classes() {
        $this->verify();
        global $wpdb;
        wp_send_json_success( $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sms_classes ORDER BY name ASC" ) );
    }

    // ── Timetable ─────────────────────────────────────────────────────────────
    public function sms_save_timetable() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $wpdb->replace( $wpdb->prefix . 'sms_timetable', [
            'class_id'   => (int) $d['class_id'],
            'subject_id' => (int) $d['subject_id'],
            'staff_id'   => (int) $d['staff_id'],
            'day_of_week'=> (int) $d['day_of_week'],
            'start_time' => sanitize_text_field( $d['start_time'] ),
            'end_time'   => sanitize_text_field( $d['end_time'] ),
            'room'       => sanitize_text_field( $d['room'] ?? '' ),
            'term'       => sanitize_text_field( $d['term'] ?? '' ),
        ] );
        wp_send_json_success( 'Timetable saved.' );
    }

    public function sms_get_timetable() {
        $this->verify();
        global $wpdb;
        $class_id = (int) ( $_POST['class_id'] ?? 0 );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT t.*, sub.name as subject_name, sub.code,
                    CONCAT(st.first_name,' ',st.last_name) as teacher_name
             FROM {$wpdb->prefix}sms_timetable t
             LEFT JOIN {$wpdb->prefix}sms_subjects sub ON t.subject_id=sub.id
             LEFT JOIN {$wpdb->prefix}sms_staff st ON t.staff_id=st.id
             WHERE t.class_id=%d ORDER BY t.day_of_week, t.start_time", $class_id
        ) );
        wp_send_json_success( $rows );
    }

    // ── Attendance ────────────────────────────────────────────────────────────
    public function sms_mark_attendance() {
        $this->verify();
        global $wpdb;
        $records = json_decode( stripslashes( $_POST['records'] ?? '[]' ), true );
        $date    = sanitize_text_field( $_POST['date'] ?? current_time('Y-m-d') );
        $inserted = 0;
        foreach ( $records as $r ) {
            $wpdb->replace( $wpdb->prefix . 'sms_attendance', [
                'student_id'  => (int) $r['student_id'],
                'record_type' => 'student',
                'date'        => $date,
                'status'      => sanitize_text_field( $r['status'] ),
                'marked_by'   => get_current_user_id(),
            ] );
            $inserted++;
        }
        wp_send_json_success( "Attendance saved for $inserted students." );
    }

    public function sms_get_attendance() {
        $this->verify();
        global $wpdb;
        $date     = sanitize_text_field( $_POST['date'] ?? date('Y-m-d') );
        $class_id = (int) ( $_POST['class_id'] ?? 0 );
        $where_class = $class_id ? $wpdb->prepare( "AND s.class_id=%d", $class_id ) : '';
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT a.*, CONCAT(s.first_name,' ',s.last_name) as student_name, s.roll_number
             FROM {$wpdb->prefix}sms_attendance a
             LEFT JOIN {$wpdb->prefix}sms_students s ON a.student_id=s.id
             WHERE a.date=%s AND a.record_type='student' $where_class", $date
        ) );
        wp_send_json_success( $rows );
    }

    // ── Fees ──────────────────────────────────────────────────────────────────
    public function sms_generate_fee_challan() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $challan_no = 'CH-' . date('Ymd') . '-' . wp_rand(1000,9999);
        $wpdb->insert( $wpdb->prefix . 'sms_fees', [
            'student_id'  => (int) $d['student_id'],
            'challan_no'  => $challan_no,
            'fee_type'    => sanitize_text_field( $d['fee_type'] ?? 'monthly' ),
            'due_date'    => sanitize_text_field( $d['due_date'] ),
            'amount'      => floatval( $d['amount'] ),
            'discount'    => floatval( $d['discount'] ?? 0 ),
            'discount_reason' => sanitize_text_field( $d['discount_reason'] ?? '' ),
            'status'      => 'unpaid',
        ] );
        wp_send_json_success( [ 'challan_no' => $challan_no, 'id' => $wpdb->insert_id ] );
    }

    public function sms_pay_fee() {
        $this->verify();
        global $wpdb;
        $id = (int) $_POST['id'];
        $fee = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}sms_fees WHERE id=%d", $id ) );
        if ( ! $fee ) { wp_send_json_error( 'Fee record not found.' ); }
        $paid = floatval( $_POST['amount'] );
        $total_paid = $fee->paid_amount + $paid;
        $net = $fee->amount - $fee->discount;
        $status = $total_paid >= $net ? 'paid' : 'partial';
        $wpdb->update( $wpdb->prefix . 'sms_fees', [
            'paid_amount'    => $total_paid,
            'payment_method' => sanitize_text_field( $_POST['method'] ?? 'cash' ),
            'status'         => $status,
            'paid_at'        => current_time('mysql'),
        ], [ 'id' => $id ] );
        wp_send_json_success( [ 'status' => $status, 'paid' => $total_paid ] );
    }

    public function sms_get_fees() {
        $this->verify();
        global $wpdb;
        $student_id = (int) ( $_POST['student_id'] ?? 0 );
        $where = $student_id ? $wpdb->prepare( "WHERE f.student_id=%d", $student_id ) : '';
        $rows = $wpdb->get_results(
            "SELECT f.*, CONCAT(s.first_name,' ',s.last_name) as student_name, s.roll_number
             FROM {$wpdb->prefix}sms_fees f
             LEFT JOIN {$wpdb->prefix}sms_students s ON f.student_id=s.id
             $where ORDER BY f.due_date DESC LIMIT 200"
        );
        wp_send_json_success( $rows );
    }

    // ── Exams & Marks ─────────────────────────────────────────────────────────
    public function sms_save_exam() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $wpdb->insert( $wpdb->prefix . 'sms_exams', [
            'class_id'    => (int) $d['class_id'],
            'subject_id'  => (int) $d['subject_id'],
            'exam_name'   => sanitize_text_field( $d['exam_name'] ),
            'exam_date'   => sanitize_text_field( $d['exam_date'] ),
            'total_marks' => floatval( $d['total_marks'] ?? 100 ),
            'pass_marks'  => floatval( $d['pass_marks'] ?? 40 ),
            'term'        => sanitize_text_field( $d['term'] ?? '' ),
        ] );
        wp_send_json_success( [ 'id' => $wpdb->insert_id ] );
    }

    public function sms_save_marks() {
        $this->verify();
        global $wpdb;
        $exam_id = (int) $_POST['exam_id'];
        $marks_data = json_decode( stripslashes( $_POST['marks'] ?? '[]' ), true );
        foreach ( $marks_data as $m ) {
            $marks = floatval( $m['marks'] );
            $exam  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}sms_exams WHERE id=%d", $exam_id ) );
            $grade = $this->calculate_grade( $marks, $exam->total_marks );
            $wpdb->replace( $wpdb->prefix . 'sms_marks', [
                'exam_id'    => $exam_id,
                'student_id' => (int) $m['student_id'],
                'marks'      => $marks,
                'grade'      => $grade,
            ] );
        }
        wp_send_json_success( 'Marks saved.' );
    }

    private function calculate_grade( $marks, $total ) {
        $pct = ( $marks / $total ) * 100;
        if ( $pct >= 90 ) return 'A+';
        if ( $pct >= 80 ) return 'A';
        if ( $pct >= 70 ) return 'B';
        if ( $pct >= 60 ) return 'C';
        if ( $pct >= 50 ) return 'D';
        return 'F';
    }

    public function sms_get_marks() {
        $this->verify();
        global $wpdb;
        $exam_id = (int) ( $_POST['exam_id'] ?? 0 );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT m.*, CONCAT(s.first_name,' ',s.last_name) as student_name, s.roll_number
             FROM {$wpdb->prefix}sms_marks m
             LEFT JOIN {$wpdb->prefix}sms_students s ON m.student_id=s.id
             WHERE m.exam_id=%d ORDER BY m.marks DESC", $exam_id
        ) );
        wp_send_json_success( $rows );
    }

    // ── Expenses ──────────────────────────────────────────────────────────────
    public function sms_save_expense() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $wpdb->insert( $wpdb->prefix . 'sms_expenses', [
            'category'     => sanitize_text_field( $d['category'] ),
            'description'  => sanitize_textarea_field( $d['description'] ?? '' ),
            'amount'       => floatval( $d['amount'] ),
            'expense_date' => sanitize_text_field( $d['expense_date'] ?? current_time('Y-m-d') ),
            'added_by'     => get_current_user_id(),
        ] );
        wp_send_json_success( 'Expense saved.' );
    }

    public function sms_get_expenses() {
        $this->verify();
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}sms_expenses ORDER BY expense_date DESC LIMIT 200"
        );
        wp_send_json_success( $rows );
    }

    // ── Library ───────────────────────────────────────────────────────────────
    public function sms_issue_book() {
        $this->verify();
        global $wpdb;
        $d = $_POST;
        $wpdb->insert( $wpdb->prefix . 'sms_library_issues', [
            'book_id'    => (int) $d['book_id'],
            'student_id' => (int) ( $d['student_id'] ?? 0 ),
            'issue_date' => current_time('Y-m-d'),
            'due_date'   => sanitize_text_field( $d['due_date'] ),
            'status'     => 'issued',
        ] );
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}sms_library SET available=available-1 WHERE id=%d AND available>0",
            (int) $d['book_id']
        ) );
        wp_send_json_success( 'Book issued.' );
    }

    public function sms_return_book() {
        $this->verify();
        global $wpdb;
        $issue_id = (int) $_POST['issue_id'];
        $issue    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}sms_library_issues WHERE id=%d", $issue_id ) );
        if ( ! $issue ) { wp_send_json_error('Record not found.'); }
        $fine = 0;
        if ( date('Y-m-d') > $issue->due_date ) {
            $days = (strtotime('now') - strtotime($issue->due_date)) / 86400;
            $fine = ceil($days) * 5; // PKR 5/day
        }
        $wpdb->update( $wpdb->prefix . 'sms_library_issues', [
            'return_date' => current_time('Y-m-d'),
            'status'      => 'returned',
            'fine'        => $fine,
        ], [ 'id' => $issue_id ] );
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}sms_library SET available=available+1 WHERE id=%d",
            $issue->book_id
        ) );
        wp_send_json_success( [ 'fine' => $fine, 'msg' => 'Book returned.' ] );
    }

    public function sms_get_library() {
        $this->verify();
        global $wpdb;
        wp_send_json_success( $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sms_library ORDER BY title ASC LIMIT 500" ) );
    }

    // ── Reports ───────────────────────────────────────────────────────────────
    public function sms_get_report_data() {
        $this->verify();
        global $wpdb;
        $type = sanitize_text_field( $_POST['report_type'] ?? 'monthly_fees' );
        $data = [];
        switch ( $type ) {
            case 'monthly_fees':
                $data = $wpdb->get_results(
                    "SELECT DATE_FORMAT(due_date,'%Y-%m') as month,
                            SUM(amount-discount) as billed, SUM(paid_amount) as collected
                     FROM {$wpdb->prefix}sms_fees
                     GROUP BY month ORDER BY month DESC LIMIT 12"
                );
                break;
            case 'attendance_summary':
                $data = $wpdb->get_results(
                    "SELECT date, COUNT(*) as total,
                            SUM(status='present') as present,
                            SUM(status='absent') as absent
                     FROM {$wpdb->prefix}sms_attendance
                     WHERE record_type='student' AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                     GROUP BY date ORDER BY date DESC"
                );
                break;
            case 'class_performance':
                $data = $wpdb->get_results(
                    "SELECT c.name as class_name,
                            ROUND(AVG(m.marks/e.total_marks*100),2) as avg_pct
                     FROM {$wpdb->prefix}sms_marks m
                     JOIN {$wpdb->prefix}sms_exams e ON m.exam_id=e.id
                     JOIN {$wpdb->prefix}sms_classes c ON e.class_id=c.id
                     GROUP BY c.id ORDER BY avg_pct DESC"
                );
                break;
        }
        wp_send_json_success( $data );
    }
}

new SMS_Ajax();
