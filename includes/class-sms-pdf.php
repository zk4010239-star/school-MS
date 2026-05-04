<?php
/** PDF Generation stub — extend with DomPDF/TCPDF as needed */
if ( ! defined( 'ABSPATH' ) ) exit;
class SMS_PDF {
    public static function result_card( $student_id, $exam_ids = [] ) { /* DomPDF integration point */ }
    public static function fee_challan( $fee_id ) { /* DomPDF integration point */ }
}
new SMS_PDF();
