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

use stdClass;

/**
 * The program's participating organizations: one Moodle group each, in the course grouping with the ID number
 * "organisations". The program team adds an organization by creating a group in that grouping and adding its
 * learners to it. The session recordings are restricted to the grouping, and the cohort report counts
 * organizations from it.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class organisations {

    /** The ID number of the grouping that holds the organizations' groups. */
    public const GROUPING = 'organisations';

    /**
     * The organizations' grouping in a course.
     *
     * @param stdClass $course
     * @return int|null The grouping's id, or null when the course has none.
     */
    public static function grouping_id(stdClass $course): ?int {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');

        $grouping = groups_get_grouping_by_idnumber($course->id, self::GROUPING);
        return $grouping ? (int) $grouping->id : null;
    }

    /**
     * Each organization's members.
     *
     * @param stdClass $course
     * @return array [group id => user ids], in group order; empty when the course has no organizations.
     */
    public static function members(stdClass $course): array {
        global $DB;

        $groupingid = self::grouping_id($course);
        if ($groupingid === null) {
            return [];
        }
        $members = [];
        $rows = $DB->get_recordset_sql(
            'SELECT gg.groupid, gm.userid
               FROM {groupings_groups} gg
               JOIN {groups} g ON g.id = gg.groupid
          LEFT JOIN {groups_members} gm ON gm.groupid = gg.groupid
              WHERE gg.groupingid = ?
           ORDER BY g.name, gg.groupid, gm.userid',
            [$groupingid]
        );
        foreach ($rows as $row) {
            $members[(int) $row->groupid] ??= [];
            if ($row->userid !== null) {
                $members[(int) $row->groupid][] = (int) $row->userid;
            }
        }
        $rows->close();
        return $members;
    }
}
