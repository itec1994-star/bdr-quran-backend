# Setup

## Install
```bash
git clone <repository-url> backend
cd backend
make setup  # Imports leader_board_ob from ../all_databases_backup.sql
```

## Prerequisites
- Docker (v20.10+)
- Docker Compose (v2.0+)
- Frontend at `../frontend/`
- Database dump at `../all_databases_backup.sql`

**macOS:** `brew install --cask docker`
**Linux:** `curl -fsSL https://get.docker.com | sh`

## Commands
```bash
make help           # All commands
make up/down        # Start/stop
make test           # Tests
make lint-fix       # Fix style
make pre-commit     # All checks
make db-import      # Import DB dump
make logs           # Logs
make shell          # Shell
```

## Services
| Service | Port |
|---------|------|
| Laravel | 9898 |
| MySQL | 3306 |
| Redis | 6379 |
| Frontend | 3010 |
| Admin | 3020 |

## Credentials
Admin: `admin@bondok-tekrar.com` / `password`

## Troubleshooting
```bash
# Reset everything
docker-compose down -v && rm .env && make setup

# Port in use - edit .env
APP_PORT=8080

# Permission issues
make shell
chmod -R 775 storage bootstrap/cache

# "command not found" or "invalid hostPort" errors
# (Windows line endings issue - automatically fixed by setup)
sed -i '' 's/\r$//' .env vendor/bin/sail
```

