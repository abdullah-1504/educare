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

use context_course;
use context_system;
use moodle_url;
use stdClass;

/**
 * What the signed-in person does on the platform, for role-aware headers.
 *
 * Presentation only: every action shown is checked against the person's real capabilities, so the headers
 * never offer something the permissions refuse, and the access list says what the permissions allow.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class roles {

    /** Role keys, most responsible first: a person with several roles is shown the first one they hold. */
    public const ORDER = ['admin', 'contentdeveloper', 'facilitator', 'accessibility', 'reviewer', 'coach', 'learner'];

    /** Capabilities shown in the course header's access list, with the string that describes each. */
    public const ABILITIES = [
        'track' => 'moodle/course:isincompletionreports',
        'announce' => 'mod/forum:addnews',
        'schedule' => 'moodle/calendar:manageentries',
        'edit' => 'moodle/course:manageactivities',
        'questions' => 'moodle/question:add',
        'participants' => 'moodle/course:viewparticipants',
        'preview' => 'moodle/course:viewhiddenactivities',
        'restricted' => 'moodle/course:ignoreavailabilityrestrictions',
        'recordings' => access::MANAGERECORDINGS,
        'cohortreport' => access::VIEWCOHORTREPORT,
        'records' => 'moodle/grade:viewall',
        'accommodate' => 'mod/quiz:manageoverrides',
    ];

    /**
     * The role key for a role: EduCare roles by name, other roles by their archetype.
     *
     * @param string $shortname
     * @param string $archetype
     * @return string A key from ORDER, or ''.
     */
    public static function key(string $shortname, string $archetype): string {
        if (preg_match('/^educare_.*_(administrator|contentdeveloper|facilitator|accessibility|reviewer|coach|learner)$/',
                $shortname, $m)) {
            return $m[1] === 'administrator' ? 'admin' : $m[1];
        }
        return match ($archetype) {
            'manager' => 'admin',
            'coursecreator' => 'contentdeveloper',
            'editingteacher', 'teacher' => 'facilitator',
            'student' => 'learner',
            default => '',
        };
    }

    /**
     * The person's main role anywhere on the site.
     *
     * @param int $userid
     * @return string A key from ORDER, or '' when they hold no role.
     */
    public static function primary(int $userid): string {
        global $DB;
        if (is_siteadmin($userid)) {
            return 'admin';
        }
        $rows = $DB->get_records_sql(
            'SELECT DISTINCT r.id, r.shortname, r.archetype
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
              WHERE ra.userid = ?', [$userid]);
        return self::first(array_map(fn($r) => self::key($r->shortname, (string) $r->archetype), $rows));
    }

    /**
     * The person's role in one course, falling back to their main role.
     *
     * @param context_course $context
     * @param int $userid
     * @return string
     */
    public static function in_course(context_course $context, int $userid): string {
        if (is_siteadmin($userid)) {
            return 'admin';
        }
        $keys = array_map(fn($r) => self::key($r->shortname, (string) $r->archetype),
            get_user_roles($context, $userid, true));
        return self::first($keys) ?: self::primary($userid);
    }

    /**
     * The first key in ORDER among the given ones.
     *
     * @param string[] $keys
     * @return string
     */
    protected static function first(array $keys): string {
        foreach (self::ORDER as $key) {
            if (in_array($key, $keys, true)) {
                return $key;
            }
        }
        return '';
    }

    /**
     * The role's display name in the current language.
     *
     * @param string $key
     * @return string
     */
    public static function label(string $key): string {
        return get_string('role_' . $key, 'theme_educare');
    }

    /**
     * What the person can and cannot do in a course, from their real capabilities.
     *
     * @param context_course $context
     * @param int $userid
     * @return array ['can' => [['label' => ...]], 'cannot' => [...]]
     */
    public static function abilities(context_course $context, int $userid): array {
        $can = [];
        $cannot = [];
        foreach (self::ABILITIES as $key => $capability) {
            $item = ['label' => get_string('ability_' . $key, 'theme_educare')];
            if (has_capability($capability, $context, $userid)) {
                $can[] = $item;
            } else {
                $cannot[] = $item;
            }
        }
        return ['can' => $can, 'cannot' => $cannot, 'hascan' => !empty($can), 'hascannot' => !empty($cannot)];
    }

    /**
     * Content figures for a course as this person sees it.
     *
     * @param stdClass $course
     * @param int $userid
     * @return array sections, activities, unpublished (hidden items they can see), restricted, and the first
     *               unpublished item and quiz they can open.
     */
    public static function content(stdClass $course, int $userid): array {
        $modinfo = get_fast_modinfo($course, $userid);
        $figures = ['unpublished' => 0, 'restricted' => 0, 'firsthidden' => null, 'firstquiz' => null];
        foreach (learning::cms_in_order($modinfo) as $cm) {
            if (!$cm->uservisible || $cm->deletioninprogress || !$cm->has_view() && $cm->modname !== 'label') {
                continue;
            }
            $hidden = !$cm->visible || !$cm->get_section_info()->visible;
            if ($hidden) {
                $figures['unpublished']++;
                $figures['firsthidden'] ??= $cm;
            }
            if (!empty($cm->availability)) {
                $figures['restricted']++;
            }
            if ($cm->modname === 'quiz') {
                $figures['firstquiz'] ??= $cm;
            }
        }
        return $figures + learning::outline($course, $userid);
    }

    /**
     * The dashboard for every role except the learner: figures and the actions of the role.
     *
     * @param string $role A key from ORDER, not 'learner'.
     * @param int $userid
     * @return array
     */
    public static function dashboard(string $role, int $userid): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        $fields = ['summary', 'summaryformat', 'enablecompletion'];
        $courses = enrol_get_my_courses($fields, 'visible DESC, sortorder ASC');
        if ($role === 'admin' && !$courses) {
            // Administrators manage every course without being enrolled.
            $courses = array_filter(get_courses('all', 'c.sortorder ASC'), fn($c) => $c->id != SITEID);
        }
        $course = $courses ? reset($courses) : null;

        $stats = [];
        $actions = [];
        $content = $course ? self::content($course, $userid) : null;
        $context = $course ? context_course::instance($course->id) : null;
        $stat = function(string $label, int $value) use (&$stats) {
            $stats[] = ['label' => get_string($label, 'theme_educare'), 'value' => $value];
        };

        if ($role === 'admin') {
            $stat('statcourses', count($courses));
            $stat('stataccounts', $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND id <> ?',
                [$CFG->siteguest]));
            $stat('statlearners', self::count_learners());
            $stat('stataccommodations', $DB->count_records_select('quiz_overrides', 'userid IS NOT NULL') +
                $DB->count_records_select('assign_overrides', 'userid IS NOT NULL'));
        } else {
            $stat('statcourses', count($courses));
            if ($content) {
                if ($role === 'facilitator') {
                    $stat('statlearners', count_enrolled_users($context, 'moodle/course:isincompletionreports'));
                } else {
                    $stat('statmodules', $content['sections']);
                }
                $stat('statactivitiesall', $content['activities']);
                if (in_array($role, ['facilitator', 'contentdeveloper', 'reviewer'])) {
                    $stat('statunpublished', $content['unpublished']);
                } else if ($role === 'accessibility') {
                    $stat('statrestricted', $content['restricted']);
                }
            }
        }

        // The role's actions. Each appears only when the person's permissions allow it.
        $add = function(string $label, moodle_url $url, ?string $capability = null, $ctx = null) use (&$actions, $userid) {
            if ($capability === null || has_capability($capability, $ctx, $userid)) {
                $actions[] = ['label' => get_string($label, 'theme_educare'), 'url' => $url->out(false)];
            }
        };
        $system = context_system::instance();
        if ($role === 'admin') {
            $add('action_siteadmin', new moodle_url('/admin/search.php'), 'moodle/site:config', $system);
            $add('action_users', new moodle_url('/admin/user.php'), 'moodle/user:update', $system);
            $add('action_reports', new moodle_url('/reportbuilder/index.php'), 'moodle/reportbuilder:view', $system);
            $add('action_managecourses', new moodle_url('/course/management.php'), 'moodle/category:manage', $system);
        }
        if ($course) {
            $id = $course->id;
            $add('action_opencourse', new moodle_url('/course/view.php', ['id' => $id]));
            // Administrators, facilitators and coaches: the cohort report, when their permissions open it.
            if ($report = access::cohort_report($course)) {
                $add('action_cohortreport', $report);
            }
            switch ($role) {
                case 'admin':
                    $add('action_participants', new moodle_url('/user/index.php', ['id' => $id]),
                        'moodle/course:viewparticipants', $context);
                    break;
                case 'facilitator':
                    $add('action_participants', new moodle_url('/user/index.php', ['id' => $id]),
                        'moodle/course:viewparticipants', $context);
                    if ($news = $DB->get_record('forum', ['course' => $id, 'type' => 'news'], 'id', IGNORE_MULTIPLE)) {
                        $cm = get_coursemodule_from_instance('forum', $news->id, $id);
                        if ($cm) {
                            $add('action_announce', new moodle_url('/mod/forum/view.php', ['id' => $cm->id]),
                                'mod/forum:addnews', \context_module::instance($cm->id));
                        }
                    }
                    $add('action_schedule', new moodle_url('/calendar/view.php', ['view' => 'month', 'course' => $id]),
                        'moodle/calendar:manageentries', $context);
                    break;
                case 'contentdeveloper':
                    $add('action_coursesettings', new moodle_url('/course/edit.php', ['id' => $id]),
                        'moodle/course:update', $context);
                    $add('action_questionbank', new moodle_url('/question/banks.php', ['courseid' => $id]),
                        'moodle/question:add', $context);
                    $add('action_contentbank', new moodle_url('/contentbank/index.php', ['contextid' => $context->id]),
                        'moodle/contentbank:access', $context);
                    break;
                case 'reviewer':
                    if ($content['firsthidden']) {
                        $add('action_preview', $content['firsthidden']->url, 'moodle/course:viewhiddenactivities',
                            $context);
                    }
                    break;
                case 'accessibility':
                    if ($content['firstquiz']) {
                        $add('action_previewquiz', $content['firstquiz']->url, 'mod/quiz:preview',
                            \context_module::instance($content['firstquiz']->id));
                    }
                    if (class_exists('\tool_brickfield\analysis') && \tool_brickfield\analysis::is_enabled()) {
                        $add('action_toolkit', new moodle_url('/admin/tool/brickfield/index.php', ['courseid' => $id]),
                            'tool/brickfield:viewcoursetools', $context);
                    }
                    $add('action_preferences', new moodle_url('/user/preferences.php'));
                    break;
            }
        }

        $card = [
            'rolelabel' => self::label($role),
            'actions' => $actions,
            'hasactions' => !empty($actions),
            'limit' => get_string('limit_' . $role, 'theme_educare'),
        ];
        if ($course) {
            $card['name'] = format_string($course->fullname, true, ['context' => $context]);
            $card['url'] = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
            $card['category'] = learning::category_name($course);
            // The program course shows the Learning Hub banner (theme_educare/program_banner) unless it has an image of
            // its own; any other course shows its image or generated artwork.
            $program = learning::program_course();
            if ($program && (int) $program->id === (int) $course->id
                    && !\core_course\external\course_summary_exporter::get_course_image($course)) {
                $card['banner'] = true;
            } else {
                $card['image'] = learning::course_image($course);
            }
        } else {
            $card['name'] = format_string(get_site()->fullname);
        }

        return [
            'role' => $role,
            'rolelabel' => self::label($role),
            'lede' => get_string('lede_' . $role, 'theme_educare'),
            'stats' => $stats,
            'card' => $card,
        ];
    }

    /**
     * How many people hold a learner role anywhere. A count only: no one is identified.
     *
     * @return int
     */
    protected static function count_learners(): int {
        global $DB;
        $ids = [];
        foreach ($DB->get_records('role', null, '', 'id, shortname, archetype') as $role) {
            if (self::key($role->shortname, (string) $role->archetype) === 'learner') {
                $ids[] = $role->id;
            }
        }
        if (!$ids) {
            return 0;
        }
        [$in, $params] = $DB->get_in_or_equal($ids);
        return (int) $DB->count_records_sql("SELECT COUNT(DISTINCT userid) FROM {role_assignments} WHERE roleid $in",
            $params);
    }
}
