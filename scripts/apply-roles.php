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
// Privacy limits are set as "prohibit", which no course or activity override can undo.
// Only role definitions change (system context); no user, enrolment or course data is touched.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/accesslib.php');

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

$roles = [
    'educare_demo_learner' => [
        'description' => 'Takes the modules in English or French. Sees only their own activity, progress and grades. / ' .
            'Suit les modules en anglais ou en français. Ne voit que sa propre activité.',
        'allow' => [],
        // Learners keep their own grades overview and their own activity report.
        'prohibit' => array_merge(array_diff($learnerrecords, ['gradereport/overview:view',
            'report/outline:viewuserreport', 'moodle/user:viewuseractivitiesreport']), $accommodations, $people),
    ],
    'educare_demo_facilitator' => [
        'description' => 'Teaches and contributes content: announcements, discussions, session scheduling and ' .
            'basic resources. No individual learner activity, grades or accommodation details. / ' .
            'Enseigne et ajoute du contenu. Aucun accès à l’activité individuelle ni aux mesures d’adaptation.',
        'allow' => array_merge($authoring, $basiccontent, $teaching),
        'prohibit' => array_merge($learnerrecords, $accommodations, ['moodle/user:viewdetails']),
    ],
    'educare_demo_contentdeveloper' => [
        'description' => 'Curriculum Developer: builds and imports content, quizzes, question banks, SCORM and H5P. ' .
            'No learner records. / Concepteur·rice : crée et importe le contenu. Aucun dossier d’apprenant.',
        'allow' => array_merge($authoring, $basiccontent, $curriculum),
        'prohibit' => array_merge($learnerrecords, $accommodations, $people),
    ],
    'educare_demo_coach' => [
        'description' => 'Views module content only. No learner records. / ' .
            'Consulte uniquement le contenu des modules. Aucun dossier d’apprenant.',
        'allow' => [],
        'prohibit' => array_merge($learnerrecords, $accommodations, $people),
    ],
    'educare_demo_reviewer' => [
        'description' => 'Advisory Council: learning resources plus a preview of unpublished modules. No recordings, ' .
            'no learner records. / Conseil consultatif : ressources et aperçu des modules non publiés. ' .
            'Aucun enregistrement, aucun dossier d’apprenant.',
        'allow' => ['moodle/course:viewhiddenactivities', 'moodle/course:viewhiddensections'],
        // Recordings are restricted by group; reviewers may never bypass that restriction.
        'prohibit' => array_merge($learnerrecords, $accommodations, $people,
            ['moodle/course:ignoreavailabilityrestrictions', 'moodle/site:accessallgroups']),
    ],
    'educare_demo_accessibility' => [
        'description' => 'Independent accessibility review and testing: every item including restricted media, ' .
            'quiz previews and the accessibility toolkit. No learner records. / Évaluation indépendante de ' .
            'l’accessibilité. Aucun dossier d’apprenant.',
        'allow' => ['moodle/course:viewhiddenactivities', 'moodle/course:viewhiddensections',
            'moodle/course:ignoreavailabilityrestrictions', 'mod/quiz:preview', 'tool/brickfield:viewcoursetools',
            'block/accessreview:view'],
        'prohibit' => array_merge($learnerrecords, $accommodations, $people),
    ],
    'educare_demo_administrator' => [
        'description' => 'Project Coordinator and Project Manager. With the learner, the only role that sees ' .
            'individual learner activity. Manages courses, accounts, accommodations and reports. / ' .
            'Coordination et gestion de projet. Seul rôle, avec l’apprenant·e, à voir l’activité individuelle.',
        'allow' => [],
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

$system->mark_dirty();
accesslib_clear_all_caches(true);
cli_writeln('EduCare role permissions applied.');
