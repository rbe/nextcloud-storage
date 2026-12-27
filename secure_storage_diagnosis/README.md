# Secure Storage Diagnosis

Admin diagnosis dashboard for Storage Share checks. This is not the storage app.

Target: Nextcloud 34.0.6 and PHP 8.5.13. Public Nextcloud APIs only.

## Dashboard

Administration settings → Secure Storage Diagnosis shows:

- System status from the existing diagnosis checks: Nextcloud version, PHP version, End-to-End Encryption app state, and primary storage type as far as public APIs can show it.
- Secure Storage suitability. Each requirement is met, a limitation, or unknown, with the reason and the next step. The storage app is not built yet, so the evaluation does not report a pass for it. A probe is not a scan, a durable write, or Storage Share acceptance.
- Test results after a run, including the URL this instance is reached at, the HTTPS URL when the instance is reached over HTTPS, the result of the HTTPS check, the file-id replace outcome, and the optional scanner HTTPS URL test result as a separate item.

## What it checks after install

From inside the instance, as an administrator:

- Outbound HTTPS on port 443, including an optional scanner URL. The scanner probe authenticates with a bearer token. HTTP 2xx counts as readiness. HTTP 4xx counts as connectivity only. A probe is not a scan. The token is not logged or shown.
- Whether the End-to-End Encryption app is absent, installed and disabled, or enabled, and E2EE folder locations from the public Files API `isEncrypted()` flag on folders. An incomplete or failed folder scan is unknown.
- Primary storage type as far as public APIs can show it: object-store system config, home storage id, mount type, and mount provider.
- Outbound filtering as far as requests from the instance can show it: HTTPS 443, HTTP 80, and HTTPS 8443.
- Outbound-address stability as far as repeated requests during one run can show it.
- Whether a Files API replace keeps the Nextcloud file id and changes the stored bytes.

A generic HTTPS 443 probe does not prove the route to the user scanner. Long-term outbound-address stability is not proven by one run. Public APIs do not name the host disk or the provider product.

## Run

Administration settings → Secure Storage Diagnosis → Run diagnosis.

Or `php occ secure_storage_diagnosis:run` inside the instance, with `--scanner-url` and `--user` when those values are needed. Pass the scanner bearer token in `SCANNER_TOKEN`. Do not put the token in logs or on the dashboard after the run.

## Package and local install

From the repository root, `make help` lists the targets. `make build` writes the installable archive. `make diagnosis-install` installs and enables the app on the local pod. `make diagnosis-run` runs the diagnosis on that pod. `SCANNER_URL` and `SCANNER_TOKEN` pass the optional scanner URL and bearer token.

## Limits

This app is not published to the App Store and is not deployed to Hetzner by this repository. Running it on Storage Share is a later install step. The share catalog is `https://apps.your-storageshare.de`. A public listing on `https://apps.nextcloud.com` may still need a Hetzner catalog step. Hetzner documents no custom-app upload.

Local Podman uses SQLite and HTTP on `http://127.0.0.1:8081/`. Storage Share uses Redis, HTTPS, and the Hetzner catalog. A local pass is not hosted acceptance. `make pod-restart` keeps the local container data. `make pod-down` removes the container. `make pod-status` checks that Nextcloud is installed and not in maintenance, besides the pinned versions. `make integration` validates the packaged manifest against the official Nextcloud XSD and, when the disposable local pod is present, installs the app and runs OCC diagnosis.
