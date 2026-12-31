# Ticket API / Support Desk

A small Laravel ticketing system built as a junior portfolio project. It includes a **public kanban board** (Blade) and a **REST API** (Sanctum tokens) for managing support tickets, comments, roles, and basic ticket workflow.

The UI is in **Portuguese (pt-PT)** by default, with a **PT/EN toggle**.

## What it does

- Public **kanban board** home page (Open / In Progress / Closed) so anyone can browse tickets quickly.
- Login required only for actions (create ticket, reply, update status/assignment). Includes one-click demo logins.
- Authentication (register/login/logout) with Laravel Sanctum for API clients.
- Role-based access control: `user` (requester), `agent` (support), `admin`.
- Ticket CRUD with status, priority, category, requester, and assignee.
- Public replies and **internal notes** (internal notes are visible only to agents/admins).
- Ticket filtering/search and kanban view.
- PT-PT / EN language toggle.
- Feature tests covering permissions and the main API flows.

## Tech stack

- PHP 8.1+ / Laravel 10
- MySQL (app database, recommended)
- SQLite in-memory for automated tests
- Laravel Sanctum (API auth)
- Blade + Bootstrap CDN (simple web UI)

## Database schema (3 tables)

```text
users                         tickets                                     comments
-----                         -------                                     --------
id                            id                                          id
name                          title                                       content
email                         description                                 is_internal (bool)
password                      status (open|in_progress|closed)            user_id   -> users.id
role (user|agent|admin)       priority (low|medium|high)                  ticket_id -> tickets.id
timestamps                    category (account|network|software|         timestamps
                              hardware|other)
                              user_id     -> users.id (requester)
                              assigned_to -> users.id (agent/admin, nullable)
                              timestamps
```

Notes:
- `user_id` is the requester who opened the ticket.
- `assigned_to` is the support agent/admin handling the ticket (can be `null`).

## Roles and permissions

| Action | user | agent | admin |
|---|---:|---:|---:|
| Register / login / logout | Yes | Yes | Yes |
| Create ticket | Yes | Yes | Yes |
| View own tickets | Yes | Yes | Yes |
| View all tickets | No | Yes | Yes |
| Comment/reply on accessible ticket | Yes (public only) | Yes | Yes |
| Create internal note (`is_internal=true`) | No (forced to false) | Yes | Yes |
| View internal notes | No | Yes | Yes |
| Update ticket status/priority/category/assignee | No | Yes | Yes |
| Delete tickets/comments | No | No | Yes |
| Change user roles | No | No | Yes |

## Setup (local)

### 1. Requirements
- PHP 8.1+ with Composer
- MySQL running locally

> If you don't have MySQL installed, you can use SQLite locally by setting `DB_CONNECTION=sqlite` in `.env` and creating `database/database.sqlite`. The project defaults to MySQL in `.env.example`.

### 2. Install

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### 3. Configure database

Create a MySQL database (example name: `ticket_api`) and update `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticket_api
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrate and seed

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Open: http://127.0.0.1:8000

## Demo accounts (after seeding)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@test.com` | `password` |
| Agent | `agent@test.com` | `password` |
| User | `user@test.com` | `password` |

## Web UI

- `GET /` - public kanban board (tickets by status)
- `GET /login` - login page (with one-click demo accounts)
- `GET /tickets/create` - create ticket form (requires login)
- `GET /tickets/{id}` - ticket details, comments, internal notes, agent update form
- `GET /lang/{pt|en}` - switch UI language

## API endpoints

### Public
- `POST /api/register`
- `POST /api/login`

### Authenticated (`Authorization: Bearer <token>`)
- `POST /api/logout`
- `GET /api/tickets` (supports `status`, `priority`, `category` filters)
- `POST /api/tickets`
- `GET /api/tickets/{ticket}`
- `GET /api/tickets/{ticket}/comments`
- `POST /api/tickets/{ticket}/comments`
- `GET /api/comments/{comment}`

### Agent/Admin only
- `PATCH /api/tickets/{ticket}` (`status`, `priority`, `category`, `assigned_to`)

### Admin only
- `PATCH /api/users/{id}/role`
- `DELETE /api/tickets/{ticket}`
- `DELETE /api/comments/{comment}`

## Example API flow

Login:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"agent@test.com","password":"password"}'
```

Use the returned token:

```bash
curl http://127.0.0.1:8000/api/tickets \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

## Tests

Tests run with SQLite in-memory (configured in `phpunit.xml`), so they do not require MySQL.

```bash
php artisan test
```

## Postman

A Postman collection is included at `postman/Ticket-API.postman_collection.json`.

- Set collection variable `base_url` (default: `http://127.0.0.1:8000`)
- Run the **Login** request first: it stores `auth_token` automatically for the next requests.

## Future improvements (next version)

- Drag and drop tickets between kanban columns (e.g. SortableJS) to update status quickly.
- Add an **Archived** section/state so closed tickets don't pile up in the Closed column.

## Notes

- This project is intentionally small and focused on clean CRUD, permissions, and testable backend behavior.
- The API and web UI share the same domain models and permission rules.
