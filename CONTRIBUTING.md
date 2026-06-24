# Contributing

## Workflow
```bash
# Setup
git clone <repo> && cd backend && make setup

# Daily
git pull && make up && make test

# Feature
git checkout -b feature/name
# ... make changes, write tests ...
make pre-commit
git commit -m "feat: description"
git push origin feature/name
```

## Testing
Write tests for all features/fixes.

```php
it('creates a student', function () {
    $student = Student::factory()->create(['name' => 'Test']);
    expect($student->name)->toBe('Test');
});
```

```bash
make test                           # All
make test-filter FILTER=TestName    # Specific
```

## Code Quality
```bash
make lint-fix       # Fix style
make stan           # Analysis
make pre-commit     # All checks
```

**Note:** GrumPHP hooks run automatically on commit and execute inside the Docker container. Hooks are configured automatically during setup.

## Commits
- `feat:` New feature
- `fix:` Bug fix
- `docs:` Documentation
- `test:` Tests
- `refactor:` Refactoring

## Database
```bash
make shell
php artisan make:migration create_table
exit
make migrate
```

## Before PR
- [ ] `make test` passes
- [ ] `make lint-fix` clean
- [ ] `make stan` passes
- [ ] Docs updated

## Don't Commit
`.env`, `vendor/`, IDE files, logs

## Troubleshooting
```bash
make clear-all && make db-fresh && make test  # Tests fail
make down && docker-compose down -v && make setup  # Docker issues
```

