# Changelog

All notable changes to Secure Storage Diagnosis are in this file. The format follows Keep a Changelog.

## 0.4.0 – 2026-12-28

### Added

- Combined diagnosis report with bounded system facts on the dashboard and in the JSON export
- Download JSON for `secure-storage-diagnosis-report.json`

### Changed

- The dashboard keeps system status, Secure Storage suitability, and test results, including the instance URL and the HTTPS check
- Opening the settings page reads End-to-End Encryption app state and does not walk user folders
- The scanner URL must be a public HTTPS host on port 443, and the scanner probe does not follow redirects
- Disable and remove clear the stored last report

## 0.3.0 – 2026-12-28

### Added

- JSON export of the diagnosis report beside the dashboard

## 0.2.0 – 2026-12-27

### Added

- Admin diagnosis dashboard for Storage Share checks
- OCC command `secure_storage_diagnosis:run`

## 0.1.0 – 2026-12-27

### Added

- First diagnosis app for Storage Share checks from inside the instance
