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

namespace theme_educare;

use core\hook\navigation\primary_extend;
use moodle_url;
use navigation_node;
use pix_icon;
use theme_educare\local\learning;
use theme_educare\local\module_shell;

/**
 * Hook callbacks of the EduCare theme.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /**
     * The Learning Hub's top links: "Home" (the dashboard) and "My modules" (the program course).
     *
     * Site home and My courses are removed by the theme config ($THEME->removedprimarynavitems), so this only
     * renames one node and adds one. "My modules" is the current tab on every page in the module layout. Hooks
     * run whatever the site theme is, so this does nothing unless the page uses EduCare.
     *
     * @param primary_extend $hook
     */
    public static function primary_extend(primary_extend $hook): void {
        global $PAGE;

        if ($PAGE->theme->name !== 'educare' || !isloggedin() || isguestuser()) {
            return;
        }
        $primary = $hook->get_primaryview();

        $home = $primary->find('myhome', null);
        if ($home) {
            $home->text = get_string('navhome', 'theme_educare');
        }

        $course = learning::program_course();
        if ($course && can_access_course($course, null, '', true)) {
            $node = navigation_node::create(
                get_string('navmodules', 'theme_educare'),
                new moodle_url('/course/view.php', ['id' => $course->id]),
                navigation_node::TYPE_ROOTNODE,
                null,
                'mymodules',
                new pix_icon('i/course', '')
            );
            // Before Site administration, which core adds last.
            $before = $primary->find('siteadminnode', null) ? 'siteadminnode' : null;
            $primary->add_node($node, $before);
            if ($PAGE->course->id == $course->id && module_shell::for_page($PAGE)) {
                $PAGE->set_primary_active_tab('mymodules');
            }
        }
    }
}
