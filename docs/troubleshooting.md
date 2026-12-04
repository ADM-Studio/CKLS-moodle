# Troubleshooting and FAQ

## The connection check fails

The message after **Connection failed** comes from CKLS. Check that:

- **Platform hostname** is the hostname only (`mycompany.crossknowledge.com`),
  without `https://` or a path.
- **API base URL** is right for your platform (usually
  `https://api.crossknowledge.com`).
- The API account's login and password are correct and the account has API
  access.
- Your Moodle server can reach the CKLS API. Firewalls and Moodle's
  **HTTP security** blocked-hosts list (**Site administration > General >
  Security > HTTP security**) can block it.

## The sync says "Sync queued" and never starts

The sync runs in Moodle cron. Check **Site administration > Notifications** for a
warning that cron hasn't run recently, and make sure cron is set up on your
server. You can also run it once by hand:

```bash
php admin/cli/cron.php
```

## The sync looks stuck

The banner shows the current step and a counter. Step 3 (session languages) can
take several minutes on the first sync of a large catalogue; the catalogue is
already usable during that step.

If the process was stopped (server restart, PHP time limit), the page stops
showing the sync as running after 10 minutes. Click **Sync all** again; it
continues where it stopped.

## A training is missing from the activity picker

Teachers only see published sessions. Open the training in the Capabl Catalogue,
tick the session and click **Publish selected**.

## A training is missing from the Capabl Catalogue

Run **Sync all**. If it is still missing, check in CKLS that the training has at
least one session and that the API account can see it.

## I can't remove a training

A training can't be removed while a Capabl Training Course activity uses one of
its sessions. **Clear library** lists those activities with links. Delete or
change the activities first.

## Learners get an error when they start a training

- Check **Default entity ID**: new learners are created in that CKLS entity.
- Check the **SSO API key**.
- If learners already exist in CKLS with a different login, check the **CKLS
  login mapping** setting.
- The launch log (`local_ckls_launch_log`) records the CKLS error for each
  failed attempt.

## Does the plugin change anything in CKLS?

Only for learners: it creates their CKLS account when needed and registers them
for the sessions they start. It never changes or deletes trainings in CKLS.

## Which Moodle versions are supported?

Moodle 4.5.

## Can I use the catalogue without the activity module?

Yes. `local_ckls` works on its own: sync, publishing and the site-wide training
catalogue. `mod_ckls` adds course activities.
