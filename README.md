# Weeb-ify

## What we are
**Weeb-ify** is a web app built to help any otaku find the accessories and collectibles that fill the empty spots in their collection.
We aim to be the anime *Honey*, without the interest in your personal info.

You can browse a catalogue of anime and manga and save titles as favorites. The plan is to use those favorites for real-time notifications: new collectibles that could fill that missing spot on your shelf, and alerts when a favorite is airing.
This is our way of giving back to the community we grew up in and have had many good moments with: one more way to connect with the favorites in your life.

## Teammates
- **s4mmywils0n**: Server & stack setup / database configuration / API setup / User entity
- **Cy-EF0510**: Template configuration / securing endpoints / product service / project skeleton

## Features
- Browse **anime** and **manga** with title search, filters (show/manga type, age rating, categories), sorting and cursor-based pagination
- Detail pages for each anime and manga title
- **Accounts**: register, log in and log out (session-based)
- **Favorites**: save anime and manga to your own favorites list
- **Admin** page for creating, editing and deleting catalogue entries (admins only)
- Catalogue data imported from the public [Kitsu API](https://kitsu.docs.apiary.io/)
- **Products** (in progress): collectibles imported from the Tenji API; the products page currently shows "Coming Soon"

## Tech Stack
- **PHP 8.1+** (no framework: a small custom router, controllers, middleware and views)
- **PostgreSQL** through PDO (`pdo_pgsql`), hosted on Supabase
- **Apache** with `mod_rewrite` (e.g. XAMPP), or PHP's built-in server for local development
- Vanilla **JavaScript** and CSS on the front end
- **Postman** workspace for API testing (`postman/`)

## Project Structure
```
Weeb-ify/
├── api.php                  # JSON REST API (anime, manga, favorites, user)
├── openapi.yaml             # API documentation (OpenAPI 3.0)
├── .htaccess                # Sends site requests into public/, blocks .env
├── app/
│   ├── config/              # Catalogue fields and list filters
│   ├── controllers/         # AuthController (login, register, logout)
│   ├── core/                # Router, security helpers (sessions, CSRF)
│   ├── middleware/          # Auth, Guest, Admin, OwnsProfile, Csrf
│   ├── models/              # AccountModel
│   ├── Services/            # PDOService, AnimeListService
│   └── views/               # Page templates and partials (header/footer)
├── database/                # SQL schema and data import scripts
├── postman/                 # Postman workspace files
└── public/                  # Web root: index.php (front controller) and assets
```

## Getting Started

### 1. Requirements
- PHP 8.1 or newer with the `pdo_pgsql` and `curl` extensions enabled
- A PostgreSQL database (local or Supabase)

### 2. Configure the database
Create a `.env` file in the project root (it is git-ignored and never served to the browser):

```ini
host=your-db-host
port=5432
database=postgres
user=your-db-user
password=your-db-password
```

### 3. Create and fill the tables
| Script | What it does |
|---|---|
| `database/setup.sql` | Creates the `anime` and `manga` tables |
| `database/db.php` | Imports anime from the Kitsu API |
| `database/Favs.php` | Creates the `favorites` table |
| `database/products.php` | Creates the `products` table and imports collectibles from the Tenji API |

### 4. Run the app
**PHP built-in server** (from the project root):

```powershell
php -S localhost:8000 -t public
```

Then open http://localhost:8000.

**Apache / XAMPP**: put the project in your web root (e.g. `htdocs/Weeb-ify`) and open http://localhost/Weeb-ify. The root `.htaccess` forwards requests into `public/`.

## Pages
| Route | Description | Access |
|---|---|---|
| `/` | Home | Everyone |
| `/anime`, `/anime/{id}` | Anime list and detail | Everyone |
| `/manga`, `/manga/{id}` | Manga list and detail | Everyone |
| `/products` | Collectibles (coming soon) | Everyone |
| `/login`, `/register` | Log in / sign up | Logged-out users |
| `/favorites` | Redirects to your favorites | Logged-in users |
| `/profile/{user}/favorites` | Your favorites list | That user only |
| `/admin` | Catalogue editor | Admins only |

## API Documentation
The JSON API lives at `api.php`. The full spec is in [`openapi.yaml`](openapi.yaml); you can open it in [Swagger Editor](https://editor.swagger.io/).

| Method | Endpoint | Description | Access |
|---|---|---|---|
| GET | `/api.php/anime` | List anime (search, filters, sort, cursor pagination) | Public |
| GET | `/api.php/anime/{id}` | Get one anime | Public |
| POST | `/api.php/anime` | Create an anime | Admin |
| PUT / PATCH | `/api.php/anime/{id}` | Replace / update an anime | Admin |
| DELETE | `/api.php/anime/{id}` | Delete an anime | Admin |
| GET, POST, PUT, PATCH, DELETE | `/api.php/manga[/{id}]` | Same as anime, for manga | Public reads, admin writes |
| GET | `/api.php/favorites?type=anime\|manga` | List your favorites (add `anime_id` / `manga_id` to check one title) | Logged in |
| POST | `/api.php/favorites` | Add a favorite (JSON body: `type` and `anime_id` or `manga_id`) | Logged in |
| DELETE | `/api.php/favorites?type=anime\|manga&anime_id=…` | Remove a favorite | Logged in |
| GET | `/api.php/user[/{id}]` | List users (passwords are never returned) | Admin |

**List query parameters** (anime and manga): `q` (title search), `showtype` / `mangatype`, `agerating`, `category[]`, `sort`, `limit`, and `after` / `before` for paging. The next and previous page cursors come back in the `X-Next-Cursor` and `X-Prev-Cursor` response headers.

### Security notes
- Writes (`POST`, `PUT`, `PATCH`) must send `Content-Type: application/json`; anything else gets `415`.
- Cross-site write requests are refused (`403`), and the API sends no CORS headers, so other websites can't read its responses.
- The session cookie is `HttpOnly` and `SameSite=Lax`.
- Site forms (login, register, logout) are protected with CSRF tokens.
- Admin rights are checked against the database on every request, never trusted from the session.
- Password hashes are never sent out of the API.
- Unexpected errors are logged on the server and returned to clients as a generic JSON message.
