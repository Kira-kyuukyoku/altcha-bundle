DC = docker compose run --rm php

install:
	$(DC) composer install

update:
	$(DC) composer update

test:
	$(DC) vendor/bin/phpunit

phpstan:
	$(DC) vendor/bin/phpstan analyse --no-progress

cs:
	$(DC) vendor/bin/phpcs

cs-fix:
	$(DC) vendor/bin/php-cs-fixer fix --diff

rector:
	$(DC) vendor/bin/rector process --dry-run

rector-fix:
	$(DC) vendor/bin/rector process

quality: phpstan test cs
