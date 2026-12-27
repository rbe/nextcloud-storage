# Share Diagnosis

Admin diagnosis app for Storage Share checks. This is not the storage app.

Target: Nextcloud 34.0.6 and PHP 8.5.13. Public Nextcloud APIs only.

## What it checks after install

From inside the instance, as an administrator:

- Outbound HTTPS on port 443, including an optional scanner URL.
- Whether the End-to-End Encryption app is enabled, and E2EE folder locations from the public Files API `isEncrypted()` flag on folders.
- Primary storage type as far as public APIs can show it: object-store system config, home storage id, mount type, and mount provider.
- Outbound filtering as far as requests from the instance can show it: HTTPS 443, HTTP 80, and HTTPS 8443.
- Outbound-address stability as far as repeated requests during one run can show it.
- Whether a Files API replace keeps the Nextcloud file id.

A generic HTTPS 443 probe does not prove the route to the user scanner. Long-term outbound-address stability is not proven by one run. Public APIs do not name the host disk or the provider product.

## Run

Administration settings → Share Diagnosis → Run diagnosis.

Or:

```
php occ share_diagnosis:run --scanner-url=https://scanner.example/health --user=admin
```

## Package

From the repository root:

```
make dist
```

That writes `build/share_diagnosis-<version>.tar.gz`. The archive contains one top-level folder named `share_diagnosis`.

## Install on the local pod

Start the local Nextcloud pod, then install and enable the app:

```
make pod-up
make diagnosis-install
```

`make diagnosis-install` builds the archive, copies it into the local pod, and enables the app. `make diagnosis-enable` enables an already copied app.

## Limits

This app is not published to the App Store and is not deployed to Hetzner by this repository. Running it on Storage Share is a later install step.
