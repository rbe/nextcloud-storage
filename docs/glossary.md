# Glossary

Each row is one term that the user and the agents use for one thing. `r-record` writes each row. The communication contract says when an agent reads this file.

| Term | Meaning | Path |
| --- | --- | --- |
| App Store | The public Nextcloud app listing used after publication. | none |
| Secure Storage Diagnosis | The diagnosis part of Secure Storage. It is released and maintained. | secure_storage_diagnosis |
| Storage Share | The user’s Hetzner Nextcloud share that later installs the published app. | none |
| app object id | The app-assigned id of a managed object, stable across rename and move. | none |
| change feed | The app protocol listing of object changes from a stored cursor. | none |
| combined report | The Secure Storage Diagnosis report that keeps the visual dashboard and the JSON export and adds a bounded system-facts section. | secure_storage_diagnosis |
| content signature | The client Ed25519 signature over content hash, app object id, and revision. | none |
| dashboard | The admin page of Secure Storage Diagnosis that shows system status, system facts, storage app evaluation, and test results. | secure_storage_diagnosis/templates/admin.php |
| diagnosis app | The admin diagnosis app of Secure Storage that checks Storage Share facts from inside an instance. | secure_storage_diagnosis |
| envelope | The versioned seekable client-encryption format of an encrypted file. | none |
| home storage | The owning user’s own Nextcloud files, the only hook scope. | none |
| JSON export | The downloadable combined diagnosis report of Secure Storage Diagnosis, beside the visual dashboard. | secure_storage_diagnosis/lib/Service/ReportExport.php |
| local pod | The Podman Nextcloud used for local development, pinned to 34.0.6 and PHP 8.5.13. | podman/Containerfile |
| recovery copy | The second encrypted copy kept away from the share before a write is called protected. | none |
| scan problem | A scan outage, timeout, or unscannable file, logged and shown, with access continuing. | none |
| storage app | The Nextcloud app that will speak the signed protocol. It is not built yet. | none |
| system facts | The bounded host facts that Secure Storage Diagnosis reads with public Nextcloud and PHP APIs for the combined report. | secure_storage_diagnosis/lib/Service/SystemFacts.php |
