# Secure Storage Diagnosis

Admin diagnosis dashboard for Storage Share checks. This is not the storage app.

Target: Nextcloud 34.0.6 and PHP 8.5.13. Public Nextcloud APIs only.

## Dashboard

Administration settings → Secure Storage Diagnosis shows:

- System status from the existing diagnosis checks: Nextcloud version, PHP version, End-to-End Encryption app state, and primary storage type as far as public APIs can show it.
- Secure Storage suitability. Each requirement is met, a limitation, or unknown, with the reason and the next step. The storage app is not built yet, so the evaluation does not report a pass for it. A probe is not a scan, a durable write, or Storage Share acceptance.
- Test results after a run, including the URL this instance is reached at, the HTTPS URL when the instance is reached over HTTPS, the result of the HTTPS check, and the optional scanner HTTPS URL test result as a separate item. File-id replace is skipped.

## What it checks after install

From inside the instance, as an administrator:

- Outbound HTTPS on port 443, including an optional scanner URL.
- Whether the End-to-End Encryption app is enabled, and E2EE folder locations from the public Files API `isEncrypted()` flag on folders.
- Primary storage type as far as public APIs can show it: object-store system config, home storage id, mount type, and mount provider.
- Outbound filtering as far as requests from the instance can show it: HTTPS 443, HTTP 80, and HTTPS 8443.
- Outbound-address stability as far as repeated requests during one run can show it.

A generic HTTPS 443 probe does not prove the route to the user scanner. Long-term outbound-address stability is not proven by one run. Public APIs do not name the host disk or the provider product.

## Run

Administration settings → Secure Storage Diagnosis → Run diagnosis.

Or `php occ secure_storage_diagnosis:run` inside the instance. `--scanner-url` adds the optional scanner check. `--user` limits the primary storage check to one account. It does not limit the E2EE folder scan or authorize any file-id test.

## File-id replace safety

The dashboard and OCC skip file-id replace on every installed instance. `checks.file_id_replace` reports `ran: false`, `status: skipped`, and a reason. The ID and content outcomes are `null`, and suitability is **Unknown**. Running diagnosis again cannot establish support.

The file-id check does not select an account, create a file, or perform cleanup. Leave any existing `SecureStorageDiagnosisProbe` file or folder alone: the name does not establish ownership. Nextcloud 34's public Files API writes and deletes by path. A move or replacement can change which file a path refers to between an ID check and a write or delete, even with random names.

For a local check, `make integration` creates a fresh, network-isolated Nextcloud container with disposable accounts. It verifies replacement bytes and file ID there and checks that diagnosis preserves existing files. It does not use the local pod or measure Storage Share behavior.

## Package and local install

From the repository root, `make help` lists the targets. `make build` writes the installable archive. `make diagnosis-install` installs and enables the app on the local pod. `make diagnosis-run` runs the diagnosis on that pod.

## Limits

This app is not published to the App Store and is not deployed to Hetzner by this repository. Running it on Storage Share is a later install step. The share catalog is `https://apps.your-storageshare.de`. A public listing on `https://apps.nextcloud.com` may still need a Hetzner catalog step. Hetzner documents no custom-app upload.
