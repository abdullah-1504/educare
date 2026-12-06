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
use moodle_url;
use stdClass;

/**
 * Explore by topic (explore.php): the program's activities, filtered by capability and level, grouped by module.
 *
 * Only activities the person can see on the course page are listed: open ones, and ones not open yet whose
 * reason is shown. Hidden modules and the wellness seminars (untagged) never appear.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class explore {

    /**
     * The page's address, with its filters.
     *
     * @param stdClass $course
     * @param array $filters [kind => slug], empty values left out.
     * @return moodle_url
     */
    public static function url(stdClass $course, array $filters = []): moodle_url {
        return new moodle_url('/theme/educare/explore.php', ['id' => $course->id] + array_filter($filters));
    }

    /**
     * The filters asked for, keeping only values the course uses.
     *
     * @param stdClass $course
     * @param array $requested [kind => slug]
     * @return array [kind => slug or ''], for every kind.
     */
    public static function filters(stdClass $course, array $requested): array {
        $values = tags::values($course);
        $filters = [];
        foreach (tags::KINDS as $kind) {
            $slug = (string) ($requested[$kind] ?? '');
            $filters[$kind] = isset($values[$kind][$slug]) ? $slug : '';
        }
        return $filters;
    }

    /**
     * The page's template data.
     *
     * @param stdClass $course
     * @param int $userid
     * @param array $filters From filters().
     * @return array Template data for theme_educare/explore.
     */
    public static function data(stdClass $course, int $userid, array $filters): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $modinfo = get_fast_modinfo($course, $userid);
        $cms = learning::cms_in_order($modinfo);
        $tags = tags::for_cms(array_keys($cms));
        $completion = new completion_info($course);
        $tracked = $completion->is_enabled() && $completion->is_tracked_user($userid);

        $modules = [];
        $count = 0;
        foreach ($cms as $cm) {
            if (!isset($tags[$cm->id]) || !self::matches($tags[$cm->id], $filters)) {
                continue;
            }
            $place = learning::place($cm);
            if (!program::is_module($place['module']) || !self::listed($cm, $place)) {
                continue;
            }
            $num = $place['module']->section;
            $modules[$num] ??= [
                'number' => $num,
                'eyebrow' => module_page::eyebrow($place['module']),
                'name' => get_section_name($course, $place['module']),
                'url' => (new moodle_url('/course/section.php', ['id' => $place['module']->id]))->out(false),
                'items' => [],
            ];
            $modules[$num]['items'][] = self::item($course, $cm, $place, $tracked ? $completion : null, $userid);
            $count++;
        }

        $values = tags::values($course);
        $menus = [];
        foreach (tags::KINDS as $kind) {
            $options = [['value' => '', 'label' => get_string('filterall_' . $kind, 'theme_educare'),
                'selected' => $filters[$kind] === '']];
            foreach ($values[$kind] as $slug => $label) {
                $options[] = ['value' => $slug, 'label' => $label, 'selected' => $filters[$kind] === $slug];
            }
            $menus[] = ['name' => $kind, 'label' => get_string('tag' . $kind, 'theme_educare'), 'options' => $options];
        }

        return [
            'action' => (new moodle_url('/theme/educare/explore.php'))->out(false),
            'formlabel' => get_string('explorefilters', 'theme_educare'),
            'hidden' => [['name' => 'id', 'value' => $course->id]],
            'menus' => $menus,
            'showallurl' => array_filter($filters) ? self::url($course)->out(false) : '',
            'count' => self::count($count, count($modules)),
            'modules' => array_values($modules),
            'hasmodules' => !empty($modules),
        ];
    }

    /**
     * Whether the person sees the activity: open, or not open yet with a reason they are shown (the activity's,
     * its step's or its module's, as for a module that opens on a later date). Hidden items are left out.
     *
     * @param cm_info $cm
     * @param array $place From learning::place().
     * @return bool
     */
    private static function listed(cm_info $cm, array $place): bool {
        if ($cm->is_stealth()) {
            return false;
        }
        if ($cm->uservisible) {
            return true;
        }
        if (!$cm->visible || self::reason($cm, $place) === '') {
            return false;
        }
        // An activity whose own restriction is hidden from the person (a recording outside their organization)
        // stays hidden, even while its module is not open yet.
        $information = '';
        $own = new \core_availability\info_module($cm);
        return $own->is_available($information, false, $cm->get_modinfo()->get_user_id()) || $information !== '';
    }

    /**
     * Why an activity is not open yet, as the course page says it: the first restriction shown, from the
     * module down to the activity.
     *
     * @param cm_info $cm
     * @param array $place From learning::place().
     * @return string Availability information (HTML), or '' when nothing is shown.
     */
    private static function reason(cm_info $cm, array $place): string {
        foreach ([$place['module'], $place['step']] as $section) {
            if ($section && !$section->uservisible) {
                return $section->visible && !empty($section->availableinfo) ? (string) $section->availableinfo : '';
            }
        }
        return (string) $cm->availableinfo;
    }

    /**
     * Whether an activity's tags match every filter that is set.
     *
     * @param array $cmtags From tags::for_cms(), for one activity.
     * @param array $filters [kind => slug or '']
     * @return bool
     */
    private static function matches(array $cmtags, array $filters): bool {
        foreach ($filters as $kind => $slug) {
            if ($slug !== '' && ($cmtags[$kind]['slug'] ?? null) !== $slug) {
                return false;
            }
        }
        return true;
    }

    /**
     * One activity in the list. Every item has every key: Mustache looks a missing key up in the outer context.
     *
     * @param stdClass $course
     * @param cm_info $cm
     * @param array $place From learning::place().
     * @param completion_info|null $completion Null when the person's completion is not tracked.
     * @param int $userid
     * @return array
     */
    private static function item(stdClass $course, cm_info $cm, array $place, ?completion_info $completion,
            int $userid): array {
        if (!$cm->uservisible) {
            $status = 'locked';
        } else if ($completion && $cm->completion != COMPLETION_TRACKING_NONE) {
            $state = $completion->get_data($cm, true, $userid)->completionstate;
            $status = in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS]) ? 'done' : 'notstarted';
        } else {
            $status = '';
        }
        return [
            'name' => $cm->get_formatted_name(),
            'url' => $cm->uservisible && $cm->url ? (new moodle_url($cm->url))->out(false) : '',
            'iconurl' => $cm->get_icon_url()->out(false),
            'type' => get_string('modulename', $cm->modname),
            'step' => $place['step'] ? get_section_name($course, $place['step']) : '',
            'availability' => !$cm->uservisible ?
                \core_availability\info::format_info(self::reason($cm, $place), $course) : '',
            'status' => $status,
            'statuslabel' => $status !== '' ? get_string('stepstatus_' . $status, 'theme_educare') : '',
        ];
    }

    /**
     * "12 activities in 2 modules".
     *
     * @param int $items
     * @param int $modules
     * @return string
     */
    private static function count(int $items, int $modules): string {
        $a = (object) ['items' => $items, 'modules' => $modules];
        if ($items === 0) {
            return get_string('explorenone', 'theme_educare');
        }
        if ($items === 1) {
            return get_string('explorecountone', 'theme_educare');
        }
        return get_string($modules === 1 ? 'explorecountmodule' : 'explorecount', 'theme_educare', $a);
    }
}
