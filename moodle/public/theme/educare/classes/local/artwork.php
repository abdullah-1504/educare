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

/**
 * Generated course artwork in the EduCare palette.
 *
 * Replaces Moodle's geometric pattern for courses without an uploaded image. Each course gets a calm
 * landscape of arcs and a sun, chosen from six palettes. The same id always gives the same picture.
 * The artwork is decorative: wherever it appears, the course name is given as text.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class artwork {

    /** @var array[] Palettes: gradient start and end, two hill colours, the sun, and the contour lines. */
    private const PALETTES = [
        ['#1f5a52', '#0f302c', '#2b7064', '#8fb3a0', '#e9a23b', '#cfe3dc'],
        ['#d2734f', '#a84e30', '#e89b75', '#f2d9c4', '#f6c76e', '#fbe6d6'],
        ['#f1e6d4', '#e4d3b8', '#1f5a52', '#8fb3a0', '#c2603d', '#1f5a52'],
        ['#23484f', '#132a2f', '#2f5f66', '#c2603d', '#f2b552', '#a9c4c8'],
        ['#b7cdbf', '#8fb3a0', '#1f5a52', '#f1e6d4', '#e9a23b', '#ffffff'],
        ['#f2bc5e', '#e29a35', '#c2603d', '#1f5a52', '#fbefd8', '#ffffff'],
    ];

    /** @var int Artwork width, in SVG units. */
    private const WIDTH = 800;

    /** @var int Artwork height, in SVG units. */
    private const HEIGHT = 400;

    /**
     * The main colour of the artwork for an id, for places that need a plain colour.
     *
     * @param int $id Course or group id.
     * @return string Hex colour.
     */
    public static function colour(int $id): string {
        return self::PALETTES[$id % count(self::PALETTES)][0];
    }

    /**
     * The artwork as an SVG document.
     *
     * @param int $id Course or group id.
     * @return string
     */
    public static function svg(int $id): string {
        [$from, $to, $hill1, $hill2, $sun, $line] = self::PALETTES[$id % count(self::PALETTES)];
        $seed = crc32('educare-' . $id);
        $pick = function (int $min, int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
            return $min + ($seed % ($max - $min + 1));
        };

        $w = self::WIDTH;
        $h = self::HEIGHT;
        $angle = $pick(0, 1) ? 'x1="0" y1="0" x2="1" y2="1"' : 'x1="1" y1="0" x2="0" y2="1"';
        $sunx = $pick(140, 660);
        $suny = $pick(90, 170);
        $sunr = $pick(46, 72);
        $ringx = $pick(0, 1) ? $pick(40, 220) : $pick(580, 760);
        $ringy = $pick(60, 200);

        $rings = '';
        for ($i = 1; $i <= 7; $i++) {
            $rings .= '<circle cx="' . $ringx . '" cy="' . $ringy . '" r="' . (34 * $i) . '"/>';
        }

        $hill1x = $pick(120, 380);
        $hill2x = $pick(420, 700);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" '
            . 'preserveAspectRatio="xMidYMid slice" width="' . $w . '" height="' . $h . '">'
            . '<defs><linearGradient id="g" ' . $angle . '>'
            . '<stop offset="0" stop-color="' . $from . '"/><stop offset="1" stop-color="' . $to . '"/>'
            . '</linearGradient></defs>'
            . '<rect width="' . $w . '" height="' . $h . '" fill="url(#g)"/>'
            . '<g fill="none" stroke="' . $line . '" stroke-opacity=".22" stroke-width="1.5">' . $rings . '</g>'
            . '<circle cx="' . $sunx . '" cy="' . $suny . '" r="' . $sunr . '" fill="' . $sun . '"/>'
            . '<ellipse cx="' . $hill2x . '" cy="' . ($h + 150) . '" rx="420" ry="300" fill="' . $hill2 . '" '
            . 'fill-opacity=".9"/>'
            . '<ellipse cx="' . $hill1x . '" cy="' . ($h + 190) . '" rx="460" ry="300" fill="' . $hill1 . '"/>'
            . '</svg>';
    }

    /**
     * The artwork as a data URI, for CSS backgrounds and image sources.
     *
     * @param int $id Course or group id.
     * @return string
     */
    public static function data_uri(int $id): string {
        return 'data:image/svg+xml;base64,' . base64_encode(self::svg($id));
    }
}
