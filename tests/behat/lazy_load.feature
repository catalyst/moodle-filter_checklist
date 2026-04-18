@filter @filter_checklist @javascript
Feature: Embed a checklist via the checklist filter with lazy loading
  In order to keep course pages snappy when many checklists are embedded
  As a student
  I need the embedded checklist to defer loading until it scrolls into view
  and still function as expected once hydrated.

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity    | checklist      |
      | course      | C1             |
      | idnumber    | checklist1     |
      | name        | Test checklist |
    And the following items exist in checklist "Test checklist":
      | text                      | required |
      | Checklist required item 1 | required |
      | Checklist required item 2 | required |
      | Checklist required item 3 | required |
    And the following "activity" exists:
      | activity | page                   |
      | course   | C1                     |
      | idnumber | embedpage              |
      | name     | Embedded checklist     |
      | content  | {checklist:Test checklist} |
    And the "checklist" filter is "on"
    And the "activitynames" filter is "off"

  Scenario: Embedded checklist lazy-loads and is interactive once in view
    Given the following config values are set as admin:
      | lazyload | 1 | filter_checklist |
    When I am on the "Embedded checklist" "page activity" page logged in as "student1"
    Then I should see "Embedded checklist"
    And I should not see "{checklist:Test checklist}"
    # The filter emits a placeholder wrapper that persists after hydration.
    And ".filter-checklist-placeholder" "css_element" should exist
    # Wait for the fragment to hydrate and render the checklist items and progress bar.
    And I should see "Checklist required item 1"
    And I should see "Checklist required item 2"
    And "#checklistprogressall" "css_element" should exist
    # Interactions wired by the fragment's AMD init should work end-to-end.
    # Give the fragment's returned JS a moment to attach click handlers.
    When I wait "2" seconds
    And I click on "Checklist required item 1" "text"
    And I wait "2" seconds
    Then I should see "33%" in the "#checklistprogressall" "css_element"
    # Allow the debounced AJAX save to flush before the DB rolls back.
    And I wait "2" seconds

  Scenario: Embedded checklist loads normally and is interactive once in view
    Given the following config values are set as admin:
      | lazyload | 0 | filter_checklist |
    When I am on the "Embedded checklist" "page activity" page logged in as "student1"
    Then I should see "Embedded checklist"
    And I should not see "{checklist:Test checklist}"
    # When lazy load is disabled, the filter writes the full checklist directly with no placeholder wrapper.
    Then ".filter-checklist-placeholder" "css_element" should not exist
    And I should see "Checklist required item 1"
    And I should see "Checklist required item 2"
    And "#checklistprogressall" "css_element" should exist
    # Interactions wired by the fragment's AMD init should work end-to-end.
    # Give the fragment's returned JS a moment to attach click handlers.
    When I wait "2" seconds
    And I click on "Checklist required item 1" "text"
    And I wait "2" seconds
    Then I should see "33%" in the "#checklistprogressall" "css_element"
    # Allow the debounced AJAX save to flush before the DB rolls back.
    And I wait "2" seconds
