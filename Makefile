.PHONY: build up dev down restart logs ps lint test migrate shell mysql postgres graph clean

build:
	docker compose build app

up:
	docker compose up -d --build app

dev:
	docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d app

down:
	docker compose stop app

restart:
	docker compose restart app

logs:
	docker compose logs -f app

ps:
	docker compose ps

lint:
	docker compose exec -T app sh -c 'find src public tests bin config -name "*.php" -print0 | xargs -0 -n1 php -l'

test: lint
	docker compose exec -T app php tests/run.php

migrate:
	docker compose exec -T app php bin/migrate.php

shell:
	docker compose exec app bash

mysql:
	docker compose --profile mysql up -d

postgres:
	docker compose --profile postgres up -d

graph:
	graphify update .

clean:
	rm -rf vendor node_modules dist storage/sessions storage/cache storage/tmp composer.phar .phpunit.result.cache .phpactor.json .env.local .env.*.local 2>/dev/null || true
	find storage -maxdepth 1 \( -name "*.log" -o -name "config.php" \) -delete 2>/dev/null || true
	find storage/ratelimit -mindepth 1 -delete 2>/dev/null || true
	find . -maxdepth 5 \( -name ".DS_Store" -o -name "Thumbs.db" -o -name "Desktop.ini" -o -name "*.swp" -o -name "*.swo" -o -name "*~" \) -not -path "./.git/*" -delete 2>/dev/null || true
