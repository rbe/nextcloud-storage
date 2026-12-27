APP_ID := share_diagnosis
APP_SRC := $(APP_ID)
BUILD_DIR := build
VERSION := $(shell sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' $(APP_SRC)/appinfo/info.xml)
ARCHIVE := $(BUILD_DIR)/$(APP_ID)-$(VERSION).tar.gz

.PHONY: dist clean pod-up pod-down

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

pod-up:
	./podman/start-pod.sh

pod-down:
	./podman/stop-pod.sh

