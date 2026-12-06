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

namespace format_educare\output\courseformat;

use renderer_base;
use section_info;
use theme_educare\local\module_page;
use theme_educare\local\module_shell;

/**
 * The course content. A module's own page shows the module page outside editing mode, and so does a module
 * that is not open yet (core's restricted-section page uses this class too); every other page (the course page,
 * other sections, editing mode) is Topics' content.
 *
 * @package   format_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content extends \format_topics\output\courseformat\content {

    /**
     * The module this page shows, or null for every other page.
     *
     * @return section_info|null
     */
    protected function module_section(): ?section_info {
        $sectionid = $this->format->get_sectionid();
        if (!$sectionid || $this->format->show_editor()) {
            return null;
        }
        $section = $this->format->get_modinfo()->get_section_info_by_id($sectionid);
        return $section && (module_page::applies($section) || module_shell::is_locked($section)) ? $section : null;
    }

    /**
     * The template: the theme's module page for a module, otherwise core's.
     *
     * @param renderer_base $renderer
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return $this->module_section() ? 'theme_educare/module_page' : parent::get_template_name($renderer);
    }

    /**
     * The template data.
     *
     * @param renderer_base $output
     * @return \stdClass|array
     */
    public function export_for_template(renderer_base $output) {
        $section = $this->module_section();
        if (!$section) {
            return parent::export_for_template($output);
        }
        return module_page::data($this->format, $section, $output);
    }
}
