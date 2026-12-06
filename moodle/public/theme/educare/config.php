<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * EduCare theme configuration.
 *
 * A child of Boost. It restyles Boost through design tokens and SCSS, and adds two page headers (dashboard
 * and course home), generated course artwork and a course-card progress bar through its own renderer and
 * templates. Pages inside a program module use its module layout (layout/module.php); every other layout and
 * template is Boost's, and no Moodle core file is modified.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'educare';
$THEME->parents = ['boost'];
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->usefallback = true;

// Boost's main SCSS (its default preset). Our tokens are prepended and our component layer appended
// through the two callbacks below; Moodle also runs Boost's own callbacks first, as for any parent.
$THEME->scss = function($theme) {
    return theme_boost_get_main_scss_content($theme);
};
$THEME->prescsscallback = 'theme_educare_get_pre_scss';
$THEME->extrascsscallback = 'theme_educare_get_extra_scss';

// Course and in-course pages inside a program module get the module layout (layout/module.php), which hands
// every other page to Boost's drawers layout. Report and admin pages get Boost's drawers layout through
// layout/coursepage.php, which leaves out the course index on the program course's own pages (Grades,
// Participants, Settings). Every other layout is Boost's.
$THEME->layouts = [
    'course' => [
        'file' => 'module.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['langmenu' => true],
    ],
    'incourse' => [
        'file' => 'module.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    'report' => [
        'file' => 'coursepage.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    'admin' => [
        'file' => 'coursepage.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
];
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
// The Learning Hub has one program course: "My modules" (classes/hook_callbacks.php) replaces My courses,
// and learners do not need the site home page.
$THEME->removedprimarynavitems = ['home', 'courses'];
$THEME->activityheaderconfig = [
    'notitle' => true,
];
