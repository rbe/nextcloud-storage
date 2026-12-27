APP_ID := share_diagnosis
APP_SRC := $(APP_ID)
BUILD_DIR := build
VERSION := $(shell sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' $(APP_SRC)/appinfo/info.xml)
ARCHIVE := $(BUILD_DIR)/$(APP_ID)-$(VERSION).tar.gz

POD_NAME ?= nextcloud-local
CONTAINER_NAME ?= nextcloud-local-app
IMAGE_NAME ?= localhost/nextcloud-storage-local:34.0.6
HOST_PORT ?= 8081
NEXTCLOUD_ADMIN_USER ?= admin
NEXTCLOUD_ADMIN_PASSWORD ?= adminadmin

.PHONY: dist clean image pod-build pod-up pod-start pod-down pod-stop pod-restart pod-status diagnosis-install diagnosis-enable

# Build an installable Nextcloud app archive.
# The archive contains one top-level folder named share_diagnosis.
dist: clean
	@test -n "$(VERSION)" || (echo "Could not read app version from $(APP_SRC)/appinfo/info.xml" >&2; exit 1)
	mkdir -p $(BUILD_DIR)
	cp -a $(APP_SRC) $(BUILD_DIR)/$(APP_ID)
	tar -C $(BUILD_DIR) -czf $(ARCHIVE) $(APP_ID)
	@echo "Wrote $(ARCHIVE)"

clean:
	rm -rf $(BUILD_DIR)

# Build the local Nextcloud image pinned to 34.0.6 and PHP 8.5.13.
image pod-build:
	podman build --file podman/Containerfile --tag $(IMAGE_NAME) .
	@echo "Built $(IMAGE_NAME)"

# Start the local Nextcloud pod. Builds the image first if needed.
pod-up pod-start: image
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
			$(IMAGE_NAME); \
	fi
	@$(MAKE) pod-status

pod-down pod-stop:
	@if podman pod exists $(POD_NAME); then \
		podman pod stop $(POD_NAME); \
		podman pod rm $(POD_NAME); \
	fi

pod-restart: pod-down pod-up

pod-status:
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
	echo "Nextcloud $$nc_version on PHP $$php_version is answering at http://127.0.0.1:$(HOST_PORT)/"; \
	cat /tmp/nextcloud-local-status.json; \
	echo

# Build the archive, copy it into the local pod, and enable Share Diagnosis.
diagnosis-install: dist pod-status
	podman cp $(ARCHIVE) $(CONTAINER_NAME):/tmp/$(APP_ID)-$(VERSION).tar.gz
	podman exec $(CONTAINER_NAME) rm -rf /var/www/html/custom_apps/$(APP_ID)
	podman exec $(CONTAINER_NAME) tar -C /var/www/html/custom_apps -xzf /tmp/$(APP_ID)-$(VERSION).tar.gz
	podman exec $(CONTAINER_NAME) chown -R www-data:www-data /var/www/html/custom_apps/$(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:enable $(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:list | grep -F "$(APP_ID)"

diagnosis-enable: pod-status
	podman exec -u www-data $(CONTAINER_NAME) php occ app:enable $(APP_ID)
	podman exec -u www-data $(CONTAINER_NAME) php occ app:list | grep -F "$(APP_ID)"
