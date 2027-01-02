# Ticket API / Support Desk

A small Laravel ticketing system built as a junior portfolio project. It includes a **kanban board** (Blade) and a **REST API** (Sanctum tokens) for managing support tickets, comments, roles, and basic ticket workflow.

The UI is in **Portuguese (pt-PT)** by default, with a **PT/EN toggle**.

**[Live demo](https://support-desk-r1qr.onrender.com)**: sign in with one of the demo buttons. It runs on a free plan, so the first visit can take about a minute to load, and the data resets when the app restarts.

## Screenshots

**Kanban board**, as seen by an L1 agent:

![Kanban board with open, in progress and closed tickets](docs/screenshots/board.png)

**Assume or escalate** a ticket (L1 agent):

![Ticket page with the assume and escalate buttons](docs/screenshots/ticket-actions.png)

**Escalated ticket** with its assumption history (L2 admin):

![L2 ticket page with comments and assumption history](docs/screenshots/ticket-history.png)

## What it does

- **Kanban board** home page (Open / In Progress / Closed) showing the tickets each user has access to.
- Login required. Includes one-click demo logins, also in the navbar to switch accounts without logging out.
- Authentication (register/login/logout) with Laravel Sanctum for API clients.
- Role-based access control: `user` (requester), `agent` (L1 support), `admin` (L2 support).
- **L1/L2 workflow**: staff assume tickets, agents escalate them to L2, and every assumption is kept in a staff-only history.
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

## Database schema (4 tables)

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
                              support_level (l1|l2)
                              user_id      -> users.id (requester)
                              assigned_to  -> users.id (agent/admin, nullable)
                              escalated_by -> users.id (agent, nullable)
                              timestamps

ticket_assumptions
------------------
id
ticket_id -> tickets.id
user_id   -> users.id
support_level (l1|l2)
timestamps
```

Notes:
- `user_id` is the requester who opened the ticket.
- `assigned_to` is the support agent/admin handling the ticket (can be `null`). It is set by assuming the ticket, never by hand.
- New tickets start at L1 and unassigned. Assuming a ticket does not change its status.
- A ticket can only be `in_progress` while someone is assigned to it.
- Escalating moves the ticket to L2, clears `assigned_to`, records `escalated_by` and sets the status back to `open`. It cannot be undone.
- Closed tickets cannot be assumed or escalated; reopen them first.
- Requester emails are hidden from visitors who are not logged in.

## Roles and permissions

| Action | user | agent (L1) | admin (L2) |
|---|---:|---:|---:|
| Register / login / logout | Yes | Yes | Yes |
| Create ticket | Yes | Yes | Yes |
| View own tickets | Yes | Yes | Yes |
| View all tickets | No | L1 + L2 they escalated | Yes |
| Comment/reply on accessible ticket | Yes (public only) | Yes | Yes |
| Create internal note (`is_internal=true`) | No (forced to false) | Yes | Yes |
| View internal notes | No | Yes | Yes |
| Assume ticket | No | L1 only | Yes |
| Escalate ticket to L2 | No | L1 only | No |
| View assumption history | No | Yes | Yes |
| Update ticket status/priority/category | No | L1 only | Yes |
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

## Run with Docker

No PHP or MySQL needed, only Docker:

```bash
cp .env.example .env
docker compose run --rm --no-deps app php artisan key:generate --show
# paste the key into APP_KEY in .env, then:
docker compose up -d --build
docker compose exec app php artisan migrate --seed --force
```

Open: http://localhost:8090

## Demo accounts (after seeding)

| Role | Email | Password |
|---|---|---|
| Admin (L2) | `admin@test.com` | `password` |
| Agent (L1) | `agent@test.com` | `password` |
| User | `user@test.com` | `password` |

## Web UI

- `GET /` - kanban board with the tickets the logged-in user has access to; guests are redirected to the login page
- `GET /?assigned_to=me` - tickets assumed by the logged-in agent/admin
- `GET /?assigned_to=unassigned` - open tickets the logged-in agent/admin can assume
- `GET /login` - login page (with one-click demo accounts)
- `GET /tickets/create` - create ticket form (requires login)
- `GET /tickets/{id}` - ticket details, comments, internal notes, assume/escalate buttons, assumption history, update form
- `GET /lang/{pt|en}` - switch UI language

## API endpoints

### Public
- `POST /api/register`
- `POST /api/login`

### Authenticated (`Authorization: Bearer <token>`)
- `POST /api/logout`
- `GET /api/tickets` (supports `status`, `priority`, `category`, `support_level` and `assigned_to=me|unassigned` filters)
- `POST /api/tickets`
- `GET /api/tickets/{ticket}`
- `GET /api/tickets/{ticket}/comments`
- `POST /api/tickets/{ticket}/comments`
- `GET /api/comments/{comment}`

### Agent/Admin only
- `PATCH /api/tickets/{ticket}` (`status`, `priority`, `category`, `title`, `description`)
- `POST /api/tickets/{ticket}/assume`
- `POST /api/tickets/{ticket}/escalate` (agent only)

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

By default, tests run with SQLite in-memory (configured in `phpunit.xml`), so they do not require MySQL.

```bash
php artisan test
```

The CI runs the same tests against MySQL. To do that locally, create an empty `ticket_api_test` database (its tables are recreated on each run):

```bash
DB_CONNECTION=mysql DB_DATABASE=ticket_api_test vendor/bin/phpunit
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
