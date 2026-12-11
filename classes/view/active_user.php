<?php

declare(strict_types=1);

namespace mod_attendanceregister\view;

class active_user {
    public $userid;

    public $session_deleter;

    private $usertoprocess;

    public $usersessions;
    
    public function __construct($userid, $OUTPUT) {
        $this->userid = $userid;
        if ($userid) {
            $this->usertoprocess = attendanceregister__getuser($userid);
        }
        $this->session_deleter = new \mod_attendanceregister\view\delete_session($OUTPUT);
    }

    function fullname() {
        return $this->usertoprocess ? fullname($this->usertoprocess) : '';
    }

    /**
     * Return the report user's visible profile details as labelled HTML values.
     *
     * @param \context_module $context Attendance register context
     * @return array
     */
    public function report_profile_details(\context_module $context): array {
        global $CFG, $USER;

        require_once($CFG->dirroot . '/user/profile/lib.php');

        $user = $this->usertoprocess;
        $iscurrentuser = attendanceregister__iscurrentuser($this->userid);
        $identityfields = \core_user\fields::get_identity_fields($context, false);
        $emailishidden = in_array('email', explode(',', $CFG->hiddenuserfields), true)
            && !has_capability('moodle/course:viewhiddenuserfields', $context);
        $emailisvisible = !$emailishidden && (
            $user->maildisplay == \core_user::MAILDISPLAY_EVERYONE
            || has_capability('moodle/course:useremail', $context)
            || ($user->maildisplay == \core_user::MAILDISPLAY_COURSE_MEMBERS_ONLY && enrol_sharing_course($user, $USER))
        );

        $details = [];
        $field = profile_get_custom_field_data_by_shortname('CF', false);
        if ($field !== null) {
            $cf = profile_get_user_field($field->datatype, (int) $field->id, (int) $user->id);
            if ($cf->show_field_content($context)) {
                $details[] = [$cf->display_name(), $cf->display_data()];
            }
        }
        if ($user->email !== '' && ($iscurrentuser || in_array('email', $identityfields, true) || $emailisvisible)) {
            $details[] = [get_string('email'), s($user->email)];
        }
        if ($user->phone2 !== '' && ($iscurrentuser || is_siteadmin() || in_array('phone2', $identityfields, true))) {
            $details[] = [get_string('phone2'), s($user->phone2)];
        }

        return $details;
    }

    function recalculate($view_helper) {
        if ($this->usertoprocess) {
            $progressbar = new \progress_bar('recalcbar', 500, true);
            attendanceregister_force_recalc_user_sessions($view_helper->register, $this->userid, $progressbar);
            $this->usersessions = new \attendanceregister_user_sessions($view_helper->register, $this->userid, $view_helper->usercaps);
        }
    
    }

    function can_view_some_registers($context) {
        // Requires capabilities to view own or others' register.
        if (attendanceregister__iscurrentuser($this->userid)) {
            require_capability(ATTENDANCEREGISTER_CAPABILITY_VIEW_OWN_REGISTERS, $context);
        } else {
            require_capability(ATTENDANCEREGISTER_CAPABILITY_VIEW_OTHER_REGISTERS, $context);
        }
    }

}
