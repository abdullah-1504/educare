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
 * Explore by topic: the program's activities, filtered by capability and level.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use theme_educare\local\explore;
use theme_educare\local\learning;

$id = optional_param('id', 0, PARAM_INT);
$course = $id ? get_course($id) : learning::program_course();
if (!$course) {
    throw new moodle_exception('invalidcourseid');
}

require_login($course, false);
$filters = explore::filters($course, [
    'capability' => optional_param('capability', '', PARAM_ALPHANUMEXT),
    'tier' => optional_param('tier', '', PARAM_ALPHANUMEXT),
]);

$title = get_string('explore', 'theme_educare');
$PAGE->set_url(explore::url($course, $filters));
$PAGE->set_context(context_course::instance($course->id));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($title . moodle_page::TITLE_SEPARATOR . format_string($course->fullname));
$PAGE->set_heading($title);
$PAGE->navbar->add($title, explore::url($course));
$PAGE->add_body_class('edu-explore-page');
// The page lists the whole program itself: the course index would repeat it.
$PAGE->set_show_course_index(false);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_educare/explore', explore::data($course, $USER->id, $filters));
echo $OUTPUT->footer();
