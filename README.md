# nextcloud-storage

This repository holds Nextcloud apps for the storage project.

## Local Nextcloud

Use the Makefile to build and run a local Podman Nextcloud pinned to Nextcloud 34.0.6 and PHP 8.5.13:

```
make image
make pod-up
make pod-status
make pod-logs
make pod-restart
make pod-down
```

`make image` and `make pod-build` build the image. `make pod-up` and `make pod-start` start the pod. `make pod-down` and `make pod-stop` stop and remove it.

The instance answers at `http://127.0.0.1:8081/`. The default local admin is `admin` / `adminadmin`. The scripts in `podman/` remain available, but the Makefile is the entry point.

## Share Diagnosis

`share_diagnosis/` is a separate admin diagnosis app. It checks Storage Share facts from inside an instance. It is not the storage app.

The storage app is not in this repository yet. The storage brief is not ready to build from.

Build an installable archive with `make dist`. The archive is written to `build/share_diagnosis-<version>.tar.gz`.

See `share_diagnosis/README.md`.
