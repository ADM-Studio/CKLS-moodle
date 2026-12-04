# Submission checklist

Steps to publish both plugins in the Moodle plugins directory
(<https://moodle.org/plugins>). The directory accepts one plugin per entry, so
`local_ckls` and `mod_ckls` are two listings linked by a dependency.

## Before submitting

- [ ] Build the ZIPs: `scripts/package.sh`. Upload `dist/local_ckls.zip`
      and `dist/mod_ckls.zip`. Each contains a single `ckls/` folder,
      as the directory requires.
- [ ] Make the source repository publicly readable (it is currently private).
- [ ] Bump `$plugin->version` (and `$plugin->release`) in both `version.php`
      files for every new upload.
- [ ] Run the development checks: phpcs (`moodle-extra`), PHPUnit,
      `grunt amd` (see [Development checks](#development-checks)).
- [ ] Install both ZIPs on a clean Moodle 4.5 site through **Site administration
      > Plugins > Install plugins**.
- [ ] Optional: a plugin logo (square PNG) for each listing.

## Submitting

1. Log in to moodle.org and open <https://moodle.org/plugins/registerplugin.php>.
2. Register **CKLS Integration** with the text in `local_ckls.md`, upload the ZIP
   and the screenshots listed there.
3. Wait for the review. Reviewers follow the plugin contribution checklist
   (<https://moodledev.io/general/community/plugincontribution/checklist>) and
   reply in the plugin's approval issue.
4. Once approved, register **Capabl Training Course** with `mod_ckls.md`.
5. In each listing, add a link to the other one and to your documentation site.

## Points reviewers often raise

- **Source code repository.** Reviewers look at the code on a public repository,
  and a source control URL is expected for most submissions. If you don't want
  to use GitHub yet, GitLab, Bitbucket or a public repository on another host
  work too.
- **Trademark use.** The names say what the plugins connect to; the descriptions
  say the plugins are not made by CrossKnowledge.
- **Third-party service.** The descriptions say that a CKLS platform is needed.
  Link the privacy page (`privacy.md`) from your documentation so reviewers can
  see which personal data is sent to CKLS.

## Development checks

These match the checks run by
[moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/).

```bash
# PHP coding style (composer global require moodlehq/moodle-cs)
phpcs --standard=moodle-extra local/ckls mod/ckls

# PHPUnit, from the Moodle root after admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite local_ckls_testsuite
vendor/bin/phpunit --testsuite mod_ckls_testsuite

# JavaScript lint and build, from the Moodle root
npx grunt amd --root=local/ckls
npx grunt amd --root=mod/ckls
```
