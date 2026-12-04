# Weeb-ify API tests (Postman)

`collections/Weeb-ify-API-tests.postman_collection.json` holds the regression tests for `api.php`:
69 requests, each with automatic pass/fail checks.

## Before you run
1. Start the app (`php -S localhost:8000 -t public` from the project root) with a seeded database.
2. Create two **test** accounts on the site: a normal one, and one with `is_admin = true` in the `user` table.
3. In Postman, import the collection and create an environment (environments are not committed) with:

| Variable | Example |
|---|---|
| `siteUrl` | `http://localhost:8000` (or `http://localhost/Weeb-ify` on XAMPP) |
| `userLogin` / `userPassword` | the normal test account |
| `adminLogin` / `adminPassword` | the admin test account (optional; the admin folder is skipped without it) |

## Run
- **Postman:** select the environment, open the collection, click **Run**, keep the default order.
- **Command line:**
  ```
  npx newman run postman/collections/Weeb-ify-API-tests.postman_collection.json --env-var userLogin=... --env-var userPassword=... --env-var adminLogin=... --env-var adminPassword=...
  ```

Requires Postman 10.20+ or newman 6.1+ (for skipped requests). The run cleans up everything it creates.

## What is covered
| Folder | Checks |
|---|---|
| 0. Setup | Starts the run logged out |
| 1. Public catalogue | Lists, filters, sorting, cursor pages, rejected input (400), not found (404), OPTIONS |
| 2. Security while logged out | 401 without login, 415 wrong content type, 403 cross-site writes |
| 3. Favorites as a normal user | Add (201), add again (200), check, list, remove, remove again (404), bad input (400), 405, 403 on admin routes |
| 4. Catalogue editing as admin | Create, read back, PATCH, PUT, delete, 404 after delete, users without password hashes |
