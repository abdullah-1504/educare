<?php
// Runs inside the webserver container (docker exec -i educare-webserver-1 php < scripts/check-report.php).
// Read-only: changes nothing.
//
// Checks the cohort progress report (theme/educare/cohortreport.php) three ways:
//  1. its counting rules, on made-up figures (cohort_report::aggregate() reads only its arguments);
//  2. the demo program's figures, as scripts/build-program.php seeds them, with the minimum group size of 3;
//  3. that no learner's name, username or email appears in what the page and the CSV show.
// Prints each check and exits with 1 if any fails. Part 2 expects the seeded demo: if people have since worked
// through the program in this site, its figures will have moved on, and parts 1 and 3 still apply.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');

use theme_educare\local\cohort_report;

force_current_language('en');
$failures = 0;

/**
 * Prints one check and counts it if it fails.
 *
 * @param string $what
 * @param mixed $expected
 * @param mixed $actual
 */
function check(string $what, $expected, $actual): void {
    global $failures;
    if ($expected === $actual) {
        cli_writeln("  ok    {$what}");
        return;
    }
    $failures++;
    cli_writeln("  WRONG {$what}: expected " . json_encode($expected, JSON_UNESCAPED_UNICODE) . ', got ' .
        json_encode($actual, JSON_UNESCAPED_UNICODE));
}

// ---- 1. The counting rules, on made-up figures. ----
cli_writeln('Counting rules');
$module = fn(int $done, int $total, int $watched = 0) => ['done' => $done, 'total' => $total, 'watched' => $watched];
$progress = [
    // Organization 10: one learner done, one halfway. Organization 20: both done. Learner 5 is in none.
    1 => ['modules' => [1 => $module(4, 4, 1), 2 => $module(0, 0)]],
    2 => ['modules' => [1 => $module(2, 4), 2 => $module(0, 0)]],
    3 => ['modules' => [1 => $module(4, 4, 1), 2 => $module(0, 0)]],
    4 => ['modules' => [1 => $module(4, 4), 2 => $module(0, 0)]],
    5 => ['modules' => [1 => $module(0, 4), 2 => $module(0, 0)]],
];
$figures = cohort_report::aggregate($progress, [10 => [1, 2], 20 => [3, 4], 30 => []], [1, 2]);
check('an organization with no learners is not counted', 2, $figures['orgs']);
check('started: any learner has done something', 2, $figures['modules'][1]['started']);
check('completed: every learner has done everything', 1, $figures['modules'][1]['completed']);
check('average: each learner\'s share, rounded down, learners in no organization included', 70,
    $figures['modules'][1]['average']);
check('a module nobody can open has no figures', ['open' => false, 'learners' => 0, 'started' => 0,
    'completed' => 0, 'average' => null], $figures['modules'][2]);
check('completed pairs out of organizations x modules', [1, 4], [$figures['completed'], $figures['possible']]);
check('recordings watched: summed over every learner', 2, $figures['watched']);
$rows = cohort_report::format(['modules' => [1 => ['name' => 'One', 'capability' => null, 'tier' => null],
    2 => ['name' => 'Two', 'capability' => null, 'tier' => null]], 'totals' => $figures], 3)['rows'];
check('counts from 1 to 2 read "Fewer than 3"', ['Fewer than 3 of 2', 'Fewer than 3 of 2'],
    [$rows[0]['started'], $rows[0]['completed']]);
check('a module not open yet reads so', 'Not open yet', $rows[1]['average']);

// ---- 2. The demo program. ----
cli_writeln("\nDemo program (minimum group size 3)");
$course = $DB->get_record('course', ['shortname' => 'EDUCARE-DEMO'], '*', MUST_EXIST);
$all = cohort_report::figures($course, cohort_report::filters($course, []));
$report = cohort_report::format($all, 3);
$values = fn(array $report) => array_column($report['tiles'], 'value');
$row = fn(array $report, int $num) => array_values(array_intersect_key(
    current(array_filter($report['rows'], fn(array $row) => $row['number'] === $num)) ?: [],
    array_flip(['started', 'completed', 'average'])));

check('tiles', ['5', 'Fewer than 3 of 40', '21%', '5'], $values($report));
check('module 1', ['4 of 5', 'Fewer than 3 of 5', '54%'], $row($report, 1));
check('module 2', ['Fewer than 3 of 5', '0 of 5', '8%'], $row($report, 2));
check('module 8', ['Fewer than 3 of 5', '0 of 5', '2%'], $row($report, 8));
foreach ([3, 4, 5, 6, 7] as $num) {
    check("module {$num}", ['Not open yet', 'Not open yet', 'Not open yet'], $row($report, $num));
}

$planning = cohort_report::format(cohort_report::figures($course,
    cohort_report::filters($course, ['capability' => 'planning'])), 3);
check('capability "planning": module 2 only', [2], array_column($planning['rows'], 'number'));
check('capability "planning": tiles', ['5', '0 of 5', '8%', 'Fewer than 3'], $values($planning));
$foundations = cohort_report::format(cohort_report::figures($course,
    cohort_report::filters($course, ['tier' => 'foundations'])), 3);
check('tier "foundations": modules 1-3', [1, 2, 3], array_column($foundations['rows'], 'number'));
check('an unknown filter value is ignored', cohort_report::filters($course, []),
    cohort_report::filters($course, ['capability' => 'nosuchtag', 'module' => 99]));

// ---- 3. No one is named. ----
cli_writeln("\nNo names");
$shown = json_encode([$report, $planning, $foundations], JSON_UNESCAPED_UNICODE);
$named = [];
$learners = $DB->get_records_list('user', 'id', array_keys((new completion_info($course))->get_tracked_users()));
foreach ($learners as $learner) {
    foreach (['username', 'firstname', 'lastname', 'email'] as $field) {
        $value = trim((string) $learner->$field);
        // The whole value, as a word: "Learner 3" is a name, "learners" in a label is not.
        if ($value !== '' && preg_match('/(?<!\w)' . preg_quote($value, '/') . '(?!\w)/iu', $shown)) {
            $named[] = $field;
        }
    }
}
check('the demo has learners to look for', true, count($learners) > 0);
check('no learner\'s username, first name, last name or email', [], array_values(array_unique($named)));

if ($failures) {
    cli_writeln("\n{$failures} check(s) failed.");
    exit(1);
}
cli_writeln("\nThe cohort report counts as expected and names no one.");
