<?php
// Runs inside the webserver container after the demo database is loaded (setup.sh pipes it to php), once
// admin/cli/upgrade.php has installed filter_multilang2 and the Learning Hub plugins. scripts/apply-roles.php
// runs after it: it sets who may open or edit some of the items built here.
//
// Builds the Black Opportunity Fund Learning Hub program in the demo course (EDUCARE-DEMO): one bilingual
// course of eight modules, each with the same six steps (Start here, Watch the session, Resources, Practice,
// Check your learning, Reflect), plus the program home section and the untracked wellness seminars.
//
//  - Each step is a subsection (mod_subsection). Every item has an idnumber "m{N}-{step}-{slug}", so the
//    theme and later scripts find steps by idnumber, never by name.
//  - Text is written once in each language with filter_multilang2 ({mlang en}...{mlang}{mlang fr}...{mlang}),
//    so each person sees one language at a time.
//  - Items carry the client's metadata as tags: "capability: X", "tier: Y", and "type: session" or
//    "type: template".
//  - Existing items that carry demo data are kept and moved: the captioned recording (M2), the timed quiz
//    with the extra-time override for one learner (M1), the announcements forum and the certificate. The old
//    placeholder pages are removed, and so is the static cohort snapshot: the live report replaces it
//    (theme/educare/cohortreport.php).
//  - Each module's check has five questions (placeholders until the curriculum developer writes them), gives
//    feedback after each answer and is complete when submitted. The program is complete when all eight checks
//    are, and the certificate opens then, in the learner's language.
//  - Demo progress is seeded once, so the dashboard and reports have something to show.
//
// Safe to run again: items are found by idnumber and updated in place; nothing is duplicated, and items
// added by people in Moodle are left alone.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/filterlib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/group/lib.php');

use core_availability\tree;
use core_courseformat\formatactions;
use mod_quiz\question\display_options;
use theme_educare\local\organisations;

\core\session\manager::set_user(get_admin());

// =====================================================================================================
// Content. Edit here to change names, text, tags and dates; the code below is generic.
// =====================================================================================================

/**
 * A bilingual text for filter_multilang2. French blocks also show for Canadian French (fr_ca).
 *
 * @param string $en
 * @param string $fr
 * @return string
 */
function ml(string $en, string $fr): string {
    return "{mlang en}{$en}{mlang}{mlang fr}{$fr}{mlang}";
}

const COURSE_SHORTNAME = 'EDUCARE-DEMO';

// The six steps, in order.
$steps = [
    'start' => ['Start here', 'Pour commencer'],
    'watch' => ['Watch the session', 'Regarder la séance'],
    'resources' => ['Resources', 'Ressources'],
    'practice' => ['Practice', 'Mise en pratique'],
    'check' => ['Check your learning', 'Vérifier vos apprentissages'],
    'reflect' => ['Reflect', 'Réflexion'],
];

// Opening dates of the date-restricted modules and of public-speaking sessions 2–6.
$opens = static fn(string $date): int => (new DateTime($date . ' 09:00', new DateTimeZone('America/Toronto')))->getTimestamp();

// The eight modules. 'state': open, dated (opens on 'opens'), or hidden (unpublished, for preview).
$modules = [
    1 => [
        'name' => ['Governance and board leadership', 'Gouvernance et leadership du conseil'],
        'capability' => 'Leadership', 'tier' => 'Foundations', 'state' => 'open',
        'live' => '2026-11-18 13:00',
        'goals' => [
            ['Describe the roles of the board, the chair and staff.', 'Décrire les rôles du conseil, de la présidence et du personnel.'],
            ['Connect your mission to clear, accountable decisions.', 'Relier votre mission à des décisions claires et responsables.'],
            ['Plan one improvement to how your board works.', 'Planifier une amélioration du fonctionnement de votre conseil.'],
        ],
        'brief' => ['How a board turns mission into accountable governance, strategic priorities and transparent decisions.',
            'Comment un conseil traduit sa mission en gouvernance responsable, en priorités stratégiques et en décisions transparentes.'],
        'practice' => ['Map who decides what in your organization today, then mark one decision that should move.',
            'Indiquez qui décide quoi dans votre organisation aujourd\'hui, puis marquez une décision qui devrait changer de mains.'],
        'reflect' => ['What is one thing your board could start doing next month?',
            'Quelle est une chose que votre conseil pourrait commencer à faire le mois prochain?'],
    ],
    2 => [
        'name' => ['Strategic planning', 'Planification stratégique'],
        'capability' => 'Planning', 'tier' => 'Foundations', 'state' => 'open',
        'live' => '2026-12-09 13:00',
        'goals' => [
            ['Set three priorities that follow from your mission.', 'Fixer trois priorités qui découlent de votre mission.'],
            ['Turn a priority into goals, actions and owners.', 'Traduire une priorité en objectifs, en actions et en responsables.'],
            ['Choose how you will notice progress.', 'Choisir comment vous constaterez les progrès.'],
        ],
        'brief' => ['Building a realistic plan: priorities, goals, owners and the signs of progress you will watch.',
            'Bâtir un plan réaliste : priorités, objectifs, responsables et signes de progrès à surveiller.'],
        'practice' => ['Draft one priority for the next year with two goals, an owner for each and a first step.',
            'Rédigez une priorité pour la prochaine année avec deux objectifs, une personne responsable pour chacun et une première étape.'],
        'reflect' => ['Which priority matters most to the people you serve, and why?',
            'Quelle priorité compte le plus pour les personnes que vous servez, et pourquoi?'],
    ],
    3 => [
        'name' => ['Financial empowerment', 'Autonomisation financière'],
        'capability' => 'Finance', 'tier' => 'Foundations', 'state' => 'dated', 'opens' => '2027-04-01',
        'live' => '2027-04-07 13:00',
        'goals' => [
            ['Read a budget and a financial statement with confidence.', 'Lire un budget et des états financiers avec assurance.'],
            ['Explain your organization\'s finances to your board.', 'Expliquer les finances de votre organisation à votre conseil.'],
        ],
        'brief' => ['Budgets, statements and cash flow for non-profit leaders, with the questions to ask each month.',
            'Budgets, états financiers et flux de trésorerie pour les leaders d\'OSBL, avec les questions à poser chaque mois.'],
        'practice' => ['Use the template to build a one-page monthly finance summary for your board.',
            'Utilisez le modèle pour préparer un résumé financier mensuel d\'une page pour votre conseil.'],
        'reflect' => ['What financial question do you find hardest to answer today?',
            'Quelle question financière trouvez-vous la plus difficile à répondre aujourd\'hui?'],
    ],
    4 => [
        'name' => ['Fundraising and grant writing', 'Collecte de fonds et demandes de subvention'],
        'capability' => 'Sustainability', 'tier' => 'Building', 'state' => 'dated', 'opens' => '2027-05-01',
        'live' => '2027-05-05 13:00',
        'goals' => [
            ['Match funders to your priorities.', 'Associer des bailleurs de fonds à vos priorités.'],
            ['Write a clear case for support.', 'Rédiger un argumentaire de soutien clair.'],
        ],
        'brief' => ['Finding the right funders, writing a strong case for support and building relationships that last.',
            'Trouver les bons bailleurs de fonds, rédiger un argumentaire solide et bâtir des relations durables.'],
        'practice' => ['Write the needs statement of a grant proposal for one of your programs.',
            'Rédigez l\'énoncé des besoins d\'une demande de subvention pour l\'un de vos programmes.'],
        'reflect' => ['Which funder relationship would you most like to strengthen?',
            'Quelle relation avec un bailleur de fonds aimeriez-vous le plus renforcer?'],
    ],
    5 => [
        'name' => ['Programs and measuring impact', 'Programmes et mesure de l\'impact'],
        'capability' => 'Impact', 'tier' => 'Building', 'state' => 'dated', 'opens' => '2027-06-01',
        'live' => '2027-06-02 13:00',
        'goals' => [
            ['Describe a program as a simple logic model.', 'Décrire un programme sous forme de modèle logique simple.'],
            ['Choose a few measures that show change.', 'Choisir quelques mesures qui montrent le changement.'],
        ],
        'brief' => ['Designing programs around outcomes and measuring the change they make, with tools that fit a small team.',
            'Concevoir des programmes axés sur les résultats et mesurer le changement, avec des outils adaptés à une petite équipe.'],
        'practice' => ['Fill in the logic model template for one program.',
            'Remplissez le modèle logique pour l\'un de vos programmes.'],
        'reflect' => ['What change would you most like to be able to show?',
            'Quel changement aimeriez-vous le plus pouvoir démontrer?'],
    ],
    6 => [
        'name' => ['People, volunteers and wellbeing', 'Personnes, bénévoles et bien-être'],
        'capability' => 'People', 'tier' => 'Building', 'state' => 'dated', 'opens' => '2027-07-01',
        'live' => '2027-07-07 13:00',
        'goals' => [
            ['Plan how you welcome and support volunteers.', 'Planifier l\'accueil et le soutien des bénévoles.'],
            ['Build habits that protect your team\'s wellbeing.', 'Adopter des habitudes qui protègent le bien-être de votre équipe.'],
        ],
        'brief' => ['Recruiting, supporting and keeping staff and volunteers, and looking after the people who do the work.',
            'Recruter, soutenir et fidéliser le personnel et les bénévoles, et prendre soin des personnes qui font le travail.'],
        'practice' => ['Sketch a volunteer journey from first contact to thank you.',
            'Esquissez le parcours d\'un bénévole, du premier contact aux remerciements.'],
        'reflect' => ['What would help your team feel more supported?',
            'Qu\'est-ce qui aiderait votre équipe à se sentir mieux soutenue?'],
    ],
    7 => [
        'name' => ['Partnerships and advocacy', 'Partenariats et défense des droits'],
        'capability' => 'Partnerships', 'tier' => 'Advanced', 'state' => 'hidden',
        'live' => '2027-08-04 13:00',
        'goals' => [
            ['Choose partners who share your goals.', 'Choisir des partenaires qui partagent vos objectifs.'],
            ['Plan an advocacy message for decision makers.', 'Planifier un message de défense des droits pour les décideurs.'],
        ],
        'brief' => ['Building partnerships that last and speaking up for your community with clear, well-timed messages.',
            'Bâtir des partenariats durables et défendre votre communauté avec des messages clairs et bien choisis.'],
        'practice' => ['List three possible partners and what each partnership would give both sides.',
            'Dressez la liste de trois partenaires possibles et de ce que chaque partenariat apporterait aux deux parties.'],
        'reflect' => ['Which issue would you most like decision makers to understand?',
            'Quel enjeu aimeriez-vous le plus faire comprendre aux décideurs?'],
    ],
    8 => [
        'name' => ['Public speaking', 'Prise de parole en public'],
        'capability' => 'Communication', 'tier' => 'All levels', 'state' => 'open',
        'live' => null,
        'goals' => [
            ['Plan a talk around your audience and purpose.', 'Planifier une présentation selon votre public et votre objectif.'],
            ['Speak with a clear structure and accessible visuals.', 'Parler avec une structure claire et des visuels accessibles.'],
        ],
        'brief' => ['Six short sessions, from knowing your audience to practising with feedback.',
            'Six courtes séances, de la connaissance du public à la pratique avec rétroaction.'],
        'practice' => ['Prepare a two-minute talk about your organization and record yourself once.',
            'Préparez une présentation de deux minutes sur votre organisation et enregistrez-vous une fois.'],
        'reflect' => ['What would help you feel more confident when you speak?',
            'Qu\'est-ce qui vous aiderait à vous sentir plus en confiance quand vous prenez la parole?'],
        // Six 45-minute sessions instead of one 90-minute session; session 1 is open, the others open monthly.
        'sessions' => [
            [['Audience', 'Public cible'], ['Plan a presentation around a specific audience, a clear purpose and one achievable outcome.',
                'Planifier une présentation selon un public précis, un objectif clair et un résultat atteignable.'], null],
            [['Message structure', 'Structure du message'], ['Organize your message so that listeners can follow and remember it.',
                'Organiser votre message pour que l\'auditoire puisse le suivre et le retenir.'], '2027-03-01'],
            [['Openings and endings', 'Introductions et conclusions'], ['Start with attention and finish with a clear call to action.',
                'Capter l\'attention dès le début et conclure par un appel à l\'action clair.'], '2027-04-01'],
            [['Voice and presence', 'Voix et présence'], ['Use pace, pauses and body language with confidence.',
                'Utiliser le rythme, les pauses et le langage corporel avec assurance.'], '2027-05-01'],
            [['Accessible visuals', 'Visuels accessibles'], ['Design slides that everyone can see, read and understand.',
                'Concevoir des diapositives que tout le monde peut voir, lire et comprendre.'], '2027-06-01'],
            [['Practice and feedback', 'Pratique et rétroaction'], ['Rehearse, give and receive useful feedback, and improve.',
                'Répéter, donner et recevoir une rétroaction utile, et s\'améliorer.'], '2027-07-01'],
        ],
    ],
];

// Old placeholder pages replaced by the program, removed by exact name (nothing else is ever deleted).
$legacynames = [
    'Lesson 1: Goals / Leçon 1 : Objectifs',
    'Lesson 2: Next steps / Leçon 2 : Prochaines étapes',
    'Reviewer preview / Aperçu réviseur',
    '01 Governance / Gouvernance', '02 Financial stewardship / Gestion financière',
    '03 Inclusive leadership / Leadership inclusif', '04 Operations & risk / Opérations et risques',
    '05 Community partnerships / Partenariats communautaires', '06 Program design / Conception de programmes',
    '07 Impact measurement / Mesure de l’impact', '01 Audience / Public cible',
    '02 Message structure / Structure du message', '03 Openings & endings / Introductions et conclusions',
    '04 Voice & presence / Voix et présence', '05 Accessible visuals / Visuels accessibles',
    '06 Practice & feedback / Pratique et rétroaction',
];
$legacytags = ['capability area: leadership', 'capability area: communication', 'learning tier: core'];

// =====================================================================================================
// Helpers.
// =====================================================================================================

/**
 * Clears the course's cached structure, in the database cache and in this request, after a change.
 *
 * @param int $courseid
 */
function refresh_modinfo(int $courseid): void {
    rebuild_course_cache($courseid, true);
    get_fast_modinfo($courseid, 0, true);
}

/**
 * The course module with this idnumber in the course, or null.
 *
 * @param int $courseid
 * @param string $idnumber
 * @return cm_info|null
 */
function find_cm(int $courseid, string $idnumber): ?cm_info {
    foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
        if ($cm->idnumber === $idnumber) {
            return $cm;
        }
    }
    return null;
}

/**
 * Creates an activity, or updates the one with the same idnumber: its instance fields, its completion
 * rule and its availability.
 *
 * @param stdClass $course
 * @param string $idnumber
 * @param string $modname
 * @param int $sectionnum Section number to create it in.
 * @param array $instance Fields of the activity's own table (name, intro, content, ...).
 * @param array $cmfields completion, completionview, availability, visible.
 * @param array $extra Fields only needed when creating (files, plugin settings, ...).
 * @return cm_info
 */
function ensure_cm(stdClass $course, string $idnumber, string $modname, int $sectionnum, array $instance,
        array $cmfields = [], array $extra = []): cm_info {
    global $DB;

    $cmfields += ['completion' => COMPLETION_TRACKING_NONE, 'completionview' => 0, 'availability' => null, 'visible' => 1];
    $cm = find_cm($course->id, $idnumber);
    if (!$cm) {
        $moduleinfo = (object) ($instance + $extra + $cmfields + [
            'modulename' => $modname,
            'course' => $course->id,
            'section' => $sectionnum,
            'cmidnumber' => $idnumber,  // The activity form's name for the idnumber.
            'visibleoncoursepage' => 1,
        ]);
        // create_module() takes the description the way the activity form sends it.
        if (plugin_supports('mod', $modname, FEATURE_MOD_INTRO, true)) {
            $moduleinfo->introeditor = [
                'text' => $instance['intro'] ?? '',
                'format' => $instance['introformat'] ?? FORMAT_HTML,
                'itemid' => file_get_unused_draft_itemid(),
            ];
        }
        create_module($moduleinfo, $course);
        refresh_modinfo($course->id);
        $cm = find_cm($course->id, $idnumber);
        cli_writeln("  created {$idnumber}");
        return $cm;
    }

    $DB->update_record($modname, (object) (['id' => $cm->instance] + $instance));
    $DB->update_record('course_modules', (object) ([
        'id' => $cm->id,
        'completion' => $cmfields['completion'],
        'completionview' => $cmfields['completionview'],
        'availability' => $cmfields['availability'],
    ] + array_intersect_key($cmfields, ['showdescription' => true])));
    // Inside a hidden module the section owns visibility (see set_section_shown()), so it is left alone there.
    if (section_shown($course->id, $sectionnum) && (int) $cm->visible !== (int) $cmfields['visible']) {
        set_coursemodule_visible($cm->id, $cmfields['visible']);
    }
    \course_modinfo::purge_course_module_cache($course->id, $cm->id);
    refresh_modinfo($course->id);
    return find_cm($course->id, $idnumber);
}

/**
 * Whether a section is shown to learners. A step's section counts as hidden when its module is, as Moodle
 * hides everything inside a section it hides, including subsections and their contents.
 *
 * @param int $courseid
 * @param int $sectionnum
 * @return bool
 */
function section_shown(int $courseid, int $sectionnum): bool {
    $section = get_fast_modinfo($courseid)->get_section_info($sectionnum);
    while ($section) {
        if (!$section->visible) {
            return false;
        }
        $section = $section->get_component_instance()?->get_parent_section();
    }
    return true;
}

/**
 * Shows or hides a section through Moodle's own section action, which also hides its subsections and their
 * contents while remembering their state, so showing the section later restores them. When a hidden section has
 * gained visible content (items created after it was hidden), it is shown and hidden again so they follow.
 *
 * @param stdClass $course
 * @param int $sectionnum
 * @param bool $shown
 */
function set_section_shown(stdClass $course, int $sectionnum, bool $shown): void {
    $actions = formatactions::section($course->id);
    $section = get_fast_modinfo($course->id)->get_section_info($sectionnum);
    if (!$shown && !$section->visible && section_has_visible_content($section)) {
        $actions->set_visibility($section, true);
        refresh_modinfo($course->id);
        $section = get_fast_modinfo($course->id)->get_section_info($sectionnum);
    }
    $actions->set_visibility($section, $shown);
    refresh_modinfo($course->id);
}

/**
 * Whether any activity in a section, or in its subsections, is visible.
 *
 * @param section_info $section
 * @return bool
 */
function section_has_visible_content(section_info $section): bool {
    foreach ($section->get_sequence_cm_infos() as $cm) {
        $delegated = $cm->get_delegated_section_info();
        if ($cm->visible || ($delegated && section_has_visible_content($delegated))) {
            return true;
        }
    }
    return false;
}

/**
 * Gives an existing activity (found by id) an idnumber, so later runs find it like the others.
 *
 * @param stdClass $course
 * @param int $cmid
 * @param string $idnumber
 */
function adopt_cm(stdClass $course, int $cmid, string $idnumber): void {
    global $DB;
    if (find_cm($course->id, $idnumber)) {
        return;
    }
    if ($DB->record_exists_select('course_modules', "id = ? AND course = ? AND (idnumber IS NULL OR idnumber = '')",
            [$cmid, $course->id])) {
        $DB->set_field('course_modules', 'idnumber', $idnumber, ['id' => $cmid]);
        refresh_modinfo($course->id);
        cli_writeln("  kept existing item as {$idnumber}");
    }
}

/**
 * Renames a kept activity (one this script did not create) to its bilingual name.
 *
 * @param stdClass $course
 * @param string $idnumber
 * @param string $name
 */
function rename_cm(stdClass $course, string $idnumber, string $name): void {
    global $DB;
    $cm = find_cm($course->id, $idnumber);
    if ($cm && $DB->get_field($cm->modname, 'name', ['id' => $cm->instance]) !== $name) {
        $DB->set_field($cm->modname, 'name', $name, ['id' => $cm->instance]);
        refresh_modinfo($course->id);
        cli_writeln("  renamed {$idnumber}");
    }
}

/**
 * Puts activities into a section in this order. Activities already in the section that are not listed
 * (added by people in Moodle) stay, after them.
 *
 * @param stdClass $course
 * @param section_info $section
 * @param cm_info[] $cms
 */
function place_cms(stdClass $course, section_info $section, array $cms): void {
    global $DB;
    $ids = [];
    foreach ($cms as $cm) {
        if ((int) $cm->section !== (int) $section->id) {
            delete_mod_from_section($cm->id, $cm->section);
            $DB->set_field('course_modules', 'section', $section->id, ['id' => $cm->id]);
        }
        $ids[] = (int) $cm->id;
    }
    $current = $DB->get_field('course_sections', 'sequence', ['id' => $section->id]);
    $others = array_diff(array_filter(array_map('intval', explode(',', (string) $current))), $ids);
    $DB->set_field('course_sections', 'sequence', implode(',', array_merge($ids, $others)), ['id' => $section->id]);
    refresh_modinfo($course->id);
}

/**
 * The step subsection of a module: created, renamed and placed if needed. Returns its delegated section.
 *
 * @param stdClass $course
 * @param int $modulenum
 * @param string $step
 * @param array $name [en, fr]
 * @return array [cm_info, section_info]
 */
function ensure_step(stdClass $course, int $modulenum, string $step, array $name): array {
    global $DB;
    $idnumber = "m{$modulenum}-{$step}";
    $cm = ensure_cm($course, $idnumber, 'subsection', $modulenum, ['name' => ml($name[0], $name[1])]);
    $delegated = $cm->get_delegated_section_info();
    if ($delegated && $delegated->name !== $cm->name) {
        $DB->set_field('course_sections', 'name', ml($name[0], $name[1]), ['id' => $delegated->id]);
        refresh_modinfo($course->id);
        $cm = find_cm($course->id, $idnumber);
        $delegated = $cm->get_delegated_section_info();
    }
    return [$cm, $delegated];
}

/**
 * Availability JSON: all of the given conditions.
 *
 * @param array $conditions Condition JSON objects.
 * @param array $show Whether each condition is shown to people who don't meet it.
 * @return string|null
 */
function all_of(array $conditions, array $show): ?string {
    if (!$conditions) {
        return null;
    }
    return json_encode(tree::get_root_json($conditions, tree::OP_AND, $show));
}

/**
 * A small Word document (.docx) with a heading and paragraphs in English then French, each part marked with
 * its language so screen readers switch voice. Built here so the repository holds no binary placeholders.
 *
 * @param string $titleen
 * @param string $titlefr
 * @param string $bodyen
 * @param string $bodyfr
 * @return string Path of a temporary file.
 */
function make_docx(string $titleen, string $titlefr, string $bodyen, string $bodyfr): string {
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $para = static function (string $text, string $lang, string $style = '') use ($e): string {
        $ppr = $style ? "<w:pPr><w:pStyle w:val=\"{$style}\"/></w:pPr>" : '';
        return "<w:p>{$ppr}<w:r><w:rPr><w:lang w:val=\"{$lang}\"/></w:rPr><w:t xml:space=\"preserve\">{$e($text)}</w:t></w:r></w:p>";
    };
    $body = $para($titleen, 'en-CA', 'Heading1') . $para($bodyen, 'en-CA') . $para('[Your answer]', 'en-CA')
        . $para($titlefr, 'fr-CA', 'Heading1') . $para($bodyfr, 'fr-CA') . $para('[Votre réponse]', 'fr-CA');
    $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>',
        'word/_rels/document.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'word/styles.xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?><w:styles {$w}><w:style w:type=\"paragraph\" w:default=\"1\" w:styleId=\"Normal\"><w:name w:val=\"Normal\"/><w:rPr><w:rFonts w:ascii=\"Verdana\" w:hAnsi=\"Verdana\"/><w:sz w:val=\"24\"/></w:rPr></w:style><w:style w:type=\"paragraph\" w:styleId=\"Heading1\"><w:name w:val=\"heading 1\"/><w:basedOn w:val=\"Normal\"/><w:next w:val=\"Normal\"/><w:pPr><w:keepNext/><w:spacing w:before=\"240\" w:after=\"120\"/><w:outlineLvl w:val=\"0\"/></w:pPr><w:rPr><w:b/><w:sz w:val=\"32\"/></w:rPr></w:style></w:styles>",
        'word/document.xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?><w:document {$w}><w:body>{$body}<w:sectPr/></w:body></w:document>",
        'docProps/core.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>' . $e($titleen) . '</dc:title><dc:language>en-CA</dc:language></cp:coreProperties>',
    ];
    $path = make_request_directory() . '/document.docx';
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();
    return $path;
}

/**
 * A draft area holding one file, for creating a File resource.
 *
 * @param string $path
 * @param string $filename
 * @return int Draft item id.
 */
function draft_with_file(string $path, string $filename): int {
    global $USER;
    $draftid = file_get_unused_draft_itemid();
    get_file_storage()->create_file_from_pathname([
        'contextid' => context_user::instance($USER->id)->id,
        'component' => 'user',
        'filearea' => 'draft',
        'itemid' => $draftid,
        'filepath' => '/',
        'filename' => $filename,
    ], $path);
    return $draftid;
}

/**
 * The page body of a session whose recording is not delivered yet.
 *
 * @param array $brief [en, fr]
 * @param int $minutes
 * @return string
 */
function pending_session(array $brief, int $minutes): string {
    return ml(
        "<p>{$brief[0]}</p><p><strong>Planned length:</strong> {$minutes} minutes. Captions in English and French, " .
            "transcripts and an audio-only version are added with the recording.</p>" .
            '<aside class="alert alert-warning"><h2>Recording pending</h2><p>The provider has not delivered this ' .
            'recording yet. When it arrives it is posted here with English and French captions (WebVTT) and ' .
            'transcripts.</p></aside>',
        "<p>{$brief[1]}</p><p><strong>Durée prévue :</strong> {$minutes} minutes. Les sous-titres en français et en " .
            "anglais, les transcriptions et une version audio seulement sont ajoutés avec l'enregistrement.</p>" .
            '<aside class="alert alert-warning"><h2>Enregistrement en attente</h2><p>Le fournisseur n\'a pas encore ' .
            'livré cet enregistrement. À sa réception, il sera publié ici avec des sous-titres en français et en ' .
            'anglais (WebVTT) et des transcriptions.</p></aside>'
    );
}

/** Questions in each module's check. */
const CHECK_QUESTIONS = 5;

/**
 * Gives a module's check its five questions, one per page: placeholders, as in the prototype, until the
 * curriculum developer writes them. Each question's bank entry has the idnumber "m{N}-check-q{n}"; a check that
 * already holds its five, in order, is left alone. The questions it held before are taken out (and deleted once
 * nothing uses them), and so are its attempts: they are synthetic, and Moodle doesn't let a quiz with attempts
 * change.
 *
 * @param cm_info $cm The check (a quiz).
 * @param int $num Module number.
 * @param array $modulename [en, fr]
 */
function ensure_check_questions(cm_info $cm, int $num, array $modulename): void {
    global $DB;

    $quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
    $quiz->cmid = $cm->id;
    $wanted = array_map(fn(int $n): string => "m{$num}-check-q{$n}", range(1, CHECK_QUESTIONS));
    $current = array_values($DB->get_records_sql(
        "SELECT qs.slot, qbe.id AS entryid, qbe.idnumber, qbe.questioncategoryid
           FROM {quiz_slots} qs
           JOIN {question_references} qr ON qr.itemid = qs.id AND qr.component = 'mod_quiz'
                AND qr.questionarea = 'slot'
           JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
          WHERE qs.quizid = ?
       ORDER BY qs.slot", [$quiz->id]));
    if (array_column($current, 'idnumber') === $wanted) {
        return;
    }

    // The questions go in the category of the check's questions.
    $categoryid = $DB->get_field('question_bank_entries', 'questioncategoryid', ['idnumber' => $wanted[0]],
        IGNORE_MULTIPLE) ?: ($current[0]->questioncategoryid ?? 0);
    if (!$categoryid) {
        cli_error("{$cm->idnumber} has no question category to add its questions to.");
    }
    $contextid = $DB->get_field('question_categories', 'contextid', ['id' => $categoryid], MUST_EXIST);

    $attempts = $DB->get_records('quiz_attempts', ['quiz' => $quiz->id]);
    foreach ($attempts as $attempt) {
        quiz_delete_attempt($attempt, $quiz);
    }

    // Take out the questions it holds now.
    $old = [];
    foreach ($current as $row) {
        if (!in_array($row->idnumber, $wanted, true)) {
            $old = array_merge($old, $DB->get_fieldset_select('question_versions', 'questionid',
                'questionbankentryid = ?', [$row->entryid]));
        }
    }
    $structure = \mod_quiz\quiz_settings::create($quiz->id)->get_structure();
    $maxslot = (int) $DB->get_field_sql('SELECT MAX(slot) FROM {quiz_slots} WHERE quizid = ?', [$quiz->id]);
    for ($slot = $maxslot; $slot >= 1; $slot--) {
        $structure->remove_slot($slot);
    }
    foreach ($old as $questionid) {
        if (!questions_in_use([$questionid])) {
            question_delete_question($questionid);
        }
    }

    foreach ($wanted as $i => $idnumber) {
        $questionid = $DB->get_field_sql(
            'SELECT MAX(qv.questionid)
               FROM {question_versions} qv
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              WHERE qbe.questioncategoryid = ? AND qbe.idnumber = ?', [$categoryid, $idnumber]);
        if (!$questionid) {
            $questionid = save_check_question($categoryid, $contextid, $idnumber, $i + 1, $modulename)->id;
        }
        quiz_add_quiz_question($questionid, $quiz, $i + 1);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    cli_writeln("  {$cm->idnumber}: " . CHECK_QUESTIONS . ' questions' .
        ($attempts ? ' (' . count($attempts) . ' synthetic attempts removed first)' : ''));
}

/**
 * One placeholder multiple-choice question for a module's check, in both languages, one shown at a time.
 *
 * @param int $categoryid
 * @param int $contextid The category's context.
 * @param string $idnumber
 * @param int $n Its number in the check.
 * @param array $modulename [en, fr]
 * @return stdClass The saved question.
 */
function save_check_question(int $categoryid, int $contextid, string $idnumber, int $n, array $modulename): stdClass {
    $html = fn(string $text): array => ['text' => $text, 'format' => FORMAT_HTML];
    $status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
    $total = CHECK_QUESTIONS;
    $form = (object) [
        'category' => "{$categoryid},{$contextid}",
        'idnumber' => $idnumber,
        'name' => ml("{$modulename[0]}: question {$n}", "{$modulename[1]} : question {$n}"),
        'questiontext' => $html(ml(
            "<p>[Question {$n} of {$total} on {$modulename[0]}, written by the curriculum developer]</p>",
            "<p>[Question {$n} sur {$total} sur le module « {$modulename[1]} », rédigée par la conception " .
                'pédagogique]</p>'
        )),
        'generalfeedback' => $html(''),
        'defaultmark' => 1,
        'penalty' => 0.3333333,
        'status' => $status,
        'single' => 1,
        'shuffleanswers' => 0,
        'answernumbering' => 'none',
        'showstandardinstruction' => 1,
        'shownumcorrect' => 0,
        'answer' => array_map(fn(string $l): array => $html(ml("[Answer option {$l}]", "[Choix de réponse {$l}]")),
            ['A', 'B', 'C', 'D']),
        'fraction' => ['1.0', '0.0', '0.0', '0.0'],
        'feedback' => array_fill(0, 4, $html(ml('[Feedback from the curriculum developer]',
            '[Rétroaction de la conception pédagogique]'))),
        'correctfeedback' => $html(ml('Your answer is correct.', 'Votre réponse est correcte.')),
        'partiallycorrectfeedback' => $html(ml('Your answer is partly correct.', 'Votre réponse est en partie correcte.')),
        'incorrectfeedback' => $html(ml('Your answer is not correct.', 'Votre réponse n\'est pas correcte.')),
    ];
    $question = (object) ['qtype' => 'multichoice', 'createdby' => get_admin()->id, 'idnumber' => $idnumber,
        'status' => $status];
    return question_bank::get_qtype('multichoice')->save_question($question, $form);
}

/**
 * The program is complete when every module's check is: the course completion criteria are exactly these
 * activities, all required (Moodle's default aggregation).
 *
 * @param stdClass $course
 * @param cm_info[] $checks
 */
function set_completion_criteria(stdClass $course, array $checks): void {
    global $DB;

    $wanted = array_map(fn(cm_info $cm): int => (int) $cm->id, $checks);
    sort($wanted);
    $have = array_map('intval', $DB->get_fieldset_select('course_completion_criteria', 'moduleinstance',
        'course = ? AND criteriatype = ?', [$course->id, COMPLETION_CRITERIA_TYPE_ACTIVITY]));
    sort($have);
    if ($have === $wanted) {
        return;
    }
    $DB->delete_records('course_completion_criteria',
        ['course' => $course->id, 'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
    foreach ($checks as $cm) {
        $DB->insert_record('course_completion_criteria', (object) ['course' => $course->id,
            'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY, 'module' => $cm->modname, 'moduleinstance' => $cm->id]);
    }
    \cache::make('core', 'coursecompletion')->purge();
    cli_writeln('  course completion: the ' . count($checks) . ' module checks');
}

/**
 * The certificate of completion: opens once every module's check is complete, shows one language (the
 * learner's), with the completion date and a verification code, and links to its web page version. Issues
 * held by people who have not completed the program are removed.
 *
 * @param stdClass $course
 * @param cm_info $cm The certificate (mod_customcert).
 * @param cm_info[] $checks
 */
function ensure_certificate(stdClass $course, cm_info $cm, array $checks): void {
    global $DB;

    // Who may open it: everyone who has completed the eight checks. The conditions are shown, so learners
    // know what is left.
    $availability = all_of(
        array_map(fn(cm_info $check) => \availability_completion\condition::get_json($check->id, COMPLETION_COMPLETE),
            $checks),
        array_fill(0, count($checks), true)
    );
    // Its description shows on the course page, so everyone can reach the web page version from there.
    if ($cm->availability !== $availability || !$cm->showdescription) {
        $DB->update_record('course_modules', (object) ['id' => $cm->id, 'availability' => $availability,
            'showdescription' => 1]);
        refresh_modinfo($course->id);
    }

    $certificate = $DB->get_record('customcert', ['id' => $cm->instance], '*', MUST_EXIST);
    $weburl = (new moodle_url('/theme/educare/certificate.php', ['id' => $cm->id]))->out(false);
    $DB->update_record('customcert', (object) [
        'id' => $certificate->id,
        'verifyany' => 1,
        'language' => '',
        'intro' => ml(
            "<p>Download your certificate as a PDF, or open the <a href=\"{$weburl}\">web page version</a>, " .
                'which works with screen readers and prints well.</p>',
            "<p>Téléchargez votre certificat en PDF ou ouvrez la <a href=\"{$weburl}\">version page Web</a>, " .
                'compatible avec les lecteurs d\'écran et facile à imprimer.</p>'
        ),
        'introformat' => FORMAT_HTML,
    ]);
    $DB->set_field('customcert_templates', 'name', ml('Certificate of completion', 'Certificat de réussite'),
        ['id' => $certificate->templateid]);

    // The page's elements, in order: one language each (the learner's), filtered by filter_multilang2.
    $style = fn(int $size, string $colour = '#1d3557'): array =>
        ['font' => 'freesans', 'fontsize' => $size, 'colour' => $colour, 'width' => 170];
    $elements = [
        ['Title', 'text', 45, ['text' => ml('Certificate of completion', 'Certificat de réussite')] + $style(26)],
        ['Introduction', 'text', 85, ['text' => ml('Presented to', 'Remis à')] + $style(14, '#333333')],
        ['Recipient', 'studentname', 100, $style(24, '#000000')],
        ['Completion statement', 'text', 130, ['text' => ml(
            'for completing the eight modules of the Black Opportunity Fund leadership program',
            'pour avoir terminé les huit modules du programme de leadership du Black Opportunity Fund'
        )] + $style(14, '#333333')],
        ['Completion date', 'date', 165, ['dateitem' => '-2', 'dateformat' => 'strftimedate'] + $style(14, '#333333')],
        ['Verification label', 'text', 240, ['text' => ml('Verification code', 'Code de vérification')] +
            $style(10, '#333333')],
        ['Verification code', 'code', 247, $style(10, '#333333')],
    ];
    $pageid = $DB->get_field_sql('SELECT MIN(id) FROM {customcert_pages} WHERE templateid = ?',
        [$certificate->templateid], MUST_EXIST);
    $existing = array_values($DB->get_records('customcert_elements', ['pageid' => $pageid], 'sequence, id'));
    foreach ($elements as $sequence => [$name, $type, $posy, $data]) {
        $record = ['pageid' => $pageid, 'name' => $name, 'element' => $type, 'data' => json_encode($data),
            'posx' => 20, 'posy' => $posy, 'refpoint' => 0, 'alignment' => 'C', 'sequence' => $sequence];
        if (isset($existing[$sequence])) {
            $row = $existing[$sequence];
            if ($row->name !== $name || $row->element !== $type || $row->data !== $record['data']
                    || (int) $row->posy !== $posy) {
                $DB->update_record('customcert_elements', (object) (['id' => $row->id, 'timemodified' => time()] + $record));
            }
        } else {
            $DB->insert_record('customcert_elements', (object) ($record + ['timecreated' => time(),
                'timemodified' => time()]));
        }
    }

    // A certificate is only ever held by people who have completed the program.
    $removed = $DB->count_records_select('customcert_issues', 'customcertid = :cert AND userid NOT IN (
        SELECT userid FROM {course_completions} WHERE course = :course AND timecompleted IS NOT NULL)',
        ['cert' => $certificate->id, 'course' => $course->id]);
    if ($removed) {
        $DB->delete_records_select('customcert_issues', 'customcertid = :cert AND userid NOT IN (
            SELECT userid FROM {course_completions} WHERE course = :course AND timecompleted IS NOT NULL)',
            ['cert' => $certificate->id, 'course' => $course->id]);
        cli_writeln("  certificate: {$removed} issue(s) removed from people who have not completed the program");
    }
}

/**
 * Each module's check in a grade category of its own, "Module 2: Strategic planning", so the gradebook tells the
 * eight "Check your learning" grades apart. A category is found by its grade item's ID number, "m{N}-grades", so
 * running this again changes nothing; the program team may rename it. Learners see a category when its module is
 * open: a dated module's is hidden until the module opens, and an unpublished module's stays hidden.
 *
 * @param stdClass $course
 * @param cm_info[] $checks Each module's check, in order.
 * @param array $modules The modules, by number, with 'name' => [English, French], 'state' and 'opens'.
 * @param callable $opens A module's opening date as a timestamp.
 */
function ensure_grade_categories(stdClass $course, array $checks, array $modules, callable $opens): void {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    foreach ($checks as $cm) {
        $num = (int) substr($cm->idnumber, 1);  // "m2-check-quiz".
        $idnumber = "m{$num}-grades";
        $catitem = grade_item::fetch(['courseid' => $course->id, 'itemtype' => 'category', 'idnumber' => $idnumber]);
        if ($catitem) {
            $category = grade_category::fetch(['id' => $catitem->iteminstance]);
        } else {
            $category = new grade_category(['courseid' => $course->id, 'fullname' => ml(
                "Module {$num}: {$modules[$num]['name'][0]}", "Module {$num} : {$modules[$num]['name'][1]}")], false);
            $category->insert();
            $catitem = $category->load_grade_item();
            $catitem->idnumber = $idnumber;
            $catitem->update();
            cli_writeln("  grade category for module {$num}");
        }
        $hidden = match ($modules[$num]['state']) {
            'dated' => $opens($modules[$num]['opens']),
            'hidden' => 1,
            default => 0,
        };
        if ((int) $catitem->hidden !== $hidden) {
            $category->set_hidden($hidden, true);  // With its total and its check.
        }
        $item = grade_item::fetch(['courseid' => $course->id, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
            'iteminstance' => $cm->instance, 'itemnumber' => 0]);
        if ($item && $item->categoryid != $category->id) {
            $item->set_parent($category->id);
        }
    }
    // Learners' own grades leave out every hidden category, including those hidden until their module opens
    // (Moodle's default shows those), and their totals show. Moodle's default hides a total that includes anything
    // hidden, which the course total always does until every module is open. Learners can have no grade in a module
    // that is not open, so the real total is theirs; recounting it without the hidden modules would show a check
    // not taken yet as 0.
    require_once($CFG->dirroot . '/grade/report/user/lib.php');
    grade_set_setting($course->id, 'report_user_showhiddenitems', GRADE_REPORT_USER_HIDE_HIDDEN);
    grade_set_setting($course->id, 'report_user_showtotalsifcontainhidden',
        GRADE_REPORT_SHOW_REAL_TOTAL_IF_CONTAINS_HIDDEN);
}

/**
 * The participating organizations: one group each, in the grouping the theme reports on (see
 * theme_educare\local\organisations). The demo has five synthetic organizations with one learner each, in user
 * order. Groups and grouping are matched by ID number, so running this again changes nothing.
 *
 * @param stdClass $course
 * @param stdClass[] $learners The synthetic learners, in user order.
 * @return int The grouping's id.
 */
function ensure_organisations(stdClass $course, array $learners): int {
    global $DB;

    $grouping = $DB->get_record('groupings', ['courseid' => $course->id, 'idnumber' => organisations::GROUPING]);
    $groupingdata = (object) [
        'courseid' => $course->id,
        'idnumber' => organisations::GROUPING,
        'name' => ml('Organizations', 'Organisations'),
        'description' => ml('<p>One group per participating organization. The cohort report counts organizations ' .
            'from these groups.</p>', '<p>Un groupe par organisation participante. Le rapport de cohorte compte les ' .
            'organisations à partir de ces groupes.</p>'),
        'descriptionformat' => FORMAT_HTML,
    ];
    if ($grouping) {
        groups_update_grouping((object) (['id' => $grouping->id] + (array) $groupingdata));
        $groupingid = (int) $grouping->id;
    } else {
        $groupingid = (int) groups_create_grouping($groupingdata);
        cli_writeln('  created the Organizations grouping');
    }

    foreach (array_values($learners) as $i => $learner) {
        $n = $i + 1;
        $idnumber = "org-{$n}";
        $groupdata = (object) [
            'courseid' => $course->id,
            'idnumber' => $idnumber,
            'name' => ml("Synthetic organization {$n}", "Organisation fictive {$n}"),
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
        ];
        if ($group = $DB->get_record('groups', ['courseid' => $course->id, 'idnumber' => $idnumber])) {
            groups_update_group((object) (['id' => $group->id] + (array) $groupdata));
            $groupid = (int) $group->id;
        } else {
            $groupid = (int) groups_create_group($groupdata);
            cli_writeln("  created {$idnumber}");
        }
        groups_assign_grouping($groupingid, $groupid);
        // Each synthetic learner belongs to exactly one organization: their own.
        foreach (groups_get_members($groupid, 'u.id') as $member) {
            if ((int) $member->id !== (int) $learner->id) {
                groups_remove_member($groupid, $member->id);
            }
        }
        groups_add_member($groupid, $learner->id);
    }
    return $groupingid;
}

// =====================================================================================================
// Build.
// =====================================================================================================

$course = $DB->get_record('course', ['shortname' => COURSE_SHORTNAME], '*', MUST_EXIST);
$context = context_course::instance($course->id);

// One language at a time: filter_multilang2 for content, names and headings.
if (!core_component::get_component_directory('filter_multilang2')) {
    cli_error('filter_multilang2 is not installed. Run admin/cli/upgrade.php first.');
}
filter_set_global_state('multilang2', TEXTFILTER_ON);
filter_set_applies_to_strings('multilang2', true);

// The course itself.
$DB->update_record('course', (object) [
    'id' => $course->id,
    'fullname' => ml('Black Opportunity Fund leadership program', 'Programme de leadership du Black Opportunity Fund'),
    'summary' => ml('<p>Eight modules for the leaders of five participating organizations. Every module has the same ' .
        'six steps, so you always know where things are. Learn at your own pace, in English or French.</p>',
        '<p>Huit modules pour les leaders de cinq organisations participantes. Chaque module comporte les mêmes six ' .
        'étapes : vous savez toujours où trouver chaque chose. Apprenez à votre rythme, en français ou en anglais.</p>'),
    'summaryformat' => FORMAT_HTML,
    'enablecompletion' => 1,
]);
$course = get_course($course->id);
// The Learning Hub modules format (course/format/educare): Custom sections, with the module page.
if ($course->format !== 'educare') {
    update_course((object) ['id' => $course->id, 'format' => 'educare']);
    $course = get_course($course->id);
    cli_writeln('  course format: educare');
}
course_create_sections_if_missing($course, range(0, 9));

// The synthetic learners, in user order: one per organization, and the demo progress below follows the same order.
$learners = array_values(get_role_users(
    $DB->get_field('role', 'id', ['shortname' => 'educare_demo_learner']) ?: 0,
    $context, false, 'u.id, u.username', 'u.id ASC'
));

// The participating organizations, one group each. Only their members may watch the recordings; roles that see
// every group (facilitators, coaches, administrators) may too.
cli_writeln('Organizations');
$organisationsid = ensure_organisations($course, $learners);
$recordingcondition = \availability_grouping\condition::get_json($organisationsid);

// Existing items that carry demo data keep their history: they are given idnumbers on the first run.
adopt_cm($course, 1, 'program-announcements');
adopt_cm($course, 8, 'program-certificate');
adopt_cm($course, 6, 'program-cohort-snapshot');  // Only so the clean-up below finds it by idnumber.
adopt_cm($course, 3, 'm2-watch-session');
adopt_cm($course, 7, 'm1-check-quiz');
adopt_cm($course, 4, 'wellness-january');
rename_cm($course, 'program-announcements', ml('Announcements', 'Annonces'));
rename_cm($course, 'program-certificate', ml('Certificate of completion', 'Certificat de réussite'));

// ---- Section 0: program home. ----
cli_writeln('Program home');
$section0 = get_fast_modinfo($course)->get_section_info(0);
course_update_section($course, $section0, [
    'name' => ml('Program home', 'Accueil du programme'),
    'summary' => '',
]);
$guide = ensure_cm($course, 'program-guide', 'page', 0, [
    'name' => ml('How to use the Learning Hub', 'Comment utiliser le Centre d\'apprentissage'),
    'content' => ml(
        '<h2>Your modules</h2><p>Every module has the same six steps: Start here, Watch the session, Resources, ' .
            'Practice, Check your learning and Reflect. Your place is saved, so you can stop at any time.</p>' .
            '<h2>Language</h2><p>Use the language switch at the top of any page. Your progress stays the same.</p>' .
            '<h2>Help</h2><p>Questions and requests for accommodations go privately to the program team.</p>',
        '<h2>Vos modules</h2><p>Chaque module comporte les mêmes six étapes : Pour commencer, Regarder la séance, ' .
            'Ressources, Mise en pratique, Vérifier vos apprentissages et Réflexion. Votre progression est ' .
            'enregistrée : vous pouvez arrêter à tout moment.</p><h2>Langue</h2><p>Utilisez le sélecteur de langue ' .
            'en haut de chaque page. Votre progression reste la même.</p><h2>Aide</h2><p>Les questions et les ' .
            'demandes d\'adaptation sont transmises en privé à l\'équipe du programme.</p>'
    ),
    'contentformat' => FORMAT_HTML,
], [], ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
$home = [];
foreach (['program-announcements', 'program-guide', 'program-certificate'] as $idnumber) {
    if ($cm = find_cm($course->id, $idnumber)) {
        $home[] = $cm;
    }
}
place_cms($course, get_fast_modinfo($course)->get_section_info(0), $home);

// ---- Sections 1–8: the modules. ----
$checks = [];  // Each module's check, in order: they decide the program's completion and the certificate.
foreach ($modules as $num => $module) {
    cli_writeln("Module {$num}");
    $section = get_fast_modinfo($course)->get_section_info($num);
    $availability = $module['state'] === 'dated'
        ? all_of([\availability_date\condition::get_json('>=', $opens($module['opens']))], [true])
        : null;
    course_update_section($course, $section, [
        'name' => ml($module['name'][0], $module['name'][1]),
        'summary' => ml("<p>{$module['brief'][0]}</p>", "<p>{$module['brief'][1]}</p>"),
        'summaryformat' => FORMAT_HTML,
        'availability' => $availability,
    ]);
    refresh_modinfo($course->id);

    $tags = ["capability: {$module['capability']}", "tier: {$module['tier']}"];
    $tagged = [];  // [cmid => extra tags].
    $stepcms = [];
    $minutes = isset($module['sessions']) ? 45 : 90;

    foreach ($steps as $step => $stepname) {
        [$stepcm, $stepsection] = ensure_step($course, $num, $step, $stepname);
        $stepcms[] = $stepcm;
        $items = [];
        $prefix = "m{$num}-{$step}";

        switch ($step) {
            case 'start':
                $goalsen = implode('', array_map(fn($g) => "<li>{$g[0]}</li>", $module['goals']));
                $goalsfr = implode('', array_map(fn($g) => "<li>{$g[1]}</li>", $module['goals']));
                $content = ml(
                    "<p>{$module['brief'][0]}</p><h2>By the end of this module you will be able to</h2><ul>{$goalsen}</ul>" .
                        '<p><strong>Time:</strong> about 3 hours, at your own pace. <strong>Facilitator:</strong> [Name]</p>',
                    "<p>{$module['brief'][1]}</p><h2>À la fin de ce module, vous pourrez</h2><ul>{$goalsfr}</ul>" .
                        '<p><strong>Durée :</strong> environ 3 heures, à votre rythme. <strong>Animation :</strong> [Nom]</p>'
                );
                if ($num === 1) {
                    // The mixed-language example: a French passage inside the English text, marked with its
                    // language outside the language blocks, so screen readers switch voice in either language.
                    $content .= '<p><span lang="en">The program\'s motto, in both languages:</span> ' .
                        '<span lang="fr-CA">« Apprendre ensemble, diriger ensemble. »</span> ' .
                        '<span lang="en">(Learn together, lead together.)</span></p>';
                }
                // The goals also show on the module page, as the page's description.
                $items[] = ensure_cm($course, "{$prefix}-goals", 'page', $stepsection->section, [
                    'name' => ml('Goals and overview', 'Objectifs et aperçu'),
                    'intro' => ml("<p>By the end of this module you will be able to:</p><ul>{$goalsen}</ul>",
                        "<p>À la fin de ce module, vous pourrez :</p><ul>{$goalsfr}</ul>"),
                    'introformat' => FORMAT_HTML,
                    'content' => $content,
                    'contentformat' => FORMAT_HTML,
                ], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1, 'showdescription' => 1],
                    ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
                break;

            case 'watch':
                $watchcompletion = ['completion' => COMPLETION_TRACKING_MANUAL];
                if (isset($module['sessions'])) {
                    foreach ($module['sessions'] as $i => [$title, $brief, $date]) {
                        $n = $i + 1;
                        $conditions = [$recordingcondition];
                        $show = [false];
                        if ($date) {
                            $conditions[] = \availability_date\condition::get_json('>=', $opens($date));
                            $show[] = true;
                        }
                        $cm = ensure_cm($course, "{$prefix}-session{$n}", 'page', $stepsection->section, [
                            'name' => ml("Session {$n}: {$title[0]}", "Séance {$n} : {$title[1]}"),
                            'content' => pending_session($brief, 45),
                            'contentformat' => FORMAT_HTML,
                        ], $watchcompletion + ['availability' => all_of($conditions, $show)],
                            ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
                        $items[] = $cm;
                        $tagged[$cm->id] = ['type: session'];
                    }
                    break;
                }
                if ($num === 2) {
                    // The existing captioned recording, with its media and caption files.
                    $content = ml(
                        '<p>Recorded live session, led by a bilingual facilitator. Choose English or French captions ' .
                            'in the player. Only the teaching part is recorded; questions and practice are not.</p>',
                        '<p>Séance en direct enregistrée, animée par une personne bilingue. Choisissez les sous-titres ' .
                            'en français ou en anglais dans le lecteur. Seule la partie enseignement est enregistrée; ' .
                            'les questions et la pratique ne le sont pas.</p>'
                    ) .
                        '<video controls preload="metadata" width="640"><source src="@@PLUGINFILE@@/moodle-logo.mp4" ' .
                        'type="video/mp4"><track kind="captions" src="@@PLUGINFILE@@/session-en.vtt" srclang="en" ' .
                        'label="English" default><track kind="captions" src="@@PLUGINFILE@@/session-fr.vtt" ' .
                        'srclang="fr-CA" label="Français (Canada)"></video>' .
                        ml('<h2>Transcript</h2><p>Welcome to the learning session. Choose a goal and identify one next step.</p>' .
                            '<h2>Audio only</h2>',
                            '<h2>Transcription</h2><p>Bienvenue à la séance d\'apprentissage. Choisissez un objectif et ' .
                            'déterminez la prochaine étape.</p><h2>Audio seulement</h2>') .
                        '<audio controls><source src="@@PLUGINFILE@@/audio-sample.mp3" type="audio/mpeg"></audio>' .
                        ml('<p>This test clip stands in for the provider\'s recording until it is delivered.</p>',
                            '<p>Cet extrait d\'essai remplace l\'enregistrement du fournisseur jusqu\'à sa livraison.</p>');
                    $name = ml('Session recording: Strategic planning', 'Enregistrement de la séance : planification stratégique');
                } else {
                    $content = pending_session($module['brief'], $minutes);
                    $name = ml("Session recording: {$module['name'][0]}",
                        "Enregistrement de la séance : " . core_text::strtolower($module['name'][1]));
                }
                $cm = ensure_cm($course, "{$prefix}-session", 'page', $stepsection->section, [
                    'name' => $name,
                    'content' => $content,
                    'contentformat' => FORMAT_HTML,
                ], $watchcompletion + ['availability' => all_of([$recordingcondition], [false])],
                    ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
                $items[] = $cm;
                $tagged[$cm->id] = ['type: session'];
                break;

            case 'resources':
                $resources = [
                    'worksheet' => [['Worksheet', 'Feuille de travail'], 'worksheet.docx', []],
                    'template' => [['Template', 'Modèle'], 'template.docx', ['type: template']],
                ];
                foreach ($resources as $slug => [$label, $filename, $extratags]) {
                    $title = [$label[0] . ': ' . $module['name'][0], $label[1] . ' : ' . core_text::strtolower($module['name'][1])];
                    $extra = [];
                    if (!find_cm($course->id, "{$prefix}-{$slug}")) {
                        $file = make_docx($title[0], $title[1], $module['practice'][0], $module['practice'][1]);
                        $extra = [
                            'files' => draft_with_file($file, "m{$num}-{$filename}"),
                            'display' => RESOURCELIB_DISPLAY_DOWNLOAD,
                            'printintro' => 0,
                            'showsize' => 1,
                            'showtype' => 1,
                        ];
                    }
                    $cm = ensure_cm($course, "{$prefix}-{$slug}", 'resource', $stepsection->section, [
                        'name' => ml("{$title[0]} (Word)", "{$title[1]} (Word)"),
                    ], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1], $extra);
                    $items[] = $cm;
                    if ($extratags) {
                        $tagged[$cm->id] = $extratags;
                    }
                }
                break;

            case 'practice':
                $items[] = ensure_cm($course, "{$prefix}-activity", 'page', $stepsection->section, [
                    'name' => ml('Practice activity', 'Activité pratique'),
                    'intro' => ml("<p>About 30 minutes. {$module['practice'][0]}</p>",
                        "<p>Environ 30 minutes. {$module['practice'][1]}</p>"),
                    'introformat' => FORMAT_HTML,
                    'content' => ml(
                        "<p><strong>About 30 minutes.</strong> {$module['practice'][0]}</p><p>Use the worksheet in " .
                            'Resources if it helps. When you are done, mark this step as done.</p>',
                        "<p><strong>Environ 30 minutes.</strong> {$module['practice'][1]}</p><p>Utilisez la feuille " .
                            'de travail des Ressources au besoin. Lorsque vous avez terminé, marquez cette étape comme ' .
                            'terminée.</p>'
                    ),
                    'contentformat' => FORMAT_HTML,
                ], ['completion' => COMPLETION_TRACKING_MANUAL, 'showdescription' => 1],
                    ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
                break;

            case 'check':
                $idnumber = "{$prefix}-quiz";
                $cm = find_cm($course->id, $idnumber);
                if (!$cm) {
                    // A copy of Module 1's check, questions and settings included; the copy has no time limit.
                    $source = find_cm($course->id, 'm1-check-quiz');
                    $copy = formatactions::cm($course->id)->duplicate($source->id, $stepsection->id, $source->name);
                    $DB->set_field('course_modules', 'idnumber', $idnumber, ['id' => $copy->id]);
                    refresh_modinfo($course->id);
                    $cm = find_cm($course->id, $idnumber);
                    cli_writeln("  created {$idnumber}");
                }
                // Its five questions first: this may remove synthetic attempts, which must happen before the
                // completion rule below, so removing their grades leaves the learners' completion alone.
                ensure_check_questions($cm, $num, $module['name']);
                // Every check: "Check" after each answer, one question per page, free navigation.
                $quiz = ['id' => $cm->instance, 'name' => ml('Check your learning', 'Vérifier vos apprentissages'),
                    'preferredbehaviour' => 'interactive', 'questionsperpage' => 1, 'navmethod' => 'free'];
                if ($num === 1) {
                    // The one timed check: 10 minutes, with 15 for one learner (a user override, admins only).
                    $quiz += ['timelimit' => 600, 'intro' => ml('<p>5 questions, 10 minutes, timed.</p>',
                        '<p>5 questions, 10 minutes, chronométré.</p>')];
                } else {
                    $quiz += ['timelimit' => 0, 'attempts' => 0,
                        'intro' => ml('<p>5 questions, about 10 minutes. No time limit: take as long as you need.</p>',
                            '<p>5 questions, environ 10 minutes. Aucune limite de temps : prenez le temps qu\'il vous ' .
                            'faut.</p>')];
                }
                $quiz['introformat'] = FORMAT_HTML;
                // Immediate feedback: after "Check", and at review, the learner sees whether they were right, the
                // feedback and the right answer. After the attempt they see their mark out of the maximum, so the
                // check's grade shows in their grades (Moodle hides a quiz's grade when learners never see marks).
                $always = display_options::DURING | display_options::IMMEDIATELY_AFTER |
                    display_options::LATER_WHILE_OPEN | display_options::AFTER_CLOSE;
                foreach (['reviewattempt', 'reviewcorrectness', 'reviewspecificfeedback', 'reviewgeneralfeedback',
                        'reviewrightanswer'] as $review) {
                    $quiz[$review] = $always;
                }
                $quiz['reviewoverallfeedback'] = $always & ~display_options::DURING;
                $quiz['reviewmarks'] = $quiz['reviewmaxmarks'] = $always & ~display_options::DURING;
                $DB->update_record('quiz', (object) $quiz);
                // The grade item follows the quiz: its name, and whether learners see it.
                $record = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
                $record->cmidnumber = $cm->idnumber;
                quiz_grade_item_update($record);
                // The description shows on the module page: how long the check takes. The check is complete when
                // it is graded, that is, when the learner submits it.
                $DB->update_record('course_modules', (object) ['id' => $cm->id, 'showdescription' => 1,
                    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completiongradeitemnumber' => 0]);
                \course_modinfo::purge_course_module_cache($course->id, $cm->id);
                refresh_modinfo($course->id);
                $items[] = $checks[] = find_cm($course->id, $idnumber);
                break;

            case 'reflect':
                $extra = [];
                if (!find_cm($course->id, "{$prefix}-journal")) {
                    $extra = [
                        'assignsubmission_onlinetext_enabled' => 1,
                        'assignsubmission_file_enabled' => 0,
                        'assignfeedback_comments_enabled' => 0,
                        'alwaysshowdescription' => 1,
                        'submissiondrafts' => 0,
                        'requiresubmissionstatement' => 0,
                        'sendnotifications' => 0,
                        'sendstudentnotifications' => 0,
                        'sendlatenotifications' => 0,
                        'duedate' => 0,
                        'allowsubmissionsfromdate' => 0,
                        'cutoffdate' => 0,
                        'gradingduedate' => 0,
                        'grade' => 0,
                        'teamsubmission' => 0,
                        'requireallteammemberssubmit' => 0,
                        'teamsubmissiongroupingid' => 0,
                        'blindmarking' => 0,
                        'attemptreopenmethod' => 'untilpass',
                        'maxattempts' => -1,
                        'markingworkflow' => 0,
                        'markingallocation' => 0,
                        'markinganonymous' => 0,
                        'activityformat' => 0,
                        'timelimit' => 0,
                        'submissionattachments' => 0,
                        'completionsubmit' => 1,
                    ];
                }
                $items[] = ensure_cm($course, "{$prefix}-journal", 'assign', $stepsection->section, [
                    'name' => ml('Your reflection', 'Votre réflexion'),
                    'intro' => ml(
                        "<p><strong>{$module['reflect'][0]}</strong></p><p>About 10 minutes. Private: only you and " .
                            'the two program administrators can read it.</p>',
                        "<p><strong>{$module['reflect'][1]}</strong></p><p>Environ 10 minutes. Privé : seules vous " .
                            'et les deux personnes qui administrent le programme pouvez le lire.</p>'
                    ),
                    'introformat' => FORMAT_HTML,
                ], ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'showdescription' => 1], $extra);
                break;
        }

        place_cms($course, $stepsection, array_filter($items));
        foreach (array_filter($items) as $cm) {
            core_tag_tag::set_item_tags('core', 'course_modules', $cm->id, context_module::instance($cm->id),
                array_merge($tags, $tagged[$cm->id] ?? []));
        }
    }
    place_cms($course, get_fast_modinfo($course)->get_section_info($num), $stepcms);
    // After the steps exist, so a hidden module hides everything in it.
    set_section_shown($course, $num, $module['state'] !== 'hidden');

    // The module's live session, on the course calendar.
    if (!empty($module['live'])) {
        $uuid = "bof-live-m{$num}";
        $event = [
            'name' => ml("Live session: {$module['name'][0]}", "Séance en direct : " . core_text::strtolower($module['name'][1])),
            'description' => ml(
                '<p>90 minutes with a bilingual facilitator, simultaneous English and French interpretation, live ' .
                    'captions and sign language interpretation.</p><p>Join link: [added before the session]</p>',
                '<p>90 minutes avec une personne bilingue à l\'animation, interprétation simultanée en français et en ' .
                    'anglais, sous-titres en direct et interprétation en langue des signes.</p><p>Lien de connexion : ' .
                    '[ajouté avant la séance]</p>'
            ),
            'format' => FORMAT_HTML,
            'courseid' => $course->id,
            'groupid' => 0,
            'userid' => get_admin()->id,
            'modulename' => '',
            'instance' => 0,
            'eventtype' => 'course',
            'timestart' => (new DateTime($module['live'], new DateTimeZone('America/Toronto')))->getTimestamp(),
            'timeduration' => 90 * MINSECS,
            'uuid' => $uuid,
            'visible' => (int) ($module['state'] !== 'hidden'),  // An unpublished module's session stays off calendars.
        ];
        if ($existing = $DB->get_record('event', ['courseid' => $course->id, 'uuid' => $uuid])) {
            $DB->update_record('event', (object) (['id' => $existing->id] + $event));
        } else {
            calendar_event::create((object) $event, false);
        }
    }
}

// ---- Completion of the program and its certificate: all eight checks. ----
cli_writeln('Program completion and certificate');
set_completion_criteria($course, $checks);
ensure_grade_categories($course, $checks, $modules, $opens);
if ($certificate = find_cm($course->id, 'program-certificate')) {
    ensure_certificate($course, $certificate, $checks);
}

// ---- Section 9: wellness seminars, never tracked. ----
cli_writeln('Wellness seminars');
$section9 = get_fast_modinfo($course)->get_section_info(9);
course_update_section($course, $section9, [
    'name' => ml('Holistic wellness seminars', 'Séminaires de mieux-être holistique'),
    'summary' => ml('<p>Watch privately, any time. These seminars are never tracked or included in any report.</p>',
        '<p>À regarder en privé, en tout temps. Ces séminaires ne sont jamais suivis ni inclus dans un rapport.</p>'),
    'summaryformat' => FORMAT_HTML,
    'availability' => null,
]);
set_section_shown($course, 9, true);
$wellness = [];
foreach ([
    'january' => [['January seminar', 'Séminaire de janvier'], ['Recording ready · about 50 min', 'Enregistrement disponible · environ 50 min']],
    'may' => [['May seminar', 'Séminaire de mai'], ['Live in May, recording after', 'En direct en mai, enregistrement ensuite']],
    'september' => [['September seminar', 'Séminaire de septembre'], ['Live in September, recording after', 'En direct en septembre, enregistrement ensuite']],
] as $slug => [$name, $note]) {
    // The note is also the activity's description, which the Program home shows under each seminar.
    $wellness[] = ensure_cm($course, "wellness-{$slug}", 'page', 9, [
        'name' => ml($name[0], $name[1]),
        'intro' => ml("<p>{$note[0]}</p>", "<p>{$note[1]}</p>"),
        'introformat' => FORMAT_HTML,
        'content' => ml("<p>{$note[0]}</p><p>This seminar is not tracked: it never counts toward progress and never " .
            'appears in a report. Moodle\'s access logs still record visits, and only administrators can see them.</p>',
            "<p>{$note[1]}</p><p>Ce séminaire n'est pas suivi : il ne compte jamais dans la progression et n'apparaît " .
            'dans aucun rapport. Les journaux d\'accès de Moodle enregistrent tout de même les visites, et seules les ' .
            'personnes administratrices peuvent les consulter.</p>'),
        'contentformat' => FORMAT_HTML,
    ], ['completion' => COMPLETION_TRACKING_NONE, 'showdescription' => 1],
        ['display' => RESOURCELIB_DISPLAY_OPEN, 'printintro' => 0, 'printlastmodified' => 0]);
}
place_cms($course, get_fast_modinfo($course)->get_section_info(9), $wellness);

// ---- Remove the old placeholder pages and tags. ----
foreach (get_fast_modinfo($course)->get_cms() as $cm) {
    if ((string) $cm->idnumber === '' && in_array($cm->name, $legacynames, true)) {
        formatactions::cm($course->id)->delete($cm->id);
        cli_writeln("  removed old page: {$cm->name}");
    }
}
// The static cohort snapshot and its CSV: the live report replaces them.
if ($snapshot = find_cm($course->id, 'program-cohort-snapshot')) {
    formatactions::cm($course->id)->delete($snapshot->id);
    cli_writeln('  removed the static cohort snapshot');
}
// The single group that restricted the recordings before the organizations had groups of their own.
foreach ($DB->get_records('groups', ['courseid' => $course->id, 'idnumber' => '']) as $group) {
    if (str_contains($group->name, 'Synthetic organization cohort')) {
        groups_delete_group($group);
        cli_writeln('  removed the old group: Synthetic organization cohort');
    }
}
foreach ($legacytags as $name) {
    if ($tag = core_tag_tag::get_by_name(core_tag_collection::get_default(), $name)) {
        core_tag_tag::delete_tags([$tag->id]);
        cli_writeln("  removed old tag: {$name}");
    }
}

refresh_modinfo($course->id);

// ---- Demo progress, once: so the dashboard, the module cards and the cohort report have figures. ----
if (!get_config('core', 'educaredemo_progressseeded')) {
    cli_writeln('Seeding demo progress');
    $completion = new completion_info($course);
    // Start from a clean slate for the synthetic learners only, so every setup shows the same picture.
    foreach ($learners as $learner) {
        $DB->delete_records_select('course_modules_completion',
            'userid = ? AND coursemoduleid IN (SELECT id FROM {course_modules} WHERE course = ?)',
            [$learner->id, $course->id]);
    }
    \cache::make('core', 'completion')->purge();
    // Per learner, in user order: the idnumbers they have completed.
    $m1 = ['m1-start-goals', 'm1-watch-session', 'm1-resources-worksheet', 'm1-resources-template',
        'm1-practice-activity', 'm1-check-quiz', 'm1-reflect-journal'];
    $plan = [
        array_merge($m1, ['m2-start-goals', 'm8-watch-session1']),
        array_slice($m1, 0, 4),
        array_merge($m1, ['m2-start-goals', 'm2-watch-session']),
        [],
        ['m1-start-goals'],
    ];
    foreach ($learners as $i => $learner) {
        foreach ($plan[$i] ?? [] as $idnumber) {
            if ($cm = find_cm($course->id, $idnumber)) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $learner->id, true);
            }
        }
    }
    set_config('educaredemo_progressseeded', time());
}

cli_writeln('Program built.');
