# Changelog

All notable changes to this project are documented in this file. Versions
follow the `$plugin->release` and `$plugin->version` values in each plugin's
`version.php`.

## local_ckls 1.0.0 (2026120402) and mod_ckls 1.0.0 (2026120400)

First release published in this repository. Maturity: beta. Requires Moodle 4.5
(2024100700); declared supported range: 4.5.

### local_ckls

- Connection settings for the CKLS platform, API account and SSO key, with a
  connection check and an offer to synchronise.
- Background synchronisation of CKLS training courses, sessions and session
  languages, with live progress and resumption.
- Scheduled catalogue synchronisation every 6 hours and command-line
  synchronisation.
- Capabl Catalogue administration page: filter, publish, hide, refresh and
  remove trainings; clear the library.
- Training catalogue page for learners.
- Learner provisioning, CKLS session registration and single sign-on launch.
- Privacy API provider, capabilities, caches and web service functions.

### mod_ckls

- Capabl Training Course activity linked to one published CKLS session.
- Session picker, display styles (vertical card, horizontal card, compact row,
  link) and optional opening in a new tab.
- Activity name synchronised with the CKLS training title.
- Activity completion on view, backup and restore, and a null privacy provider.
- Depends on `local_ckls` 2026120400 or later.
