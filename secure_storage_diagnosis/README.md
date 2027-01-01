# Secure Storage Diagnosis

Admin diagnosis dashboard for Storage Share checks. This app is part of Secure Storage. It is released and maintained.

Target: Nextcloud 34.0.6 and PHP 8.5.13. Public Nextcloud APIs only.

## Dashboard

Administration settings → Secure Storage Diagnosis shows:

- System status from the existing diagnosis checks: Nextcloud version, PHP version, End-to-End Encryption app state, and primary storage type as far as public APIs can show it.
- System facts from public Nextcloud and PHP APIs: PHP `memory_limit`, `max_execution_time`, `upload_max_filesize`, and `post_max_size` from the configured PHP values; background-job mode; server-side encryption on or off; file locking and the locking memcache class; whether `encryption`, `files_external`, and the official antivirus app `files_antivirus` are enabled, disabled, or absent; and whether `custom_apps` is writable. A fact that a public API cannot read is unknown. This section is not the Nextcloud support report. The administration-overview upload limit and any proxy body limit were not measured.
- Secure Storage suitability. Each requirement is met, a limitation, or unknown, with the reason and the next step. The storage app is not built yet, so the evaluation does not report a pass for it. A probe is not a scan, a durable write, or Storage Share acceptance.
- Test results after a run, including the URL this instance is reached at, the HTTPS URL when the instance is reached over HTTPS, the result of the HTTPS check, the optional file-ID replacement test, and the optional scanner HTTPS URL test result as a separate item.
- Download JSON, which saves `secure-storage-diagnosis-report.json`. The file is the combined diagnosis report: generated time, target versions, runtime, system facts, checks, and the dashboard. Before a run, the file holds the current dashboard snapshot, including system facts, and marks the checks as not run. The export contains no scanner bearer token, password, Redis password, data directory, or other secret.

## What it checks after install

From inside the instance, as an administrator:

- Outbound HTTPS on port 443, including an optional scanner URL. The scanner URL must be HTTPS on port 443, with no userinfo, at most 2048 characters, and a host that is not loopback, link-local, or private. The scanner probe does not follow redirects. The scanner probe authenticates with a bearer token. HTTP 2xx counts as readiness. HTTP 4xx counts as connectivity only. A probe is not a scan. The token is not logged or shown.
- Whether the End-to-End Encryption app is absent, installed and disabled, or enabled. Opening the settings page reads that app state. E2EE folder locations from the public Files API `isEncrypted()` flag on folders are collected when diagnosis runs. An incomplete or failed folder scan is unknown.
- Primary storage type as far as public APIs can show it: object-store system config, home storage id, mount type, and mount provider.
- Outbound filtering as far as requests from the instance can show it: HTTPS 443, HTTP 80, and HTTPS 8443.
- Outbound-address stability as far as repeated requests during one run can show it.
- Optionally, whether a Files API replace in private app data keeps the Nextcloud file ID and changes the stored bytes.
- Bounded system facts listed under Dashboard. Public APIs do not measure the administration-overview upload limit or a proxy body limit.

A generic HTTPS 443 probe does not prove the route to the user scanner. Long-term outbound-address stability is not proven by one run. Public APIs do not name the host disk or the provider product.

## Run

The plugin does no diagnosis work until Administration settings → Secure Storage Diagnosis is opened, a diagnosis route is called, or the OCC command runs. Opening that page shows cheap system status. It does not walk user folders and does not send outbound probes.

Administration settings → Secure Storage Diagnosis → Run diagnosis.

Download JSON on the same page saves the combined diagnosis report. An administrator can also open `/apps/secure_storage_diagnosis/export`. Only an administrator can download the export. The file name is `secure-storage-diagnosis-report.json`.

Or `php occ secure_storage_diagnosis:run` inside the instance. `--scanner-url` adds the optional scanner check. Pass the scanner bearer token in `SCANNER_TOKEN`. Do not put the token in logs, on the dashboard, or in the JSON export. `--user` limits the primary storage check to one account. It does not limit the E2EE folder scan or authorize any file-ID test. A dashboard run and an OCC run both store the last report for the JSON export.

## File-id replace safety

The file-ID test is off by default. To run it once, select **Test file-ID replacement in private app data** before clicking **Run diagnosis**, or run `php occ secure_storage_diagnosis:run --file-id-probe`. The result is in `checks.file_id_replace`. A skipped check reports `ran: false` and `status: skipped`.

The test uses only the plugin’s private app-data directory. Nextcloud may initialize this directory on first use. A lock prevents overlapping tests. The file name is `secure_storage_diagnosis-<plugin version>-file-id-<32 random hex digits>.txt`. If a file or folder already occupies that path, the test fails without writing or deleting it. It never uses the old `SecureStorageDiagnosisProbe` path.

The probe checks the original bytes and ID before replacing the file. It reads the result back, compares the bytes and ID, and removes only a file at the original path with the original ID and this run’s content. It verifies removal. A failure, including uncertain cleanup, displays a message and makes OCC exit 1 with its JSON report. If ownership is uncertain, the probe leaves the node alone. Inspect any reported residue; never delete a file based only on its name.

Nextcloud 34 writes and deletes by path. Keeping this test in private app data excludes user edits, but a plugin lock cannot protect against out-of-band storage changes. Do not modify the app directory during a test. A successful result applies only to app data, not to user homes, durability, or Storage Share acceptance. User-home suitability stays **Unknown**.

The file-ID tests in `make integration` use a fresh, network-isolated Nextcloud container with disposable accounts, separate from the local pod checks below.

## Package and local install

From the repository root, `make help` lists the targets. `make build` writes the installable archive. The archive has one top-level folder named `secure_storage_diagnosis`, `LICENSE`, `CHANGELOG.md`, and no AppleDouble `._` members. `make diagnosis-install` installs and enables the app on the local pod. `make diagnosis-enable` enables an already copied app. `make diagnosis-disable` disables the app on that pod. `make diagnosis-remove` removes the installed app from that pod. If the app is enabled, remove disables it first. Remove deletes only Secure Storage Diagnosis and its files under `custom_apps`. It does not delete other Nextcloud data. After remove, `make diagnosis-install` can install a new archive. `make diagnosis-run` runs the diagnosis on that pod. `SCANNER_URL` and `SCANNER_TOKEN` pass the optional scanner URL and bearer token.

## Remove leftover install record

Nextcloud stores one `installed_version` per app id. Deleting the app folder does not clear that record. `php occ app:remove secure_storage_diagnosis` is the normal uninstall. If the files are already gone, `php occ app:list` may omit the app, and `app:remove` prints `App 'secure_storage_diagnosis' is not installed. Nothing to remove.` A successful `app:remove` still leaves `installed_version`. Instance admin reads the version from leftover `info.xml` files, so leftover 0.2.0 files can still show 0.2.0 while `installed_version` is 0.4.0.

On the local pod, `make diagnosis-remove` runs the uninstall and then clears the leftover record. After remove it fails if `installed_version` is still present or admin still shows the app as enabled.

To clear the leftover record by hand inside the instance:

```
php occ app:remove secure_storage_diagnosis
php occ config:app:delete secure_storage_diagnosis installed_version
php occ config:app:delete secure_storage_diagnosis enabled
php occ config:app:delete secure_storage_diagnosis last_report
```

If `app:remove` cannot run because the files are gone, run the three `config:app:delete` commands. Then confirm that `php occ config:app:get secure_storage_diagnosis installed_version` fails, that `php occ config:app:get secure_storage_diagnosis last_report` fails, and that admin no longer lists the app.

Nextcloud runs uninstall repair steps when the app is disabled and when it is removed. Disable and remove both clear the stored last report.

## Limits

Secure Storage Diagnosis is released and maintained as part of Secure Storage. The current 0.4.0 archive is not listed on the App Store yet. The owner creates the store account and uploads the signed release. `make diagnosis-certificate`, `make diagnosis-register`, and `make diagnosis-sign` run the local certificate, registration-signature, and signing steps. This repository does not deploy the app to Hetzner. After the listing exists, install it from the share Apps menu. The share catalog is `https://apps.your-storageshare.de`. A public listing on `https://apps.nextcloud.com` may still need a Hetzner catalog step. Hetzner documents no custom-app upload. Store metadata lives in `appinfo/info.xml` and `CHANGELOG.md`. The App Store reads those files from the signed release archive.

Local Podman uses SQLite and HTTP on `http://127.0.0.1:8081/`. Storage Share uses Redis, HTTPS, and the Hetzner catalog. A local pass is not hosted acceptance. `make pod-restart` keeps the local container data. `make pod-down` removes the container. `make pod-status` checks that Nextcloud is installed and not in maintenance, besides the pinned versions. `make integration` validates the packaged manifest against the official Nextcloud XSD and, when the disposable local pod is present, installs the app and runs OCC diagnosis.
