# Bondok Tekrar

## Setup

```bash
git clone <repository-url> backend
cd backend
make setup  # Requires: ../frontend/ and ../all_databases_backup.sql
```

Access: http://localhost:9898 | API Docs: http://localhost:9898/docs/api

## Daily Commands

```bash
make help           # Show all commands
make up/down        # Start/stop
make test           # Tests
make lint-fix       # Fix style
make pre-commit     # All checks
make db-import      # Import DB dump
```

## More Info

- [QUICKSTART.md](QUICKSTART.md) - Daily reference
- [SETUP.md](SETUP.md) - Detailed setup
- [CONTRIBUTING.md](CONTRIBUTING.md) - Workflow

**Stack:** PHP 8.4, Laravel 12, MySQL, Redis
