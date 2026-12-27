APP_ID := share_diagnosis
APP_SRC := $(APP_ID)
BUILD_DIR := build
VERSION := $(shell sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' $(APP_SRC)/appinfo/info.xml)
ARCHIVE := $(BUILD_DIR)/$(APP_ID)-$(VERSION).tar.gz

.PHONY: dist clean image pod-build pod-up pod-start pod-down pod-stop pod-restart pod-status pod-logs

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
	./podman/build-image.sh

# Start the local Nextcloud pod. Builds the image first if needed.
pod-up pod-start: image
	SKIP_BUILD=1 ./podman/start-pod.sh

pod-down pod-stop:
	./podman/stop-pod.sh

pod-restart: pod-down pod-up

pod-status:
	./podman/status-pod.sh

pod-logs:
	./podman/logs-pod.sh
