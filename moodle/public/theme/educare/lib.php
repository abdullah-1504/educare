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
 * EduCare theme callbacks.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/theme/boost/lib.php');

/**
 * SCSS prepended before Boost compiles: design tokens, the Inter font faces, and the mapping of the
 * tokens onto the Moodle Design System and Bootstrap variables.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_educare_get_pre_scss($theme) {
    return theme_educare_read_scss(['_tokens.scss', '_fonts.scss', 'pre.scss']);
}

/**
 * SCSS appended after Boost: component styles that variables alone cannot reach.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_educare_get_extra_scss($theme) {
    // In order: the hero partial defines a mixin that the login partial uses.
    return theme_educare_read_scss([
        'post/_base.scss',
        'post/_shell.scss',
        'post/_components.scss',
        'post/_hero.scss',
        'post/_dashboard.scss',
        'post/_course.scss',
        'post/_module.scss',
        'post/_modlayout.scss',
        'post/_explore.scss',
        'post/_report.scss',
        'post/_activity.scss',
        'post/_login.scss',
        'post/_pages.scss',
        'post/_quiz.scss',
        'post/_certificate.scss',
        'post/_displaysettings.scss',
        'post/_a11y.scss',
    ]);
}

/**
 * Concatenates SCSS files from this theme's scss folder.
 *
 * The callbacks return SCSS source, not file paths, so @import cannot resolve files from this folder.
 *
 * @param string[] $files File names, in order.
 * @return string
 */
function theme_educare_read_scss(array $files): string {
    $scss = '';
    foreach ($files as $file) {
        $scss .= file_get_contents(__DIR__ . '/scss/' . $file) . "\n";
    }
    return $scss;
}

/**
 * Sets up every page: keeps the side drawers above the footer (theme_educare/drawer_bounds).
 *
 * Moodle calls this when the theme is set up for a page.
 *
 * @param moodle_page $page
 */
function theme_educare_page_init(moodle_page $page) {
    $page->requires->js_call_amd('theme_educare/drawer_bounds', 'init');
}

/**
 * Adds the cohort progress report to the course's Reports, for the people who may open it.
 *
 * @param navigation_node $navigation The course's settings node.
 * @param stdClass $course
 * @param context_course $context
 */
function theme_educare_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    $url = \theme_educare\local\access::cohort_report($course);
    if (!$url) {
        return;
    }
    $parent = $navigation->get('coursereports') ?: $navigation;
    $parent->add(get_string('cohortreport_title', 'theme_educare'), $url, navigation_node::TYPE_SETTING, null,
        'educarecohortreport', new pix_icon('i/report', ''));
}
