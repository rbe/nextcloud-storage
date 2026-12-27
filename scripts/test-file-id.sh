#!/bin/sh
# id: ADR-2026-12-27-ewt
# id: ADR-2026-12-27-j2b
set -eu

# Only make integration: a new container, no network, no existing installation.
mkdir /tmp/file-id-instance
cd /tmp/file-id-instance
cp -R /usr/src/nextcloud/. .
cp -R /diagnosis apps/secure_storage_diagnosis
OC_PASS=$(php -r 'echo bin2hex(random_bytes(24));')
export OC_PASS
php occ maintenance:install --database=sqlite --admin-user=fixture-admin --admin-pass="$OC_PASS"
php occ user:add --password-from-env fixture-file
php occ user:add --password-from-env fixture-empty
unset OC_PASS
php occ app:enable secure_storage_diagnosis

php /file-id.php seed
php occ secure_storage_diagnosis:run >/tmp/default.json
php occ secure_storage_diagnosis:run --user=fixture-file >/tmp/file.json
php occ secure_storage_diagnosis:run --user=fixture-empty >/tmp/empty.json
php occ secure_storage_diagnosis:run --user=missing >/tmp/missing.json
php occ secure_storage_diagnosis:run --file-id-probe >/tmp/probe.json
php /file-id.php verify
