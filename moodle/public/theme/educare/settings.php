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
 * EduCare theme settings. Colours, fonts and the logo are not settings here: the colours and fonts live in
 * scss/_tokens.scss, and the logo is Moodle's own (Appearance > Logos).
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'theme_educare/programcourse',
        get_string('programcourse', 'theme_educare'),
        get_string('programcourse_desc', 'theme_educare'),
        'EDUCARE-DEMO',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configtext(
        'theme_educare/abouturl',
        get_string('abouturl', 'theme_educare'),
        get_string('abouturl_desc', 'theme_educare'),
        '',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configtext(
        'theme_educare/coordinator',
        get_string('coordinator', 'theme_educare'),
        get_string('coordinator_desc', 'theme_educare'),
        '',
        PARAM_USERNAME
    ));
    [$low, $high] = \theme_educare\local\cohort_report::MINIMUM_RANGE;
    $sizes = range($low, $high);
    $settings->add(new admin_setting_configselect(
        'theme_educare/reportminimum',
        get_string('reportminimum', 'theme_educare'),
        get_string('reportminimum_desc', 'theme_educare'),
        \theme_educare\local\cohort_report::MINIMUM_DEFAULT,
        array_combine($sizes, $sizes)
    ));
}
