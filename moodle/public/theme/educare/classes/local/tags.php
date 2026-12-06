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

use core_tag_tag;
use core_text;
use stdClass;

/**
 * The program's tags: each activity's capability and level, tagged "capability: Planning" and "tier: Foundations"
 * (scripts/build-program.php). The one place that reads them, for the chips, Explore by topic and the cohort
 * report.
 *
 * A tag value is known by its slug ("planning", "all_levels"). Its label is the theme's string
 * tag{kind}_{slug} in the person's language, or the tag's own text when the program team adds a value the theme
 * has no string for. Moodle's tag names stay in English.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tags {

    /** The tag kinds, in display order. "tier" is shown as "Level". */
    public const KINDS = ['capability', 'tier'];

    /**
     * Each activity's capability and level, from one query.
     *
     * @param int[] $cmids
     * @return array [cmid => [kind => ['slug' => string, 'value' => string]]], for the activities with such tags.
     *     The first tag of each kind counts.
     */
    public static function for_cms(array $cmids): array {
        if (!$cmids) {
            return [];
        }
        $found = [];
        foreach (core_tag_tag::get_items_tags('core', 'course_modules', array_values($cmids)) as $cmid => $cmtags) {
            foreach ($cmtags as $tag) {
                $parsed = self::parse($tag->get_display_name(false));
                if ($parsed && !isset($found[$cmid][$parsed['kind']])) {
                    $found[$cmid][$parsed['kind']] = ['slug' => $parsed['slug'], 'value' => $parsed['value']];
                }
            }
        }
        return $found;
    }

    /**
     * The values used in a course, in course order, with their labels: the filters' choices.
     *
     * @param stdClass $course
     * @return array [kind => [slug => label]]
     */
    public static function values(stdClass $course): array {
        static $cache = [];
        if (isset($cache[$course->id])) {
            return $cache[$course->id];
        }
        $cms = learning::cms_in_order(get_fast_modinfo($course));
        $values = array_fill_keys(self::KINDS, []);
        foreach (self::for_cms(array_keys($cms)) as $kinds) {
            foreach ($kinds as $kind => $tag) {
                $values[$kind][$tag['slug']] ??= self::label($kind, $tag['slug'], $tag['value']);
            }
        }
        return $cache[$course->id] = $values;
    }

    /**
     * A value's label in the person's language.
     *
     * @param string $kind One of KINDS.
     * @param string $slug
     * @param string $fallback The tag's own text, for a value the theme has no string for.
     * @return string
     */
    public static function label(string $kind, string $slug, string $fallback = ''): string {
        $identifier = "tag{$kind}_{$slug}";
        if (get_string_manager()->string_exists($identifier, 'theme_educare')) {
            return get_string($identifier, 'theme_educare');
        }
        return $fallback !== '' ? $fallback : $slug;
    }

    /**
     * A chip: "Capability: Planning".
     *
     * @param string $kind One of KINDS.
     * @param string $slug
     * @param string $fallback The tag's own text.
     * @return array ['kind', 'slug', 'text']
     */
    public static function chip(string $kind, string $slug, string $fallback = ''): array {
        return [
            'kind' => $kind,
            'slug' => $slug,
            'text' => get_string('tagchip', 'theme_educare', (object) [
                'kind' => get_string('tag' . $kind, 'theme_educare'),
                'value' => self::label($kind, $slug, $fallback),
            ]),
        ];
    }

    /**
     * A tag's kind and value: "capability: Planning" is ['capability', 'planning', 'Planning'].
     *
     * @param string $name The tag's name.
     * @return array|null ['kind', 'slug', 'value'], or null for any other tag.
     */
    public static function parse(string $name): ?array {
        foreach (self::KINDS as $kind) {
            if (str_starts_with(core_text::strtolower($name), $kind . ':')) {
                $value = trim(substr($name, strlen($kind) + 1));
                $slug = trim(preg_replace('/[^a-z0-9]+/', '_', core_text::strtolower($value)), '_');
                return $slug === '' ? null : ['kind' => $kind, 'slug' => $slug, 'value' => $value];
            }
        }
        return null;
    }
}
