<?php
// Runs inside the webserver container (docker exec -i educare-webserver-1 php < scripts/check-roles.php).
// Read-only: changes nothing.
//
// Checks each role's real access in the program course against the prototype's roles table ("What each role
// can see and do"), one demo account per role. Each row is checked the way Moodle decides it: an item's
// visibility for that account, or its capabilities where the item or course is. Prints the table, marks every
// cell that differs from the client's, and exits with 1 if any does. Run it after any change to roles or
// permissions.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');

use theme_educare\local\access;

// The table's columns: role key => the demo account checked.
$accounts = [
    'learner' => 'demo_learner',
    'facilitator' => 'demo_facilitator',
    'contentdeveloper' => 'demo_content',
    'admin' => 'demo_admin',
    'coach' => 'demo_coach',
    'reviewer' => 'demo_reviewer',
    'accessibility' => 'demo_accessibility',
];

// The table's rows, as the client wrote them: the roles that answer Yes. "Own only" (the learner's own records)
// and "Cohort only" (group totals, no names) are written as the client did; the learner's own records are not
// "see learner progress and records" in Moodle's sense, so that cell is expected to be No here.
$table = [
    'View published modules' => ['learner', 'facilitator', 'contentdeveloper', 'admin', 'coach', 'reviewer',
        'accessibility'],
    'Preview unpublished modules' => ['facilitator', 'contentdeveloper', 'admin', 'reviewer', 'accessibility'],
    'Watch session recordings' => ['learner', 'facilitator', 'contentdeveloper', 'admin', 'coach', 'accessibility'],
    'See learner progress and records' => ['admin'],
    'Cohort-level reports (no names)' => ['facilitator', 'admin', 'coach'],
    'See or set accommodations' => ['admin'],
    'Create and edit course content' => ['facilitator', 'contentdeveloper', 'admin'],
    'Upload recordings and captions' => ['contentdeveloper', 'admin'],
    'Manage users and groups' => ['admin'],
    'Use AI explain and summarise' => ['learner', 'facilitator', 'contentdeveloper', 'admin', 'coach', 'reviewer',
        'accessibility'],
];
$notes = [
    'See learner progress and records' => ['learner' => 'Own only'],
    'Cohort-level reports (no names)' => ['facilitator' => 'Cohort only', 'coach' => 'Cohort only'],
];

$course = $DB->get_record('course', ['shortname' => 'EDUCARE-DEMO'], '*', MUST_EXIST);
$context = context_course::instance($course->id);
$cmid = function(string $idnumber) use ($DB, $course): int {
    return (int) $DB->get_field('course_modules', 'id', ['course' => $course->id, 'idnumber' => $idnumber], MUST_EXIST);
};
$published = $cmid('m1-start-goals');
$unpublished = $cmid('m7-start-goals');
$recording = $cmid('m2-watch-session');
$report = $cmid(access::COHORTREPORT);
$quiz = context_module::instance($cmid('m1-check-quiz'));
$recordingcontext = context_module::instance($recording);

/**
 * Whether the account can open an item, as the course page decides it.
 *
 * @param stdClass $course
 * @param int $cmid
 * @param int $userid
 * @return bool
 */
function opens(stdClass $course, int $cmid, int $userid): bool {
    return get_fast_modinfo($course, $userid)->get_cm($cmid)->uservisible;
}

// Each row's check, for one account.
$checks = [
    'View published modules' => fn($u) => opens($course, $published, $u),
    'Preview unpublished modules' => fn($u) => opens($course, $unpublished, $u),
    'Watch session recordings' => fn($u) => opens($course, $recording, $u),
    'See learner progress and records' => fn($u) => has_capability('moodle/grade:viewall', $context, $u),
    'Cohort-level reports (no names)' => fn($u) => has_capability(access::VIEWCOHORTREPORT, $context, $u)
        && opens($course, $report, $u),
    'See or set accommodations' => fn($u) => has_capability('mod/quiz:manageoverrides', $quiz, $u),
    'Create and edit course content' => fn($u) => has_capability('moodle/course:manageactivities', $context, $u),
    'Upload recordings and captions' => fn($u) => has_capability(access::MANAGERECORDINGS, $context, $u)
        && has_capability('moodle/course:manageactivities', $recordingcontext, $u),
    'Manage users and groups' => fn($u) => has_capability('moodle/course:managegroups', $context, $u),
    'Use AI explain and summarise' => fn($u) => has_capability('aiplacement/courseassist:explain_text', $context, $u)
        && has_capability('aiplacement/courseassist:summarise_text', $context, $u),
];

$users = [];
foreach ($accounts as $key => $username) {
    $users[$key] = $DB->get_record('user', ['username' => $username, 'deleted' => 0], 'id', MUST_EXIST)->id;
}

$width = max(array_map('strlen', array_keys($table))) + 2;
$line = str_pad('', $width);
foreach (array_keys($accounts) as $key) {
    $line .= str_pad(substr($key, 0, 13), 15);
}
cli_writeln($line);

$mismatches = 0;
foreach ($table as $row => $yes) {
    $line = str_pad($row, $width);
    foreach ($users as $key => $userid) {
        $expected = in_array($key, $yes, true);
        $actual = $checks[$row]($userid);
        $cell = $notes[$row][$key] ?? ($actual ? 'Yes' : 'No');
        if ($actual !== $expected) {
            $mismatches++;
            $cell = ($actual ? 'Yes' : 'No') . ' (WRONG)';
        }
        $line .= str_pad($cell, 15);
    }
    cli_writeln($line);
}

if ($mismatches) {
    cli_writeln("\n{$mismatches} cell(s) differ from the client's roles table.");
    exit(1);
}
cli_writeln("\nEvery role matches the client's roles table.");
