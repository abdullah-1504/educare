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
use moodle_url;
use renderer_base;
use section_info;

/**
 * Read-only data for the module page: a module's own page (course/section.php) in format_educare.
 *
 * The module is read by its structure, as on the Program home (see {@see program}): its steps are its
 * subsections, in order. Each step's activities are core's own course output (content\section\cmlist), so
 * completion buttons, availability and descriptions stay core's.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class module_page {

    /**
     * Whether a section gets the module page: a module the person can open, whose items are all steps
     * (subsections). A module that also holds activities of its own keeps core's page, so nothing in it is left
     * out. A module that is not open yet has its own variant ({@see module_shell::is_locked()}).
     *
     * @param section_info $section
     * @return bool
     */
    public static function applies(section_info $section): bool {
        if (!$section->uservisible || !program::is_module($section)) {
            return false;
        }
        foreach ($section->get_sequence_cm_infos() as $cm) {
            if ($cm->get_delegated_section_info() === null) {
                return false;
            }
        }
        return true;
    }

    /**
     * "Module 2 of 8" for a module section, otherwise ''.
     *
     * @param section_info $section
     * @return string
     */
    public static function eyebrow(section_info $section): string {
        if (!program::is_module($section)) {
            return '';
        }
        [, , $total] = program::module_sections(get_fast_modinfo($section->course));
        return get_string('moduleof', 'theme_educare', (object) ['number' => $section->section, 'total' => $total]);
    }

    /**
     * The module page's content, for the current user: each step's card and the footer links. The band and the
     * rail around it are the module layout's ({@see module_shell}).
     *
     * @param \core_courseformat\base $format
     * @param section_info $module
     * @param renderer_base $output
     * @return array Template data for theme_educare/module_page.
     */
    public static function data(\core_courseformat\base $format, section_info $module, renderer_base $output): array {
        $course = $format->get_course();
        $state = module_shell::state($course, $module);
        if (!$module->uservisible) {
            return self::locked_data($course, $module, $state);
        }

        $steps = self::steps($format, $module, $output, $state);
        $current = module_shell::current_step($steps, $state);
        if ($current !== null) {
            $steps[$current]['status'] = 'current';
            $steps[$current]['statuslabel'] = get_string('stepstatus_current', 'theme_educare');
            $steps[$current]['iscurrent'] = true;
        }

        $next = $state['moduleprogress']['next'] ?? null;
        $nextstep = $next ? learning::place($next)['step'] : null;

        return [
            'locked' => null,
            'steps' => $steps,
            'current' => $current !== null ? [
                'number' => $steps[$current]['number'],
                'title' => get_string('stepname', 'theme_educare',
                    (object) ['number' => $steps[$current]['number'], 'name' => $steps[$current]['name']]),
                'anchor' => $steps[$current]['anchor'],
                'activity' => $next ? learning::activity($next) : null,
            ] : null,
            'nav' => self::nav($course, $state['modules'], $module->section, $state['card'], $next, $nextstep),
            'sectionreturn' => $module->section,
            'pagesectionid' => $module->id,
        ];
    }

    /**
     * The page of a module that is not open yet ({@see module_shell::is_locked()}): when it opens, in Moodle's
     * own words, and the way back. None of its activities are listed.
     *
     * @param \stdClass $course
     * @param section_info $module
     * @param array $state From module_shell::state().
     * @return array Template data for theme_educare/module_page.
     */
    private static function locked_data(\stdClass $course, section_info $module, array $state): array {
        return [
            'locked' => [
                'title' => get_string('modulenotopen', 'theme_educare'),
                'availability' => $state['card']['availability'] ?? '',
            ],
            'steps' => [],
            'current' => null,
            'nav' => self::nav($course, $state['modules'], $module->section, $state['card'], null, null),
            'sectionreturn' => $module->section,
            'pagesectionid' => $module->id,
        ];
    }

    /**
     * The module's step cards: the shared steps ({@see module_shell::steps()}) with each step's summary,
     * availability and activities, which are core's own course output.
     *
     * @param \core_courseformat\base $format
     * @param section_info $module
     * @param renderer_base $output
     * @param array $state From module_shell::state().
     * @return array
     */
    private static function steps(\core_courseformat\base $format, section_info $module, renderer_base $output,
            array $state): array {
        $cmlistclass = $format->get_output_classname('content\section\cmlist');
        $availabilityclass = $format->get_output_classname('content\section\availability');
        $summaryclass = $format->get_output_classname('content\section\summary');
        $modinfo = $format->get_modinfo();

        $steps = module_shell::steps($module, $state['tracked'], $state['stepstate']);
        foreach ($steps as $i => $step) {
            $section = $modinfo->get_section_info_by_id($step['id']);
            $summary = (new $summaryclass($format, $section))->format_summary_text();
            $steps[$i] += [
                'heading' => get_string('stepheading', 'theme_educare',
                    (object) ['number' => $step['number'], 'name' => $step['name']]),
                'summary' => trim(strip_tags($summary)) !== '' ? $summary : '',
                // Core's markup, rendered here: as template data, the page's own keys would leak into it.
                'availability' => $output->render(new $availabilityclass($format, $section)),
                'cmlist' => $section->uservisible ? $output->render(new $cmlistclass($format, $section)) : '',
            ];
        }
        return $steps;
    }

    /**
     * The page's footer links: back to the Program home, and the next step or the next module.
     *
     * @param \stdClass $course
     * @param array $modules Module cards keyed by section number.
     * @param int $num This module's section number.
     * @param array|null $card This module's card.
     * @param cm_info|null $next The module's next activity.
     * @param section_info|null $nextstep The step holding it.
     * @return array
     */
    private static function nav(\stdClass $course, array $modules, int $num, ?array $card, ?cm_info $next,
            ?section_info $nextstep): array {
        $nav = [
            'homeurl' => (new moodle_url('/my/'))->out(false),
            'nexturl' => '',
            'nextlabel' => '',
        ];
        if ($next && !empty($next->url)) {
            $nav['nexturl'] = (new moodle_url($next->url))->out(false);
            $nav['nextlabel'] = get_string('nextstepbutton', 'theme_educare',
                $nextstep ? get_section_name($course, $nextstep) : $next->get_formatted_name());
        } else if ($card && $card['status'] === 'complete') {
            foreach ($modules as $key => $module) {
                if ($key > $num && $module['status'] !== 'locked') {
                    $nav['nexturl'] = $module['sectionurl'];
                    $nav['nextlabel'] = get_string('nextmodulebutton', 'theme_educare', $module['name']);
                    break;
                }
            }
        }
        return $nav;
    }
}
