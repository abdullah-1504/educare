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

/**
 * Keeps the side drawers (the course index and the block drawer) above the page footer.
 *
 * On wide screens Boost fixes the drawers beside the content and lets them reach the bottom of the window. The
 * Learning Hub's footer is part of the page, so at the end of a page a drawer would run under it. This caps each
 * open drawer's height at the footer's top edge, whenever the page scrolls, resizes or a drawer opens or closes.
 * On small screens a drawer is an overlay above the whole page, and is left alone.
 *
 * Written as a plain AMD module, so amd/build/drawer_bounds.min.js is a copy of this file until the theme is
 * built with `grunt amd`.
 *
 * @module     theme_educare/drawer_bounds
 * @copyright  2026 EduCare
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    /** @var {number} GAP The space kept between a drawer and the footer, in pixels. */
    var GAP = 16;

    /** @var {string} WIDE Where the drawers sit beside the content (Bootstrap's lg breakpoint). */
    var WIDE = '(min-width: 992px)';

    /** @var {string} DRAWERS The side drawers. */
    var DRAWERS = '.drawer.drawer-left, .drawer.drawer-right';

    var queued = false;

    /**
     * Sets each drawer's maximum height so that it ends above the footer.
     */
    var update = function() {
        queued = false;
        var footer = document.getElementById('page-footer');
        var wide = window.matchMedia(WIDE).matches;
        var limit = footer ? footer.getBoundingClientRect().top - GAP : Infinity;

        document.querySelectorAll(DRAWERS).forEach(function(drawer) {
            // Measure the drawer as the theme's CSS sizes it, then cap it only if it would reach the footer.
            drawer.style.maxHeight = '';
            if (!wide || window.getComputedStyle(drawer).position !== 'fixed') {
                return;
            }
            var box = drawer.getBoundingClientRect();
            if (box.bottom > limit) {
                drawer.style.maxHeight = Math.max(0, Math.floor(limit - box.top)) + 'px';
            }
        });
    };

    /**
     * Updates once per animation frame, however many events arrive.
     */
    var schedule = function() {
        if (!queued) {
            queued = true;
            window.requestAnimationFrame(update);
        }
    };

    return {
        /**
         * Starts keeping the drawers above the footer. Does nothing on a page without drawers.
         */
        init: function() {
            var drawers = document.querySelectorAll(DRAWERS);
            if (!drawers.length) {
                return;
            }
            window.addEventListener('scroll', schedule, {passive: true});
            window.addEventListener('resize', schedule);
            if (window.ResizeObserver) {
                // The page grows or shrinks, for example when a course section is expanded.
                new window.ResizeObserver(schedule).observe(document.body);
            }
            // A drawer opens or closes: the classes on the drawers and on the page change.
            var observer = new window.MutationObserver(schedule);
            var page = document.getElementById('page');
            if (page) {
                observer.observe(page, {attributes: true, attributeFilter: ['class']});
            }
            drawers.forEach(function(drawer) {
                observer.observe(drawer, {attributes: true, attributeFilter: ['class']});
            });
            schedule();
        }
    };
});
