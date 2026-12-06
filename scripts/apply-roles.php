<?php
// Runs inside the webserver container (setup.sh pipes it to php). Safe to run again.
//
// Sets the seven EduCare roles to the permissions in the client's account table
// (Documents/Deadlines-EduCare.docx, "Users and accounts" and section 1.4):
//
//   Learner                   Takes the modules. Sees only their own activity.
//   Instructor / facilitator  Teaches and contributes content. No individual learner activity, grades
//                             or accommodation details.
//   Administrator             Project Coordinator and Project Manager. With the learner, the only role
//                             that sees individual learner activity. Sets accommodations.
//   Content developer         The Curriculum Developer: builds and imports content, question banks,
//                             SCORM and H5P. No learner records, does not teach.
//   Coach (viewer)            Views module content only. No learner records.
//   Advisory Council reviewer Learning resources plus a preview of unpublished modules. No recordings,
//                             no learner records.
//   Accessibility specialist  Independent review and testing: every item, including restricted media,
//                             quiz previews and the accessibility toolkit. No learner records.
//
// It follows the prototype's roles table row by row; scripts/check-roles.php checks the result. Two rows have
// no core capability and are the theme's program capabilities (theme_educare\local\access): cohort-level
// reports (administrators, facilitators and coaches) and uploading recordings (administrators and the content
// developer).
//
// Part 1 sets the role definitions (system context). Privacy limits are set as "prohibit", which no course or
// activity override can undo. Part 2 guards the session recordings, so it runs after scripts/build-program.php;
// the cohort report page checks its capability itself. No user, enrolment or learner data is touched.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->dirroot . '/course/lib.php');

use theme_educare\local\access;

$system = context_system::instance();

// Individual learner activity, grades, reports, identity and accommodation details.
$learnerrecords = [
    'moodle/grade:viewall', 'moodle/grade:viewhidden', 'gradereport/grader:view', 'gradereport/overview:view',
    'report/log:view', 'report/log:viewtoday', 'report/loglive:view', 'report/outline:view',
    'report/outline:viewuserreport', 'report/participation:view', 'report/progress:view', 'report/completion:view',
    'report/courseoverview:view', 'report/stats:view', 'moodle/site:viewreports', 'moodle/user:viewuseractivitiesreport',
    'moodle/user:viewalldetails', 'moodle/user:viewhiddendetails', 'moodle/user:viewlastip',
    'moodle/site:viewuseridentity', 'moodle/course:viewhiddenuserfields',
    'mod/quiz:viewreports', 'mod/quiz:grade', 'mod/quiz:regrade', 'mod/assign:grade', 'mod/assign:viewgrades',
    'mod/customcert:viewreport', 'mod/customcert:viewallcertificates', 'moodle/rating:viewall',
];
// Accommodations (extra time, extra attempts, extensions) and their details.
$accommodations = ['mod/quiz:viewoverrides', 'mod/quiz:manageoverrides', 'mod/lesson:manageoverrides',
    'mod/assign:grantextension'];
// Who is enrolled, and their profiles.
$people = ['moodle/course:viewparticipants', 'moodle/user:viewdetails'];
// Managing users and groups: administrators only.
$usermanagement = ['moodle/course:managegroups', 'moodle/course:enrolreview', 'moodle/course:enrolconfig',
    'enrol/manual:enrol', 'enrol/manual:unenrol', 'moodle/role:assign', 'moodle/role:override',
    'moodle/role:safeoverride', 'moodle/cohort:assign', 'moodle/user:create', 'moodle/user:update'];
// Recording audio, video or the screen in the editor: a way of adding recordings.
$recordingcapture = ['tiny/recordrtc:recordvideo', 'tiny/recordrtc:recordscreen', 'tiny/recordrtc:recordaudio'];
// Every limit that applies to all roles except the administrator.
$nonadmin = array_merge($accommodations, $usermanagement);

// Adding and arranging content.
$authoring = [
    'moodle/course:manageactivities', 'moodle/course:managefiles', 'moodle/course:activityvisibility',
    'moodle/course:sectionvisibility', 'moodle/course:movesections', 'moodle/course:viewhiddenactivities',
    'moodle/course:viewhiddensections', 'moodle/course:ignoreavailabilityrestrictions', 'moodle/course:tag',
    'moodle/tag:edit',
];
$basiccontent = ['mod/page:addinstance', 'mod/resource:addinstance', 'mod/url:addinstance',
    'mod/folder:addinstance', 'mod/label:addinstance', 'mod/forum:addinstance', 'mod/book:addinstance',
    'mod/book:edit'];
$curriculum = [
    'mod/quiz:addinstance', 'mod/quiz:manage', 'mod/quiz:preview', 'mod/scorm:addinstance',
    'mod/h5pactivity:addinstance', 'mod/lesson:addinstance', 'mod/lesson:edit', 'mod/lesson:manage',
    'mod/customcert:addinstance', 'mod/customcert:manage', 'mod/glossary:addinstance', 'mod/choice:addinstance',
    'mod/feedback:addinstance', 'moodle/question:add', 'moodle/question:editall', 'moodle/question:editmine',
    'moodle/question:viewall', 'moodle/question:viewmine', 'moodle/question:useall', 'moodle/question:usemine',
    'moodle/question:moveall', 'moodle/question:managecategory', 'moodle/contentbank:access',
    'moodle/contentbank:upload', 'moodle/contentbank:useeditor', 'moodle/contentbank:manageowncontent',
    'moodle/contentbank:deleteowncontent', 'moodle/contentbank:downloadcontent', 'contenttype/h5p:access',
    'contenttype/h5p:upload', 'contenttype/h5p:useeditor', 'moodle/h5p:deploy',
    'moodle/backup:backuptargetimport', 'moodle/restore:restoretargetimport', 'moodle/course:setforcedlanguage',
];
// Teaching: announcements, discussions, scheduling sessions, seeing who is in the class.
$teaching = ['mod/forum:startdiscussion', 'mod/forum:replypost', 'mod/forum:addnews', 'mod/forum:replynews',
    'mod/forum:createattachment', 'mod/forum:deleteownpost', 'mod/forum:pindiscussions',
    'moodle/calendar:manageentries', 'moodle/calendar:managegroupentries', 'moodle/course:viewparticipants',
    'moodle/site:accessallgroups'];

/**
 * Text in both languages, shown one at a time by filter_multilang2 (as in scripts/build-program.php).
 *
 * @param string $en
 * @param string $fr
 * @return string
 */
function ml(string $en, string $fr): string {
    return "{mlang en}{$en}{mlang}{mlang fr}{$fr}{mlang}";
}

// The two program capabilities, by row of the roles table.
$cohortreports = [access::VIEWCOHORTREPORT];
$recordings = [access::MANAGERECORDINGS];
// "Use AI explain and summarise": every role. Nothing happens until an AI provider is enabled, which is off by
// default.
$ai = ['aiplacement/courseassist:explain_text', 'aiplacement/courseassist:summarise_text'];

$roles = [
    'educare_demo_learner' => [
        'description' => ml('Takes the modules in English or French. Sees only their own activity, progress and grades.',
            'Suit les modules en anglais ou en français. Ne voit que sa propre activité, sa progression et ses notes.'),
        'allow' => $ai,
        // Learners keep their own grades overview and their own activity report.
        'prohibit' => array_merge(array_diff($learnerrecords, ['gradereport/overview:view',
            'report/outline:viewuserreport', 'moodle/user:viewuseractivitiesreport']), $nonadmin, $people,
            $cohortreports, $recordings),
    ],
    'educare_demo_facilitator' => [
        'description' => ml('Teaches and contributes content: announcements, discussions, session scheduling and ' .
            'basic resources. Sees cohort reports (group totals, no names). No individual learner activity, grades ' .
            'or accommodation details; recordings are uploaded by the content team.',
            'Enseigne et ajoute du contenu : annonces, discussions, planification des séances et ressources. Voit ' .
            'les rapports de cohorte (totaux de groupe, sans noms). Aucun accès à l’activité individuelle ni aux ' .
            'mesures d’adaptation; les enregistrements sont téléversés par l’équipe de contenu.'),
        'allow' => array_merge($authoring, $basiccontent, $teaching, $cohortreports, $ai),
        'prohibit' => array_merge($learnerrecords, $nonadmin, ['moodle/user:viewdetails'], $recordings,
            $recordingcapture),
    ],
    'educare_demo_contentdeveloper' => [
        'description' => ml('Curriculum Developer: builds and imports content, quizzes, question banks, SCORM and ' .
            'H5P, and uploads the session recordings and captions. No learner records.',
            'Conception pédagogique : crée et importe le contenu, les tests, les banques de questions, SCORM et H5P, ' .
            'et téléverse les enregistrements et les sous-titres. Aucun dossier d’apprenant.'),
        'allow' => array_merge($authoring, $basiccontent, $curriculum, $recordings, $ai),
        'prohibit' => array_merge($learnerrecords, $nonadmin, $people, $cohortreports),
    ],
    'educare_demo_coach' => [
        'description' => ml('Views the module content and session recordings, and cohort reports (group totals, no ' .
            'names). No learner records.',
            'Consulte le contenu des modules, les enregistrements des séances et les rapports de cohorte (totaux de ' .
            'groupe, sans noms). Aucun dossier d’apprenant.'),
        // Recordings are restricted to the cohort's group: coaches see past that restriction, as facilitators do.
        'allow' => array_merge(['moodle/site:accessallgroups'], $cohortreports, $ai),
        'prohibit' => array_merge($learnerrecords, $nonadmin, $people, $recordings),
    ],
    'educare_demo_reviewer' => [
        'description' => ml('Advisory Council: learning resources plus a preview of unpublished modules. No ' .
            'recordings, no learner records.',
            'Conseil consultatif : ressources d’apprentissage et aperçu des modules non publiés. Aucun ' .
            'enregistrement, aucun dossier d’apprenant.'),
        'allow' => array_merge(['moodle/course:viewhiddenactivities', 'moodle/course:viewhiddensections'], $ai),
        // Recordings are restricted by group; reviewers may never bypass that restriction.
        'prohibit' => array_merge($learnerrecords, $nonadmin, $people, $cohortreports, $recordings,
            ['moodle/course:ignoreavailabilityrestrictions', 'moodle/site:accessallgroups']),
    ],
    'educare_demo_accessibility' => [
        'description' => ml('Independent accessibility review and testing: every item including restricted media, ' .
            'quiz previews and the accessibility toolkit. No learner records.',
            'Évaluation et essais indépendants de l’accessibilité : tous les éléments, y compris les médias ' .
            'restreints, l’aperçu des tests et la boîte à outils d’accessibilité. Aucun dossier d’apprenant.'),
        'allow' => array_merge(['moodle/course:viewhiddenactivities', 'moodle/course:viewhiddensections',
            'moodle/course:ignoreavailabilityrestrictions', 'mod/quiz:preview', 'tool/brickfield:viewcoursetools',
            'block/accessreview:view'], $ai),
        'prohibit' => array_merge($learnerrecords, $nonadmin, $people, $cohortreports, $recordings),
    ],
    'educare_demo_administrator' => [
        'description' => ml('Project Coordinator and Project Manager. With the learner, the only role that sees ' .
            'individual learner activity. Manages courses, accounts, groups, accommodations, recordings and reports.',
            'Coordination et gestion de projet. Seul rôle, avec l’apprenant·e, à voir l’activité individuelle. ' .
            'Gère les cours, les comptes, les groupes, les mesures d’adaptation, les enregistrements et les rapports.'),
        // The manager archetype already holds these; listed so the table reads in one place.
        'allow' => array_merge($cohortreports, $recordings, $ai),
        'prohibit' => [],
    ],
];

$missing = [];
foreach ($roles as $shortname => $def) {
    $role = $DB->get_record('role', ['shortname' => $shortname]);
    if (!$role) {
        cli_problem("Role {$shortname} not found; skipped.");
        continue;
    }
    if ($role->description !== $def['description']) {
        $DB->set_field('role', 'description', $def['description'], ['id' => $role->id]);
    }
    $prohibit = array_unique($def['prohibit']);
    // A capability is never both allowed and prohibited: the allow list wins for this role.
    $prohibit = array_diff($prohibit, $def['allow']);
    foreach ([CAP_ALLOW => array_unique($def['allow']), CAP_PROHIBIT => $prohibit] as $permission => $caps) {
        foreach ($caps as $cap) {
            if (!get_capability_info($cap)) {
                $missing[$cap] = true;
                continue;
            }
            assign_capability($cap, $permission, $role->id, $system->id, true);
        }
    }
    cli_writeln(sprintf('%-32s allow %3d, prohibit %3d', $shortname, count($def['allow']), count($prohibit)));
}
if ($missing) {
    cli_writeln('Not installed on this site, skipped: ' . implode(', ', array_keys($missing)));
}

// Learners are graded: the gradebook lists only the "graded roles", which are Moodle's student role by default.
$gradebookroles = array_filter(explode(',', (string) get_config('core', 'gradebookroles')));
$learnerrole = $DB->get_field('role', 'id', ['shortname' => 'educare_demo_learner']);
if ($learnerrole && !in_array((string) $learnerrole, $gradebookroles, true)) {
    $gradebookroles[] = (string) $learnerrole;
    set_config('gradebookroles', implode(',', $gradebookroles));
    cli_writeln('Graded roles: added the learner role.');
}

$system->mark_dirty();
accesslib_clear_all_caches(true);
cli_writeln('EduCare role permissions applied.');

// ---- Part 2: program items with their own access. ----
// Each is guarded by a program capability, so only the roles that hold it get past: see access::gate().
$course = $DB->get_record('course', ['shortname' => 'EDUCARE-DEMO']);
$modinfo = $course ? get_fast_modinfo($course) : null;
$recordings = $modinfo ? access::recordings($modinfo) : [];
if (!$recordings) {
    cli_writeln('The program course is not built yet: run scripts/build-program.php, then this script again.');
    exit(0);
}

// The session recordings: only roles that upload recordings may edit, replace or delete them. (The cohort report
// needs no item of its own: its page checks access::VIEWCOHORTREPORT itself.)
foreach ($recordings as $cm) {
    access::gate(context_module::instance($cm->id), 'moodle/course:manageactivities', access::MANAGERECORDINGS);
}

accesslib_clear_all_caches(true);
cli_writeln(sprintf('Program items guarded: %d session recordings.', count($recordings)));
