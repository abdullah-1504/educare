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

namespace format_educare;

use core_course\hook\before_course_viewed;
use moodle_url;
use theme_educare\local\program;

/**
 * Hook callbacks of the Learning Hub modules course format.
 *
 * @package   format_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /**
     * The course page's parameters that ask for something other than the course page itself: a section, the
     * editing switch and its actions, a role switch. Any of them keeps core's course page.
     */
    private const COURSE_PAGE_PARAMS = ['section', 'sectionid', 'expandsection', 'edit', 'notifyeditingon', 'hide',
        'show', 'duplicatesection', 'move', 'marker', 'switchrole', 'return'];

    /**
     * The course page opens the person's current module, as "My modules" does in the prototype. Editing mode,
     * and any request for something other than the course page, keep core's course page.
     *
     * course/view.php dispatches the hook after require_login() and before any output.
     *
     * @param before_course_viewed $hook
     */
    public static function before_course_viewed(before_course_viewed $hook): void {
        global $USER;

        $course = $hook->course;
        if (($course->format ?? '') !== 'educare' || !isloggedin() || isguestuser() || !empty($USER->editing)) {
            return;
        }
        foreach (self::COURSE_PAGE_PARAMS as $param) {
            if (optional_param($param, null, PARAM_RAW) !== null) {
                return;
            }
        }

        $module = program::current_module($course, $USER->id);
        if ($module) {
            redirect(new moodle_url('/course/section.php', ['id' => $module->id]));
        }
    }
}
