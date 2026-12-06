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

use completion_info;
use moodle_url;
use stdClass;

/**
 * The cohort progress report (cohortreport.php): group totals by module and tag, with no names.
 *
 * Every figure comes from learning::progress() for each learner, the rules the Program home uses, so the report
 * and the learners' own pages always agree. Organizations are the groups in the Organizations grouping
 * (organisations). A figure based on fewer people than the minimum group size (the theme setting reportminimum,
 * 3 by default) is not shown: "Fewer than 3". The rule is applied once, in format(), for the page and the CSV.
 *
 * Three steps: figures() gathers raw counts, aggregate() turns them into totals (pure, so it is easy to check),
 * and format() applies the minimum group size and the wording.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cohort_report {

    /** The minimum group size when the setting is empty. */
    public const MINIMUM_DEFAULT = 3;

    /** The smallest and largest minimum group size the setting accepts. */
    public const MINIMUM_RANGE = [2, 10];

    /** The filters, in the form's order: module number, capability slug, tier slug. */
    public const FILTERS = ['module', 'capability', 'tier'];

    /**
     * The minimum group size, from the theme setting.
     *
     * @return int
     */
    public static function minimum(): int {
        $setting = (int) get_config('theme_educare', 'reportminimum');
        [$low, $high] = self::MINIMUM_RANGE;
        return $setting ? max($low, min($high, $setting)) : self::MINIMUM_DEFAULT;
    }

    /**
     * The filters asked for, keeping only values the course uses.
     *
     * @param stdClass $course
     * @param array $requested ['module' => int, 'capability' => slug, 'tier' => slug]
     * @return array The same keys; 0 or '' when not filtered.
     */
    public static function filters(stdClass $course, array $requested): array {
        [$sections] = program::module_sections(get_fast_modinfo($course));
        $module = (int) ($requested['module'] ?? 0);
        $values = tags::values($course);
        $filters = ['module' => isset($sections[$module]) ? $module : 0];
        foreach (tags::KINDS as $kind) {
            $slug = (string) ($requested[$kind] ?? '');
            $filters[$kind] = isset($values[$kind][$slug]) ? $slug : '';
        }
        return $filters;
    }

    /**
     * The modules the filters select, with their tags, in course order.
     *
     * @param stdClass $course
     * @param array $filters From filters().
     * @return array [section number => ['name', 'capability' => tag|null, 'tier' => tag|null]]
     */
    public static function modules(stdClass $course, array $filters): array {
        [$sections] = program::module_sections(get_fast_modinfo($course));
        $moduletags = program::module_tags($sections);
        $modules = [];
        foreach ($sections as $num => $section) {
            $kinds = $moduletags[$num] ?? [];
            if ($filters['module'] && $filters['module'] !== $num) {
                continue;
            }
            foreach (tags::KINDS as $kind) {
                if ($filters[$kind] !== '' && ($kinds[$kind]['slug'] ?? '') !== $filters[$kind]) {
                    continue 2;
                }
            }
            $modules[$num] = [
                'name' => get_section_name($course, $section),
                'capability' => $kinds['capability'] ?? null,
                'tier' => $kinds['tier'] ?? null,
            ];
        }
        return $modules;
    }

    /**
     * The raw figures for the modules the filters select.
     *
     * @param stdClass $course
     * @param array $filters From filters().
     * @return array ['modules' => from modules(), 'totals' => from aggregate()]
     */
    public static function figures(stdClass $course, array $filters): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $modules = self::modules($course, $filters);
        $learners = array_map('intval', array_keys((new completion_info($course))->get_tracked_users()));
        $progress = [];
        foreach ($learners as $userid) {
            $progress[$userid] = learning::progress($course, $userid);
        }
        // Only learners count as organization members: staff in a group are left out.
        $orgs = array_map(fn(array $members) => array_values(array_intersect($members, $learners)),
            organisations::members($course));

        return ['modules' => $modules, 'totals' => self::aggregate($progress, $orgs, array_keys($modules))];
    }

    /**
     * The totals, from each learner's progress. Pure: it reads only its arguments.
     *
     * Per module: an organization has started it when any of its learners has completed an activity in it, and
     * completed it when every one of its learners has completed all of its open activities. The average is the
     * mean of each learner's share of the module's open activities. A module none of the learners can open yet
     * has no figures.
     *
     * @param array $progress [user id => learning::progress() result, or null]
     * @param array $orgs [group id => user ids]
     * @param int[] $modulenums The modules to count, by section number.
     * @return array ['learners', 'orgs', 'modules' => [num => ['open', 'learners', 'started', 'completed',
     *     'average' (0-100)|null]], 'completed', 'possible', 'average'|null, 'averagelearners', 'watched']
     */
    public static function aggregate(array $progress, array $orgs, array $modulenums): array {
        $orgs = array_filter($orgs);
        $share = function(?array $module): ?float {
            return $module && $module['total'] > 0 ? $module['done'] / $module['total'] : null;
        };

        $modules = [];
        $completed = 0;
        $averages = [];
        $averagelearners = 0;
        $watched = 0;
        foreach ($modulenums as $num) {
            $shares = [];
            foreach ($progress as $userid => $learner) {
                $module = $learner['modules'][$num] ?? null;
                if (($value = $share($module)) !== null) {
                    $shares[$userid] = $value;
                }
                $watched += $module['watched'] ?? 0;
            }
            $started = 0;
            $done = 0;
            foreach ($orgs as $members) {
                $memberprogress = array_map(fn(int $userid) => $progress[$userid]['modules'][$num] ?? null, $members);
                if (array_filter($memberprogress, fn(?array $m) => ($m['done'] ?? 0) > 0)) {
                    $started++;
                }
                if (!array_filter($memberprogress, fn(?array $m) => $share($m) !== 1.0)) {
                    $done++;
                }
            }
            $open = !empty($shares);
            // Rounded down, after rounding away floating-point error (0.29 * 100 is 28.999...).
            $average = $open ? (int) floor(round(array_sum($shares) / count($shares) * 100, 6)) : null;
            $modules[$num] = [
                'open' => $open,
                'learners' => count($shares),
                'started' => $open ? $started : 0,
                'completed' => $open ? $done : 0,
                'average' => $average,
            ];
            if ($open) {
                $completed += $done;
                $averages[] = $average;
                $averagelearners = max($averagelearners, count($shares));
            }
        }

        return [
            'learners' => count($progress),
            'orgs' => count($orgs),
            'modules' => $modules,
            'completed' => $completed,
            'possible' => count($orgs) * count($modulenums),
            'average' => $averages ? (int) floor(array_sum($averages) / count($averages)) : null,
            'averagelearners' => $averagelearners,
            'watched' => $watched,
        ];
    }

    /**
     * The figures in words, with the minimum group size applied: the page's and the CSV's data.
     *
     * @param array $figures From figures().
     * @param int $minimum The minimum group size.
     * @return array ['tiles' => [['label', 'value']], 'rows' => [['number', 'module', 'capability', 'tier',
     *     'started', 'completed', 'average', 'open']]]
     */
    public static function format(array $figures, int $minimum): array {
        $totals = $figures['totals'];
        $count = fn(int $n): string => $n > 0 && $n < $minimum ?
            get_string('cohortreport_fewerthan', 'theme_educare', $minimum) : (string) $n;
        $of = fn(int $n, int $total): string => get_string('cohortreport_countof', 'theme_educare',
            (object) ['count' => $count($n), 'total' => $total]);
        $percent = fn(?int $value, int $learners): string => $learners < $minimum ?
            get_string('cohortreport_fewerlearners', 'theme_educare', $minimum) :
            get_string('percents', 'core', $value);

        $rows = [];
        foreach ($figures['modules'] as $num => $module) {
            $cells = $totals['modules'][$num];
            $notopen = get_string('cohortreport_notopen', 'theme_educare');
            $row = [
                'number' => $num,
                'module' => get_string('cohortreport_module', 'theme_educare',
                    (object) ['number' => $num, 'name' => $module['name']]),
                'capability' => $module['capability'] ?
                    tags::label('capability', $module['capability']['slug'], $module['capability']['value']) : '',
                'tier' => $module['tier'] ? tags::label('tier', $module['tier']['slug'], $module['tier']['value']) : '',
                'open' => $cells['open'],
                'started' => $cells['open'] ? $of($cells['started'], $totals['orgs']) : $notopen,
                'completed' => $cells['open'] ? $of($cells['completed'], $totals['orgs']) : $notopen,
                'average' => $cells['open'] ? $percent($cells['average'], $cells['learners']) : $notopen,
            ];
            $rows[] = $row;
        }

        $tiles = [
            ['label' => get_string('cohortreport_orgs', 'theme_educare'), 'value' => $count($totals['orgs'])],
            ['label' => get_string('cohortreport_completed', 'theme_educare'),
                'value' => $of($totals['completed'], $totals['possible'])],
            ['label' => get_string('cohortreport_average', 'theme_educare'), 'value' => $totals['average'] === null ?
                get_string('cohortreport_notopen', 'theme_educare') :
                $percent($totals['average'], $totals['averagelearners'])],
            ['label' => get_string('cohortreport_watched', 'theme_educare'), 'value' => $count($totals['watched'])],
        ];
        return ['tiles' => $tiles, 'rows' => $rows];
    }

    /**
     * The page's template data: the filter form, the tiles and the table.
     *
     * @param stdClass $course
     * @param array $filters From filters().
     * @param array $report From format().
     * @param int $minimum The minimum group size.
     * @return array Template data for theme_educare/cohort_report.
     */
    public static function template_data(stdClass $course, array $filters, array $report, int $minimum): array {
        [$sections] = program::module_sections(get_fast_modinfo($course));
        $modules = [];
        foreach ($sections as $num => $section) {
            $modules[$num] = get_string('cohortreport_module', 'theme_educare',
                (object) ['number' => $num, 'name' => get_section_name($course, $section)]);
        }
        $values = tags::values($course);
        $choices = ['module' => $modules, 'capability' => $values['capability'], 'tier' => $values['tier']];
        $all = ['module' => 'allmodules', 'capability' => 'allcapabilities', 'tier' => 'alltiers'];

        $menus = [];
        foreach (self::FILTERS as $name) {
            $options = [['value' => '', 'label' => get_string('cohortreport_' . $all[$name], 'theme_educare'),
                'selected' => !$filters[$name]]];
            foreach ($choices[$name] as $value => $label) {
                $options[] = ['value' => $value, 'label' => $label,
                    'selected' => (string) $filters[$name] === (string) $value];
            }
            $menus[] = ['name' => $name, 'label' => get_string('cohortreport_filter_' . $name, 'theme_educare'),
                'options' => $options];
        }

        return [
            'minimumnote' => get_string('cohortreport_minimumnote', 'theme_educare', $minimum),
            'exporturl' => self::url($course, $filters, ['download' => 'csv'])->out(false),
            'action' => (new moodle_url('/theme/educare/cohortreport.php'))->out(false),
            'formlabel' => get_string('cohortreport_filters', 'theme_educare'),
            'hidden' => [['name' => 'id', 'value' => $course->id]],
            'menus' => $menus,
            'showallurl' => array_filter($filters) ? self::url($course)->out(false) : '',
            'heading' => get_string('cohortreport_glance', 'theme_educare'),
            'stats' => $report['tiles'],
            'rows' => $report['rows'],
            'hasrows' => !empty($report['rows']),
        ];
    }

    /**
     * The report page's address, with its filters.
     *
     * @param stdClass $course
     * @param array $filters From filters().
     * @param array $extra More parameters (download).
     * @return moodle_url
     */
    public static function url(stdClass $course, array $filters = [], array $extra = []): moodle_url {
        return new moodle_url('/theme/educare/cohortreport.php', ['id' => $course->id] + array_filter($filters) + $extra);
    }

    /**
     * The CSV's (and other formats') columns, in the table's order.
     *
     * @return string[] [row key => heading]
     */
    public static function columns(): array {
        return [
            'module' => get_string('cohortreport_col_module', 'theme_educare'),
            'capability' => get_string('cohortreport_col_capability', 'theme_educare'),
            'tier' => get_string('cohortreport_col_tier', 'theme_educare'),
            'started' => get_string('cohortreport_col_started', 'theme_educare'),
            'completed' => get_string('cohortreport_col_completed', 'theme_educare'),
            'average' => get_string('cohortreport_col_average', 'theme_educare'),
        ];
    }
}
