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

use mod_quiz\output\navigation_panel_attempt;
use mod_quiz\output\navigation_panel_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use moodle_url;
use theme_educare\local\learning;

/**
 * The quiz pages as the Learning Hub's "Check your learning": small additions around core's quiz output.
 *
 * Core keeps the questions, the response form, the timer and the navigation buttons; this adds "Save and leave",
 * a line saying what the check is, question-by-question button labels, how many questions are answered and the
 * person's own time. The person's time comes from their own quiz settings (overrides included), so a learner
 * with extra time sees their own total, and no reason, and nothing about anyone else.
 *
 * @package   theme_educare
 * @copyright 2026 EduCare
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_quiz_renderer extends \mod_quiz\output\renderer {

    /** Answer states that mean a question has an answer. */
    protected const ANSWERED = ['answersaved', 'complete', 'correct', 'partiallycorrect', 'incorrect'];

    /**
     * During an attempt (and on its summary), "Save and leave" in place of core's "Back": it saves the page's
     * answers, then returns to the quiz page. Elsewhere, core's "Back".
     *
     * @param moodle_url|string $quizviewurl
     * @return string
     */
    public function during_attempt_tertiary_nav($quizviewurl): string {
        if ($this->page->pagelayout === 'secure' ||
                !in_array($this->page->pagetype, ['mod-quiz-attempt', 'mod-quiz-summary'], true)) {
            return parent::during_attempt_tertiary_nav($quizviewurl);
        }
        $this->page->requires->js_call_amd('theme_educare/quiz_save_leave', 'init');
        return $this->render_from_template('theme_educare/quiz_save_leave',
            ['url' => (new moodle_url($quizviewurl))->out(false)]);
    }

    /**
     * Core's attempt page, with the line that says what the check is above the questions.
     *
     * @param quiz_attempt $attemptobj
     * @param int $page
     * @param \mod_quiz\access_manager $accessmanager
     * @param array $messages
     * @param array $slots
     * @param int $id
     * @param int $nextpage
     * @return string
     */
    public function attempt_page($attemptobj, $page, $accessmanager, $messages, $slots, $id, $nextpage) {
        // Tab can leave a multiple-choice question that has no answer yet (amd/src/quiz_keyboard.js).
        $this->page->requires->js_call_amd('theme_educare/quiz_keyboard', 'init');
        $output = $this->header();
        $output .= $this->during_attempt_tertiary_nav($attemptobj->view_url());
        $output .= $this->check_meta($attemptobj);
        $output .= $this->quiz_notices($messages);
        $output .= $this->countdown_timer($attemptobj, time());
        $output .= $this->attempt_form($attemptobj, $page, $slots, $id, $nextpage);
        $output .= $this->footer();
        return $output;
    }

    /**
     * "Strategic planning · 5 questions · Your answers save automatically".
     *
     * @param quiz_attempt $attemptobj
     * @return string
     */
    protected function check_meta(quiz_attempt $attemptobj): string {
        $cm = get_fast_modinfo($attemptobj->get_course())->get_cm($attemptobj->get_cmid());
        $place = learning::place($cm);
        $count = count(array_filter($attemptobj->get_slots(), fn($slot) => $attemptobj->is_real_question($slot)));
        $items = [];
        if ($place['module'] && $place['module']->section > 0) {
            $items[] = get_section_name($cm->course, $place['module']);
        }
        $items[] = get_string('quizquestions', 'theme_educare', $count);
        $items[] = get_string('quizautosave', 'theme_educare');
        return $this->render_from_template('theme_educare/quiz_meta', ['items' => $items]);
    }

    /**
     * Core's navigation buttons; with one question per page they say "question" rather than "page".
     *
     * @param int $page
     * @param bool $lastpage
     * @param string $navmethod
     * @return string
     */
    protected function attempt_navigation_buttons($page, $lastpage, $navmethod = 'free') {
        $output = parent::attempt_navigation_buttons($page, $lastpage, $navmethod);
        if ((int) ($this->page->activityrecord->questionsperpage ?? 0) !== 1) {
            return $output;
        }
        return str_replace(
            ['value="' . s(get_string('navigateprevious', 'quiz')) . '"', 'value="' . s(get_string('navigatenext', 'quiz')) . '"'],
            ['value="' . s(get_string('previousquestion', 'theme_educare')) . '"',
                'value="' . s(get_string('nextquestion', 'theme_educare')) . '"'],
            $output
        );
    }

    /**
     * Core's navigation panel; during an attempt, with how many questions are answered and the person's time.
     *
     * @param navigation_panel_base $panel
     * @return string
     */
    public function navigation_panel(navigation_panel_base $panel) {
        global $USER;

        $output = parent::navigation_panel($panel);
        if (!$panel instanceof navigation_panel_attempt || empty($this->page->activityrecord->id)) {
            return $output;
        }

        $total = 0;
        $answered = 0;
        foreach ($panel->get_question_buttons() as $button) {
            if ($button->isrealquestion) {
                $total++;
                $answered += in_array($button->stateclass, self::ANSWERED, true) ? 1 : 0;
            }
        }
        // The person's own time limit: their quiz settings with their overrides applied.
        $timelimit = (int) quiz_settings::create($this->page->activityrecord->id, $USER->id)->get_quiz()->timelimit;

        return $output . $this->render_from_template('theme_educare/quiz_time', [
            'answered' => get_string('quizanswered', 'theme_educare', (object) ['done' => $answered, 'total' => $total]),
            'timed' => $timelimit > 0,
            'total' => $timelimit > 0 ? get_string('quiztimetotal', 'theme_educare', format_time($timelimit)) : '',
        ]);
    }
}
