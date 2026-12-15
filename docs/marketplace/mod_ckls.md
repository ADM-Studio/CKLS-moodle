# Plugins directory listing: Capabl Training Course (mod_ckls)

Register this plugin after CKLS Integration (`local_ckls`) is approved, and set
`local_ckls` as its dependency.

## Plugin name

Capabl Training Course

## Plugin type and component

Activity module, `mod_ckls`

## Short description

Adds CrossKnowledge Learning Suite (CKLS) training sessions to Moodle courses as activities, shown as training cards, with single sign-on to CKLS.

Icon and a copy of this text: [listing/](listing/).

## Description

Capabl Training Course links a Moodle course activity to one CrossKnowledge Learning Suite (CKLS) session. Learners click Access training and go straight into the training in CKLS, signed in automatically.

**Pick a session.** Teachers browse or search the trainings published by the site administrator, open one and choose a session. The activity takes its name from the CKLS training and keeps it up to date.

**Make it look right.** Show the training as a vertical card, a horizontal card, a compact row or a plain activity link. Cards show the training picture, type, duration, languages, reference code and description. Training can open in the same tab or a new one.

**Works like any Moodle activity.** Activity completion (viewed), backup and restore, course duplication and the privacy API are supported. When a course is restored on another site, the activity relinks to the same CKLS session if that site has imported it.

Requires **CKLS Integration** (`local_ckls`), which holds the CKLS connection settings and the catalogue of imported sessions.

This plugin is independently developed and is not developed or endorsed by CrossKnowledge. It is owned by Aurélien Darie-Matisson, trading as ADM Studio. CrossKnowledge, CKLS (CrossKnowledge Learning Suite) and Capabl are trademarks of CrossKnowledge. The author does not own these trademarks and uses them only to identify the products and services this plugin works with.

## Supported Moodle versions

4.5

## Maturity

Beta

## Dependencies

`local_ckls` 1.0.1 or later

## Release notes (1.0.1)

- Editing teachers can choose a training in the activity settings: the picker
  now checks the permission in the course instead of the whole site.
- Removed a stylesheet import that made every page request a missing file.
- The picker is rendered with Mustache templates.

## Release notes (1.0.0)

First public release.

## Links

Same as `local_ckls`, with the documentation URL pointing at
<https://github.com/ADM-Studio/CKLS-moodle/blob/main/docs/activity.md>.

## Tags

CrossKnowledge, CKLS, activity, SSO, external content, e-learning

## Screenshots (upload in this order)

1. `08-course-page-activity-cards.png`: Training cards on a course page
2. `09-activity-session-picker.png`: Choosing a session
3. `06-training-catalogue.png`: Training catalogue for learners
