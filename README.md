# Secure Storage

This repository holds Nextcloud apps for Secure Storage.

Make is the interface. Run `make help` for the topics, and `make help TOPIC=project` for the targets of this project.

Secure Storage Diagnosis is part of Secure Storage. It is the admin diagnosis app in `secure_storage_diagnosis/`. It is released and maintained. The storage app that speaks the signed protocol is not in this repository yet.

Settled rules are in `docs/adr/`. Open work is in `docs/roadmap/`. Terms are in `docs/glossary.md`.

See `secure_storage_diagnosis/README.md` for the dashboard, the combined JSON report, what the diagnosis app checks after install, and the local versus hosted limits.

`make build` writes the installable archive and checks `appinfo/info.xml` against the official Nextcloud App Store schema. The archive holds `LICENSE` and `CHANGELOG.md`, and it has no AppleDouble `._` members. `make integration` repeats that packaging check. A local archive is not a Hetzner install. Release of Secure Storage Diagnosis uses the public App Store. The app is not listed yet.

`make diagnosis-certificate` creates the App Store key and CSR under `~/.nextcloud/certificates`. `make diagnosis-register` prints the registration signature of the app id. `make diagnosis-sign` signs the app with the local pod and writes the signed archive. These targets do not submit the CSR, create a store account, or upload a release.

`make clean` removes every `build/secure_storage_diagnosis-*.tar.gz` archive and the staging folder `build/secure_storage_diagnosis`. Make gate artifacts in `build/` stay, including `build/host-tools`, `build/coverage`, `build/logs`, and `build/gates.ok`.
