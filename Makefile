.PHONY: install ci test unit functional coverage coverage-html analyse phpstan ecs fix validate audit

install:
	composer install --no-interaction --prefer-dist

ci: validate test analyse audit

test:
	vendor/bin/phpunit

unit:
	vendor/bin/phpunit --testsuite unit-tests

functional:
	vendor/bin/phpunit --testsuite functional-tests

coverage:
	XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-text

coverage-html:
	XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-html=build/coverage

analyse: phpstan ecs

phpstan:
	vendor/bin/phpstan analyse --memory-limit=512M

ecs:
	vendor/bin/ecs check

fix:
	vendor/bin/ecs check --fix

validate:
	composer validate --strict

audit:
	composer audit
