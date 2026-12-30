# Secure Storage

This repository holds Nextcloud apps for Secure Storage.

Make is the interface. Run `make help` for the targets.

Secure Storage Diagnosis is the separate admin diagnosis app in `secure_storage_diagnosis/`. It is not the storage app. The storage app is not in this repository yet.

Settled rules are in `docs/adr/`. Open work is in `docs/roadmap/`. Terms are in `docs/glossary.md`.

See `secure_storage_diagnosis/README.md` for the dashboard, the combined JSON report, what the diagnosis app checks after install, and the local versus hosted limits.

`make build` writes the installable archive and checks `appinfo/info.xml` against the official Nextcloud App Store schema. The archive holds `LICENSE` and `CHANGELOG.md`, and it has no AppleDouble `._` members. `make integration` repeats that packaging check. A local archive is not a Hetzner install. This repository does not publish the app to the App Store.

`make clean` removes every `build/secure_storage_diagnosis-*.tar.gz` archive and the staging folder `build/secure_storage_diagnosis`. Make gate artifacts in `build/` stay, including `build/host-tools`, `build/coverage`, `build/logs`, and `build/gates.ok`.
