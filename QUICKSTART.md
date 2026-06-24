# Quick Reference

## Setup
```bash
make setup  # Requires: ../frontend/ and ../all_databases_backup.sql
```

## Daily
```bash
make up             # Start
make test           # Test
make lint-fix       # Fix style
make pre-commit     # Before commit
make down           # Stop
```

## Database
```bash
make db-import      # Import leader_board_ob → laravel
make db-backup      # Backup current database
make migrate        # Run pending migrations
```

## Troubleshooting
```bash
make down && docker-compose down -v && make setup  # Reset everything
make clear-all && make db-import && make test      # Reimport DB
```

## URLs
- Backend: http://localhost:9898
- API Docs: http://localhost:9898/docs/api
- Frontend: http://localhost:3010
- Admin: http://localhost:3020

