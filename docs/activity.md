# Adding training to a course

The **Capabl Training Course** activity links a Moodle course to one CKLS
session. Learners open it and go straight into the training in CKLS.

![Training activities on a course page](screenshots/08-course-page-activity-cards.png)

## Add the activity

1. In your course, turn **Edit mode** on.
2. Click **Add an activity or resource** and choose **Capabl Training Course**.
3. Find the training under **Available courses**, or use **Search**.
4. Click the training to open it, then choose a session.
5. Choose the display options (below) and save.

![Choosing a session](screenshots/09-activity-session-picker.png)

Only sessions published in the [Capabl Catalogue](catalogue.md) are listed. If
the training you want is missing, ask your Moodle administrator to publish it.

The activity takes its name from the CKLS training and keeps it up to date when
the training is renamed in CKLS.

## Display options

| Option | What it does |
|---|---|
| Display style | **Card (vertical)**, **Card (horizontal)**, **Compact row**, or **Link only** (a standard Moodle activity link) |
| Show training card on course page | Shows the card with its **Access training** button instead of a plain activity link |
| Open training in a new tab | Opens CKLS in a new browser tab so the Moodle course stays open |

Cards show the training picture, type, duration, languages, reference code and
description.

## Activity completion

Opening the activity marks it as viewed, so you can use **View the activity** as
a completion condition. Completion inside CKLS is not sent back to Moodle.

## Backup, restore and duplicate

Activities are included in course backups, imports and duplicates. When a course
is restored on another Moodle site, the activity is linked to the same CKLS
session if that site has imported it. Otherwise the activity is restored without
a session, and a teacher must edit it to choose one.

## Who can use it

Teachers need `mod/ckls:addinstance` to add the activity. Learners need
`mod/ckls:view`, which students have by default.
