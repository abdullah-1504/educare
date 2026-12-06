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
use moodle_url;
use section_info;
use stdClass;

/**
 * Read-only data for the Program home (the dashboard of a learner in the program course).
 *
 * The course is read by its structure, never by names, so the program team can rename anything:
 * - a module is a top-level section (not section 0) that holds at least one subsection;
 * - its steps are those subsections, in order;
 * - an untracked section is a top-level section whose activities have no completion tracking (the wellness
 *   seminars);
 * - section 0 holds the program's guides;
 * - a session recording is an activity with the ID number m{N}-watch-*.
 *
 * Everything comes from Moodle's completion, calendar, tag, availability and messaging APIs.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class program {

    /** @var string[] Activity types listed as guides in the Help section. */
    private const GUIDE_TYPES = ['page', 'book', 'url', 'resource'];

    /**
     * Everything the Program home shows for one learner.
     *
     * @param stdClass $course The program course.
     * @param int $userid
     * @return array Template data for theme_educare/program_home, plus 'next' (the header's next step),
     *     'currentmodule', 'moduletotal', 'courseurl' and 'complete' (every tracked activity done).
     */
    public static function home(stdClass $course, int $userid): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $context = context_course::instance($course->id);
        $modinfo = get_fast_modinfo($course, $userid);
        $progress = learning::progress($course, $userid);

        [$modulesections, $untracked, $moduletotal] = self::module_sections($modinfo);
        $format = course_get_format($course);
        $next = self::next_step($course, $progress, $userid);
        $modules = self::modules($course, $modulesections, $progress, $next['modulenumber'] ?? null);
        $currentmodule = $next['modulenumber'] ??
            (array_key_first(array_filter($modules, fn(array $module) => $module['current'])));

        $message = self::message($userid);
        $live = self::live_session($course, $context);

        // Every card has every key: Mustache looks a missing key up in the outer context, which would leak
        // one card's text into another.
        $card = ['pace' => false, 'eyebrow' => '', 'title' => '', 'when' => '', 'details' => '', 'linktext' => '',
            'url' => '', 'text' => '', 'suggestion' => ''];
        $comingup = [];
        if ($live) {
            $comingup[] = $live + $card;
        }
        if ($recording = self::new_recording($course, $modinfo, $progress['next'] ?? null, $userid)) {
            $comingup[] = $recording + $card;
        }
        $comingup[] = [
            'pace' => true,
            'text' => get_string('pacetext', 'theme_educare'),
            'suggestion' => ($live && $currentmodule !== null) ?
                get_string('pacesuggestion', 'theme_educare', $currentmodule) : '',
        ] + $card;

        $completed = count(array_filter($modules, fn($m) => $m['status'] === 'complete'));
        $stepsdone = array_sum(array_column($modules, 'stepsdone'));
        $stats = [
            ['value' => get_string('statmodulesdone', 'theme_educare', (object) ['done' => $completed, 'total' => $moduletotal]),
                'label' => get_string('statmodulescompleted', 'theme_educare'), 'icon' => 'i/checked'],
            ['value' => $stepsdone, 'label' => get_string('statstepsdone', 'theme_educare'), 'icon' => 'i/stats'],
            ['value' => $progress['watched'] ?? 0, 'label' => get_string('statrecordings', 'theme_educare'),
                'icon' => 'i/messagecontentvideo'],
        ];
        $certificates = self::certificates($course, $userid);
        if ($certificates !== null) {
            $stats[] = ['value' => $certificates, 'label' => get_string('statcertificates', 'theme_educare'),
                'icon' => 'i/badge'];
        }

        return [
            'next' => $next,
            'complete' => $progress !== null && $progress['done'] === $progress['total'],
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'currentmodule' => $currentmodule,
            'moduletotal' => $moduletotal,
            'stats' => $stats,
            'heading' => get_string('glance', 'theme_educare'),
            'privacynote' => true,
            'modules' => array_values($modules),
            'hasmodules' => !empty($modules),
            'stepcount' => $modules ? max(array_column($modules, 'steps')) : 0,
            'comingup' => $comingup,
            'wellness' => $untracked && $format->is_section_visible($untracked) ? self::wellness($course, $untracked) : null,
            // The how-to guides, then Explore by topic.
            'guides' => array_merge(self::guides($modinfo), [[
                'name' => s(get_string('explore', 'theme_educare')),
                'url' => explore::url($course)->out(false),
            ]]),
            'message' => $message,
        ];
    }

    /**
     * Whether a section is a module: a top-level section, not section 0, that holds at least one subsection.
     *
     * @param section_info $section
     * @return bool
     */
    public static function is_module(section_info $section): bool {
        if ($section->section == 0 || $section->is_delegated()) {
            return false;
        }
        foreach ($section->get_sequence_cm_infos() as $cm) {
            if ($cm->get_delegated_section_info() !== null) {
                return true;
            }
        }
        return false;
    }

    /**
     * The course's top-level sections, sorted by what they hold.
     *
     * @param \course_modinfo $modinfo
     * @return array [module sections keyed by section number, the first untracked section or null,
     *     the number of modules, hidden ones included]
     */
    public static function module_sections($modinfo): array {
        $modules = [];
        $untracked = null;
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section == 0 || $section->is_delegated()) {
                continue;
            }
            if (self::is_module($section)) {
                $modules[$section->section] = $section;
                continue;
            }
            $cms = $section->get_sequence_cm_infos();
            if ($cms && !array_filter($cms, fn(cm_info $cm) => $cm->completion != COMPLETION_TRACKING_NONE)) {
                $untracked ??= $section;
            }
        }
        return [$modules, $untracked, count($modules)];
    }

    /**
     * The module cards a person can see, by the course page's own rule (open, or locked with a reason shown),
     * keyed by section number. The current module is the one holding the next step, or else the first in
     * progress, or else the first.
     *
     * @param stdClass $course
     * @param section_info[] $modulesections From module_sections().
     * @param array|null $progress From learning::progress().
     * @param int|null $nextmodule The section number of the module holding the next step.
     * @return array
     */
    public static function modules(stdClass $course, array $modulesections, ?array $progress, ?int $nextmodule): array {
        $format = course_get_format($course);
        $modules = [];
        $inprogress = null;
        foreach ($modulesections as $num => $section) {
            if ($format->is_section_visible($section)) {
                $modules[$num] = self::module($course, $section, $progress['modules'][$num] ?? null);
                if ($modules[$num]['status'] === 'inprogress' && $inprogress === null) {
                    $inprogress = $num;
                }
            }
        }
        self::add_tags($modules, $modulesections);

        $current = $nextmodule ?? $inprogress ?? ($modules ? array_key_first($modules) : null);
        if ($current !== null && isset($modules[$current])) {
            $modules[$current]['current'] = true;
        }
        return $modules;
    }

    /**
     * One module card.
     *
     * @param stdClass $course
     * @param section_info $section
     * @param array|null $progress The module's entry in learning::progress()['modules'].
     * @return array
     */
    private static function module(stdClass $course, section_info $section, ?array $progress): array {
        $steps = count(array_filter($section->get_sequence_cm_infos(),
            fn(cm_info $cm) => $cm->get_delegated_section_info() !== null));
        $stepsdone = min($progress['stepsdone'] ?? 0, $steps);
        $sectionurl = (new moodle_url('/course/section.php', ['id' => $section->id]))->out(false);
        $name = get_section_name($course, $section);

        if (!$section->available) {
            $status = 'locked';
        } else if ($progress && $progress['total'] > 0 && $progress['done'] === $progress['total']) {
            $status = 'complete';
        } else if ($progress && $progress['done'] > 0) {
            $status = 'inprogress';
        } else {
            $status = 'notstarted';
        }

        $actions = [
            'complete' => ['review', $sectionurl],
            'inprogress' => ['continue', $progress['next'] ?? null],
            'notstarted' => ['start', $progress['first'] ?? null],
            'locked' => ['preview', $sectionurl],
        ];
        [$label, $target] = $actions[$status];
        $url = $target instanceof cm_info ? (new moodle_url($target->url))->out(false) : ($target ?? $sectionurl);

        return [
            'number' => $section->section,
            'name' => $name,
            'sectionurl' => $sectionurl,
            'art' => artwork::data_uri($section->section - 1),
            'status' => $status,
            'statuslabel' => get_string('status_' . $status, 'theme_educare'),
            'locked' => $status === 'locked',
            'steps' => $steps,
            'stepsdone' => $stepsdone,
            'percent' => $steps ? (int) floor($stepsdone * 100 / $steps) : 0,
            'stepstext' => get_string('stepsdone', 'theme_educare', (object) ['done' => $stepsdone, 'total' => $steps]),
            'availability' => $status === 'locked' && $section->availableinfo ?
                strip_tags(\core_availability\info::format_info($section->availableinfo, $course)) : '',
            'action' => ['label' => get_string($label, 'theme_educare'), 'url' => $url],
            'primary' => in_array($status, ['inprogress', 'notstarted']),
            'current' => false,
            'chips' => [],
            'haschips' => false,
        ];
    }

    /**
     * Each module's capability and level: the first such tags on its activities (one query).
     *
     * @param section_info[] $sections Module sections, keyed by section number.
     * @return array [section number => [kind => ['slug', 'value']]], for the modules with such tags.
     */
    public static function module_tags(array $sections): array {
        $modulebycm = [];
        foreach ($sections as $num => $section) {
            foreach (self::section_cms($section) as $cm) {
                $modulebycm[$cm->id] = $num;
            }
        }
        $found = [];
        foreach (tags::for_cms(array_keys($modulebycm)) as $cmid => $kinds) {
            foreach ($kinds as $kind => $tag) {
                $found[$modulebycm[$cmid]][$kind] ??= $tag;
            }
        }
        return $found;
    }

    /**
     * Adds each module's capability and level chips ("Capability: Planning").
     *
     * @param array $modules Module cards, keyed by section number.
     * @param section_info[] $sections Module sections, keyed by section number.
     */
    private static function add_tags(array &$modules, array $sections): void {
        foreach (self::module_tags(array_intersect_key($sections, $modules)) as $num => $kinds) {
            $chips = [];
            foreach (tags::KINDS as $kind) {
                if (isset($kinds[$kind])) {
                    $chips[] = tags::chip($kind, $kinds[$kind]['slug'], $kinds[$kind]['value']);
                }
            }
            $modules[$num]['chips'] = $chips;
            $modules[$num]['haschips'] = !empty($chips);
        }
    }

    /**
     * The activities of a section and of its subsections.
     *
     * @param section_info $section
     * @return cm_info[]
     */
    private static function section_cms(section_info $section): array {
        $cms = [];
        foreach ($section->get_sequence_cm_infos() as $cm) {
            $delegated = $cm->get_delegated_section_info();
            $cms = array_merge($cms, $delegated ? self::section_cms($delegated) : [$cm]);
        }
        return $cms;
    }

    /**
     * The person's current module, where "My modules" opens: the module of their next step, or else the
     * Program home's current module (the first in progress, or the first). Only a module that gets the module
     * page counts; failing that, the first module that does.
     *
     * @param stdClass $course
     * @param int $userid
     * @return section_info|null None when no module gets the module page (the course page stays).
     */
    public static function current_module(stdClass $course, int $userid): ?section_info {
        $progress = learning::progress($course, $userid);
        [$modulesections] = self::module_sections(get_fast_modinfo($course, $userid));
        $next = self::next_cm($course, $progress, $userid);
        $number = $next ? learning::place($next)['module']->section :
            array_key_first(array_filter(self::modules($course, $modulesections, $progress, null),
                fn(array $module) => !empty($module['current'])));

        $first = $number !== null && isset($modulesections[$number]) ? [$modulesections[$number]] : [];
        foreach (array_merge($first, $modulesections) as $section) {
            if (module_page::applies($section)) {
                return $section;
            }
        }
        return null;
    }

    /**
     * The activity of the next step: the first unfinished activity, or the first activity for someone who has
     * not started.
     *
     * @param stdClass $course
     * @param array|null $progress From learning::progress().
     * @param int $userid
     * @return cm_info|null
     */
    private static function next_cm(stdClass $course, ?array $progress, int $userid): ?cm_info {
        $cm = $progress['next'] ?? null;
        if (!$cm && ($progress['done'] ?? 0) == 0) {
            $cm = learning::first_activity($course, $userid);
        }
        return $cm;
    }

    /**
     * The next step: the first unfinished activity, or the first activity for someone who has not started.
     *
     * @param stdClass $course
     * @param array|null $progress
     * @param int $userid
     * @return array|null
     */
    private static function next_step(stdClass $course, ?array $progress, int $userid): ?array {
        $cm = self::next_cm($course, $progress, $userid);
        $started = ($progress['done'] ?? 0) > 0;
        if (!$cm) {
            return null;
        }
        $context = context_course::instance($course->id);
        $place = learning::place($cm);
        $activity = learning::activity($cm);
        $meta = [get_string('modulenumber', 'theme_educare', $place['module']->section),
            get_section_name($course, $place['module']), $activity['modname']];
        return $activity + [
            'modulenumber' => $place['module']->section,
            'title' => $place['step'] ? get_string('stepname', 'theme_educare', (object) [
                'number' => $place['stepnumber'],
                'name' => format_string($place['step']->name, true, ['context' => $context]),
            ]) : $activity['name'],
            'meta' => implode(' · ', $meta),
            'cta' => get_string($started ? 'continuewhereleft' : 'startprogram', 'theme_educare'),
        ];
    }

    /**
     * The course's next live session on the calendar. Hidden events (an unpublished module's) are left out.
     *
     * @param stdClass $course
     * @param \context $context
     * @return array|null
     */
    public static function live_session(stdClass $course, \context $context): ?array {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');

        $events = \core_calendar\local\api::get_events(time(), null, null, null, null, null, 1,
            CALENDAR_EVENT_TYPE_STANDARD, [], [], [$course->id], [], true, true);
        $event = reset($events);
        if (!$event) {
            return null;
        }
        $start = $event->get_times()->get_start_time()->getTimestamp();
        $duration = $event->get_times()->get_duration();
        $minutes = $duration->days * 1440 + $duration->h * 60 + $duration->i;
        $description = $event->get_description();
        return [
            'eyebrow' => get_string('livesession', 'theme_educare'),
            'title' => format_string($event->get_name(), true, ['context' => $context]),
            'when' => userdate($start, get_string('strftimedaydatetime', 'langconfig')) .
                ($minutes ? ' · ' . get_string('numminutes', 'moodle', $minutes) : ''),
            'details' => format_text($description->get_value(), $description->get_format(),
                ['context' => $context, 'overflowdiv' => false]),
            'linktext' => get_string('viewincalendar', 'theme_educare'),
            'url' => (new moodle_url('/calendar/view.php',
                ['view' => 'day', 'course' => $course->id, 'time' => $start]))->out(false),
        ];
    }

    /**
     * The first session recording the learner can open and has not watched, other than their next step.
     *
     * @param stdClass $course
     * @param \course_modinfo $modinfo
     * @param cm_info|null $next
     * @param int $userid
     * @return array|null
     */
    private static function new_recording(stdClass $course, $modinfo, ?cm_info $next, int $userid): ?array {
        $info = new completion_info($course);
        foreach (learning::cms_in_order($modinfo) as $cm) {
            if (!preg_match('/^m\d+-watch-/', (string) $cm->idnumber) || !$cm->uservisible || !$cm->available ||
                    empty($cm->url) || ($next && $cm->id == $next->id)) {
                continue;
            }
            if ($cm->completion != COMPLETION_TRACKING_NONE &&
                    in_array($info->get_data($cm, true, $userid)->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS])) {
                continue;
            }
            $module = learning::place($cm)['module'];
            return [
                'eyebrow' => get_string('newrecording', 'theme_educare'),
                'title' => $cm->get_formatted_name(),
                'when' => get_section_name($course, $module),
                'linktext' => get_string('watchnow', 'theme_educare'),
                'url' => (new moodle_url($cm->url))->out(false),
            ];
        }
        return null;
    }

    /**
     * The untracked section (the wellness seminars): its name, summary and activities.
     *
     * @param stdClass $course
     * @param section_info $section
     * @return array
     */
    private static function wellness(stdClass $course, section_info $section): array {
        $context = context_course::instance($course->id);
        $items = [];
        foreach ($section->get_sequence_cm_infos() as $cm) {
            if ($cm->uservisible && !empty($cm->url)) {
                $items[] = [
                    'name' => $cm->get_formatted_name(),
                    'url' => (new moodle_url($cm->url))->out(false),
                    'note' => trim(strip_tags($cm->get_formatted_content(['overflowdiv' => false]))),
                ];
            }
        }
        return [
            'name' => get_section_name($course, $section),
            'summary' => trim(strip_tags(format_text($section->summary, $section->summaryformat,
                ['context' => $context, 'overflowdiv' => false]))),
            'items' => $items,
            'hasitems' => !empty($items),
        ];
    }

    /**
     * The guides in section 0.
     *
     * @param \course_modinfo $modinfo
     * @return array
     */
    private static function guides($modinfo): array {
        $guides = [];
        foreach ($modinfo->get_section_info(0)->get_sequence_cm_infos() as $cm) {
            if (in_array($cm->modname, self::GUIDE_TYPES) && $cm->uservisible && !empty($cm->url)) {
                $guides[] = ['name' => $cm->get_formatted_name(), 'url' => (new moodle_url($cm->url))->out(false)];
            }
        }
        return $guides;
    }

    /**
     * The coordinator form, when the learner may message the coordinator.
     *
     * @param int $userid
     * @return array|null
     */
    public static function message(int $userid): ?array {
        global $CFG;
        $coordinator = learning::coordinator();
        if (!$coordinator || empty($CFG->messaging) || $coordinator->id == $userid ||
                !\core_message\api::can_send_message($coordinator->id, $userid)) {
            return null;
        }
        return [
            'touserid' => $coordinator->id,
            'name' => fullname($coordinator),
            'url' => (new moodle_url('/message/index.php'))->out(false),
        ];
    }

    /**
     * Certificates the learner has been issued in this course, or null without the certificate plugin.
     *
     * @param stdClass $course
     * @param int $userid
     * @return int|null
     */
    private static function certificates(stdClass $course, int $userid): ?int {
        global $DB;
        if (!\core_component::get_component_directory('mod_customcert')) {
            return null;
        }
        return $DB->count_records_sql('SELECT COUNT(1) FROM {customcert_issues} i
            JOIN {customcert} c ON c.id = i.customcertid
            WHERE c.course = ? AND i.userid = ?', [$course->id, $userid]);
    }
}
