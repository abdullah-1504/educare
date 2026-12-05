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
 * Generated course artwork in the Learning Hub palette.
 *
 * Replaces Moodle's geometric pattern for courses without an uploaded image. Each course gets a calm
 * landscape of arcs and a sun, chosen from eight palettes. The same id always gives the same picture.
 * The artwork is decorative: wherever it appears, the course name is given as text.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class artwork {

    /**
     * @var array[] Palettes: gradient start and end, two hill colours, the sun, and the contour lines. Eight
     * pastels (aqua, sand, sage, lavender, peach, sky, rose, butter) that sit with the theme's paper, teal and
     * amber tokens in scss/_tokens.scss; the front hill stays in the teal family so every card belongs together.
     */
    private const PALETTES = [
        ['#d7ecee', '#bfe0e3', '#0b5f6b', '#8fc4c9', '#f5c26b', '#0b5f6b'],
        ['#f4ead9', '#e8d8bd', '#084a54', '#c9b08a', '#e0813f', '#8a6a3e'],
        ['#e1ece4', '#c9ddcf', '#2f6b5a', '#9cc2ad', '#f5c26b', '#2f6b5a'],
        ['#e9e5f3', '#d6cfea', '#3f4f7a', '#a9a0cf', '#f5c26b', '#3f4f7a'],
        ['#fbe6d8', '#f5cfb6', '#0b5f6b', '#e9a483', '#b45309', '#a2532c'],
        ['#dde9f5', '#c4d9ee', '#1f4e79', '#94b8dc', '#f5c26b', '#1f4e79'],
        ['#f6e1e3', '#ecc8cd', '#6b2f3f', '#d898a3', '#f5c26b', '#6b2f3f'],
        ['#fbf0cf', '#f5e2a6', '#084a54', '#d9bf6b', '#e0813f', '#7a6420'],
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
