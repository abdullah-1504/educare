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

use moodle_page;
use moodle_url;
use section_info;
use stdClass;

/**
 * The module layout's own data: what every page inside a program module shows around its content.
 *
 * The band at the top holds the module's eyebrow, chips and the tracker of its six steps; the rail on the right
 * holds every module, the person's progress in this one, the next live session and "Stuck?". The module page
 * ({@see module_page}) and every activity page in a module share it, through layout/module.php.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class module_shell {

    /**
     * Whether a module is published but not open to the person yet, with a reason Moodle shows (an opening
     * date): core then sends its own page to the restricted-section page, which explains why.
     *
     * @param section_info $module
     * @return bool
     */
    public static function is_locked(section_info $module): bool {
        return program::is_module($module) && !$module->uservisible && $module->visible
            && !empty($module->availableinfo);
    }

    /**
     * Where a page sits in the program, when it gets the module layout: a page inside a module the person can
     * open, or the page of a module that is not open yet ({@see is_locked()}), outside editing mode, in the
     * Learning Hub modules format. Otherwise null, and the page keeps Boost's layout (section 0, the wellness
     * seminars, other courses, editing, a module hidden from the person).
     *
     * @param moodle_page $page
     * @return array|null ['module' => section_info, 'step' => section_info|null, 'onmodulepage' => bool]
     */
    public static function for_page(moodle_page $page): ?array {
        if (!isloggedin() || isguestuser() || empty($page->course->id) || $page->course->id == SITEID
                || $page->course->format !== 'educare' || $page->user_is_editing()) {
            return null;
        }

        if ($page->cm) {
            $place = learning::place($page->cm);
            $module = $place['module'];
            $step = $place['step'];
            $onmodulepage = false;
        } else {
            // A section's own page: the module itself, or one of its steps.
            $sectionid = course_get_format($page->course)->get_sectionid();
            $section = $sectionid ? get_fast_modinfo($page->course)->get_section_info_by_id($sectionid) : null;
            if (!$section || !str_starts_with($page->pagetype, 'course-view-section-')) {
                return null;
            }
            $step = null;
            while ($parent = $section->get_component_instance()?->get_parent_section()) {
                $step = $section;
                $section = $parent;
            }
            $module = $section;
            $onmodulepage = $step === null && module_page::applies($module);
        }

        // An activity can't be opened in a module that is not open yet: Moodle's own error page explains.
        if (!program::is_module($module) || !($module->uservisible || (!$page->cm && self::is_locked($module)))) {
            return null;
        }
        return ['module' => $module, 'step' => $step, 'onmodulepage' => $onmodulepage];
    }

    /**
     * The band's and rail's template data, for the current user.
     *
     * @param stdClass $course
     * @param section_info $module
     * @param section_info|null $pagestep The step the page belongs to, if any.
     * @param bool $onmodulepage Whether the page is the module page itself (the steps link to its anchors).
     * @return array
     */
    public static function data(stdClass $course, section_info $module, ?section_info $pagestep,
            bool $onmodulepage): array {
        global $USER;

        $state = self::state($course, $module);
        $card = $state['card'];
        $locked = !$module->uservisible;
        $steps = self::steps($module, $state['tracked'], $state['stepstate'], $locked);

        // The step marked "You are here": the page's own step, or on the module page the learner's current one.
        $current = $onmodulepage ? self::current_step($steps, $state) : null;
        foreach ($steps as $i => $step) {
            $here = $onmodulepage ? $i === $current : ($pagestep && $step['id'] == $pagestep->id);
            $steps[$i]['iscurrent'] = $here;
            $steps[$i]['statetext'] = $here ? get_string('stepstatus_current', 'theme_educare') : $step['statuslabel'];
            if ($locked) {
                // Nothing to open yet: the steps are listed, not linked.
                $steps[$i]['url'] = '';
            } else {
                $steps[$i]['url'] = $onmodulepage ? '#' . $step['anchor'] :
                    (new moodle_url('/course/section.php', ['id' => $module->id], $step['anchor']))->out(false);
            }
        }

        // Each chip opens Explore by topic with that capability or level.
        $chips = array_map(fn(array $chip) => $chip + [
            'url' => explore::url($course, [$chip['kind'] => $chip['slug']])->out(false),
        ], $card['chips'] ?? []);
        return [
            'eyebrow' => module_page::eyebrow($module),
            'modulename' => get_section_name($course, $module),
            'moduleurl' => (new moodle_url('/course/section.php', ['id' => $module->id]))->out(false),
            'chips' => $chips,
            'haschips' => !empty($chips),
            'tracker' => $steps,
            'hastracker' => !empty($steps),
            'modules' => array_values($state['modules']),
            'moduletotal' => $state['total'],
            'exploreurl' => explore::url($course)->out(false),
            'locked' => $locked ? ['availability' => $card['availability'] ?? ''] : null,
            'progress' => $state['tracked'] && $card && !$locked ? [
                'stepstext' => $card['stepstext'],
                'percent' => $card['percent'],
            ] : null,
            'live' => program::live_session($course, \context_course::instance($course->id)),
            'message' => program::message($USER->id),
        ];
    }

    /**
     * The person's state in the program and in this module, worked out once per request.
     *
     * @param stdClass $course
     * @param section_info $module
     * @return array ['progress', 'tracked', 'moduleprogress', 'stepstate', 'modules' (cards keyed by section
     *     number, the module's own marked iscurrentpage), 'card' (this module's), 'total']
     */
    public static function state(stdClass $course, section_info $module): array {
        global $USER;
        static $cache = [];

        $key = $course->id . ':' . $module->id . ':' . $USER->id;
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $progress = learning::progress($course, $USER->id);
        $tracked = $progress !== null;
        [$modulesections, , $total] = program::module_sections(get_fast_modinfo($course));
        $overallnext = $progress['next'] ?? null;
        $modules = program::modules($course, $modulesections, $progress,
            $overallnext ? learning::place($overallnext)['module']->section : null);
        foreach ($modules as $num => $card) {
            $modules[$num]['iscurrentpage'] = $num == $module->section;
            if (!$tracked && $card['status'] !== 'locked') {
                // Without tracked completion, only "Not open yet" means something.
                $modules[$num]['statuslabel'] = '';
            }
        }
        $moduleprogress = $progress['modules'][$module->section] ?? null;

        return $cache[$key] = [
            'progress' => $progress,
            'tracked' => $tracked,
            'moduleprogress' => $moduleprogress,
            'stepstate' => $moduleprogress['stepstate'] ?? [],
            'modules' => $modules,
            'card' => $modules[$module->section] ?? null,
            'total' => $total,
        ];
    }

    /**
     * The module's steps the person can see, in order, with their status. Every step has every key: Mustache
     * looks a missing key up in the outer context.
     *
     * @param section_info $module
     * @param bool $tracked Whether the person's completion is tracked (otherwise steps have no status).
     * @param array $stepstate [step section id => done] from learning::progress().
     * @param bool $locked Whether the module is not open yet ({@see is_locked()}): its published steps are all
     *     "Not open yet".
     * @return array
     */
    public static function steps(section_info $module, bool $tracked, array $stepstate, bool $locked = false): array {
        $steps = [];
        foreach ($module->get_sequence_cm_infos() as $cm) {
            $section = $cm->get_delegated_section_info();
            $hidden = $locked ? !$section?->visible :
                (!$section || (!$section->uservisible && (!$section->visible || empty($section->availableinfo))));
            if (!$section || $hidden) {
                // Hidden from this person, as on the course page.
                continue;
            }
            $number = count($steps) + 1;
            if ($locked || !$section->available) {
                $status = 'locked';
            } else if (!$tracked) {
                $status = '';
            } else {
                $status = !empty($stepstate[$section->id]) ? 'done' : 'notstarted';
            }
            $steps[] = [
                'id' => $section->id,
                'number' => $number,
                'name' => get_section_name($module->course, $section),
                'anchor' => 'step-' . $number,
                'status' => $status,
                'statuslabel' => $status !== '' ? get_string('stepstatus_' . $status, 'theme_educare') : '',
                'isdone' => $status === 'done',
                'iscurrent' => false,
            ];
        }
        return $steps;
    }

    /**
     * The learner's current step in the module: the one holding the module's next activity, or else the first
     * open step not done. None for someone whose completion is not tracked, or who has finished the module.
     *
     * @param array $steps From steps().
     * @param array $state From state().
     * @return int|null The step's index.
     */
    public static function current_step(array $steps, array $state): ?int {
        if (!$state['tracked'] || ($state['card']['status'] ?? '') === 'complete') {
            return null;
        }
        $next = $state['moduleprogress']['next'] ?? null;
        $nextstep = $next ? learning::place($next)['step'] : null;
        foreach ($steps as $i => $step) {
            if ($nextstep ? $step['id'] == $nextstep->id : $step['status'] === 'notstarted') {
                return $i;
            }
        }
        return null;
    }
}
