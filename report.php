<?php
declare(strict_types=1);

require(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/repository.php');

require_login();
$context = context_system::instance();
require_capability('enrol/bankpay:viewreports', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/enrol/bankpay/report.php'));
$PAGE->set_title(get_string('viewreports', 'enrol_bankpay'));
$PAGE->set_heading(get_string('viewreports', 'enrol_bankpay'));

global $DB;

$from = optional_param('from', 0, PARAM_INT);
$to = optional_param('to', 0, PARAM_INT);
$status = optional_param('status', '', PARAM_TEXT);
$username = optional_param('username', '', PARAM_USERNAME);
$download = optional_param('download', 0, PARAM_INT);

$params = [];
$where = [];
if ($from) {
    $where[] = 't.timecreated >= :from';
    $params['from'] = $from;
}
if ($to) {
    $where[] = 't.timecreated <= :to';
    $params['to'] = $to;
}
if ($status !== '') {
    $where[] = 't.status = :status';
    $params['status'] = $status;
}
if ($username !== '') {
    $user = $DB->get_record('user', ['username' => $username], 'id', IGNORE_MISSING);
    if ($user) {
        $where[] = 't.userid = :uid';
        $params['uid'] = $user->id;
    } else {
        $where[] = '1=0';
    }
}

$sql = "SELECT t.*, i.courses_json, u.username, c.shortname
        FROM {enrol_bankpay_tx} t
        LEFT JOIN {enrol_bankpay_payment_intents} i ON i.intentid = t.intentid
        LEFT JOIN {user} u ON u.id = t.userid
        LEFT JOIN {course} c ON c.id = t.courseid";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY t.timecreated DESC";

$rows = $DB->get_records_sql($sql, $params, 0, 5000);

if ($download) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=bankpay_transactions.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Time Created', 'Username', 'Course ID', 'Course Shortname', 'Courses (Intent)', 'Amount', 'Currency', 'Bank Reference', 'Status', 'Intent ID']);
    foreach ($rows as $row) {
        $courses = json_decode($row->courses_json ?? '[]', true);
        $course_list = implode(', ', array_map(function($cid) use ($DB) {
            $course = $DB->get_record('course', ['id' => $cid], 'shortname');
            return $course ? $course->shortname : "#$cid";
        }, $courses));
        fputcsv($out, [
            userdate($row->timecreated),
            $row->username ?? '',
            (int)$row->courseid,
            (string)($row->shortname ?? ''),
            $course_list,
            number_format((float)$row->amount, 2),
            $row->currency,
            $row->bankref,
            $row->status,
            $row->intentid ?? '',
        ]);
    }
    fclose($out);
    die();
}

echo $OUTPUT->header();

echo html_writer::tag('h3', get_string('filter_transactions', 'enrol_bankpay'));
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'mb-3']);
echo html_writer::div('From (epoch): ' . html_writer::empty_tag('input', ['name' => 'from', 'type' => 'number', 'value' => $from]));
echo html_writer::div('To (epoch): ' . html_writer::empty_tag('input', ['name' => 'to', 'type' => 'number', 'value' => $to]));
echo html_writer::div('Status: ' . html_writer::select(['' => 'Any', 'paid' => 'Paid', 'refunded' => 'Refunded'], 'status', $status, ''));
echo html_writer::div('Username: ' . html_writer::empty_tag('input', ['name' => 'username', 'value' => $username]));
echo html_writer::tag('button', 'Apply', ['type' => 'submit', 'class' => 'btn btn-secondary']);
echo ' ';
echo html_writer::link(new moodle_url('/enrol/bankpay/report.php', ['from' => $from, 'to' => $to, 'status' => $status, 'username' => $username, 'download' => 1]), 'Download CSV', ['class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

$table = new html_table();
$table->head = ['Time', 'Username', 'Course', 'Courses (Intent)', 'Amount', 'Currency', 'Bank Ref', 'Status', 'Intent ID'];
if ($rows) {
    foreach ($rows as $row) {
        $courses = json_decode($row->courses_json ?? '[]', true);
        $course_list = implode(', ', array_map(function($cid) use ($DB) {
            $course = $DB->get_record('course', ['id' => $cid], 'shortname');
            return $course ? s($course->shortname) : "#$cid";
        }, $courses));
        $table->data[] = [
            userdate($row->timecreated),
            s($row->username ?? ''),
            $row->courseid ? s($row->shortname ?? "#$row->courseid") : '-',
            $course_list ?: '-',
            number_format((float)$row->amount, 2),
            s($row->currency),
            s($row->bankref),
            s($row->status),
            s($row->intentid ?? ''),
        ];
    }
} else {
    $table->data[] = [get_string('no_data', 'enrol_bankpay'), '', '', '', '', '', '', '', ''];
}
echo html_writer::table($table);

echo $OUTPUT->footer();
?>