<?php
// Runs inside the webserver container after the demo database is loaded (setup.sh pipes it to php),
// once admin/cli/upgrade.php has installed the EduCare theme plugin (moodle/public/theme/educare) and
// scripts/build-program.php has built the program course.
//  - makes EduCare the site theme and sets the Learning Hub's name, languages and theme settings;
//  - stores the placeholder logo mark in Moodle's own logo settings (Appearance > Logos), unless the site
//    already has a logo, so the client replaces it there;
//  - creates the draft accessibility statement, a Page on the site front page that the footer links to;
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
$sitenames = ['fullname' => 'Black Opportunity Fund Learning Hub', 'shortname' => 'BOF Learning Hub'];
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

// The draft accessibility statement: a Page on the front page, found by its idnumber. Created once, so edits
// made in Moodle are kept.
if (!$DB->record_exists('course_modules', ['course' => SITEID, 'idnumber' => 'site-accessibility'])) {
    $statement = <<<'HTML'
{mlang en}<p><strong>Draft for review by the Black Opportunity Fund.</strong></p>
<h2>Our commitment</h2>
<p>The Learning Hub aims to meet the Web Content Accessibility Guidelines (WCAG) 2.2 at level AA and EN 301 549,
in English and French.</p>
<h2>What we know is not yet accessible</h2>
<ul>
<li>Some wide tables, such as the full gradebook, need horizontal scrolling at 400% zoom.</li>
<li>Certificates are issued as PDF files whose accessibility has not been verified. The same information is
available as a web page.</li>
<li>Session recordings, captions and transcripts are added as the provider delivers them.</li>
</ul>
<h2>Alternative formats and help</h2>
<p>To ask for a document in another format, or to report a barrier, message the program coordinator from the
Learning Hub, or contact support Monday to Friday, 9 a.m. to 5 p.m. ET, in English or French. We reply within
one business day.</p>{mlang}{mlang fr}<p><strong>Ébauche à faire approuver par le Black Opportunity Fund.</strong></p>
<h2>Notre engagement</h2>
<p>Le Centre d'apprentissage vise la conformité aux Règles pour l'accessibilité des contenus Web (WCAG) 2.2,
niveau AA, et à la norme EN 301 549, en français et en anglais.</p>
<h2>Ce qui n'est pas encore accessible</h2>
<ul>
<li>Certains tableaux larges, comme le carnet de notes complet, demandent un défilement horizontal à un zoom
de 400 %.</li>
<li>Les certificats sont des fichiers PDF dont l'accessibilité n'a pas été vérifiée. Les mêmes renseignements
sont offerts dans une page Web.</li>
<li>Les enregistrements des séances, les sous-titres et les transcriptions sont ajoutés à mesure que le
fournisseur les livre.</li>
</ul>
<h2>Autres formats et aide</h2>
<p>Pour demander un document dans un autre format ou signaler un obstacle, écrivez à la coordonnatrice ou au
coordonnateur du programme à partir du Centre d'apprentissage, ou communiquez avec le soutien du lundi au
vendredi, de 9 h à 17 h (HE), en français ou en anglais. Nous répondons en un jour ouvrable.</p>{mlang}
HTML;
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
    cli_writeln('Accessibility statement created (draft).');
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
