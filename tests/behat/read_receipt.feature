@mod @mod_assign @assignfeedback @assignfeedback_readreceipt
Feature: Students confirm they read their feedback
  In order to know whether feedback is read
  As a teacher
  I need students to confirm reading it, and to see who did

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | 1        |
      | student1 | Student   | 1        |
      | student2 | Student   | 2        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activity" exists:
      | activity                             | assign   |
      | course                               | C1       |
      | name                                 | Essay 1  |
      | assignsubmission_onlinetext_enabled  | 1        |
      | assignfeedback_comments_enabled      | 0        |
      | assignfeedback_readreceipt_enabled   | 1        |
      | assignfeedback_readreceipt_nextsteps | 1        |
    And "student1" is given a grade of "70" in the assignment "Essay 1"
    And "student2" is given a grade of "55" in the assignment "Essay 1"

  Scenario: A student confirms with next steps and the teacher sees it
    When I am on the "Essay 1" Activity page logged in as student1
    And I press "I have read my feedback"
    And I set the field "What will you do next time?" to "Plan the essay before writing"
    And I press "I have read my feedback"
    Then I should see "Thanks. Your teacher can see that you read your feedback."
    And I should see "You confirmed you read this feedback on"
    And "I have read my feedback" "button" should not exist
    And I am on the "Essay 1" Activity page logged in as teacher1
    And I navigate to "Submissions" in current page administration
    And I should see "Plan the essay before writing" in the "Student 1" "table_row"
    And I should see "Not read yet" in the "Student 2" "table_row"
