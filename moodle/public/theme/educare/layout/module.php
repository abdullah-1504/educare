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
 * The course and in-course layout: the module layout for every page inside a program module, otherwise Boost's.
 *
 * A page inside a module (the module page, an activity, a quiz attempt) gets the prototype's layout: a band with
 * the page header and the module's six steps, then the content beside a rail with every module, the person's
 * progress, the next live session and "Stuck?". The page's blocks, such as the quiz navigation, open the rail.
 * There is no course index or block drawer. Every other page, and editing mode, keeps Boost's drawers layout
 * (without the course index on the course's own pages, such as Activities: see course_pages).
 *
 * The template context below started from theme/boost/layout/drawers.php (Moodle 5.3), without the drawers:
 * re-compare it after each Moodle upgrade.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use theme_educare\local\course_pages;
use theme_educare\local\module_shell;

$place = module_shell::for_page($PAGE);
if ($place === null) {
    // The course's own pages, such as Activities and Competencies, leave out the course index.
    course_pages::prepare($PAGE);
    require($CFG->dirroot . '/theme/boost/layout/drawers.php');
    return;
}

require_once($CFG->dirroot . '/course/lib.php');

$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = strpos($blockshtml, 'data-block=') !== false;

$secondarynavigation = false;
$overflow = '';
if ($PAGE->has_secondary_navigation()) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $secondarynavigation = $moremenu->export_for_template($OUTPUT);
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        $selectmenu = new \core\output\select_menu('tertiarynavigation', $overflowdata->urls, $overflowdata->selected);
        $selectmenu->set_label($overflowdata->label, $overflowdata->labelattributes);
        $overflow = $selectmenu->export_for_template($OUTPUT);
    }
}

$primary = new core\navigation\output\primary($PAGE);
$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output' => $OUTPUT,
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'bodyattributes' => $OUTPUT->body_attributes(['edu-modlayout']),
    'primarymoremenu' => $primarymenu['moremenu'],
    'secondarymoremenu' => $secondarynavigation ?: false,
    'mobileprimarynav' => $primarymenu['mobileprimarynav'],
    'usermenu' => $primarymenu['user'],
    'langmenu' => $primarymenu['lang'],
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $PAGE->activityheader->export_for_template($renderer),
    'module' => module_shell::data($PAGE->course, $place['module'], $place['step'], $place['onmodulepage']),
];

echo $OUTPUT->render_from_template('theme_educare/module_layout', $templatecontext);
