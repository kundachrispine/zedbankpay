<?php
require_once('../../config.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/keymanager.php');

require_login();
$context = context_system::instance();
require_capability('enrol/bankpay:managekeys', $context);

$PAGE->set_url('/enrol/bankpay/managekeys.php');
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_apikeys', 'enrol_bankpay'));

$action = optional_param('action', '', PARAM_ALPHA);
$keyid = optional_param('keyid', '', PARAM_TEXT);

if ($action === 'delete' && $keyid) {
    \enrol_bankpay\keymanager::delete_key($keyid);
    redirect($PAGE->url);
}

if ($action === 'create') {
    $bankname = required_param('bankname', PARAM_TEXT);
    $ip_whitelist = optional_param('ip_whitelist', '', PARAM_TEXT);
    $validfrom = optional_param('validfrom', null, PARAM_INT);
    $validto = optional_param('validto', null, PARAM_INT);
    $key = \enrol_bankpay\keymanager::create_key($bankname, $ip_whitelist, $validfrom, $validto);
    redirect($PAGE->url, 'Key created: ' . $key['keyid'] . ' / Secret: ' . $key['secret']);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage_apikeys', 'enrol_bankpay'));

// Simple form for adding key.
$createurl = new moodle_url($PAGE->url, ['action' => 'create']);
echo '<form action="' . $createurl . '" method="post">';
echo '<input type="text" name="bankname" placeholder="Bank Name" required>';
echo '<input type="text" name="ip_whitelist" placeholder="IP Whitelist (comma-separated)">';
echo '<input type="submit" value="Create Key">';
echo '</form>';

$keys = \enrol_bankpay\keymanager::get_keys();
$table = new \html_table();
$table->head = ['Bank Name', 'Key ID', 'Active', 'Actions'];
foreach ($keys as $key) {
    $deleteurl = new moodle_url($PAGE->url, ['action' => 'delete', 'keyid' => $key->keyid]);
    $actions = html_writer::link($deleteurl, 'Delete');
    $table->data[] = [$key->bankname, $key->keyid, $key->active ? 'Yes' : 'No', $actions];
}
echo html_writer::table($table);

echo $OUTPUT->footer();
?>