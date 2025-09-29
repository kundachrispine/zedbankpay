<?php
require_once('../../config.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/repository.php');

require_login();
$context = context_system::instance();
require_capability('enrol/bankpay:config', $context);

$PAGE->set_url('/enrol/bankpay/manageintents.php');
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_intents', 'enrol_bankpay'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage_intents', 'enrol_bankpay'));

$intents = $DB->get_records('enrol_bankpay_payment_intents');
$table = new \html_table();
$table->head = ['Intent ID', 'User ID', 'Courses', 'Amount', 'Status', 'Expires At'];
foreach ($intents as $intent) {
    $table->data[] = [
        $intent->intentid,
        $intent->userid,
        $intent->courses_json,
        $intent->amount . ' ' . $intent->currency,
        $intent->status,
        userdate($intent->expiresat),
    ];
}
echo html_writer::table($table);

echo $OUTPUT->footer();
?>