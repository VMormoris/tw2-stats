# Development environment

The development environment runs on [Laravel Sail](https://laravel.com/docs/sail). You will need [docker](https://www.docker.com/) installed on your machine.

## Setup instructions

1. Copy the environment variables example files, and fill in the passwords on `docker/.env`
```sh
cp .env.example .env
cp docker/.env.example docker/.env
```
2. Install the PHP dependencies:
```sh
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -e COMPOSER_HOME=/tmp/composer \
  -v "$PWD":/app \
  -w /app \
  composer:2 composer install --no-scripts
```
3. Build and start the containers with: `docker compose up -d --build`
4. Setup & start Laravel and the frontend
```sh
alias sail='sh vendor/bin/sail'

sail up -d
sail composer install
sail artisan key:generate
sail restart app

sail npm ci
sail npm run dev
```

You should now be able to visit the site on: [http://127.0.0.1:8000](http://127.0.0.1:8000)

After this initial setup, all subsequent starts need just:
```sh
sh vendor/bin/sail up -d
sh vendor/bin/sail npm run dev
```

> [!TIP]
> `sail` passes your user and group ids to the app container, so the files it writes in the repository are owned by you. Plain `docker compose` commands work too, but take them from `WWWUSER` and `WWWGROUP` in `docker/.env`: set those to `id -u` and `id -g`.

## Useful `sail` commands:
```sh
alias sail='sh vendor/bin/sail' # Or type vendor/bin/sail every time
sail up -d # Builds the app image the first time, then starts app and postgres containers in the background
sail composer install # Checks the PHP platform and runs the package discovery skipped above
sail artisan key:generate # Generates random key for your app
sail restart app # Reloads the generated key into the development server
sail npm ci # Installs all front-end dependencies from scratch
sail npm run build # Builds the front-end assets
sail npm run dev # Starts the vite development server, with hot reload
sail test # Runs the tests
sail exec -u postgres db psql -d tw2-stats # Opens psql as the postgres superuser
sail --profile dumper up -d # Starts the dumper too (needs docker/dumper/accounts.json)
sail build --no-cache # Rebuilds the app image, e.g. after a Sail update
```