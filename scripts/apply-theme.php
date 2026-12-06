<?php
// Runs inside the webserver container after the demo database is loaded (setup.sh pipes it to php),
// once admin/cli/upgrade.php has installed the EduCare theme plugin (moodle/public/theme/educare) and
// scripts/build-program.php has built the program course.
//  - makes EduCare the site theme and sets the Learning Hub's name, languages and theme settings;
//  - stores the placeholder logo mark in Moodle's own logo settings (Appearance > Logos), unless the site
//    already has a logo, so the client replaces it there;
//  - creates the accessibility statement, a Page on the site front page that the footer links to, and gives it
//    the client's text once per version of the statement (edits made in Moodle afterwards are kept);
//  - sets up Display settings, the Accessibility plugin (local/accessibility) on every page, the sign-in page
//    included: the client's features on and the plugin's others off, and its menu entry, close and reset
//    buttons named as the statement names them, in English and French (once per version, so later choices in
//    Manage features are kept);
//  - clears the old course-scoped SCSS stored in Boost's settings by the original prototype, which the
//    EduCare theme replaces (it would otherwise come back if anyone switched to Boost);
//  - names the program coordinator, who receives learners' private messages from the Program home (only
//    while the setting is empty);
//  - removes Moodle's default dashboard blocks (course overview, timeline, calendar, recently accessed), which
//    the Program home replaces, and resets every dashboard to the new default once; anyone can add blocks
//    again in Edit mode;
//  - names the program course's category, which the course header and course cards display (only while
//    it still has Moodle's default name or the name an earlier version of this script gave it);
//  - purges caches so the theme compiles on the next page load.
// Safe to run again: each step only changes what differs.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->dirroot . '/my/lib.php');
require_once($CFG->dirroot . '/admin/tool/customlang/locallib.php');

// Raise these when the statement's text, or the Display settings set up below, change: each is applied once
// per version, so what the program team changes in Moodle afterwards is kept.
const STATEMENT_VERSION = 2;
const DISPLAY_SETTINGS_VERSION = 2;

if (!file_exists($CFG->dirroot . '/theme/educare/config.php')) {
    cli_error('The EduCare theme is missing from theme/educare.');
}
if (!core_component::get_component_directory('theme_educare') || !get_config('theme_educare', 'version')) {
    cli_error('The EduCare theme is not installed yet. Run admin/cli/upgrade.php first.');
}
\core\session\manager::set_user(get_admin());

// Site, languages and sign-in.
set_config('theme', 'educare');
set_config('scss', '', 'theme_boost');
set_config('langlist', 'en,fr_ca');
set_config('langmenu', 1);
set_config('enabledashboard', 1);
set_config('defaulthomepage', HOMEPAGE_MY);
// Demo accounts sign in with a username; real participants with their email address.
set_config('authloginviaemail', 1);
// "Message support" on the login page must work before signing in.
set_config('supportavailability', CONTACT_SUPPORT_ANYONE);
set_config('programcourse', 'EDUCARE-DEMO', 'theme_educare');
// The quiz pages say answers save automatically: keep the quiz autosave on (every 60 seconds or sooner).
$autosave = (int) get_config('quiz', 'autosaveperiod');
if ($autosave <= 0 || $autosave > 60) {
    set_config('autosaveperiod', 60, 'quiz');
}
if ((string) get_config('theme_educare', 'coordinator') === '') {
    set_config('coordinator', 'demo_admin_2', 'theme_educare');
}

$site = get_site();
$sitenames = ['fullname' => 'Black Opportunity Learning Hub', 'shortname' => 'BOF Learning Hub'];
if ($site->fullname !== $sitenames['fullname'] || $site->shortname !== $sitenames['shortname']) {
    $DB->update_record('course', (object) (['id' => $site->id] + $sitenames));
    cli_writeln('Site name set.');
}

// The logo mark, in Moodle's own logo settings.
$fs = get_file_storage();
$systemcontext = context_system::instance();
foreach (['logo', 'logocompact'] as $filearea) {
    if (get_config('core_admin', $filearea)) {
        continue;
    }
    $fs->delete_area_files($systemcontext->id, 'core_admin', $filearea, 0);
    $fs->create_file_from_pathname([
        'contextid' => $systemcontext->id,
        'component' => 'core_admin',
        'filearea' => $filearea,
        'itemid' => 0,
        'filepath' => '/',
        'filename' => 'logo-mark.svg',
    ], $CFG->dirroot . '/theme/educare/pix/logo-mark.svg');
    set_config($filearea, '/logo-mark.svg', 'core_admin');
    cli_writeln("Logo stored ({$filearea}).");
}

// The accessibility statement: a Page on the front page, found by its idnumber. The text is the client's
// (December 2026); the placeholders in square brackets are theirs to fill in. "Known limitations" lists the
// issues this demo is known to have; the coordinator links are named as they appear on the Home and module pages.
$statement = <<<'HTML'
{mlang en}<h2>Our commitment</h2>
<p>The BOF Learning Hub is built so that everyone can learn, including people with disabilities. We aim to meet
the Web Content Accessibility Guidelines (WCAG) 2.2, Level AA. Every page, course and recording is available in
English and French.</p>
<h2>What you can do on this site</h2>
<ul>
<li>Use the whole site with a keyboard only.</li>
<li>Use a screen reader, such as NVDA, JAWS, VoiceOver or TalkBack.</li>
<li>Zoom up to 400% without losing content.</li>
<li>Change the text size, font, spacing and colour contrast in <strong>Display settings</strong>.</li>
<li>Watch session recordings with English or French captions, and read a full transcript.</li>
<li>Ask for extra time on quizzes and other accommodations.</li>
<li>Use the site on a phone or tablet in your web browser, with no app to install.</li>
</ul>
<h2>Accommodations and support</h2>
<p>If you need an accommodation, such as extra time, sign language interpretation or materials in another format,
contact your program coordinator. We'll work with you to find a solution. You don't need to explain your
disability.</p>
<h2>Known limitations</h2>
<p>We test the site regularly, but some content may not yet be fully accessible. For example:</p>
<ul>
<li>some documents or videos from outside sources</li>
<li>wide tables, such as the full gradebook, which need sideways scrolling at 400% zoom</li>
<li>certificates as PDF files, whose accessibility has not been checked yet: the same certificate is also
available as a web page</li>
<li>session recordings, captions and transcripts, which are added as the provider delivers them</li>
</ul>
<p>If something doesn't work for you, please tell us, and we'll provide the content in another way.</p>
<h2>Contact us and give feedback</h2>
<ul>
<li>Use <strong>Message the coordinator</strong> on your Home page, or <strong>Stuck?</strong> on any module
page.</li>
<li>Email: [coordinator email]</li>
<li>Phone: [phone number, optional]</li>
</ul>
<p>We'll reply within 2 business days. You can contact us in English or French.</p>
<h2>How we check accessibility</h2>
<p>We test with automated tools, keyboard-only use and screen readers on computers and phones. A certified
accessibility consultant reviews the platform, and we fix the problems we find.</p>
<p>Last updated: December 2026</p>{mlang}{mlang fr}<h2>Notre engagement</h2>
<p>Le Centre d'apprentissage du BOF est conçu pour que tout le monde puisse apprendre, y compris les personnes en
situation de handicap. Nous visons la conformité aux Règles pour l'accessibilité des contenus Web (WCAG) 2.2,
niveau AA. Chaque page, chaque cours et chaque enregistrement est offert en français et en anglais.</p>
<h2>Ce que vous pouvez faire sur ce site</h2>
<ul>
<li>Utiliser tout le site uniquement au clavier.</li>
<li>Utiliser un lecteur d'écran, comme NVDA, JAWS, VoiceOver ou TalkBack.</li>
<li>Agrandir l'affichage jusqu'à 400&nbsp;% sans perdre de contenu.</li>
<li>Modifier la taille du texte, la police, l'espacement et le contraste des couleurs dans les
<strong>Paramètres d'affichage</strong>.</li>
<li>Regarder les enregistrements des séances avec des sous-titres en français ou en anglais, et lire une
transcription complète.</li>
<li>Demander plus de temps pour les tests et d'autres mesures d'adaptation.</li>
<li>Utiliser le site sur un téléphone ou une tablette dans votre navigateur Web, sans application à
installer.</li>
</ul>
<h2>Mesures d'adaptation et soutien</h2>
<p>Si vous avez besoin d'une mesure d'adaptation, comme plus de temps, l'interprétation en langue des signes ou
des documents dans un autre format, communiquez avec la coordination de votre programme. Nous trouverons une
solution avec vous. Vous n'avez pas à expliquer votre handicap.</p>
<h2>Limites connues</h2>
<p>Nous testons le site régulièrement, mais certains contenus ne sont peut-être pas encore entièrement
accessibles. Par exemple&nbsp;:</p>
<ul>
<li>certains documents ou vidéos provenant de sources externes</li>
<li>les tableaux larges, comme le carnet de notes complet, qui demandent un défilement horizontal à un zoom de
400&nbsp;%</li>
<li>les certificats en PDF, dont l'accessibilité n'a pas encore été vérifiée&nbsp;: le même certificat est aussi
offert sous forme de page Web</li>
<li>les enregistrements des séances, les sous-titres et les transcriptions, qui sont ajoutés à mesure que le
fournisseur les livre</li>
</ul>
<p>Si quelque chose ne fonctionne pas pour vous, dites-le-nous et nous vous fournirons le contenu sous une autre
forme.</p>
<h2>Nous joindre et donner votre avis</h2>
<ul>
<li>Utilisez <strong>Écrire à la coordination</strong> sur votre page d'accueil, ou <strong>Besoin
d'aide?</strong> sur n'importe quelle page de module.</li>
<li>Courriel&nbsp;: [courriel de la coordination]</li>
<li>Téléphone&nbsp;: [numéro de téléphone, facultatif]</li>
</ul>
<p>Nous répondons dans un délai de 2 jours ouvrables. Vous pouvez nous écrire en français ou en anglais.</p>
<h2>Comment nous vérifions l'accessibilité</h2>
<p>Nous testons le site avec des outils automatisés, en l'utilisant uniquement au clavier et avec des lecteurs
d'écran, sur ordinateur et sur téléphone. Une ou un consultant certifié en accessibilité examine la plateforme,
et nous corrigeons les problèmes relevés.</p>
<p>Dernière mise à jour&nbsp;: décembre 2026</p>{mlang}
HTML;
$statementcm = $DB->get_record('course_modules', ['course' => SITEID, 'idnumber' => 'site-accessibility']);
if ($statementcm && (int) get_config('theme_educare', 'statementversion') < STATEMENT_VERSION) {
    $page = $DB->get_record('page', ['id' => $statementcm->instance], '*', MUST_EXIST);
    $DB->update_record('page', (object) ['id' => $page->id, 'content' => $statement, 'contentformat' => FORMAT_HTML,
        'revision' => $page->revision + 1, 'timemodified' => time()]);
    rebuild_course_cache(SITEID, true);
    set_config('statementversion', STATEMENT_VERSION, 'theme_educare');
    cli_writeln('Accessibility statement updated.');
} else if (!$statementcm) {
    $moduleinfo = (object) [
        'modulename' => 'page',
        'course' => SITEID,
        'section' => 1,
        'visible' => 1,
        'cmidnumber' => 'site-accessibility',
        'name' => '{mlang en}Accessibility statement{mlang}{mlang fr}Déclaration d\'accessibilité{mlang}',
        'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => file_get_unused_draft_itemid()],
        'content' => $statement,
        'contentformat' => FORMAT_HTML,
        'display' => RESOURCELIB_DISPLAY_OPEN,
        'printintro' => 0,
        'printlastmodified' => 1,
    ];
    create_module($moduleinfo, get_site());
    set_config('statementversion', STATEMENT_VERSION, 'theme_educare');
    cli_writeln('Accessibility statement created.');
}

// Display settings: the Accessibility plugin's panel, opened from the theme's Accessibility button in the top bar
// (and on the sign-in page), the user menu or Alt+A, on every page including the sign-in page. The client's features are on, in the panel's order; the plugin's other
// features (alignment, line width, reading guide, read aloud, saturation, focus ring, cursor) are off, and can be
// turned on in Site administration > Plugins > Local plugins > Accessibility > Manage features.
if (get_config('local_accessibility', 'version')
        && (int) get_config('theme_educare', 'displaysettingsversion') < DISPLAY_SETTINGS_VERSION) {
    $features = ['size', 'font', 'lineheight', 'letterspacing', 'wordspacing', 'colour', 'links', 'images', 'motion'];
    \local_accessibility\preferences::sync_features_table();
    $rows = $DB->get_records('local_accessibility_widgets', null, 'sequence, id');
    $order = array_merge($features, array_values(array_diff(array_column($rows, 'name'), $features)));
    $byname = array_column($rows, null, 'name');
    foreach ($order as $i => $name) {
        if (!isset($byname[$name])) {
            continue;
        }
        $row = $byname[$name];
        $enabled = (int) in_array($name, $features, true);
        if ((int) $row->enabled !== $enabled || (int) $row->sequence !== $i + 1) {
            $DB->update_record('local_accessibility_widgets', (object) ['id' => $row->id, 'enabled' => $enabled,
                'sequence' => $i + 1]);
        }
    }
    \cache::make('local_accessibility', 'enabled')->purge();
    // The theme's Accessibility button in the top bar opens the panel, so the plugin's round floating button is off
    // (the plugin still shows it to visitors who are not logged in; the theme hides it where its own button is).
    set_config('launcher', 'menu', 'local_accessibility');

    // The panel's entry and buttons use the statement's words, through Language customisation (Site
    // administration > Language > Language customisation), so the program team can change them there.
    $labels = [
        'en' => [
            'accessibilitysettings' => 'Display settings',
            'closepanel' => 'Close display settings',
            'resetall' => 'Reset to default',
        ],
        'fr_ca' => [
            'accessibilitysettings' => 'Paramètres d\'affichage',
            'closepanel' => 'Fermer les paramètres d\'affichage',
            'resetall' => 'Rétablir les valeurs par défaut',
        ],
    ];
    $strings = get_string_manager();
    foreach ($labels as $lang => $texts) {
        if (!$strings->translation_exists($lang, false)) {
            continue;
        }
        $changes = array_filter($texts,
            fn(string $text, string $id): bool => $strings->get_string($id, 'local_accessibility', null, $lang) !== $text,
            ARRAY_FILTER_USE_BOTH);
        if (!$changes) {
            continue;
        }
        tool_customlang_utils::checkout($lang);
        $componentid = $DB->get_field('tool_customlang_components', 'id', ['name' => 'local_accessibility'], MUST_EXIST);
        foreach ($changes as $id => $text) {
            $DB->set_field('tool_customlang', 'local', $text,
                ['lang' => $lang, 'componentid' => $componentid, 'stringid' => $id]);
            $DB->set_field('tool_customlang', 'modified', 1,
                ['lang' => $lang, 'componentid' => $componentid, 'stringid' => $id]);
            $DB->set_field('tool_customlang', 'timecustomized', time(),
                ['lang' => $lang, 'componentid' => $componentid, 'stringid' => $id]);
        }
        tool_customlang_utils::checkin($lang);
        cli_writeln("Display settings labels set ({$lang}).");
    }
    set_config('displaysettingsversion', DISPLAY_SETTINGS_VERSION, 'theme_educare');
    cli_writeln('Display settings set up: ' . implode(', ', $features) . '.');
}

// The default dashboard: the Program home replaces Moodle's default blocks.
$defaultpage = my_get_page(null, MY_PAGE_PRIVATE);
$defaultblocks = $DB->get_records('block_instances', ['parentcontextid' => context_system::instance()->id,
    'pagetypepattern' => 'my-index', 'subpagepattern' => (string) $defaultpage->id]);
if ($defaultblocks) {
    foreach ($defaultblocks as $instance) {
        blocks_delete_instance($instance);
    }
    my_reset_page_for_all_users(MY_PAGE_PRIVATE, 'my-index');
    cli_writeln('Default dashboard blocks removed; dashboards reset.');
}

// The program course's category.
$categoryname = '{mlang en}BOF Learning Hub program{mlang}{mlang fr}Programme du Centre d\'apprentissage{mlang}';
$categoryid = $DB->get_field('course', 'category', ['shortname' => get_config('theme_educare', 'programcourse')]);
if ($categoryid) {
    $category = core_course_category::get($categoryid, IGNORE_MISSING, true);
    $oldnames = [get_string('defaultcategoryname'), 'Leadership & governance / Leadership et gouvernance'];
    if ($category && in_array($category->name, $oldnames, true)) {
        $category->update(['name' => $categoryname]);
        cli_writeln('Program course category renamed.');
    }
}

theme_reset_all_caches();
purge_all_caches();
cli_writeln('EduCare theme applied.');
