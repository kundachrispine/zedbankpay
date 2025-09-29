<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/enrollib.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/intents.php');
require_once($CFG->dirroot.'/enrol/bankpay/classes/price.php');

class enrol_bankpay_plugin extends enrol_plugin {

    public function get_instance_defaults() {
        return [
            'status' => ENROL_INSTANCE_ENABLED,
            'cost' => 0,
            'currency' => 'ZMW',
        ];
    }

    public function add_instance($course, array $fields = null) {
        $fields = (array)$fields;
        if (!array_key_exists('cost', $fields)) {
            $fields['cost'] = 0;
        }
        return parent::add_instance($course, $fields);
    }

    public function use_standard_editing_ui() {
        return true;
    }

    public function edit_instance_form($instance, MoodleQuickForm $mform, $context) {
        global $CFG;
        $currencies = explode(',', $CFG->enrol_currency ?? 'ZMW');

        $mform->addElement('header', 'bankpay_header', get_string('pluginname', 'enrol_bankpay'));
        $mform->addElement('float', 'cost', get_string('cost', 'enrol_bankpay'), ['size' => '10']);
        $mform->addRule('cost', null, 'required');
        $mform->addElement('select', 'currency', get_string('currency', 'enrol'), $currencies);
    }

    public function enrol_page_hook(stdClass $instance) {
        global $USER, $CFG, $OUTPUT;

        if ($this->get_user_enrolment($instance->courseid, $USER->id)) {
            return;
        }

        $intents = new enrol_bankpay_intents();
        $intentid = $intents->create_intent($USER->id, [$instance->courseid], $instance->cost, $instance->currency);

        $bankurls = explode(',', get_config('enrol_bankpay', 'bankurls'));
        $bankurl = reset($bankurls);
        $redirecturl = $bankurl . '?intentid=' . $intentid . '&studentid=' . $USER->id . '&courseid=' . $instance->courseid;

        echo $OUTPUT->heading(get_string('payment_pending', 'enrol_bankpay'));
        echo $OUTPUT->continue_button($redirecturl);
    }

    public function enrol_user(stdClass $instance, $userid, $roleid = null, $timestart = 0, $timeend = 0) {
        global $DB;
        $intents = new enrol_bankpay_intents();
        $intent = $intents->get_intent_by_user($userid, $instance->courseid);
        if ($intent && $intent->status === 'completed') {
            $courses = json_decode($intent->courses_json, true);
            foreach ($courses as $courseid) {
                $courseinstance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'bankpay']);
                if ($courseinstance) {
                    parent::enrol_user($courseinstance, $userid, $roleid, $timestart, $timeend);
                }
            }
        }
    }

    public function cron() {
        global $DB;
        $intents = new enrol_bankpay_intents();
        $intents->expire_intents();
    }

    public function allow_enrol(stdClass $instance) { return true; }
    public function allow_unenrol(stdClass $instance) { return true; }
    public function allow_unenrol_user(stdClass $instance, stdClass $userenrolment) { return true; }
    public function can_add_instance($courseid) { return true; }
    public function roles_protected() { return false; }
}
?>