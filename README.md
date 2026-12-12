# heads-up
Who needs to know? Publish an incident on a system and notify everyone subscribed to it and to everything that depends on it. A demo built with [Leash](https://github.com/danitome24/leash).

## Run it locally
You only need Docker.

```bash
docker compose up -d
```

The first start installs dependencies, runs the migrations and builds the frontend, so it
takes a few minutes. Then open:

- App: http://localhost:8000
- Mailpit (captured emails): http://localhost:8025

If port 8000 or 8025 is taken, start with `APP_PORT=8080 MAILPIT_PORT=8026 docker compose up -d`.

Run the full verification with `bash scripts/check.sh`.
