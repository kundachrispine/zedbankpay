<?php
require_once('../../config.php');
require_once($CFG->dirroot.'/enrol/bankpay/lib.php');

require_login();
$courseid = required_param('courseid', PARAM_INT);
$instanceid = required_param('instanceid', PARAM_INT);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);
require_capability('enrol/bankpay:enrol', $context);

$plugin = enrol_get_plugin('bankpay');
$instance = $DB->get_record('enrol', ['id' => $instanceid, 'courseid' => $courseid, 'enrol' => 'bankpay'], '*', MUST_EXIST);

$plugin->enrol_page_hook($instance);
?>