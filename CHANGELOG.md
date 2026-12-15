# Changelog

All notable changes to this project are documented in this file. Versions
follow the `$plugin->release` and `$plugin->version` values in each plugin's
`version.php`.

## local_ckls 1.0.1 (2026121400) and mod_ckls 1.0.1 (2026121400)

Fixes from the Moodle Plugins directory review.

### local_ckls

- The activity picker web services (`local_ckls_list_published_catalog` and
  `local_ckls_get_linked_session`) take a required `courseid` and check
  `mod/ckls:addinstance` in that course, so editing teachers can pick a
  training. Previously the check ran in the system context and only managers
  passed it.
- Added the missing `cachedef_idmap` string. Unknown CKLS training types no
  longer trigger an invalid language string debugging message.
- Removed the manual loading of `styles.css`; Moodle already includes it in the
  theme CSS.
- The picker cards and the Capabl Catalogue page are rendered with Mustache
  templates instead of HTML built in JavaScript.

### mod_ckls

- The settings form sends its course to the picker web services.
- Editing an activity shows the linked training summary and its preview again
  (the form read the session from the wrong field).
- Removed the `@import` of the `local_ckls` stylesheet from `styles.css`, which
  made every page request a missing file, and the manual loading of
  `styles.css`.
- The picker is rendered with the `mod_ckls/form_picker` template. The
  preview heading is part of the preview returned by the server.
- Depends on `local_ckls` 2026121400 or later.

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
