# Development environment

The development environment runs on [Laravel Sail](https://laravel.com/docs/sail). You will need [Docker](https://www.docker.com/) with Docker Compose installed and Docker running. Run all commands from the repository root.

> [!WARNING]
> This development setup won't work on Windows.

## Setup instructions

1. Copy the example environment files, then set `DB_ROOT_PASSWORD`, `DB_PASSWORD`, and `DB_ADMIN_PASSWORD` in `docker/.env`.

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

3. Build and start the containers with Sail so the image uses your user and group IDs:

   ```sh
   alias sail='sh vendor/bin/sail'
   sail up -d --build
   ```

4. Set up Laravel and start the frontend:

   ```sh
   sail composer install
   sail artisan key:generate
   sail artisan migrate --database=world-admin
   sail restart app

   sail npm ci
   sail npm run dev
   ```

Leave `sail npm run dev` running in the terminal and visit [http://127.0.0.1:8000](http://127.0.0.1:8000).

After this initial setup, all subsequent starts need just:

```sh
sh vendor/bin/sail up -d
sh vendor/bin/sail npm run dev
```

> [!TIP]
> `sail` passes your user and group ids to the app container, so the files it writes in the repository are owned by you. Plain `docker compose` commands work too, but take them from `WWWUSER` and `WWWGROUP` in `docker/.env`: set those to `id -u` and `id -g`.

## Useful `sail` commands

```sh
alias sail='sh vendor/bin/sail' # Or type vendor/bin/sail every time
sail up -d # Builds the app image the first time, then starts app and postgres containers in the background
sail composer install # Checks the PHP platform and runs the package discovery skipped above
sail artisan key:generate # Generates random key for your app
sail restart app # Reloads the generated key into the development server
sail npm ci # Installs all front-end dependencies from scratch
sail npm run build # Builds the front-end assets
sail npm run type-check # Checks the TypeScript types, also part of the build
sail npm run dev # Starts the vite development server, with hot reload
sail test # Runs the tests
sail exec -u postgres db bash /docker-entrypoint-initdb.d/testing.sh # Creates the tests' database again, e.g. after going back to a branch without its migrations
sail exec -u postgres db psql -d tw2-stats # Opens psql as the postgres superuser
sail --profile dumper up -d # Starts the dumper too (needs docker/dumper/accounts.json)
docker run --rm -v ./dumper-app:/dumper:ro -w /dumper -e PYTHONDONTWRITEBYTECODE=1 python:3.13-slim sh -c 'pip install -qr requirements.txt && python -m unittest discover -s tests' # Runs the dumper's tests
sail build --no-cache # Rebuilds the app image, e.g. after a Sail update
```

## Useful Artisan commands

Run these commands while the containers are running, using the `sail` alias from the setup instructions.

### Creating a world

```sh
sail artisan world:create en130
```

Replace `en130` with the world's in-game ID. The command asks for the world's details, inserts its record, and creates its database partitions.

The app normally connects as the read-only `api` role; this command uses the separate `world-admin` connection, whose password is the `DB_ADMIN_PASSWORD` in `docker/.env`. Creating a world doesn't download its game data; the dumper handles that.

> [!TIP]
> To see all available options, including those for supplying world details without prompts:
> ```sh
> sail artisan help world:create
> ```

### Changing the database

```sh
sail artisan migrate --database=world-admin # Runs the migrations that the database misses, e.g. after pulling
sail artisan make:migration add_example_to_worlds_table # Creates a migration
```

Changes to the database are Laravel migrations in `database/migrations`. They run after `database/initdb.d/schema.sql`, which creates the first version of an empty database, so leave that file as it is. The website connects as the `api` role: a migration that creates a table must also grant it what it needs, usually `GRANT SELECT`. The tests migrate their own database.

If `migrate` fails for lack of a password, the app container is older than the setting: `sail up -d` creates it again.

### Signing in to the admin pages

```sh
sail artisan user:create you@example.com
```

There is no sign-up, and nothing on the site links to `/login` or `/admin`: open them by typing the URL. `AUTH_METHOD` in `.env` picks the only way to sign in.

- `password`: the command prints a link, which works for a day, where the user sets a password. Run it again for a new link, which replaces the earlier one.
- `google`: the user signs in with the Google account that has the email. Create an OAuth client in the Google Cloud console with `http://localhost:8000/auth/google/callback` as its redirect URI, set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, and open the site at `localhost`, not `127.0.0.1`.

### Inspecting and maintaining the app

```sh
sail artisan list # Lists available Artisan commands
sail artisan route:list # Lists routes, HTTP methods, and controllers
sail artisan tinker # Opens a PHP console with the Laravel app loaded
sail artisan cache:forget worlds.ids # Clears cached world IDs after manual changes to the worlds table
sail artisan view:clear # Clears compiled Blade templates
sail artisan config:clear # Removes cached configuration
```

Tinker uses the read-only `api` database connection by default. After changing `.env`, also run `sail restart app` so the development server reloads its environment.
