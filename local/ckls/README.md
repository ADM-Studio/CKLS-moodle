# CKLS Integration (local_ckls)

Connects Moodle to CrossKnowledge Learning Suite (CKLS). Admins import CKLS
training courses and sessions into Moodle, publish them to a site-wide
training catalogue, and learners launch them through single sign-on.

Install the companion activity module **mod_ckls** to add CKLS sessions to
Moodle courses.

## Requirements

- Moodle 4.5
- A CKLS platform with:
  - an API administrator account (JWT login and password; v1 endpoints need a super user)
  - the platform SSO API key
  - the ID of the CKLS entity new learners should be created in

## Installation

1. Unzip into `local/ckls` in your Moodle directory.
2. Go to **Site administration > Notifications** and complete the upgrade.
3. Configure the plugin in **Site administration > Plugins > Local plugins > CKLS Integration**.
4. Make sure Moodle cron is running; catalogue syncs run as background tasks.

## Settings

| Setting | Purpose |
|---|---|
| Platform hostname | Your CKLS instance, e.g. `myinstance.crossknowledge.com` |
| API base URL | Usually `https://api.crossknowledge.com` |
| API admin login / password | Account used for API calls |
| SSO API key | Signs the SSO links learners are sent to |
| Default entity ID | Entity used when creating CKLS learners |
| CKLS login mapping | Email, Moodle username, or `moodle_{id}` |
| SSO link validity | How long a generated SSO link stays valid |

## Using it

**Admins** open **Site administration > Plugins > Local plugins > Capabl Catalogue**:

1. Use **Test connection** to check the settings. When it works, you are offered
   a full synchronisation.
2. **Sync all** imports every CKLS training course and session. Courses and
   sessions come from paged list requests, so this takes seconds; additional
   session languages are fetched afterwards (one request per new or changed
   session; an interrupted sync resumes there). A scheduled task repeats the sync
   every 6 hours. Imported sessions stay hidden until published.
3. Filter the catalogue, open a course, select sessions and choose **Publish selected**.
4. Courses can be removed individually, or all at once with **Clear library**.
   Sessions used by an activity cannot be removed.

**Learners** see published sessions in the **Training catalog** link in the site
navigation and start them with **Access training**.

## Capabilities

| Capability | Default roles | Allows |
|---|---|---|
| `local/ckls:viewcatalog` | Authenticated user | Browse the training catalogue |
| `local/ckls:launch` | Authenticated user | Launch sessions from the catalogue |
| `local/ckls:manage` | Manager | Configure, import and remove content |
| `local/ckls:import` | Editing teacher, manager | Import courses and sessions |
| `local/ckls:publishcatalog` | Manager | Publish sessions to the catalogue |

## Privacy

To launch training, the learner's login, email address, first name, last name
and language are sent to CKLS to find or create their account and register them
for the session. Launch attempts are logged in Moodle. Both are covered by the
Moodle privacy API (data requests and deletion).

## Scheduled tasks

`\local_ckls\task\sync_courses` synchronises the catalogue at minute 0 every 6
hours. **Sync all** queues the ad hoc task `\local_ckls\task\sync_courses_adhoc`.
From the command line:

```bash
php local/ckls/cli/sync.php              # Full catalogue synchronisation
php local/ckls/cli/sync.php --course=779 # One training course by CKLS ID
```

## Documentation and support

- Documentation: [project README](../../README.md) and [docs](../../docs/README.md)
  (online: <https://github.com/ADM-Studio/CKLS-moodle>)
- Issue tracker: <https://github.com/ADM-Studio/CKLS-moodle/issues>
- Companion activity module: [mod_ckls](../../mod/ckls/README.md)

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
