SHELL := /bin/bash
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

DC  := docker compose
PHP := $(DC) exec -u www-data php

.DEFAULT_GOAL := help
.PHONY: help env settings build up down restart ps logs sh composer drush db-cli db-dump db-import backup files-dump files-restore files-check drupal-init demo-install demo-reset

help: ## List commands
	@grep -E '^[a-z-]+:.*##' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  %-12s %s\n", $$1, $$2}'

env: ## Create .env from .env.example (random DB passwords, host UID/GID)
	@test ! -f .env || { echo ".env already exists, left untouched"; exit 0; }; \
	sed -e "s/^HOST_UID=.*/HOST_UID=$(HOST_UID)/" -e "s/^HOST_GID=.*/HOST_GID=$(HOST_GID)/" \
	    -e "s/^MARIADB_PASSWORD=.*/MARIADB_PASSWORD=$$(openssl rand -hex 16)/" \
	    -e "s/^MARIADB_ROOT_PASSWORD=.*/MARIADB_ROOT_PASSWORD=$$(openssl rand -hex 16)/" \
	    -e "s/^DRUPAL_HASH_SALT=.*/DRUPAL_HASH_SALT=$$(openssl rand -hex 32)/" \
	    .env.example > .env && chmod 600 .env && echo ".env created"

settings: ## Create web/sites/default/settings.php (not versioned) including settings.docker.php
	@test ! -f web/sites/default/settings.php || { echo "settings.php already exists, left untouched"; exit 0; }; \
	cp web/sites/default/default.settings.php web/sites/default/settings.php && \
	printf "\nif (file_exists(\$$app_root . '/' . \$$site_path . '/settings.docker.php')) {\n  include \$$app_root . '/' . \$$site_path . '/settings.docker.php';\n}\n" >> web/sites/default/settings.php && \
	echo "settings.php created"

build: ## Build the PHP image
	$(DC) build

up: ## Start the stack (http://localhost:8081, mail UI http://localhost:8025)
	$(DC) up -d

down: ## Stop the stack (volumes kept)
	$(DC) down

restart: down up ## Restart the stack

ps: ## Container status
	$(DC) ps

logs: ## Follow logs (optional: s=service)
	$(DC) logs -f $(s)

sh: ## Shell in the PHP container
	$(PHP) sh

composer: ## Run composer (c="install")
	$(PHP) composer $(c)

drush: ## Run drush (c="status")
	$(PHP) vendor/bin/drush $(c)

db-cli: ## MariaDB client as the app user
	$(DC) exec mariadb sh -c 'exec mariadb -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"'

db-dump: ## Dump the database to backups/db-<date>.sql.gz
	@mkdir -p backups
	$(DC) exec -T mariadb sh -c 'exec mariadb-dump --single-transaction -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"' | gzip > backups/db-$$(date +%Y%m%d-%H%M%S).sql.gz

db-import: ## Import a dump (f=backups/file.sql.gz)
	@test -n "$(f)" || { echo "usage: make db-import f=backups/file.sql.gz"; exit 1; }
	gunzip -c $(f) | $(DC) exec -T mariadb sh -c 'exec mariadb -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"'

backup: ## Consistent backup: database + public files + checksums, same timestamp (in backups/)
	@mkdir -p backups; ts=$$(date +%Y%m%d-%H%M%S); \
	$(DC) exec -T mariadb sh -c 'exec mariadb-dump --single-transaction -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"' | gzip > backups/db-$$ts.sql.gz && \
	tar czf backups/files-$$ts.tar.gz -C web/sites/default --exclude=files/css --exclude=files/js --exclude=files/php --exclude=files/styles files && \
	(cd backups && sha256sum db-$$ts.sql.gz files-$$ts.tar.gz > backup-$$ts.sha256) && \
	echo "backups/db-$$ts.sql.gz  backups/files-$$ts.tar.gz  backups/backup-$$ts.sha256"

files-dump: ## Archive the public files only (css/js/php/styles are regenerated) to backups/files-<date>.tar.gz
	@mkdir -p backups
	tar czf backups/files-$$(date +%Y%m%d-%H%M%S).tar.gz -C web/sites/default --exclude=files/css --exclude=files/js --exclude=files/php --exclude=files/styles files

files-restore: ## Restore the public files from an archive (f=backups/files-<date>.tar.gz)
	@test -n "$(f)" || { echo "usage: make files-restore f=backups/files-<date>.tar.gz"; exit 1; }
	tar xzf $(f) -C web/sites/default
	$(PHP) vendor/bin/drush cr

files-check: ## Check that every file entity exists on disk (fails if one is missing)
	$(PHP) vendor/bin/drush php:script /var/www/html/scripts/check-files.php

drupal-init: ## One-shot: scaffold Drupal 11 + Drush 13 in a non-empty directory (does NOT install the site)
	@test ! -f composer.json || { echo "composer.json exists, aborting"; exit 1; }
	$(PHP) sh -c 'composer create-project drupal/recommended-project:^11 /tmp/drupal --no-interaction --no-install \
	  && rsync -a --ignore-existing /tmp/drupal/ /var/www/html/'
	$(PHP) composer require drush/drush:^13 --no-interaction

demo-install: ## Install the demo content recipe (safe to re-run: existing UUIDs are skipped)
	$(PHP) vendor/bin/drush recipe ../recipes/riad_demo_content

demo-reset: ## Delete ONLY the demo content (by UUID); DRY=1 to preview
	$(PHP) vendor/bin/drush php:script /var/www/html/recipes/riad_demo_content/scripts/reset.php $(if $(DRY),-- --dry-run,)
