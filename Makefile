OWNER = rbe
APP_ID := secure_storage_diagnosis
APP_SRC := $(APP_ID)
BUILD_DIR := build
VERSION := $(shell sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' $(APP_SRC)/appinfo/info.xml)
ARCHIVE := $(BUILD_DIR)/$(APP_ID)-$(VERSION).tar.gz

POD_NAME ?= nextcloud-local
CONTAINER_NAME ?= nextcloud-local-app
# make image builds the local Nextcloud. It is no delivery, and nothing
# publishes it. IMAGE_NAME belongs to the shared makefiles.
CONTAINERFILE = podman/Containerfile
LOCAL_IMAGE ?= localhost/nextcloud-storage-local:34.0.6
HOST_PORT ?= 8081
NEXTCLOUD_ADMIN_USER ?= admin
NEXTCLOUD_ADMIN_PASSWORD ?= adminadmin
CERT_DIR ?= $(HOME)/.nextcloud/certificates
APP_KEY := $(CERT_DIR)/$(APP_ID).key
APP_CSR := $(CERT_DIR)/$(APP_ID).csr
APP_CRT := $(CERT_DIR)/$(APP_ID).crt
SIGNED_ARCHIVE := $(BUILD_DIR)/$(APP_ID)-$(VERSION)-signed.tar.gz

SHELL_FILES = scripts/check-repository.sh scripts/check-manifest.sh scripts/run-integration.sh scripts/test-file-id.sh
SHELL_TESTS = tests

# The tests need PHP, xmllint, and make beside bats and kcov, so these tools
# run in the tool image of tools/Containerfile. In that container make runs in
# host mode, because the image holds the tools and no Podman.
ifneq ($(TOOLS),host)
APP_TOOLS = $(TOOL_RUN) $(TOOL_IMAGE)
BATS = podman run --quiet $(SHELL_OPTS) -e TOOLS=host $(TOOL_IMAGE) bats
KCOV = podman run --quiet $(SHELL_OPTS) -e TOOLS=host $(TOOL_IMAGE) kcov
KCOV_BATS = bats
endif

SETUP_CMD = true
BUILD_CMD = set -eu; \
	export COPYFILE_DISABLE=1; \
	test -n "$(VERSION)" || (echo "Could not read app version from $(APP_SRC)/appinfo/info.xml" >&2; exit 1); \
	rm -rf "$(BUILD_DIR)/$(APP_ID)" "$(ARCHIVE)"; \
	mkdir -p "$(BUILD_DIR)"; \
	cp -a "$(APP_SRC)" "$(BUILD_DIR)/$(APP_ID)"; \
	find "$(BUILD_DIR)/$(APP_ID)" -name '._*' -delete; \
	tar -C "$(BUILD_DIR)" -czf "$(ARCHIVE)" "$(APP_ID)"; \
	$(APP_TOOLS) sh ./scripts/check-manifest.sh "$(ARCHIVE)"; \
	echo "Wrote $(ARCHIVE)"
TEST_CMD = set -eu; $(BATS) -r $(SHELL_TESTS); $(APP_TOOLS) php tests/php/run.php
INTEGRATION_CMD = sh ./scripts/run-integration.sh && $(THIS_MAKE) image && \
	podman run --rm --network=none --user www-data --entrypoint sh \
		-v "$(CURDIR)/$(APP_SRC)":/diagnosis:ro,Z \
		-v "$(CURDIR)/scripts/test-file-id.sh":/test-file-id.sh:ro,Z \
		-v "$(CURDIR)/tests/file-id.php":/file-id.php:ro,Z \
		$(LOCAL_IMAGE) /test-file-id.sh
FORMAT_CMD = $(SHFMT) -d $(SHELL_FILES) $(SHELL_TESTS)
FORMAT_FIX_CMD = $(SHFMT) -w $(SHELL_FILES) $(SHELL_TESTS)
LINT_CMD = $(SHELLCHECK) -x $(SHELL_FILES)
COVERAGE_CMD = $(SHELL_COVERAGE)
TEST_CHANGED_RUNNER = $(BATS)
HOST_TARGETS = pod-status diagnosis-certificate diagnosis-register diagnosis-sign

# After a merge that raises the version, the CI job release-tag creates the
# tag vX.Y.Z. tag.mk reads no XML, so apm.yml repeats the version of
# appinfo/info.xml. scripts/check-repository.sh compares the two.
TAG_VERSION_FILE = apm.yml

include .claude/skills/r-github-pipeline/sdlc.mk
include .claude/skills/r-shell/shell.mk

# help-group: Project

.PHONY: dist clean pod-build pod-up pod-start pod-down pod-stop pod-restart pod-status diagnosis-install diagnosis-enable diagnosis-disable diagnosis-remove diagnosis-run diagnosis-certificate diagnosis-register diagnosis-sign

dist: build ## Build the installable Secure Storage Diagnosis archive

clean: ## Remove every Secure Storage Diagnosis archive and the staging folder
	rm -rf "$(BUILD_DIR)/$(APP_ID)"
	rm -f "$(BUILD_DIR)/$(APP_ID)-"*.tar.gz
	rm -f "$(BUILD_DIR)/$(APP_ID).signature.b64"

pod-build: image ## Build the local Nextcloud image pinned to 34.0.6 and PHP 8.5.13

pod-up: image ## Start the local Nextcloud pod
	@if ! podman pod exists $(POD_NAME); then \
		podman pod create --name $(POD_NAME) --publish $(HOST_PORT):80; \
	fi
	@if podman container exists $(CONTAINER_NAME); then \
		if [ "$$(podman inspect --format '{{.State.Running}}' $(CONTAINER_NAME))" != "true" ]; then \
			podman start $(CONTAINER_NAME); \
		fi; \
	else \
		podman run --detach \
			--pod $(POD_NAME) \
			--name $(CONTAINER_NAME) \
			--env SQLITE_DATABASE=nextcloud \
			--env NEXTCLOUD_ADMIN_USER=$(NEXTCLOUD_ADMIN_USER) \
			--env NEXTCLOUD_ADMIN_PASSWORD=$(NEXTCLOUD_ADMIN_PASSWORD) \
			--env NEXTCLOUD_TRUSTED_DOMAINS=localhost \
			$(LOCAL_IMAGE); \
	fi
	@$(MAKE) pod-status

pod-start: pod-up ## Start the local Nextcloud pod

pod-down: ## Stop and remove the local Nextcloud pod
	@if podman pod exists $(POD_NAME); then \
		podman pod stop $(POD_NAME); \
		podman pod rm $(POD_NAME); \
	fi

pod-stop: ## Stop the local Nextcloud pod and keep its container data
	@if podman container exists $(CONTAINER_NAME); then \
		podman stop $(CONTAINER_NAME); \
	fi
	@if podman pod exists $(POD_NAME); then \
		podman pod stop $(POD_NAME); \
	fi

pod-restart: pod-stop pod-up ## Restart the local Nextcloud pod and keep container data

pod-status: ## Host: Check that the local Nextcloud pod answers on the pinned versions
	@if ! podman pod exists $(POD_NAME); then \
		echo "Pod $(POD_NAME) is not created" >&2; \
		exit 1; \
	fi
	@if ! podman container exists $(CONTAINER_NAME); then \
		echo "Container $(CONTAINER_NAME) is not created" >&2; \
		exit 1; \
	fi
	@echo "Waiting for Nextcloud on http://127.0.0.1:$(HOST_PORT)/status.php"
	@ok=0; \
	for _ in $$(seq 1 90); do \
		if curl --fail --silent --show-error "http://127.0.0.1:$(HOST_PORT)/status.php" >/tmp/nextcloud-local-status.json 2>/dev/null; then \
			ok=1; \
			break; \
		fi; \
		sleep 2; \
	done; \
	if [ "$$ok" != "1" ]; then \
		echo "Nextcloud did not answer on port $(HOST_PORT)" >&2; \
		podman logs $(CONTAINER_NAME) >&2 || true; \
		exit 1; \
	fi; \
	php_version=$$(podman exec $(CONTAINER_NAME) php -r 'echo PHP_VERSION;'); \
	nc_version=$$(podman exec $(CONTAINER_NAME) php -r 'include "/var/www/html/version.php"; echo $$OC_VersionString;'); \
	if [ "$$php_version" != "8.5.13" ]; then \
		echo "Expected PHP 8.5.13, got $$php_version" >&2; \
		exit 1; \
	fi; \
	if [ "$$nc_version" != "34.0.6" ]; then \
		echo "Expected Nextcloud 34.0.6, got $$nc_version" >&2; \
		exit 1; \
	fi; \
	if ! grep -Eq '"installed"[[:space:]]*:[[:space:]]*true' /tmp/nextcloud-local-status.json; then \
		echo "Nextcloud is not installed" >&2; \
		exit 1; \
	fi; \
	if grep -Eq '"maintenance"[[:space:]]*:[[:space:]]*true' /tmp/nextcloud-local-status.json; then \
		echo "Nextcloud is in maintenance mode" >&2; \
		exit 1; \
	fi; \
	echo "Nextcloud $$nc_version on PHP $$php_version is answering at http://127.0.0.1:$(HOST_PORT)/"; \
	cat /tmp/nextcloud-local-status.json; \
	echo

diagnosis-install: dist pod-status ## Install and enable Secure Storage Diagnosis on the local pod
	podman cp $(ARCHIVE) $(CONTAINER_NAME):/tmp/$(APP_ID)-$(VERSION).tar.gz
	podman exec $(CONTAINER_NAME) rm -rf /var/www/html/custom_apps/$(APP_ID)
	podman exec $(CONTAINER_NAME) tar -C /var/www/html/custom_apps -xzf /tmp/$(APP_ID)-$(VERSION).tar.gz
	podman exec $(CONTAINER_NAME) chown -R www-data:www-data /var/www/html/custom_apps/$(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:enable $(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:list | grep -F "$(APP_ID)"

diagnosis-enable: pod-status ## Enable an already copied Secure Storage Diagnosis app on the local pod
	podman exec -u www-data $(CONTAINER_NAME) php occ app:enable $(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:list | grep -F "$(APP_ID)"

diagnosis-disable: pod-status ## Disable Secure Storage Diagnosis on the local pod
	podman exec -u www-data $(CONTAINER_NAME) php occ app:disable $(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:list --disabled | grep -F "$(APP_ID)"

diagnosis-remove: pod-status ## Remove Secure Storage Diagnosis from the local pod and clear leftover installed_version
	@# Nextcloud stores one installed_version per app id. Deleting the folder does not clear that record.
	@# occ app:remove is the normal uninstall. If the files are already gone, occ app:list may omit the app,
	@# and app:remove prints: App 'secure_storage_diagnosis' is not installed. Nothing to remove.
	@# A successful app:remove still leaves installed_version. Admin reads leftover info.xml, so leftover
	@# 0.2.0 files can still show 0.2.0 while installed_version is 0.4.0.
	@# Hand commands inside the instance:
	@#   php occ app:remove secure_storage_diagnosis
	@#   php occ config:app:delete secure_storage_diagnosis installed_version
	@#   php occ config:app:delete secure_storage_diagnosis enabled
	@#   php occ config:app:delete secure_storage_diagnosis last_report
	@listed=$$(podman exec -u www-data $(CONTAINER_NAME) php occ app:list); \
	if printf '%s\n' "$$listed" | grep -F "$(APP_ID)" >/dev/null; then \
		enabled=$$(podman exec -u www-data $(CONTAINER_NAME) php occ app:list --enabled); \
		if printf '%s\n' "$$enabled" | grep -F "$(APP_ID)" >/dev/null; then \
			podman exec -u www-data $(CONTAINER_NAME) php occ app:disable $(APP_ID); \
		fi; \
		podman exec -u www-data $(CONTAINER_NAME) php occ app:remove $(APP_ID); \
	else \
		podman exec -u www-data $(CONTAINER_NAME) php occ app:remove $(APP_ID) || true; \
	fi
	podman exec -u www-data $(CONTAINER_NAME) php occ config:app:delete $(APP_ID) installed_version
	podman exec -u www-data $(CONTAINER_NAME) php occ config:app:delete $(APP_ID) enabled
	podman exec -u www-data $(CONTAINER_NAME) php occ config:app:delete $(APP_ID) last_report
	podman exec $(CONTAINER_NAME) rm -rf /var/www/html/custom_apps/$(APP_ID)
	@if podman exec -u www-data $(CONTAINER_NAME) php occ app:list | grep -F "$(APP_ID)" >/dev/null; then \
		echo "Secure Storage Diagnosis is still installed" >&2; \
		exit 1; \
	fi
	@if podman exec $(CONTAINER_NAME) test -d /var/www/html/custom_apps/$(APP_ID); then \
		echo "Secure Storage Diagnosis files are still present" >&2; \
		exit 1; \
	fi
	@if podman exec -u www-data $(CONTAINER_NAME) php occ config:app:get $(APP_ID) installed_version >/dev/null 2>&1; then \
		echo "Secure Storage Diagnosis installed_version is still present" >&2; \
		exit 1; \
	fi
	@enabled_value=$$(podman exec -u www-data $(CONTAINER_NAME) php occ config:app:get $(APP_ID) enabled 2>/dev/null || true); \
	if [ "$$enabled_value" = "yes" ]; then \
		echo "Secure Storage Diagnosis admin install record is still enabled" >&2; \
		exit 1; \
	fi
	@if podman exec -u www-data $(CONTAINER_NAME) php occ config:app:get $(APP_ID) last_report >/dev/null 2>&1; then \
		echo "Secure Storage Diagnosis last_report is still present" >&2; \
		exit 1; \
	fi

diagnosis-run: pod-status ## Run Secure Storage Diagnosis on the local pod
	podman exec -u www-data --env SCANNER_TOKEN $(CONTAINER_NAME) php occ $(APP_ID):run --user=$(NEXTCLOUD_ADMIN_USER) $(if $(SCANNER_URL),--scanner-url=$(SCANNER_URL),)

diagnosis-certificate: ## Host: Create the App Store key and CSR in CERT_DIR
	@if ! command -v openssl >/dev/null 2>&1; then \
		echo "openssl is required to create the App Store key and CSR" >&2; \
		exit 1; \
	fi
	@mkdir -p "$(CERT_DIR)"
	@if [ -f "$(APP_KEY)" ]; then \
		echo "Refusing to overwrite existing key $(APP_KEY)" >&2; \
		exit 1; \
	fi
	openssl req -nodes -newkey rsa:4096 -keyout "$(APP_KEY)" -out "$(APP_CSR)" -subj "/CN=$(APP_ID)"
	@chmod 600 "$(APP_KEY)"
	@echo "Wrote $(APP_KEY) and $(APP_CSR)"
	@echo "Keep the key secret. Submit the CSR yourself. An AI tool must not add the certificate Signed-off-by line."

diagnosis-register: ## Host: Print the App Store registration signature for the app id
	@if ! command -v openssl >/dev/null 2>&1; then \
		echo "openssl is required to sign the app id" >&2; \
		exit 1; \
	fi
	@if [ ! -f "$(APP_KEY)" ]; then \
		echo "Missing key $(APP_KEY). Run make diagnosis-certificate first." >&2; \
		exit 1; \
	fi
	@printf '%s' "$(APP_ID)" | openssl dgst -sha512 -sign "$(APP_KEY)" | openssl base64
	@echo "Register the app on the App Store with this signature and $(APP_CRT). The private key is not uploaded."

diagnosis-sign: pod-status ## Host: Sign the diagnosis app and archive with the local pod occ
	@if ! command -v openssl >/dev/null 2>&1; then \
		echo "openssl is required to sign the release archive" >&2; \
		exit 1; \
	fi
	@if [ ! -f "$(APP_KEY)" ]; then \
		echo "Missing key $(APP_KEY). Run make diagnosis-certificate first." >&2; \
		exit 1; \
	fi
	@if [ ! -f "$(APP_CRT)" ]; then \
		echo "Missing certificate $(APP_CRT). Wait until Nextcloud issues the certificate." >&2; \
		exit 1; \
	fi
	$(MAKE) dist
	podman exec $(CONTAINER_NAME) rm -rf /tmp/$(APP_ID) /tmp/$(APP_ID).key /tmp/$(APP_ID).crt
	podman cp "$(BUILD_DIR)/$(APP_ID)" $(CONTAINER_NAME):/tmp/$(APP_ID)
	podman cp "$(APP_KEY)" $(CONTAINER_NAME):/tmp/$(APP_ID).key
	podman cp "$(APP_CRT)" $(CONTAINER_NAME):/tmp/$(APP_ID).crt
	podman exec $(CONTAINER_NAME) chown -R www-data:www-data /tmp/$(APP_ID) /tmp/$(APP_ID).key /tmp/$(APP_ID).crt
	podman exec -u www-data $(CONTAINER_NAME) php occ integrity:sign-app \
		--privateKey=/tmp/$(APP_ID).key \
		--certificate=/tmp/$(APP_ID).crt \
		--path=/tmp/$(APP_ID)
	podman cp $(CONTAINER_NAME):/tmp/$(APP_ID)/appinfo/signature.json "$(BUILD_DIR)/$(APP_ID)/appinfo/signature.json"
	podman exec $(CONTAINER_NAME) rm -rf /tmp/$(APP_ID) /tmp/$(APP_ID).key /tmp/$(APP_ID).crt
	@if [ ! -f "$(BUILD_DIR)/$(APP_ID)/appinfo/signature.json" ]; then \
		echo "Signing did not write appinfo/signature.json" >&2; \
		exit 1; \
	fi
	tar -C "$(BUILD_DIR)" -czf "$(SIGNED_ARCHIVE)" "$(APP_ID)"
	$(APP_TOOLS) sh ./scripts/check-manifest.sh "$(SIGNED_ARCHIVE)"
	openssl dgst -sha512 -sign "$(APP_KEY)" "$(SIGNED_ARCHIVE)" | openssl base64 > "$(BUILD_DIR)/$(APP_ID).signature.b64"
	@echo "Wrote $(SIGNED_ARCHIVE)"
	@echo "Wrote $(BUILD_DIR)/$(APP_ID).signature.b64"
	@echo "This repository does not upload the signed archive."
