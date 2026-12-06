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

use moodle_page;
use moodle_url;

/**
 * The program course's own pages beside its content: Grades, Activities, Competencies, Participants, Settings and
 * the rest of the course's navigation. They read like the theme's other course pages (the cohort report, Explore
 * by topic): no course index, and the page's own name as the title, under the program's eyebrow.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_pages {

    /**
     * Whether a page is one of them: in a course in the Learning Hub modules format, in the course's own context
     * (not an activity's), and not the course page or a section's page, which keep the course index.
     *
     * @param moodle_page $page
     * @return bool
     */
    public static function applies(moodle_page $page): bool {
        if (empty($page->course->id) || $page->course->id == SITEID || $page->course->format !== 'educare'
                || $page->cm || $page->context->contextlevel != CONTEXT_COURSE) {
            return false;
        }
        // By address: Participants and other course pages share the course page's "course-view-" page type.
        foreach (['/course/view.php', '/course/section.php'] as $path) {
            if ($page->has_set_url() && $page->url->compare(new moodle_url($path), URL_MATCH_BASE)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Sets the page up before its layout reads it: the course index is left out.
     *
     * @param moodle_page $page
     */
    public static function prepare(moodle_page $page): void {
        if (self::applies($page)) {
            $page->set_show_course_index(false);
        }
    }

    /**
     * The page's own name: the course navigation's current tab ("Grades", "Activities", "Competencies"), or the
     * item under "More". Only for a page whose heading is the course's name ("Course: …" on Competencies), Moodle's
     * default for these pages: one with a title of its own (the cohort report) keeps it. Null otherwise, and the page keeps its heading.
     *
     * @param moodle_page $page
     * @return string|null Plain text.
     */
    public static function title(moodle_page $page): ?string {
        if (!self::applies($page) || !$page->has_secondary_navigation()
                || !str_contains((string) $page->heading, format_string($page->course->fullname))) {
            return null;
        }
        $node = $page->secondarynav->find_active_node();
        if (!$node || $node->key === 'coursehome') {
            return null;
        }
        $text = trim(html_entity_decode(strip_tags((string) $node->get_content()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $text !== '' ? $text : null;
    }
}
