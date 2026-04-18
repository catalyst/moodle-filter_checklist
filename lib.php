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

/**
 * Library functions for filter_checklist.
 *
 * @package    filter_checklist
 * @copyright  2026 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Fragment callback: renders a single embedded checklist on demand.
 *
 * Invoked by the core_get_fragment web service when a lazy-loaded
 * placeholder emitted by filter_checklist scrolls into view.
 *
 * @param array $args Must contain 'cmid' (int) identifying the checklist course module.
 * @return string HTML for the hydrated checklist block.
 */
function filter_checklist_output_fragment_checklist(array $args): string {
    global $CFG, $DB, $USER;

    $cmid = (int)($args['cmid'] ?? 0);
    if ($cmid <= 0) {
        return '';
    }

    $cm = get_coursemodule_from_id('checklist', $cmid, 0, false, MUST_EXIST);
    $course = get_course($cm->course);
    $context = context_module::instance($cm->id);

    require_login($course, false, $cm);

    $checklistrec = $DB->get_record('checklist', ['id' => $cm->instance], '*', MUST_EXIST);

    require_once($CFG->dirroot . '/mod/checklist/locallib.php');
    $checklist = new \checklist_class($cm->id, $USER->id, $checklistrec, $cm, $course);

    $output = "<div id='filter_checklist'>";
    $output .= $checklist->view(true);
    if (
        has_capability('mod/checklist:edit', $context)
            && get_config('filter_checklist', 'edit_checklist_from_filter')
    ) {
        $editlink = new \core\url('/mod/checklist/edit.php', ['id' => $cm->id]);
        $output .= '<a href="' . $editlink->out() . '" class="btn btn-primary filter-checklist-edit" target="_blank">'
                . get_string('edit') . ' <i>' . s($cm->name) . '</i></a>';
        if (!empty($helpmessage = get_config('filter_checklist', 'edit_button_help_message'))) {
            $output .= '<p>' . $helpmessage . '</p>';
        }
    }
    $output .= '</div>';

    return $output;
}
