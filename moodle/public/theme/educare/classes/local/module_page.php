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
use context_course;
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
     * out; a module that is not open yet keeps core's restricted-section page, which explains why.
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
     * Everything the module page shows, for the current user.
     *
     * @param \core_courseformat\base $format
     * @param section_info $module
     * @param renderer_base $output
     * @return array Template data for theme_educare/module_page.
     */
    public static function data(\core_courseformat\base $format, section_info $module, renderer_base $output): array {
        global $USER;

        $course = $format->get_course();
        $context = context_course::instance($course->id);
        $modinfo = $format->get_modinfo();
        $num = $module->section;

        $progress = learning::progress($course, $USER->id);
        $tracked = $progress !== null;
        $moduleprogress = $progress['modules'][$num] ?? null;
        $next = $moduleprogress['next'] ?? null;
        $nextstep = $next ? learning::place($next)['step'] : null;

        [$modulesections, , $total] = program::module_sections($modinfo);
        $overallnext = $progress['next'] ?? null;
        $modules = program::modules($course, $modulesections, $progress,
            $overallnext ? learning::place($overallnext)['module']->section : null);
        foreach ($modules as $key => $card) {
            $modules[$key]['iscurrentpage'] = $key == $num;
            if (!$tracked && $card['status'] !== 'locked') {
                // Without tracked completion, only "Not open yet" means something.
                $modules[$key]['statuslabel'] = '';
            }
        }
        $card = $modules[$num] ?? null;

        $steps = self::steps($format, $module, $output, $tracked, $moduleprogress['stepstate'] ?? []);

        // The current step: the one holding the module's next activity, or else the first open step not done.
        $current = null;
        if ($tracked && !($card && $card['status'] === 'complete')) {
            foreach ($steps as $i => $step) {
                if ($nextstep ? $step['id'] == $nextstep->id : $step['status'] === 'notstarted') {
                    $current = $i;
                    break;
                }
            }
        }
        if ($current !== null) {
            $steps[$current]['status'] = 'current';
            $steps[$current]['statuslabel'] = get_string('stepstatus_current', 'theme_educare');
            $steps[$current]['iscurrent'] = true;
        }

        $live = program::live_session($course, $context);

        return [
            'chips' => $card['chips'] ?? [],
            'haschips' => !empty($card['haschips']),
            'steps' => $steps,
            'current' => $current !== null ? [
                'number' => $steps[$current]['number'],
                'title' => get_string('stepname', 'theme_educare',
                    (object) ['number' => $steps[$current]['number'], 'name' => $steps[$current]['name']]),
                'anchor' => $steps[$current]['anchor'],
                'activity' => $next ? learning::activity($next) : null,
            ] : null,
            'progress' => $tracked && $card ? [
                'stepstext' => $card['stepstext'],
                'percent' => $card['percent'],
            ] : null,
            'modules' => array_values($modules),
            'moduletotal' => $total,
            'live' => $live,
            'message' => program::message($USER->id),
            'nav' => self::nav($course, $modules, $num, $card, $next, $nextstep),
            'sectionreturn' => $num,
            'pagesectionid' => $module->id,
        ];
    }

    /**
     * The module's steps, in order. Every step has every key: Mustache looks a missing key up in the outer
     * context.
     *
     * @param \core_courseformat\base $format
     * @param section_info $module
     * @param renderer_base $output
     * @param bool $tracked Whether the user's completion is tracked (otherwise steps have no status).
     * @param array $stepstate [step section id => done] from learning::progress().
     * @return array
     */
    private static function steps(\core_courseformat\base $format, section_info $module, renderer_base $output,
            bool $tracked, array $stepstate): array {
        $cmlistclass = $format->get_output_classname('content\\section\\cmlist');
        $availabilityclass = $format->get_output_classname('content\\section\\availability');
        $summaryclass = $format->get_output_classname('content\\section\\summary');

        $steps = [];
        foreach ($module->get_sequence_cm_infos() as $cm) {
            $section = $cm->get_delegated_section_info();
            if (!$section || (!$section->uservisible && (!$section->visible || empty($section->availableinfo)))) {
                // Hidden from this user, as on the course page.
                continue;
            }
            $number = count($steps) + 1;
            if (!$section->available) {
                $status = 'locked';
            } else if (!$tracked) {
                $status = '';
            } else {
                $status = !empty($stepstate[$section->id]) ? 'done' : 'notstarted';
            }
            $summary = (new $summaryclass($format, $section))->format_summary_text();
            $name = get_section_name($format->get_course(), $section);
            $steps[] = [
                'id' => $section->id,
                'number' => $number,
                'name' => $name,
                'heading' => get_string('stepheading', 'theme_educare', (object) ['number' => $number, 'name' => $name]),
                'anchor' => 'step-' . $number,
                'status' => $status,
                'statuslabel' => $status !== '' ? get_string('stepstatus_' . $status, 'theme_educare') : '',
                'iscurrent' => false,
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
