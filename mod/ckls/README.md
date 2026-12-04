# Capabl Training Course (mod_ckls)

Activity module that links a Moodle course activity to one CrossKnowledge
Learning Suite (CKLS) training session. Learners open the activity and are
signed in to CKLS and taken to the session.

Requires the **CKLS Integration** local plugin (`local_ckls`), which holds the
CKLS connection settings and the library of imported sessions.

## Requirements

- Moodle 4.5
- `local_ckls` installed and configured, with at least one published session

## Installation

1. Install and configure `local_ckls` first.
2. Unzip this plugin into `mod/ckls` in your Moodle directory.
3. Go to **Site administration > Notifications** and complete the upgrade.

## Using it

1. In a course, turn editing on and choose **Add an activity or resource > Capabl Training Course**.
2. Pick a training from **Available courses** or **Search**, then choose a session.
   Only sessions published in the Capabl Catalogue are listed.
3. Choose how it appears on the course page: a training card (vertical,
   horizontal or compact) or a plain activity link, and whether training opens
   in a new tab.
4. Save. The activity name is set from the CKLS training title.

Learners need the `mod/ckls:view` capability (students and teachers have it by
default). Opening the activity marks it as viewed for activity completion.

## Backup and restore

Activities are included in course backups and duplicates. On restore, the
activity is relinked to the same CKLS session in the target site's library. If
that session hasn't been imported there, the activity is restored unlinked and a
teacher must edit it to choose a session.

## Privacy

This plugin stores no personal data. Launch records and the data sent to CKLS
are handled by `local_ckls`.

## Documentation and support

- Documentation: [project README](../../README.md) and
  [Adding training to a course](../../docs/activity.md)
  (online: <https://github.com/ADM-Studio/CKLS-moodle>)
- Issue tracker: <https://github.com/ADM-Studio/CKLS-moodle/issues>
- Required plugin: [local_ckls](../../local/ckls/README.md)

## Author

Aurélien Darie-Matisson (ADM Studio), <https://aureliendarie.com>

## Licence

Copyright © 2026 Aurélien Darie-Matisson (ADM Studio). Licensed under the GNU General Public
License v3 or later; see `LICENSE`.

SPDX-License-Identifier: GPL-3.0-or-later

## Disclaimer

This project is independently developed and is not developed or endorsed by
CrossKnowledge. The plugins are owned by Aurélien Darie-Matisson, trading as
ADM Studio. CrossKnowledge, CKLS (CrossKnowledge Learning Suite) and Capabl
are trademarks of CrossKnowledge. The author does not own these trademarks
and uses them only to identify the products and services this project works
with.
