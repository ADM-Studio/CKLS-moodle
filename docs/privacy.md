# Privacy and data

Both plugins implement the Moodle privacy API, so they work with **Site
administration > Users > Privacy and policies > Data requests**.

## Data sent to CKLS

When a learner starts a training, these details are sent to your CKLS platform to
find or create their account and register them for the session:

- login (email address, Moodle username or `moodle_{id}`, depending on the
  **CKLS login mapping** setting)
- email address
- first name and last name
- preferred language

Nothing is sent to CKLS for users who never start a CKLS training.

## Data stored in Moodle

| Table | Contents | Why |
|---|---|---|
| `local_ckls_launch_log` | User, session, CKLS learner ID, action, success or error, time | Support and troubleshooting of training launches |
| `local_ckls_session_publish` | Session, user who published it, time | Records who published a session and where |

The catalogue itself (trainings, sessions, languages) is not personal data.

`mod_ckls` stores no personal data. Its activity settings only reference a CKLS
session.

## Data requests and deletion

- **Export:** a user's launch history, and the sessions they published, are
  included in their data export.
- **Deletion:** the user's launch records are deleted, and their name is removed
  from publishing records (the sessions stay published). Data in CKLS itself is
  not affected; remove the learner in CKLS if needed.

## Credentials

The API password and SSO API key are stored in Moodle's configuration like any
other password setting, and shown masked on the settings page. Access tokens
obtained from CKLS are cached in the plugin configuration and renewed
automatically.
