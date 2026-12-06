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
use completion_info;
use context_course;
use core_course_category;
use core_course\modinfo;
use moodle_url;
use stdClass;

/**
 * Read-only learning data for the EduCare page headers.
 *
 * Everything here comes from Moodle's own enrolment, completion and course APIs. Nothing is stored,
 * invented or cached outside Moodle's caches.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class learning {

    /**
     * The Learning Hub's program course, from the theme setting.
     *
     * @return stdClass|null The course record, or null when the setting is empty or names no course.
     */
    public static function program_course(): ?stdClass {
        global $DB;
        // Read once per request: the top bar asks on every page.
        static $course = false;
        if ($course === false) {
            $shortname = trim((string) get_config('theme_educare', 'programcourse'));
            $record = $shortname === '' ? false : $DB->get_record('course', ['shortname' => $shortname]);
            $course = $record ?: null;
        }
        return $course;
    }

    /**
     * The program coordinator, who receives learners' private messages, from the theme setting.
     *
     * @return stdClass|null The user record, or null when the setting is empty or names no active account.
     */
    public static function coordinator(): ?stdClass {
        global $CFG, $DB;
        static $user = false;
        if ($user === false) {
            $username = trim((string) get_config('theme_educare', 'coordinator'));
            $record = $username === '' ? false : $DB->get_record('user',
                ['username' => $username, 'deleted' => 0, 'suspended' => 0, 'mnethostid' => $CFG->mnet_localhost_id]);
            $user = $record ?: null;
        }
        return $user;
    }

    /**
     * A course's activities in the order the course page shows them.
     *
     * Moodle lists the activities of subsections (delegated sections) after every course section, because
     * their section numbers come last. This walks the course sections and steps into each subsection where it
     * sits, so "the next activity" follows the page. Subsection items themselves are left out: they are
     * containers, not activities.
     *
     * @param modinfo $modinfo
     * @return cm_info[]
     */
    public static function cms_in_order(modinfo $modinfo): array {
        $ordered = [];
        $walk = function (\section_info $section) use (&$walk, &$ordered): void {
            foreach ($section->get_sequence_cm_infos() as $cm) {
                $delegated = $cm->get_delegated_section_info();
                if ($delegated) {
                    $walk($delegated);
                    continue;
                }
                $ordered[$cm->id] = $cm;
            }
        };
        foreach ($modinfo->get_listed_section_info_all() as $section) {
            $walk($section);
        }
        return $ordered;
    }

    /**
     * Where an activity sits: its top-level section (a module, in the program) and, when it is inside a
     * subsection, that subsection (a step) and its position among the module's subsections.
     *
     * @param cm_info $cm
     * @return array ['module' => section_info, 'step' => section_info|null, 'stepnumber' => int|null]
     */
    public static function place(cm_info $cm): array {
        $step = null;
        $section = $cm->get_section_info();
        while ($parent = $section->get_component_instance()?->get_parent_section()) {
            $step = $section;
            $section = $parent;
        }
        $stepnumber = null;
        if ($step) {
            $position = 0;
            foreach ($section->get_sequence_cm_infos() as $sibling) {
                if ($delegated = $sibling->get_delegated_section_info()) {
                    $position++;
                    if ($delegated->id == $step->id) {
                        $stepnumber = $position;
                        break;
                    }
                }
            }
        }
        return ['module' => $section, 'step' => $step, 'stepnumber' => $stepnumber];
    }

    /**
     * Activity completion summary for one user in one course, overall and per top-level section.
     *
     * @param stdClass $course The course record.
     * @param int $userid The user.
     * @return array|null Null when the course does not track completion for this user, otherwise:
     *     'done', 'total', 'percent', 'next' => cm_info|null (the first unfinished activity in course order),
     *     'watched' => completed session recordings (ID number m{N}-watch-*), and 'modules' keyed by top-level
     *     section number: ['done', 'total', 'watched', 'steps', 'stepsdone', 'stepstate' => [step section id => done],
     *     'next' => cm_info|null, 'first' => cm_info|null].
     *     A step is a subsection with tracked activities; it is done when all of them are complete.
     */
    public static function progress(stdClass $course, int $userid): ?array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $info = new completion_info($course);
        if (!$info->is_enabled() || !$info->is_tracked_user($userid)) {
            return null;
        }

        $modinfo = get_fast_modinfo($course, $userid);
        $done = 0;
        $total = 0;
        $watched = 0;
        $next = null;
        $modules = [];
        $steps = [];  // [sectionnum => [stepsectionid => all complete]].
        foreach (self::cms_in_order($modinfo) as $cm) {
            if ($cm->is_stealth() || $cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $place = self::place($cm);
            if (!$cm->uservisible) {
                // Not open yet (a date restriction, for example): its step is not done, but it does not count
                // toward the totals until the learner can open it.
                if ($cm->visible && $place['step']) {
                    $steps[$place['module']->section][$place['step']->id] = false;
                }
                continue;
            }
            $num = $place['module']->section;
            $modules[$num] ??= ['done' => 0, 'total' => 0, 'watched' => 0, 'next' => null, 'first' => null];
            $module = &$modules[$num];

            $total++;
            $module['total']++;
            if ($module['first'] === null && !empty($cm->url)) {
                $module['first'] = $cm;
            }
            $state = $info->get_data($cm, true, $userid)->completionstate;
            $complete = in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS]);
            if ($complete) {
                $done++;
                $module['done']++;
                if (preg_match('/^m\d+-watch-/', (string) $cm->idnumber)) {
                    $watched++;
                    $module['watched']++;
                }
            } else if (!empty($cm->url)) {
                $next ??= $cm;
                $module['next'] ??= $cm;
            }
            if ($place['step']) {
                $steps[$num][$place['step']->id] = ($steps[$num][$place['step']->id] ?? true) && $complete;
            }
            unset($module);
        }
        if ($total === 0) {
            return null;
        }
        foreach ($modules as $num => $module) {
            $modules[$num]['steps'] = count($steps[$num] ?? []);
            $modules[$num]['stepsdone'] = count(array_filter($steps[$num] ?? []));
            $modules[$num]['stepstate'] = $steps[$num] ?? [];
        }

        return [
            'done' => $done,
            'total' => $total,
            'percent' => (int) floor($done * 100 / $total),
            'next' => $next,
            'watched' => $watched,
            'modules' => $modules,
        ];
    }

    /**
     * The first activity a user can open in a course, in course order.
     *
     * @param stdClass $course The course record.
     * @param int $userid The user.
     * @return cm_info|null
     */
    public static function first_activity(stdClass $course, int $userid): ?cm_info {
        foreach (self::cms_in_order(get_fast_modinfo($course, $userid)) as $cm) {
            if ($cm->uservisible && !$cm->is_stealth() && !empty($cm->url)) {
                return $cm;
            }
        }
        return null;
    }

    /**
     * Counts the sections and activities a user can see in a course.
     *
     * @param stdClass $course The course record.
     * @param int $userid The user.
     * @return array ['sections' => int, 'activities' => int]
     */
    public static function outline(stdClass $course, int $userid): array {
        $modinfo = get_fast_modinfo($course, $userid);
        $sections = 0;
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section > 0 && $section->uservisible && empty($section->component)) {
                $sections++;
            }
        }
        $activities = 0;
        foreach (self::cms_in_order($modinfo) as $cm) {
            if ($cm->uservisible && !$cm->is_stealth() && !empty($cm->url)) {
                $activities++;
            }
        }
        return ['sections' => $sections, 'activities' => $activities];
    }

    /**
     * Template data for one activity link.
     *
     * @param cm_info $cm The activity.
     * @return array
     */
    public static function activity(cm_info $cm): array {
        return [
            'name' => $cm->get_formatted_name(),
            'url' => (new moodle_url($cm->url))->out(false),
            'modname' => get_string('modulename', $cm->modname),
            'iconurl' => $cm->get_icon_url()->out(false),
            'purpose' => plugin_supports('mod', $cm->modname, FEATURE_MOD_PURPOSE, MOD_PURPOSE_OTHER),
        ];
    }

    /**
     * The image for a course: its overview image if it has one, otherwise generated artwork.
     *
     * @param stdClass $course The course record.
     * @return string A URL or data URI.
     */
    public static function course_image(stdClass $course): string {
        global $OUTPUT;
        $image = \core_course\external\course_summary_exporter::get_course_image($course);
        return $image ?: $OUTPUT->get_generated_image_for_id($course->id);
    }

    /**
     * The category name of a course, or an empty string.
     *
     * @param stdClass $course The course record.
     * @return string
     */
    public static function category_name(stdClass $course): string {
        $category = core_course_category::get($course->category, IGNORE_MISSING, true);
        return $category ? $category->get_formatted_name() : '';
    }

    /**
     * Everything the dashboard header needs for one user.
     *
     * The course to continue is the most recently opened course that is not finished, then any course
     * that is not finished, then the most recently opened course.
     *
     * @param int $userid The user.
     * @return array
     */
    public static function dashboard(int $userid): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $courses = enrol_get_my_courses(['summary', 'summaryformat', 'enablecompletion'], 'visible DESC, sortorder ASC');
        $stats = ['courses' => count($courses), 'inprogress' => 0, 'completed' => 0, 'activitiesdone' => 0,
            'tracked' => false];
        $progress = [];
        foreach ($courses as $course) {
            $progress[$course->id] = self::progress($course, $userid);
            if ($progress[$course->id] === null) {
                continue;
            }
            $stats['tracked'] = true;
            $stats['activitiesdone'] += $progress[$course->id]['done'];
            if ($progress[$course->id]['percent'] >= 100) {
                $stats['completed']++;
            } else {
                $stats['inprogress']++;
            }
        }

        $continue = null;
        if ($courses) {
            $order = [];
            foreach (course_get_recent_courses($userid, 10) as $recent) {
                if (isset($courses[$recent->id])) {
                    $order[] = $recent->id;
                }
            }
            $order = array_unique(array_merge($order, array_keys($courses)));
            $unfinished = array_filter($order, fn($id) => ($progress[$id]['percent'] ?? 0) < 100);
            $continueid = $unfinished ? reset($unfinished) : reset($order);
            $continue = self::course_card($courses[$continueid], $progress[$continueid], $userid);
        }

        return ['stats' => $stats, 'continue' => $continue];
    }

    /**
     * Template data for the course a learner should continue, with the next step.
     *
     * @param stdClass $course The course record.
     * @param array|null $progress The result of {@see self::progress()}.
     * @param int $userid The user.
     * @return array
     */
    public static function course_card(stdClass $course, ?array $progress, int $userid): array {
        $context = context_course::instance($course->id);
        $card = [
            'id' => $course->id,
            'name' => format_string($course->fullname, true, ['context' => $context]),
            'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'category' => self::category_name($course),
            'image' => self::course_image($course),
            'hasprogress' => $progress !== null,
        ];
        $next = null;
        if ($progress !== null) {
            $card['percent'] = $progress['percent'];
            $card['done'] = $progress['done'];
            $card['total'] = $progress['total'];
            $card['complete'] = $progress['percent'] >= 100;
            $card['started'] = $progress['done'] > 0;
            $card['progresstext'] = get_string('activitiesdone', 'theme_educare',
                (object) ['done' => $progress['done'], 'total' => $progress['total']]);
            $next = $progress['next'];
        }
        if ($next === null && empty($card['complete'])) {
            $next = self::first_activity($course, $userid);
        }
        if ($next) {
            $card['next'] = self::activity($next);
            $card['next']['cta'] = get_string(!empty($card['started']) ? 'continue' : 'start', 'theme_educare');
        } else {
            $card['cta'] = get_string(!empty($card['complete']) ? 'reviewcourse' : 'opencourse', 'theme_educare');
        }
        return $card;
    }
}
