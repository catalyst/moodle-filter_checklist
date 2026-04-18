<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace filter_checklist;

/**
 * checklist filter
 *
 * Documentation: {@link https://moodledev.io/docs/apis/plugintypes/filter}
 *
 * @package    filter_checklist
 * @copyright  2025 Pramith Dayananda <pramith.dayananda@catalyst.net.nz>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text_filter extends \core_filters\text_filter {
    /** @var bool Tracks whether the lazy-loader AMD module has been queued for this page. */
    private static $jsloaded = false;

    /**
     * Apply the checklist filter to text.
     *
     * Replaces `{checklist:Name}` tokens with either a lazy-load placeholder
     * (default) that the filter_checklist/lazy_loader AMD module hydrates via
     * the Fragment API when it scrolls into view, or a fully-rendered checklist
     * block when the `lazyload` plugin setting is disabled.
     *
     * @param string $text Text to be filtered.
     * @param array $options Filter options (unused).
     * @return string Filtered text.
     */
    public function filter($text, array $options = []): string {
        global $CFG, $DB, $USER, $PAGE, $OUTPUT;

        if (stripos($text, '{checklist:') === false) {
            return $text;
        }

        $coursecontext = $this->context ? $this->context->get_course_context(false) : null;
        if (!$coursecontext) {
            return $text;
        }
        $courseid = (int)$coursecontext->instanceid;
        if ($courseid <= 0 || $courseid == SITEID) {
            return $text;
        }
        $course = get_course($courseid);

        $lazyload = (bool)get_config('filter_checklist', 'lazyload');

        // Iterate full matches so we can replace by exact source substring. Other filters
        // (e.g. activitynames) may have already wrapped the captured name in HTML; stripping
        // tags before the DB lookup recovers the intended plain name.
        preg_match_all('/\{checklist:([^{}]+)}/', $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $fulltoken = $match[0];
            $checklistname = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($checklistname === '') {
                continue;
            }

            $checklistinstance = $DB->get_record('checklist', ['name' => $checklistname, 'course' => $courseid]);
            if ($checklistinstance == null) {
                continue;
            }

            $modinfo = get_fast_modinfo($course);
            $cm = null;
            foreach ($modinfo->get_cms() as $modinfo) {
                if ($modinfo->modname == 'checklist' && $modinfo->instance == $checklistinstance->id) {
                    $cm = $modinfo;
                }
            }
            if ($cm == null) {
                continue;
            }

            $context = \context_module::instance($cm->id, IGNORE_MISSING);
            if (!($context instanceof \context_module)) {
                continue;
            }

            if ($lazyload) {
                $output = $OUTPUT->render_from_template('filter_checklist/placeholder', [
                    'cmid' => $cm->id,
                    'contextid' => $context->id,
                    'name' => $checklistname,
                    'viewurl' => (new \core\url('/mod/checklist/view.php', ['id' => $cm->id]))->out(false),
                ]);
            } else {
                require_once($CFG->dirroot . '/mod/checklist/locallib.php');
                $checklistrec = $DB->get_record('checklist', ['id' => $cm->instance], '*', MUST_EXIST);
                $checklist = new \checklist_class($cm->id, $USER->id, $checklistrec, $cm, $course);

                $output = "<div id='filter_checklist'>";
                $output .= $checklist->view(true);
                if (
                    has_capability('mod/checklist:edit', $context)
                        && get_config('filter_checklist', 'edit_checklist_from_filter')
                ) {
                    $editlink = new \core\url('/mod/checklist/edit.php', ['id' => $cm->id]);
                    $output .= '<a href="' . $editlink->out()
                            . '" class="btn btn-primary filter-checklist-edit" target="_blank">'
                            . get_string('edit') . ' <i>' . s($cm->name) . '</i></a>';
                    if (!empty($helpmessage = get_config('filter_checklist', 'edit_button_help_message'))) {
                        $output .= '<p>' . $helpmessage . '</p>';
                    }
                }
                $output .= '</div>';
            }

            $text = str_replace($fulltoken, $output, $text);
        }

        if ($lazyload && !self::$jsloaded && !empty($PAGE) && $PAGE->has_set_url()) {
            $PAGE->requires->js_call_amd('filter_checklist/lazy_loader', 'init');
            self::$jsloaded = true;
        }

        return $text;
    }
}
