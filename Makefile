.PHONY: up lint test

up:
	@cp -n .env.dist .env.local || true
	@echo "=> Убедитесь, что файл .env.local настроен при необходимости."
	@docker compose up -d --build
	@docker compose exec app composer install

test:
	@docker compose exec app php bin/phpunit --display-all-issues

lint:
	@docker compose exec app php vendor/bin/phpstan analyse
