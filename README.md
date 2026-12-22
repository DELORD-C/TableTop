# TableTop

A virtual tabletop made with [Symfony](https://symfony.com).

## Requirements

- PHP 8.5+
- [Composer](https://getcomposer.org/)
- [npm](https://nodejs.org/en/download/)
- MySQL 8

## Getting started

1. Put your local values (`DATABASE_URL`, `APP_SECRET`, ...) in `.env.local`
2. `composer install`
3. `php bin/console doctrine:database:create`
4. `php bin/console doctrine:migrations:migrate`
5. `npm install`
6. `npm run dev` (`npm run watch` while working, `npm run build` for production)

## Tests

`php bin/phpunit`

## Deployment

Pushing to `staging` or `production` runs the GitHub Actions workflow, which runs the tests,
builds the Encore assets and deploys with Capistrano (see `capistrano/`).
