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

/**
 * The web page version of a certificate (mod_customcert): accessible, and printable.
 *
 * The person's own certificate; a preview for someone who manages it; otherwise what is left to earn it.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use theme_educare\local\certificate;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'customcert');

// The course, not the certificate: a person who has not earned it yet is told what is left, not turned away.
require_login($course, false);
$context = context_module::instance($cm->id);
require_capability('mod/customcert:view', $context);

$PAGE->set_url(new moodle_url('/theme/educare/certificate.php', ['id' => $cm->id]));
$PAGE->set_cm($cm, $course);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('certificatewebpage', 'theme_educare') . moodle_page::TITLE_SEPARATOR . format_string($cm->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('certificatewebpage', 'theme_educare'));
$PAGE->add_body_class('edu-certificate-page');
// The certificate's description links to this page: not repeated here.
$PAGE->activityheader->set_description('');

$data = $cm->visible || has_capability('moodle/course:viewhiddenactivities', $context)
    ? certificate::data($cm, $USER) : null;

echo $OUTPUT->header();
if ($data) {
    $PAGE->requires->js_amd_inline("document.querySelectorAll('[data-edu-print]').forEach(function(b) {" .
        "b.hidden = false; b.addEventListener('click', function() { window.print(); }); });");
    echo $OUTPUT->render_from_template('theme_educare/certificate_web', $data);
} else {
    echo $OUTPUT->render_from_template('theme_educare/certificate_locked', [
        'checks' => certificate::checks($cm, $USER->id),
        'homeurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
    ]);
}
echo $OUTPUT->footer();
