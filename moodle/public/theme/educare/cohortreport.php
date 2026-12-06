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

/**
 * The cohort progress report: group totals by module and tag, with no names, and its CSV export.
 *
 * For administrators, facilitators and coaches: the people who hold theme/educare:viewcohortreport.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use theme_educare\local\access;
use theme_educare\local\cohort_report;

$id = required_param('id', PARAM_INT);
$course = get_course($id);
$context = context_course::instance($course->id);

require_login($course, false);
if (!access::can_view_cohort_report($course)) {
    throw new required_capability_exception($context, access::VIEWCOHORTREPORT, 'nopermissions', '');
}

$filters = cohort_report::filters($course, [
    'module' => optional_param('module', 0, PARAM_INT),
    'capability' => optional_param('capability', '', PARAM_ALPHANUMEXT),
    'tier' => optional_param('tier', '', PARAM_ALPHANUMEXT),
]);
$minimum = cohort_report::minimum();
$report = cohort_report::format(cohort_report::figures($course, $filters), $minimum);

// The export: the table's rows, with the filters and the minimum group size applied, and no names.
$download = optional_param('download', '', PARAM_ALPHA);
if ($download !== '') {
    $columns = cohort_report::columns();
    // Plain text in every cell: names come formatted for the page.
    $plain = fn(string $text): string => html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $rows = array_map(fn(array $row) => array_map(fn(string $key) => $plain((string) $row[$key]), array_keys($columns)),
        $report['rows']);
    \core\dataformat::download_data('cohort-progress-' . date('Y-m-d'), $download, $columns, new ArrayIterator($rows));
    die();
}

$title = get_string('cohortreport_title', 'theme_educare');
$PAGE->set_url(cohort_report::url($course, $filters));
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title($title . moodle_page::TITLE_SEPARATOR . format_string($course->fullname));
$PAGE->set_heading($title);
$PAGE->navbar->add($title, cohort_report::url($course));
$PAGE->add_body_class('edu-report-page');
$PAGE->set_show_course_index(false);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_educare/cohort_report',
    cohort_report::template_data($course, $filters, $report, $minimum));
echo $OUTPUT->footer();
