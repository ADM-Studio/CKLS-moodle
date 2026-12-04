# CKLS-moodle

A collection of Moodle plugins integrating CrossKnowledge Learning Suite (CKLS),
including catalogue synchronisation, automated enrolment, single sign-on and
course activities.

The plugins synchronise the CKLS training catalogue into Moodle, let
administrators choose which sessions learners can see, add CKLS sessions to
courses as activities, and send learners to CKLS through single sign-on.

| | |
|---|---|
| Moodle compatibility | Moodle 4.5 (`$plugin->requires = 2024100700`, `$plugin->supported = [405, 405]`) |
| Plugins | `local_ckls` 1.0.0 (2026120402), `mod_ckls` 1.0.0 (2026120400) |
| Maturity | Beta |
| Licence | [GNU GPL v3 or later](LICENSE) |
| Repository | <https://github.com/ADM-Studio/CKLS-moodle> |

## Contents

- [Plugins](#plugins)
- [Key features](#key-features)
- [Architecture](#architecture)
- [Screenshots](#screenshots)
- [Installation](#installation)
- [Configuration](#configuration)
- [Dependencies](#dependencies)
- [Catalogue synchronisation](#catalogue-synchronisation)
- [Learner experience](#learner-experience)
- [Scheduled tasks](#scheduled-tasks)
- [Privacy and external services](#privacy-and-external-services)
- [Troubleshooting](#troubleshooting)
- [Reporting issues](#reporting-issues)
- [Building installation packages](#building-installation-packages)
- [Author](#author)
- [Licence](#licence)
- [Disclaimer](#disclaimer)

## Plugins

| Plugin | Component | Directory | Purpose |
|---|---|---|---|
| **CKLS Integration** | `local_ckls` | [`local/ckls/`](local/ckls/README.md) | CKLS connection, catalogue synchronisation, session publishing, site-wide training catalogue, learner provisioning and single sign-on |
| **Capabl Training Course** | `mod_ckls` | [`mod/ckls/`](mod/ckls/README.md) | Activity module that adds one CKLS training session to a Moodle course |

`mod_ckls` requires `local_ckls`. `local_ckls` can be used on its own if you
only need the site-wide training catalogue.

## Key features

**CKLS Integration (`local_ckls`)**

- Connection check from the settings page, with an offer to synchronise the
  whole catalogue once the connection works.
- Full catalogue synchronisation of CKLS training courses and sessions, run in
  the background as an ad hoc task, with live progress and resumption after an
  interruption.
- A scheduled task that keeps the catalogue up to date every 6 hours.
- Session publishing: imported sessions stay hidden until an administrator
  publishes them in the **Capabl Catalogue** administration page.
- A **Training catalog** page for learners, linked from the site navigation.
- Automatic learner provisioning: on first launch, the learner's CKLS account
  is found or created in the configured CKLS entity.
- Automatic session registration: the learner is registered for the CKLS
  session before being redirected.
- Single sign-on to CKLS using signed (SHA-512) SSO links with an optional
  expiry time.
- Removal of individual trainings or the whole library, protecting sessions that
  are still used by activities.
- Command-line synchronisation (`cli/sync.php`).
- Privacy API provider, capabilities and English language strings.

**Capabl Training Course (`mod_ckls`)**

- Links a course activity to one published CKLS session, chosen from a
  searchable session picker.
- Four display styles on the course page: vertical card, horizontal card,
  compact row, or a standard activity link.
- Optional opening of training in a new browser tab.
- Activity name kept in sync with the CKLS training title.
- Activity completion on view, backup and restore, course duplication, and a
  privacy API (null) provider.

> "Automatic enrolment" in this project means registration of the learner for
> the CKLS session in CKLS. The plugins do not create Moodle course enrolments.

## Architecture

```text
CKLS-moodle/
├── local/ckls/          CKLS Integration (local_ckls)
│   ├── classes/api/       CKLS API v1/v2 clients, JWT authentication, HTTP client
│   ├── classes/sync/      Catalogue, session and session-language synchronisation
│   ├── classes/task/      Scheduled and ad hoc synchronisation tasks
│   ├── classes/publish/   Session publishing
│   ├── classes/launch/    Launch gate, learner provisioning and registration
│   ├── classes/sso/       SSO link builder
│   ├── classes/external/  Web service functions used by the admin JavaScript
│   ├── classes/privacy/   Privacy API provider
│   ├── amd/               JavaScript modules (sources and compiled builds)
│   ├── cli/sync.php       Command-line synchronisation
│   └── db/                Schema, capabilities, caches, services, tasks, upgrades
├── mod/ckls/            Capabl Training Course (mod_ckls)
│   ├── classes/           Activity cards, form preview, metadata/name sync, events, privacy
│   ├── backup/moodle2/    Backup and restore
│   ├── amd/               JavaScript modules (sources and compiled builds)
│   └── db/                Schema, capabilities, event observers, upgrades
├── docs/                User and administrator documentation, screenshots
├── scripts/package.sh   Builds dist/local_ckls.zip and dist/mod_ckls.zip
└── .github/             Packaging workflow and issue templates
```

Flow:

1. `local_ckls` authenticates against the CKLS API (`/v2` for the catalogue,
   `/v1` for registration) with the configured API account.
2. Training courses and sessions are stored in Moodle tables
   (`local_ckls_course`, `local_ckls_session` and related tables).
3. Administrators publish sessions; published sessions are shown in the
   learners' training catalogue and in the `mod_ckls` session picker.
4. When a learner clicks **Access training**, `local_ckls` provisions and
   registers the learner in CKLS, logs the attempt, and redirects to a signed
   CKLS SSO link.

| Step | CKLS API |
|---|---|
| Catalogue sync: courses | `GET /v2/training-courses?offset=&size=100` |
| Catalogue sync: sessions | `GET /v2/training-sessions?offset=&size=100` |
| Session languages | `GET /v2/training-sessions/{id}/translations` (new or changed sessions only) |
| Refresh one course | `GET /v2/training-courses/{id}` and `GET /v1/Training/{guid}/Session/` |
| Launch | v2 learners, v1 registration, SSO link |

## Screenshots

Screenshots were taken on a development site running a later Moodle release
than the declared 4.5 target, using fictitious connection settings.

| | |
|---|---|
| ![Connection check](docs/screenshots/01-settings-connection-check.png) | ![Sync prompt](docs/screenshots/02-connection-sync-prompt.png) |
| Connection check in the plugin settings | Offer to synchronise after a successful check |
| ![Capabl Catalogue](docs/screenshots/03-capabl-catalogue.png) | ![Publishing sessions](docs/screenshots/04-catalogue-publish-sessions.png) |
| The Capabl Catalogue | Publishing sessions |
| ![Sync progress](docs/screenshots/05-sync-in-progress.png) | ![Training catalogue](docs/screenshots/06-training-catalogue.png) |
| Live synchronisation progress | Training catalogue for learners |
| ![Training detail](docs/screenshots/07-training-course-detail.png) | ![Course activities](docs/screenshots/08-course-page-activity-cards.png) |
| Training details and sessions | Activities on a course page |
| ![Session picker](docs/screenshots/09-activity-session-picker.png) | |
| Choosing a session for an activity | |

## Installation

Install `local_ckls` first, then `mod_ckls`.

**From the installation ZIPs**

1. Download `local_ckls.zip` and `mod_ckls.zip` (see
   [Building installation packages](#building-installation-packages)).
2. Go to **Site administration > Plugins > Install plugins** and upload
   `local_ckls.zip`, then `mod_ckls.zip`.
3. Complete the upgrade on **Site administration > Notifications**.

**From this repository (server access)**

```bash
cp -R local/ckls /path/to/moodle/local/ckls
cp -R mod/ckls   /path/to/moodle/mod/ckls
php /path/to/moodle/admin/cli/upgrade.php
```

Make sure Moodle cron is running: synchronisation runs as background tasks.

Full guide: [docs/installation.md](docs/installation.md).

## Configuration

Open **Site administration > Plugins > Local plugins > CKLS Integration**.

| Setting | Purpose |
|---|---|
| Platform hostname | CKLS instance hostname, for example `mycompany.crossknowledge.com` |
| API base URL | Defaults to `https://api.crossknowledge.com` |
| API admin login / password | CKLS account used for API calls (some v1 calls need a super user) |
| SSO API key | Platform key used to sign SSO links |
| Default entity ID | CKLS entity in which new learners are created |
| CKLS login mapping | Email address (default), Moodle username or `moodle_{id}` |
| Use timestamp on SSO links / SSO link validity | Expiry of SSO links (default: on, 5 minutes) |

Capabilities:

| Capability | Default roles | Allows |
|---|---|---|
| `local/ckls:viewcatalog` | Authenticated user | Browse the training catalogue |
| `local/ckls:launch` | Authenticated user | Launch sessions from the catalogue |
| `local/ckls:manage` | Manager | Configure, synchronise, publish and remove content |
| `local/ckls:import` | Editing teacher, manager | Import courses and sessions |
| `local/ckls:publishcatalog` | Manager | Publish sessions to the catalogue |
| `mod/ckls:addinstance` | Editing teacher, manager | Add a Capabl Training Course activity |
| `mod/ckls:view` | Student, teacher, editing teacher, manager | Open the activity and start training |

Full guide: [docs/configuration.md](docs/configuration.md).

## Dependencies

- Moodle 4.5.
- Moodle cron.
- A CKLS platform with an API administrator account, the platform SSO API key
  and the ID of the entity for new learners.
- `mod_ckls` declares a dependency on `local_ckls` version 2026120400 or later.
- No third-party PHP or JavaScript libraries are bundled.

## Catalogue synchronisation

Administrators open **Site administration > Plugins > Local plugins > Capabl
Catalogue** and click **Sync all**. The synchronisation is queued as an ad hoc
task and runs in three steps:

1. Import training courses (pages of 100).
2. Import sessions (pages of 100) and attach them to their courses.
3. Fetch session languages, one request per new or changed session.

Progress is shown live on the page. An interrupted synchronisation can be run
again; step 3 continues where it stopped. Trainings or sessions removed from
CKLS are kept in Moodle and flagged as unavailable so existing activities do not
break. A single training can be refreshed with **Refresh**.

From the command line:

```bash
php local/ckls/cli/sync.php              # Full catalogue synchronisation
php local/ckls/cli/sync.php --course=779 # One training course by CKLS ID
```

Full guide: [docs/catalogue.md](docs/catalogue.md).

## Learner experience

Learners reach CKLS training from the **Training catalog** page in the site
navigation or from a Capabl Training Course activity in a course. When they
click **Access training**, Moodle:

1. finds or creates their CKLS account using the configured login mapping;
2. registers them for the session if needed;
3. redirects them to CKLS with a signed single sign-on link.

Opening the activity marks it as viewed for activity completion. Completion in
CKLS is not sent back to Moodle.

Full guides: [docs/learners.md](docs/learners.md) and
[docs/activity.md](docs/activity.md).

## Scheduled tasks

| Task | Component | Default schedule |
|---|---|---|
| `\local_ckls\task\sync_courses` | `local_ckls` | Minute 0, every 6 hours |
| `\local_ckls\task\sync_courses_adhoc` (ad hoc) | `local_ckls` | Queued by **Sync all** and the post-connection prompt |

The schedule can be changed in **Site administration > Server > Scheduled
tasks**. The scheduled task skips its run if a synchronisation is already in
progress.

## Privacy and external services

`local_ckls` sends data to the configured CKLS platform (an external service
operated by CrossKnowledge or your CKLS provider):

- When a learner launches training: login, email address, first name, last
  name and preferred language, to find or create the CKLS account, register it
  for the session and build the SSO link.
- Catalogue synchronisation only reads catalogue data from CKLS.

Moodle stores launch attempts (`local_ckls_launch_log`) and session publishing
records (`local_ckls_session_publish`). Both are covered by the privacy API
provider (export and deletion). `mod_ckls` stores no personal data and
implements a null privacy provider.

The API password and SSO API key are stored as Moodle password settings. CKLS
access tokens are cached in the plugin configuration and renewed automatically.

Full details: [docs/privacy.md](docs/privacy.md).

## Troubleshooting

Common issues (failed connection check, synchronisation stuck in "queued",
missing sessions in the activity picker, launch errors) are covered in
[docs/troubleshooting.md](docs/troubleshooting.md).

## Reporting issues

Report bugs and feature requests in the
[issue tracker](https://github.com/ADM-Studio/CKLS-moodle/issues). Do not
include passwords, SSO keys, tokens, learner personal data or confidential
company information.

## Building installation packages

```bash
scripts/package.sh
```

This creates and validates `dist/local_ckls.zip` and `dist/mod_ckls.zip`. Each
archive contains a single `ckls/` directory with the plugin, its `README.md` and
the `LICENSE`. The [Package plugins](.github/workflows/package.yml) workflow
runs the same script on every push to `main` and publishes both ZIPs as
workflow artifacts. Release history is in [CHANGELOG.md](CHANGELOG.md).

## Author

Aurélien Darie-Matisson (ADM Studio), <https://aureliendarie.com>

## Licence

Copyright © 2026 Aurélien Darie-Matisson (ADM Studio).

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version. See [LICENSE](LICENSE).

SPDX-License-Identifier: GPL-3.0-or-later

## Disclaimer

This project is independently developed and is not developed or endorsed by
CrossKnowledge. The plugins are owned by Aurélien Darie-Matisson, trading as
ADM Studio. CrossKnowledge, CKLS (CrossKnowledge Learning Suite) and Capabl
are trademarks of CrossKnowledge. The author does not own these trademarks
and uses them only to identify the products and services this project works
with.
