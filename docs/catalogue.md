# Managing the Capabl Catalogue

The Capabl Catalogue is where administrators bring CKLS content into Moodle and
decide what learners can see. Open **Site administration > Plugins > Local
plugins > Capabl Catalogue**.

![The Capabl Catalogue](screenshots/03-capabl-catalogue.png)

## Synchronise with CKLS

Click **Sync all**. The sync runs in the background (Moodle cron) and imports
every training course and every session from CKLS. You can leave the page; the
sync carries on.

The banner shows each step as it happens:

1. **Importing training courses.** Read from CKLS in pages of 100.
2. **Importing sessions.** Same, then each session is attached to its training.
   At this point the catalogue is complete and you can start publishing.
3. **Fetching session languages.** CKLS lists the languages of each session
   separately, so this step makes one request per session. The first sync of a
   large catalogue can take a few minutes here. Later syncs only look at
   sessions that are new or changed.

![Sync in progress](screenshots/05-sync-in-progress.png)

As a guide, a catalogue of about 800 trainings and 1,000 sessions takes about
20 seconds for steps 1 and 2 and about 6 minutes in total the first time.

If the banner says **Sync queued**, the sync is waiting for the next cron run.
If it stays queued for more than a couple of minutes, check that cron is running.

If a sync is interrupted (server restart, timeout), run it again. Steps 1 and 2
take seconds, and step 3 continues where it stopped.

Trainings or sessions that disappear from CKLS are kept in Moodle but flagged as
no longer available, so activities that use them don't break.

## Find a training

Type in **Filter by title or reference code**, or use the menu next to it to
show only published or unpublished trainings. The counter on the right shows how
many trainings, sessions and published sessions you have. The list shows 25
trainings at a time; use **Show more** at the bottom.

## Publish sessions

New sessions are hidden. Learners see a session only after you publish it.

1. Click a training to open it. Its sessions are listed with their languages,
   start date and status (**Published** or **Hidden**).
2. Tick the sessions you want.
3. Click **Publish selected**, or **Hide selected** to remove them from the
   catalogue.

![Publishing sessions](screenshots/04-catalogue-publish-sessions.png)

Published sessions appear in the learners' [training catalogue](learners.md) and
in the session picker teachers use to [add an activity](activity.md).

## Refresh one training

**Refresh** re-reads one training and its sessions from CKLS immediately, without
waiting for the next sync.

## Remove content

- **Remove course** deletes one training and its sessions from Moodle.
- **Clear library**, at the bottom of the page, deletes everything. Type
  `DELETE` to confirm.

Sessions used by a Capabl Training Course activity are never removed. Clear
library removes everything else and lists the activities that still use a
session, with links to them. Nothing is deleted in CKLS; run **Sync all** to
import the content again.

## Check the connection

**Test connection** at the top of the page runs the same check as the settings
page. When it works and no sync is running, it offers to synchronise.
