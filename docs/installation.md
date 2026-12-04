# Installation

Install **CKLS Integration** (`local_ckls`) first, then **Capabl Training
Course** (`mod_ckls`).

## Requirements

- Moodle 4.5
- Moodle cron running every few minutes
- A CKLS platform with an API administrator account, the SSO API key and the ID
  of the CKLS entity for new learners

## From the installation ZIPs

Each plugin has its own ZIP, `local_ckls.zip` and `mod_ckls.zip`. Build them
with `scripts/package.sh`, or download them from the artifacts of the latest
**Package plugins** workflow run on GitHub.

1. Go to **Site administration > Plugins > Install plugins**.
2. Upload `local_ckls.zip`, choose **Local plugin** as the plugin type if asked,
   and confirm.
3. Repeat with `mod_ckls.zip` (**Activity module**).
4. Complete the upgrade on the **Notifications** page.

## From the repository (server access)

Copy the plugin directories into your Moodle code:

```bash
cp -R local/ckls /path/to/moodle/local/ckls
cp -R mod/ckls   /path/to/moodle/mod/ckls
```

Then run the upgrade: open **Site administration > Notifications**, or run
`php admin/cli/upgrade.php`.

## After installing

1. Make sure Moodle cron runs at least every few minutes. The catalogue sync is a
   background task and does not start without cron.
2. Continue with [Configuration](configuration.md).

## Upgrading

Install the new versions the same way, `local_ckls` first, then run the upgrade.
Your settings, catalogue and activities are kept.

## Uninstalling

Uninstall **Capabl Training Course** first (**Site administration > Plugins >
Plugins overview**), then **CKLS Integration**. Uninstalling removes the plugins'
data from Moodle. Nothing is deleted in CKLS.
