# Feedback read receipts for Moodle assignments (assignfeedback_readreceipt)

"Do students even read my feedback?" With this assignment feedback plugin they confirm it: a button under their feedback says **I have read my feedback**, and teachers see who has, and when, in the submissions table. Optionally, students also write what they will do next time.

## Use it

1. In an assignment's settings, under **Feedback types**, tick **Read receipts**.
2. Choose whether to **ask for next steps**: no, optional or required.

Students see the button once there is something to read: a grade or feedback, released if the assignment uses marking workflow. After they confirm, the button becomes "You confirmed you read this feedback on ...". Teachers see "Read 3/12/26, 14:05" (with the student's next steps) or "Not read yet" for each student.

If the teacher changes the grade or feedback after a student confirmed, the student is asked again, and the teacher sees "Read ..., before the feedback changed".

## Good to know

- Only the student can confirm their own feedback, and only once it is released to them.
- Each confirmation is logged (event "Feedback read"), so it shows in logs and reports.
- Receipts and next steps are included in backups, privacy exports and deletions.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
