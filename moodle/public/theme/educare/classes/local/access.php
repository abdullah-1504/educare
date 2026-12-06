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
use context_module;
use context_system;
use course_modinfo;
use moodle_url;
use stdClass;

/**
 * The program's own access rules: the two program capabilities (db/access.php) and the items they guard.
 *
 * Two rows of the client's roles table have no core capability: cohort-level reports, and uploading recordings.
 * Each is a capability here, and every place that applies or shows that row reads it: the role script, the
 * items' permission overrides, the course header's access list and the dashboards.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {

    /** Cohort-level reports: group totals only, no names. */
    public const VIEWCOHORTREPORT = 'theme/educare:viewcohortreport';

    /** Uploading and replacing the session recordings and their captions. */
    public const MANAGERECORDINGS = 'theme/educare:managerecordings';

    /** The idnumber of the static cohort snapshot that the live report replaces (removed by the build script). */
    public const COHORTREPORT = 'program-cohort-snapshot';

    /** Session recordings' idnumbers: "m{module}-watch-session", or "...-session{n}" for a module's segments. */
    protected const RECORDING = '/^m\d+-watch-session\d*$/';

    /**
     * Lets only the roles that hold a program capability use one capability of an item.
     *
     * In the item's context, a role that holds the program capability (in its definition) is allowed, and every
     * other role, including the authenticated-user and guest roles, is prevented. Both matter: Moodle grants a
     * capability when any of the person's roles allows it, and a role may otherwise get the item's capability only
     * through the authenticated-user role. A prohibition in a role's definition still wins. Safe to run again.
     *
     * @param context_module $context The item.
     * @param string $capability The item's capability to guard, for example 'mod/page:view'.
     * @param string $programcapability One of this class's capabilities.
     */
    public static function gate(context_module $context, string $capability, string $programcapability): void {
        $holders = get_roles_with_capability($programcapability, CAP_ALLOW, context_system::instance());
        foreach (get_all_roles() as $role) {
            role_change_permission($role->id, $context, $capability,
                isset($holders[$role->id]) ? CAP_ALLOW : CAP_PREVENT);
        }
    }

    /**
     * The program's session recordings.
     *
     * @param course_modinfo $modinfo
     * @return cm_info[]
     */
    public static function recordings(course_modinfo $modinfo): array {
        return array_values(array_filter($modinfo->get_cms(),
            fn(cm_info $cm) => preg_match(self::RECORDING, (string) $cm->idnumber) === 1));
    }

    /**
     * Whether a person may open a course's cohort report: they hold the cohort-report capability in the course
     * and can enter it.
     *
     * @param stdClass $course
     * @param int|null $userid Defaults to the current user.
     * @return bool
     */
    public static function can_view_cohort_report(stdClass $course, ?int $userid = null): bool {
        global $USER;
        $userid ??= (int) $USER->id;
        return has_capability(self::VIEWCOHORTREPORT, context_course::instance($course->id), $userid)
            && can_access_course($course, $userid, '', true);
    }

    /**
     * The cohort report's address, when the current user may open it.
     *
     * @param stdClass $course
     * @return moodle_url|null
     */
    public static function cohort_report(stdClass $course): ?moodle_url {
        return self::can_view_cohort_report($course) ?
            new moodle_url('/theme/educare/cohortreport.php', ['id' => $course->id]) : null;
    }
}
