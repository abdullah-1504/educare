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
 * "Save and leave" during a quiz attempt: saves the page's answers, then returns to the quiz page.
 *
 * The answers are posted to the attempt form's own address, as core's buttons do, but without "next",
 * "previous" or "finish", so the attempt stays where it is. Without the form (the summary page) or without
 * fetch, the button is the plain link to the quiz page that the template renders.
 *
 * Written as a plain AMD module, so amd/build/quiz_save_leave.min.js is a copy of this file until the theme is
 * built with `grunt amd`.
 *
 * @module     theme_educare/quiz_save_leave
 * @copyright  2026 EduCare
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core_form/changechecker'], function(ChangeChecker) {

    return {
        /**
         * Makes "Save and leave" save first.
         */
        init: function() {
            var link = document.querySelector('[data-edu-saveleave]');
            var form = document.getElementById('responseform');
            if (!link || !form || !window.fetch || !window.FormData) {
                return;
            }
            var status = link.parentNode.querySelector('[role="status"]');
            var busy = false;

            link.addEventListener('click', function(e) {
                e.preventDefault();
                if (busy) {
                    return;
                }
                busy = true;
                link.setAttribute('aria-disabled', 'true');
                status.textContent = '';

                window.fetch(form.action, {method: 'POST', body: new FormData(form), credentials: 'same-origin'})
                    .then(function(response) {
                        if (!response.ok) {
                            throw new Error(response.statusText);
                        }
                        // Saved: leaving the page loses nothing, so don't ask.
                        ChangeChecker.resetAllFormDirtyStates();
                        window.location.href = link.href;
                        return response;
                    })
                    .catch(function() {
                        busy = false;
                        link.removeAttribute('aria-disabled');
                        status.textContent = link.dataset.error;
                    });
            });
        }
    };
});
