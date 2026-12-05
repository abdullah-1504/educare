<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace theme_educare\local;

use cm_info;
use context_module;
use moodle_url;
use stdClass;

/**
 * The program certificate's web page version: the same facts as the PDF (mod_customcert), as an HTML page that
 * screen readers read in order and that prints cleanly.
 *
 * The PDF stays customcert's: this reads its issue (the verification code) and never issues anything that
 * customcert would not, since a person only reaches it once the certificate is available to them.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class certificate {

    /**
     * The person's certificate for the template, or a preview for someone who manages it, or null when the person
     * has not earned it yet.
     *
     * A person who has earned it (the certificate is available to them) but not yet downloaded it is issued it
     * here, as customcert does on download, so the web page and the PDF carry the same code.
     *
     * @param cm_info $cm The certificate.
     * @param stdClass $user
     * @return array|null The template's context.
     */
    public static function data(cm_info $cm, stdClass $user): ?array {
        global $DB;

        $context = context_module::instance($cm->id);
        $certificate = $DB->get_record('customcert', ['id' => $cm->instance], '*', MUST_EXIST);
        $issue = $DB->get_record('customcert_issues', ['customcertid' => $certificate->id, 'userid' => $user->id]);
        if (!$issue && $cm->uservisible && has_capability('mod/customcert:receiveissue', $context, $user, false)) {
            \mod_customcert\service\certificate_issue_service::create()
                ->issue_certificate((int) $certificate->id, (int) $user->id);
            $issue = $DB->get_record('customcert_issues', ['customcertid' => $certificate->id, 'userid' => $user->id]);
        }

        $data = [
            'title' => get_string('certificatetitle', 'theme_educare'),
            'statement' => get_string('certificatestatement', 'theme_educare'),
        ];
        if ($issue) {
            // The date of completion, as on the PDF: the program's, else the day it was issued.
            $completed = $DB->get_field('course_completions', 'timecompleted',
                ['course' => $cm->course, 'userid' => $user->id]);
            $verify = $certificate->verifyany ? new moodle_url('/mod/customcert/verify_certificate.php',
                ['contextid' => $context->id, 'code' => $issue->code]) : null;
            return $data + [
                'preview' => false,
                'name' => fullname($user),
                'date' => userdate($completed ?: $issue->timecreated, get_string('strftimedate', 'langconfig')),
                'code' => $issue->code,
                'verifyurl' => $verify ? $verify->out(false) : null,
                'downloadurl' => (new moodle_url('/mod/customcert/view.php'))->out(false),
                'cmid' => $cm->id,
                'sesskey' => sesskey(),
            ];
        }
        if (has_capability('mod/customcert:manage', $context, $user)) {
            return $data + [
                'preview' => true,
                'name' => get_string('certificatesample', 'theme_educare'),
                'date' => userdate(time(), get_string('strftimedate', 'langconfig')),
                'code' => null,
                'verifyurl' => null,
                'templateurl' => (new moodle_url('/mod/customcert/edit.php', ['tid' => $certificate->templateid]))
                    ->out(false),
            ];
        }
        return null;
    }

    /**
     * What is left before the person earns the certificate: each activity its conditions ask to complete, by
     * module ("Module 2: Strategic planning"), and whether it is done. A module that has not opened yet is listed
     * without a link; an unpublished one (hidden) is left out.
     *
     * @param cm_info $cm The certificate.
     * @param int $userid
     * @return array[] ['name' => string, 'url' => string|null, 'done' => bool]
     */
    public static function checks(cm_info $cm, int $userid): array {
        $modinfo = $cm->get_modinfo();
        $completion = new \completion_info($cm->get_course());
        $checks = [];
        foreach (json_decode((string) $cm->availability)->c ?? [] as $condition) {
            if (($condition->type ?? '') !== 'completion' || !isset($modinfo->cms[$condition->cm])) {
                continue;
            }
            $check = $modinfo->get_cm($condition->cm);
            $module = learning::place($check)['module'];
            if (!$check->visible || !$module->visible) {
                continue;
            }
            $state = (int) $completion->get_data($check, true, $userid)->completionstate;
            $checks[] = [
                'name' => get_string('certificatecheck', 'theme_educare',
                    (object) ['number' => $module->section, 'name' => get_section_name($cm->course, $module)]),
                'url' => $check->uservisible ? $check->url->out(false) : null,
                'done' => in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true),
            ];
        }
        return $checks;
    }
}
