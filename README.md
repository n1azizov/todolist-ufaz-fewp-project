# UFAZ BEWP 2026 — Back-End Task Manager

A PHP and MySQL task manager project. The original HTML prototype remains at the repository root; the deployable PHP application is in [backend/](backend/).

## Backend application

The backend preserves the task creation and summary experience while adding database-backed task management. It uses PHP 8, MySQLi, HTML/CSS, and vanilla JavaScript.

- Create, edit, archive, restore, and permanently delete tasks.
- Manage task priority, status, category, named colors, reusable tags, and subtasks.
- Search task titles, descriptions, and tags; filter, sort, and view summaries.
- Use dd/mm/yyyy dates in the interface while storing MySQL DATE values.
- Validate inputs on the server, escape output, use prepared statements, sessions, and CSRF protection.
- Save subtask checkboxes without refreshing the summary page.
- Keep the responsive task form and task summary visually consistent.

See [backend/README.md](backend/README.md) for deployment, database configuration, and the project structure. The Moodle technical description is in [backend/TECHNICAL-REPORT.txt](backend/TECHNICAL-REPORT.txt).

## Run locally

1. Place the contents of `backend/` in a PHP-enabled web directory.
2. Copy `backend/config/database.local.php.example` to `backend/config/database.local.php` and set your own database settings.
3. Import or migrate only when required by your existing schema. `backend/database/schema.sql` is a DDL reference without task records; do not import it over an existing database.
4. Open `index.php` through a PHP web server.

The private `config/database.local.php` file and database credentials are excluded from Git. The hosted project is [nadirazizov.alwaysdata.net/backend/todolist](https://nadirazizov.alwaysdata.net/backend/todolist/).

## Original frontend

The root `index.html` and `task-summary.html` files are retained as the earlier static frontend. The current PHP implementation is in `backend/`.

**Author:** Nadir Azizov · UFAZ BEWP Project · 2026
