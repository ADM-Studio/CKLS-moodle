# Capabl for Moodle: CrossKnowledge (CKLS) integration

Capabl connects Moodle to CrossKnowledge Learning Suite (CKLS). It imports your
CKLS training catalogue into Moodle, lets you choose which sessions learners can
see, and signs learners in to CKLS when they start a training.

It is made of two Moodle plugins that work together:

| Plugin | Type | What it does |
|---|---|---|
| **CKLS Integration** (`local_ckls`) | Local plugin | Connection to CKLS, catalogue sync, publishing, site-wide training catalogue, single sign-on |
| **Capabl Training Course** (`mod_ckls`) | Activity module | Adds one CKLS session to a Moodle course as an activity |

`mod_ckls` needs `local_ckls`. You can use `local_ckls` on its own if you only
want the site-wide training catalogue.

![Capabl Catalogue](screenshots/03-capabl-catalogue.png)

## Features

- **Connection check.** Test your CKLS credentials from the settings page. When
  the connection works, Moodle offers to synchronise the whole catalogue.
- **Full catalogue sync.** Every training course and session is imported in the
  background. Courses and sessions arrive within seconds, even for large
  catalogues; session languages follow. A scheduled task keeps the catalogue up
  to date every 6 hours.
- **Publish what you want.** Imported sessions stay hidden until an
  administrator publishes them.
- **Training catalogue for learners.** Published trainings appear in a
  **Training catalog** page linked from the site navigation.
- **Course activities.** Teachers add a CKLS session to a course and choose how
  it looks: vertical card, horizontal card, compact row or plain link.
- **Single sign-on.** Learners click **Access training**. Their CKLS account is
  created if needed, they are registered for the session and signed in.
- **Moodle standards.** Backup and restore, activity completion (viewed),
  privacy API, capabilities, and language strings ready for translation.

## Requirements

- Moodle 4.5
- Moodle cron running (the catalogue sync is a background task)
- A CKLS platform with:
  - an API administrator account (JWT login and password; some API v1 calls need a super user)
  - the platform SSO API key
  - the ID of the CKLS entity that new learners are created in

## Documentation

1. [Installation](installation.md)
2. [Configuration](configuration.md)
3. [Managing the Capabl Catalogue](catalogue.md)
4. [Adding training to a course](activity.md)
5. [The learner experience](learners.md)
6. [Privacy and data](privacy.md)
7. [Troubleshooting and FAQ](troubleshooting.md)

## Screenshots

| | |
|---|---|
| ![Connection check](screenshots/01-settings-connection-check.png) | ![Sync prompt](screenshots/02-connection-sync-prompt.png) |
| Connection check in the plugin settings | Offer to synchronise after a successful check |
| ![Catalogue](screenshots/03-capabl-catalogue.png) | ![Publishing sessions](screenshots/04-catalogue-publish-sessions.png) |
| The Capabl Catalogue | Publishing sessions |
| ![Sync progress](screenshots/05-sync-in-progress.png) | ![Training catalogue](screenshots/06-training-catalogue.png) |
| Live sync progress | Training catalogue for learners |
| ![Training detail](screenshots/07-training-course-detail.png) | ![Course activities](screenshots/08-course-page-activity-cards.png) |
| Training details and sessions | Activities on a course page |
| ![Session picker](screenshots/09-activity-session-picker.png) | |
| Choosing a session for an activity | |

## Licence

GNU GPL v3 or later; see [LICENSE](../LICENSE). © 2026 Aurélien Darie-Matisson (ADM Studio).

## Disclaimer and trademarks

Capabl and CKLS (CrossKnowledge Learning Suite) are trademarks of
CrossKnowledge and remain the property of their respective owners. Their use
in this project is solely for identification purposes and to indicate
compatibility with the CrossKnowledge platform.

This project has been independently developed by Aurélien Darie-Matisson
(ADM Studio). No ownership of the referenced trademarks, brands or platforms
is claimed.

This project is not affiliated with, sponsored by, endorsed by or officially
supported by CrossKnowledge.
