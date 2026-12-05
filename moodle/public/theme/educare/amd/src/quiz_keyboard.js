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
 * Lets the keyboard leave an unanswered multiple-choice question.
 *
 * Before an answer is chosen, the checked radio of the group is the hidden "Clear my choice" one, so it is the
 * group's Tab stop, and core (qtype_multichoice/clearchoice) sends its focus back to the first answer. Tabbing
 * forward from an answer then lands on it again and again. This catches that focus first: coming from the
 * question's own answers it moves on to the next control after them; coming from anywhere else it goes to the
 * first answer, as core does.
 *
 * Written as a plain AMD module, so amd/build/quiz_keyboard.min.js is a copy of this file until the theme is
 * built with `grunt amd`.
 *
 * @module     theme_educare/quiz_keyboard
 * @copyright  2026 EduCare
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    var CLEAR = '.qtype_multichoice_clearchoice input[type="radio"]';
    var FOCUSABLE = 'a[href], button, input:not([type="hidden"]), select, textarea, [tabindex]';

    /**
     * The first control after the element, in page order, that the keyboard can reach.
     *
     * @param {HTMLElement} after
     * @param {string} group The radio group to skip.
     * @returns {HTMLElement|null}
     */
    var nextControl = function(after, group) {
        var all = document.querySelectorAll(FOCUSABLE);
        for (var i = 0; i < all.length; i++) {
            var el = all[i];
            if (!(after.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING) ||
                    el.disabled || el.tabIndex < 0 || el.name === group || !el.getClientRects().length) {
                continue;
            }
            return el;
        }
        return null;
    };

    return {
        /**
         * Starts listening.
         */
        init: function() {
            document.addEventListener('focus', function(e) {
                var radio = e.target;
                if (!radio.matches || !radio.matches(CLEAR)) {
                    return;
                }
                var answers = radio.closest('.ablock');
                var from = e.relatedTarget;
                if (!answers || !from || !answers.contains(from)) {
                    // Entering the question: core sends the focus to the first answer.
                    return;
                }
                // Leaving the question forwards: core's handler would send it back, so it does not see this.
                e.stopPropagation();
                var next = nextControl(radio.closest('.qtype_multichoice_clearchoice'), radio.name);
                if (next) {
                    next.focus();
                }
            }, true);
        }
    };
});
