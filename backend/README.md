# Backend

Laravel REST API of Music School Manager. Setup and the full stack are in the
[root README](../README.md); adding an entity end to end (backend steps
included) is in the [frontend guide](../frontend/README.md#recipe-add-a-new-entity).

```bash
php artisan serve   # http://localhost:8000 (start the MySQL container first)
php artisan app:create-admin   # first admin of a real installation (demo users are never seeded in production)
php artisan test    # feature tests, SQLite in memory
composer lint       # Pint, Laravel preset
```
