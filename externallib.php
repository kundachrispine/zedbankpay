<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot.'/enrol/bankpay/classes/external/get_student.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/external/create_intent.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/external/get_intent.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/external/confirm_payment.php');