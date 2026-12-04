# Configuration

Open **Site administration > Plugins > Local plugins > CKLS Integration**.

![Plugin settings and connection check](screenshots/01-settings-connection-check.png)

## CKLS connection

| Setting | What to enter |
|---|---|
| Platform hostname | Your CKLS instance hostname only, for example `mycompany.crossknowledge.com` |
| API base URL | Usually `https://api.crossknowledge.com` |
| API admin login | The CKLS account used for API calls |
| API admin password | Its password |
| SSO API key | The SSO API key from your CKLS platform configuration |

Ask your CrossKnowledge administrator for these values. The API account needs
API access; some catalogue calls also need super user rights.

## Connection check

Click **Test connection**. The plugin signs in to CKLS with the saved settings
and reads one training session. The check also runs by itself after you save new
credentials.

When the connection works, Moodle offers to synchronise the whole catalogue.
Choose **Synchronise all courses** to start right away, or **Cancel** to do it
later from the Capabl Catalogue.

![Synchronise after a successful connection check](screenshots/02-connection-sync-prompt.png)

If the check fails, the message comes from CKLS (wrong password, unknown
platform, and so on). See [Troubleshooting](troubleshooting.md).

## Learner provisioning

When a learner starts a training for the first time, the plugin looks for their
CKLS account and creates it if needed.

| Setting | What it does |
|---|---|
| Default entity ID | The CKLS entity new learners are created in |
| CKLS login mapping | How a Moodle user is matched to a CKLS login: email address (default), Moodle username, or `moodle_{id}` |

Pick the login mapping before learners start training. Changing it later makes
existing learners look like new ones to CKLS.

## SSO launch

| Setting | Default | What it does |
|---|---|---|
| Use timestamp on SSO links | On | Adds an expiry time to sign-on links (recommended) |
| SSO link validity (minutes) | 5 | How long a sign-on link stays valid |

## Capabilities

| Capability | Default roles | Allows |
|---|---|---|
| `local/ckls:viewcatalog` | Authenticated user | Browse the training catalogue |
| `local/ckls:launch` | Authenticated user | Start training from the catalogue |
| `local/ckls:manage` | Manager | Configure the plugin, sync, publish and remove content |
| `local/ckls:import` | Editing teacher, manager | Import courses and sessions |
| `local/ckls:publishcatalog` | Manager | Publish sessions to the catalogue |
| `mod/ckls:addinstance` | Editing teacher, manager | Add a Capabl Training Course activity |
| `mod/ckls:view` | Student, teacher | Open the activity and start training |

## Scheduled task

**Sync the CKLS catalogue (training courses and sessions)** runs every 6 hours.
Change its schedule in **Site administration > Server > Scheduled tasks**. It
skips its run if a sync is already in progress.
