.PHONY: build up dev down restart logs ps lint test migrate shell mysql postgres graph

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
