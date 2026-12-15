# Plugins directory listing: CKLS Integration (local_ckls)

Copy these fields into the "Register a new plugin" form at
<https://moodle.org/plugins/registerplugin.php>.

## Plugin name

CKLS Integration

## Plugin type and component

Local plugin, `local_ckls`

## Short description

Imports your CrossKnowledge Learning Suite (CKLS) catalogue into Moodle, lets you publish sessions to a training catalogue, and signs learners in to CKLS.

Icon and a copy of this text: [listing/](listing/).

## Description

CKLS Integration connects Moodle to CrossKnowledge Learning Suite (CKLS).

**Sync the whole catalogue.** Test your CKLS credentials from the settings page; when the connection works, Moodle offers to import your catalogue. Every training course and session is imported in the background, and a scheduled task keeps it up to date. Large catalogues are imported in seconds; session languages are added afterwards.

**Publish what learners see.** Imported sessions stay hidden until an administrator publishes them in the Capabl Catalogue, where you can filter trainings, see each session's languages and dates, and publish or hide sessions in a few clicks.

**Training catalogue and single sign-on.** Published trainings appear in a Training catalog page in the site navigation. When a learner clicks Access training, their CKLS account is created if needed, they are registered for the session, and they are signed in to CKLS without a password.

**Course activities.** Install the companion activity module, Capabl Training Course (mod_ckls), to add CKLS sessions to Moodle courses as activities.

Features:

- Connection check with an offer to synchronise
- Full catalogue sync with live progress, resumable if interrupted
- Session publishing and removal, with protection for sessions used by activities
- Site-wide training catalogue for learners
- Learner provisioning and SSO launch to CKLS
- Privacy API, capabilities, scheduled task

Requirements: Moodle 4.5, Moodle cron, a CKLS platform with an API administrator account, the SSO API key and an entity ID for new learners.

This plugin is independently developed and is not developed or endorsed by CrossKnowledge. It is owned by Aurélien Darie-Matisson, trading as ADM Studio. CrossKnowledge, CKLS (CrossKnowledge Learning Suite) and Capabl are trademarks of CrossKnowledge. The author does not own these trademarks and uses them only to identify the products and services this plugin works with.

## Supported Moodle versions

4.5

## Maturity

Beta

## Release notes (1.0.1)

- The activity picker web services check the permission in the course, so
  editing teachers can choose a training.
- Added a missing language string.
- Removed redundant stylesheet loading.
- The Capabl Catalogue page and picker cards are rendered with Mustache
  templates.

## Release notes (1.0.0)

First public release.

## Links

- Documentation URL: <https://github.com/ADM-Studio/CKLS-moodle#readme>
- Website URL: <https://aureliendarie.com>
- Source control URL: <https://github.com/ADM-Studio/CKLS-moodle> (must be
  publicly readable for the plugins directory review)
- Bug tracker URL: <https://github.com/ADM-Studio/CKLS-moodle/issues>

## Tags

CrossKnowledge, CKLS, SSO, catalogue, external content, e-learning

## Screenshots (upload in this order)

1. `03-capabl-catalogue.png`: The Capabl Catalogue
2. `04-catalogue-publish-sessions.png`: Publishing sessions
3. `05-sync-in-progress.png`: Live sync progress
4. `01-settings-connection-check.png`: Connection check
5. `02-connection-sync-prompt.png`: Offer to synchronise after a successful check
6. `06-training-catalogue.png`: Training catalogue for learners
7. `07-training-course-detail.png`: Training details and sessions
