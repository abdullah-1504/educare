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

namespace theme_educare\output;

use context_course;
use html_writer;
use moodle_url;
use stdClass;
use theme_educare\local\artwork;
use theme_educare\local\course_pages;
use theme_educare\local\learning;
use theme_educare\local\module_page;
use theme_educare\local\program;
use theme_educare\local\roles;

/**
 * EduCare core renderer.
 *
 * Adds two page headers, one for the dashboard and one for the course home page, puts the Program home
 * (or a role's figures) at the top of the dashboard's content, and replaces the generated course pattern
 * with EduCare artwork. Every other page uses Boost's header markup with
 * an eyebrow label added above the title.
 * The headers keep everything Boost's header shows: breadcrumbs, the page heading, header actions
 * and extras.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {

    /** @var array|null The dashboard's data, shared by its header and its content in one request. */
    private ?array $dashboard = null;

    /**
     * The page header.
     *
     * @return string HTML
     */
    public function full_header() {
        $pagetype = (string) $this->page->pagetype;
        try {
            if ($pagetype === 'my-index' && isloggedin() && !isguestuser()) {
                return $this->dashboard_header();
            }
            // The course home only: other course pages (participants, for example) share the course-view- page type.
            if (
                str_starts_with($pagetype, 'course-view-') && $this->page->course->id != SITEID &&
                    $this->page->url->compare(new moodle_url('/course/view.php'), URL_MATCH_BASE)
            ) {
                return $this->course_header_hero();
            }
            return $this->page_header();
        } catch (\Throwable $e) {
            // The custom headers are presentation only. If one fails, show Boost's header instead.
            debugging('EduCare header: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return parent::full_header();
    }

    /**
     * The header of every other page: Boost's header with an eyebrow that says where the page belongs.
     *
     * @return string HTML
     */
    protected function page_header(): string {
        $header = $this->header_context();

        // As in core: the welcome message on the site's home page type.
        $homepage = get_home_page();
        $homepagetype = null;
        if ($homepage == HOMEPAGE_MY || $homepage == HOMEPAGE_MYCOURSES) {
            $homepagetype = 'my-index';
        } else if ($homepage == HOMEPAGE_SITE) {
            $homepagetype = 'site-index';
        }
        if ($homepagetype !== null && $this->page->pagetype == $homepagetype) {
            $header->welcomemessage = \core_user::welcome_message();
        }

        // The course's own pages (Grades, Activities, Competencies) are titled by their name, not the course's.
        if ($title = course_pages::title($this->page)) {
            $header->contextheader = $this->context_header(['heading' => s($title)]);
        }

        $header->eyebrow = $this->page_eyebrow();
        return $this->render_from_template('theme_educare/header_page', $header);
    }

    /**
     * A short label above the page title: the activity type and its section, the course's category,
     * the account, site administration, the catalogue or today's date. Empty when it would only repeat
     * the title.
     *
     * @return string HTML-escaped text, or ''.
     */
    protected function page_eyebrow(): string {
        global $USER;

        $page = $this->page;
        $pagetype = (string) $page->pagetype;
        $course = $page->course;
        $label = '';

        if ($page->cm) {
            $cm = $page->cm;
            $place = learning::place($cm);
            // Inside a program module: "Module 2 of 8 · Watch the session" (the module, then the step).
            $label = s(module_page::eyebrow($place['module'])) ?: s(get_string('modulename', $cm->modname));
            $section = \core_courseformat\base::instance($course)->get_section_name($cm->sectionnum);
            if ($section !== '') {
                // The course format returns the name already formatted and escaped.
                $label .= ' · ' . $section;
            }
        } else if (str_starts_with($pagetype, 'course-view-section-') && $page->url->param('id')) {
            // A section's own page: "Module 2 of 8" for a module, otherwise the course's category.
            $section = get_fast_modinfo($course)->get_section_info_by_id((int) $page->url->param('id'));
            $label = $section ? s(module_page::eyebrow($section)) : '';
            $label = $label !== '' ? $label : learning::category_name($course);
        } else if ($course && $course->id != SITEID && $page->context->contextlevel == CONTEXT_COURSE) {
            $label = learning::category_name($course);
        } else if ($page->context->contextlevel == CONTEXT_USER || str_starts_with($pagetype, 'user-')) {
            // Before the admin check: account pages such as Preferences use the admin layout.
            $own = $page->context->contextlevel != CONTEXT_USER || $page->context->instanceid == $USER->id;
            $label = s(get_string($own ? 'youraccount' : 'profile', $own ? 'theme_educare' : 'moodle'));
        } else if ($page->pagelayout === 'admin' || str_starts_with($pagetype, 'admin-')) {
            $label = s(get_string('administrationsite'));
        } else if (str_starts_with($pagetype, 'calendar-')) {
            $label = s(userdate(time(), get_string('strftimedaydate', 'langconfig')));
        } else if (str_starts_with($pagetype, 'course-index') || str_starts_with($pagetype, 'course-search')) {
            $label = s(get_string('catalogue', 'theme_educare'));
        }

        // Never repeat the heading.
        $heading = trim(html_entity_decode(strip_tags((string) $page->heading), ENT_QUOTES));
        if ($label === '' || trim(html_entity_decode(strip_tags($label), ENT_QUOTES)) === $heading) {
            return '';
        }
        return $label;
    }

    /**
     * The template data Boost's header uses, so the EduCare headers keep all of it.
     *
     * Mirrors {@see \core\output\core_renderer::full_header()}.
     *
     * @return stdClass
     */
    protected function header_context(): stdClass {
        if (
            $this->page->include_region_main_settings_in_header_actions() &&
                !$this->page->blocks->is_block_present('settings')
        ) {
            $this->page->add_header_action(html_writer::div(
                $this->region_main_settings_menu(),
                'd-print-none',
                ['id' => 'region-main-settings-menu']
            ));
        }

        $header = new stdClass();
        $header->settingsmenu = $this->context_header_settings_menu();
        $header->contextheader = $this->context_header();
        $header->hasnavbar = empty($this->page->layout_options['nonavbar']);
        $header->navbar = $this->navbar();
        $header->pageheadingbutton = $this->page_heading_button();
        $header->courseheader = $this->course_header();
        $header->headeractions = $this->page->get_header_actions();
        $header->headerextras = $this->page->get_header_extras();
        return $header;
    }

    /**
     * What the dashboard shows the current user, worked out once per request.
     *
     * - 'staff': everyone who works on the courses rather than taking them, with their role's view;
     * - 'program': a learner enrolled in the program course, with the Program home;
     * - 'learner': any other learner, with their courses and the course to continue.
     *
     * @return array ['kind' => string, 'role' => string, 'data' => array]
     */
    protected function dashboard_data(): array {
        global $USER;
        if ($this->dashboard !== null) {
            return $this->dashboard;
        }
        $role = roles::primary($USER->id);
        if ($role !== '' && $role !== 'learner') {
            $this->dashboard = ['kind' => 'staff', 'role' => $role, 'data' => roles::dashboard($role, $USER->id)];
        } else if (($course = learning::program_course()) &&
                is_enrolled(context_course::instance($course->id), $USER->id, '', true)) {
            $this->dashboard = ['kind' => 'program', 'role' => $role, 'data' => program::home($course, $USER->id)];
        } else {
            $this->dashboard = ['kind' => 'learner', 'role' => $role, 'data' => learning::dashboard($USER->id)];
        }
        return $this->dashboard;
    }

    /**
     * The dashboard header: a welcome, then the next step (Program home), the course to continue or the role
     * card. The figures follow in the content (see {@see self::dashboard_content()}).
     *
     * @return string HTML
     */
    protected function dashboard_header(): string {
        global $USER;

        $header = $this->header_context();
        $header->heading = get_string('welcomeback', 'theme_educare', format_string($USER->firstname));
        $dashboard = $this->dashboard_data();
        $data = $dashboard['data'];
        if ($dashboard['role'] !== '') {
            $header->rolelabel = roles::label($dashboard['role']);
        }

        if ($dashboard['kind'] === 'staff') {
            $header->lede = $data['lede'];
            $header->rolecard = $data['card'];
        } else if ($dashboard['kind'] === 'program') {
            if ($data['complete']) {
                $header->lede = get_string('programcomplete', 'theme_educare');
                $header->reviewurl = $data['courseurl'];
            } else if ($data['currentmodule'] !== null) {
                $header->lede = get_string('programlede', 'theme_educare',
                    (object) ['current' => $data['currentmodule'], 'total' => $data['moduletotal']]);
            }
            $header->nextstep = $data['next'];
        } else {
            $header->continue = $data['continue'];
            if ($data['stats']['courses'] > 0) {
                $header->lede = get_string($data['stats']['tracked'] ? 'dashboardlede' : 'dashboardledeuntracked',
                    'theme_educare');
            } else {
                $header->lede = get_string('nocourses', 'theme_educare');
                if (has_capability('moodle/course:browse', \context_system::instance())) {
                    $header->browseurl = (new moodle_url('/course/index.php'))->out(false);
                }
            }
        }

        return $this->render_from_template('theme_educare/header_dashboard', $header);
    }

    /**
     * The dashboard's content region: the Program home or the figures come first, then any blocks.
     *
     * The sections go here rather than in the header so they sit inside the page's main landmark.
     *
     * @param string $regionname
     * @return string HTML
     */
    public function custom_block_region($regionname) {
        $html = '';
        if ($regionname === 'content' && $this->page->pagetype === 'my-index' && isloggedin() && !isguestuser()) {
            try {
                $html = $this->dashboard_content();
            } catch (\Throwable $e) {
                // Presentation only: if it fails, the dashboard shows its blocks as usual.
                debugging('EduCare dashboard: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        return $html . parent::custom_block_region($regionname);
    }

    /**
     * The Program home, or the figures of a role or of a learner's courses.
     *
     * @return string HTML
     */
    protected function dashboard_content(): string {
        $dashboard = $this->dashboard_data();
        $data = $dashboard['data'];
        if ($dashboard['kind'] === 'program') {
            return $this->render_from_template('theme_educare/program_home', $data);
        }

        if ($dashboard['kind'] === 'staff') {
            $stats = $data['stats'];
        } else {
            $stats = [];
            $figures = $data['stats'];
            if ($figures['courses'] > 0) {
                $stats[] = ['value' => $figures['courses'], 'label' => get_string('statcourses', 'theme_educare')];
                if ($figures['tracked']) {
                    $stats[] = ['value' => $figures['inprogress'], 'label' => get_string('statinprogress', 'theme_educare')];
                    $stats[] = ['value' => $figures['completed'], 'label' => get_string('statcompleted', 'theme_educare')];
                    $stats[] = ['value' => $figures['activitiesdone'],
                        'label' => get_string('statactivities', 'theme_educare')];
                }
            }
        }
        if (!$stats) {
            return '';
        }
        return html_writer::div($this->render_from_template('theme_educare/glance', [
            'heading' => get_string($dashboard['kind'] === 'staff' ? 'glancestaff' : 'glance', 'theme_educare'),
            'stats' => $stats,
            'privacynote' => $dashboard['kind'] !== 'staff',
        ]), 'edu-home');
    }

    /**
     * The course home page header: artwork, summary, outline and the learner's progress.
     *
     * @return string HTML
     */
    protected function course_header_hero(): string {
        global $USER;

        $course = $this->page->course;
        $context = context_course::instance($course->id);
        $header = $this->header_context();

        $summary = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $context->id, 'course', 'summary', null);
        $header->summary = trim(strip_tags($summary)) === '' ? '' :
            format_text($summary, $course->summaryformat, ['context' => $context, 'overflowdiv' => false]);
        $header->category = learning::category_name($course);

        $outline = learning::outline($course, $USER->id);
        $header->outline = [];
        if ($outline['sections']) {
            $header->outline[] = get_string('outlinesections', 'theme_educare', $outline['sections']);
        }
        if ($outline['activities']) {
            $header->outline[] = get_string('outlineactivities', 'theme_educare', $outline['activities']);
        }
        $header->hasoutline = !empty($header->outline);

        $progress = isloggedin() && !isguestuser() ? learning::progress($course, $USER->id) : null;
        if ($progress !== null) {
            $card = learning::course_card($course, $progress, $USER->id);
            $header->progress = [
                'percent' => $card['percent'],
                'done' => $card['done'],
                'total' => $card['total'],
                'complete' => $card['complete'],
                'started' => $card['started'],
                'next' => $card['next'] ?? null,
                'progresstext' => $card['progresstext'],
                // The ring is drawn with a stroke dash: 100 units long, so the dash is the percentage.
                'dash' => $card['percent'] . ' 100',
            ];
        }

        // The person's role here, and for everyone not taking the course, what their permissions allow.
        if (isloggedin() && !isguestuser()) {
            $role = roles::in_course($context, $USER->id);
            if ($role !== '') {
                $header->rolelabel = roles::label($role);
            }
            if ($progress === null && $role !== 'learner') {
                $header->access = roles::abilities($context, $USER->id);
            }
        }
        $header->hasoutline = !empty($header->outline) || !empty($header->rolelabel);
        $header->sidecard = !empty($header->progress) || !empty($header->access);

        return $this->render_from_template('theme_educare/header_course', $header);
    }

    /**
     * The one-click language switch of the top bar: "FR" or "EN".
     *
     * @return string HTML, or '' when the language menu is off.
     */
    public function language_toggle(): string {
        return $this->render_language_toggle(false);
    }

    /**
     * The language switch with the language's full name, for the footer and the login page.
     *
     * @return string HTML, or '' when the language menu is off.
     */
    public function language_toggle_full(): string {
        return $this->render_language_toggle(true);
    }

    /**
     * Renders core's language menu as a single link to the other language.
     *
     * The data is core's ({@see \core\output\language_menu}), so the menu follows the site's language settings.
     * With more than two languages, Boost's dropdown is rendered instead.
     *
     * @param bool $full Show the language's full name instead of its two-letter code.
     * @return string HTML
     */
    protected function render_language_toggle(bool $full): string {
        $data = (new \core\output\language_menu($this->page))->export_for_template($this);
        if (empty($data['items'])) {
            return '';
        }
        if (count($data['items']) !== 2) {
            return $this->render_from_template('theme_boost/language_menu', $data);
        }
        $target = null;
        foreach ($data['items'] as $item) {
            if (empty($item['isactive'])) {
                $target = $item;
            }
        }
        $lang = $target ? (string) $target['url']->get_param('lang') : '';
        if ($lang === '') {
            return '';
        }
        // The language's own name, in that language and without its region: "Français", "English".
        $name = get_string_manager()->get_string('thislanguage', 'langconfig', null, $lang);
        $name = trim(preg_replace('/\s*\(.*\)$/u', '', $name));
        $htmllang = get_html_lang_attribute_value($lang);
        return $this->render_from_template('theme_educare/language_toggle', [
            'url' => $target['url']->out(false),
            'lang' => $htmllang,
            'code' => strtoupper(substr($lang, 0, 2)),
            'name' => $name,
            'full' => $full,
        ]);
    }

    /**
     * The Accessibility button of the top bar and the login page. It opens the Accessibility plugin's panel
     * (local_accessibility), which the plugin adds at the foot of every page it runs on; the plugin's own script
     * opens it from any link to #local-accessibility-panel and keeps its aria-expanded in step.
     *
     * @return string HTML, or '' where the plugin adds no panel (not installed, no feature on, or a
     *     popup/embedded page).
     */
    public function accessibility_toggle(): string {
        if (!class_exists(\local_accessibility\hook_callbacks::class)
                || \local_accessibility\hook_callbacks::is_suppressed($this->page)
                || !\local_accessibility\preferences::enabled_ids()) {
            return '';
        }
        return $this->render_from_template('theme_educare/accessibility_toggle', []);
    }

    /**
     * The Accessibility plugin's panel (rendered by the plugin's footer hook), with the line under its settings
     * saying where they are kept: in the person's account, or in a cookie on this device for visitors who are not
     * logged in. The template is the theme's override of local_accessibility/panel.
     *
     * @param \local_accessibility\output\panel $panel
     * @return string HTML
     */
    public function render_panel(\local_accessibility\output\panel $panel): string {
        $data = $panel->export_for_template($this);
        $data['savednote'] = get_string(\local_accessibility\preferences::uses_cookie() ? 'a11ysaveddevice' : 'a11ysavedaccount',
            'theme_educare');
        return $this->render_from_template('local_accessibility/panel', $data);
    }

    /**
     * The address of the accessibility statement: a Page on the site front page with the idnumber
     * site-accessibility (created by scripts/apply-theme.php, editable in Moodle).
     *
     * @return string URL, or '' when there is no such page.
     */
    public function accessibility_statement_url(): string {
        global $DB;
        $cmid = $DB->get_field('course_modules', 'id', ['course' => SITEID, 'idnumber' => 'site-accessibility']);
        return $cmid ? (new moodle_url('/mod/page/view.php', ['id' => $cmid]))->out(false) : '';
    }

    /**
     * The "About the program" link of the login page: the theme setting, or the site front page.
     *
     * @return string URL
     */
    public function about_program_url(): string {
        $url = trim((string) get_config('theme_educare', 'abouturl'));
        return $url !== '' ? $url : (new moodle_url('/', ['redirect' => 0]))->out(false);
    }

    /**
     * Core's contact-support form, linked from the login page.
     *
     * @return string URL
     */
    public function support_form_url(): string {
        return (new moodle_url('/user/contactsitesupport.php'))->out(false);
    }

    /**
     * Generated artwork for courses without an image.
     *
     * @param int $id Course id.
     * @return string Data URI.
     */
    public function get_generated_image_for_id($id) {
        return artwork::data_uri((int) $id);
    }

    /**
     * Generated artwork as SVG, served for course and group images.
     *
     * @param int $id Course or group id.
     * @return string SVG.
     */
    public function get_generated_svg_for_id(int $id): string {
        return artwork::svg($id);
    }

    /**
     * The main colour of the generated artwork.
     *
     * @param int $id Course id.
     * @return string Hex colour.
     */
    public function get_generated_color_for_id($id) {
        return artwork::colour((int) $id);
    }
}
