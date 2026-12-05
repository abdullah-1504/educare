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
 * The Program home's "Message the coordinator" form: sends the message through Moodle's own messaging web
 * service, so it arrives in the coordinator's Moodle messages. Without JavaScript the form opens the
 * conversation in Moodle's messaging page instead.
 *
 * Written as a plain AMD module, so amd/build/coordinator_message.min.js is a copy of this file until the
 * theme is built with `grunt amd`.
 *
 * @module     theme_educare/coordinator_message
 * @copyright  2026 EduCare
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/str'], function(Ajax, Str) {

    /** @var {number} Moodle's FORMAT_MOODLE: plain text with automatic line breaks. */
    var FORMAT_MOODLE = 0;

    return {
        /**
         * Sends the form's message without leaving the page, and reports the result in its status region.
         *
         * @param {string} selector The form.
         */
        init: function(selector) {
            var form = document.querySelector(selector);
            if (!form) {
                return;
            }
            var text = form.querySelector('textarea');
            var button = form.querySelector('[type="submit"]');
            var status = form.querySelector('[role="status"]');

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var message = text.value.trim();
                if (message === '') {
                    text.focus();
                    return;
                }
                button.disabled = true;
                status.textContent = '';

                Ajax.call([{
                    methodname: 'core_message_send_instant_messages',
                    args: {messages: [{
                        touserid: parseInt(form.dataset.touserid, 10),
                        text: message,
                        textformat: FORMAT_MOODLE
                    }]}
                }])[0].then(function(results) {
                    var result = results[0];
                    if (!result || result.msgid < 0 || result.errormessage) {
                        throw new Error(result && result.errormessage ? result.errormessage : '');
                    }
                    text.value = '';
                    return Str.get_string('messagesent', 'theme_educare');
                }).catch(function(error) {
                    // Keep the text, so nothing is lost; say why when Moodle gave a reason.
                    if (error && error.message) {
                        return error.message;
                    }
                    return Str.get_string('messageerror', 'theme_educare');
                }).then(function(note) {
                    status.textContent = note;
                    button.disabled = false;
                    return note;
                });
            });
        }
    };
});
