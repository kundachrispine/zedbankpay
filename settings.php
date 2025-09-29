<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading('bankpay_settings', get_string('pluginname', 'enrol_bankpay'), ''));

    // Bank URLs (comma-separated).
    $settings->add(new admin_setting_configtextarea('enrol_bankpay/bankurls', get_string('banks', 'enrol_bankpay'), '', ''));

    // Link to manage API keys.
    $url = new moodle_url('/enrol/bankpay/managekeys.php');
    $settings->add(new admin_setting_heading('bankpay_keys', get_string('manage_apikeys', 'enrol_bankpay'), html_writer::link($url, get_string('manage', 'enrol_bankpay'))));

    // Link to transaction reports.
    $reporturl = new moodle_url('/enrol/bankpay/report.php');
    $settings->add(new admin_setting_heading('bankpay_reports', get_string('viewreports', 'enrol_bankpay'), html_writer::link($reporturl, get_string('viewreports', 'enrol_bankpay'))));

    // Callback URL (display only).
    $callbackurl = $CFG->wwwroot . '/enrol/bankpay/confirm_payment.php';
    $settings->add(new admin_setting_configtext('enrol_bankpay/callbackurl', get_string('callbackurl', 'enrol_bankpay'), '', $callbackurl, PARAM_URL));
}
?>