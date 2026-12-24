# Symfony Live

A Symfony 8.2 application with shared task boards, and a set of rules that teach Claude Code
how to extend it.

## What it does

- **Task boards**: share a board with other people, and see its tasks as a kanban board, a
  list or a calendar. Drag a task to another swimlane or to another day.
- **Products**: a small example of a list with search, tags, pages and an archive.
- **Dashboard**: open and overdue tasks, two charts, and a calendar with the due dates of all
  your boards.
- **Login without a password**: the application sends a link and a code by email.
- **API**: the calendars load their events from `/api/calendar`. After you log in, the
  documentation is at `/api/doc`.

## Requirements

- PHP 8.4 or later, with the SQLite extension
- Composer
- Node.js and npm
- The [Symfony CLI](https://symfony.com/download)

## Installation

```bash
git clone git@github.com:disjfa/symfony-builder.git
cd symfony-builder
composer install
npm install
php bin/console doctrine:migrations:migrate --no-interaction
symfony serve
```

`symfony serve` also starts Vite, which builds the CSS and the JavaScript. Open
https://127.0.0.1:8000.

The database is a SQLite file in `var/`, so you don't need a database server.

## Log in

Print a login link, and open it in the browser. This also creates the user:

```bash
php bin/console app:login-link you@example.com
```

A link works once. To log in with the form, run [Mailpit](https://mailpit.axllent.org/) on
port 1025 and read the email there.

An administrator can also delete archived products permanently:

```bash
php bin/console app:user:make-admin you@example.com
```

## Tests

```bash
php bin/phpunit
```

## Build with Claude Code

Open the project in [Claude Code](https://claude.com/claude-code) and ask for what you need,
for example "Add customers with a name and an email address".

`AGENTS.md` explains how to work with Symfony and Vite+. The rest is in `.claude/`.

### Rules

Claude reads a rule when it works on a file that the rule is about. A rule describes one
convention of this project, and names a file to use as the example.

| Rule                 | What it covers                                                         |
| -------------------- | ---------------------------------------------------------------------- |
| `php.md`             | Code style: private properties, no comments, no static factory methods |
| `entities.md`        | Ids, dates, tags, soft delete and migrations                           |
| `queries.md`         | Lists: a query class for the values, a repository for the query        |
| `controllers.md`     | Pages and API controllers                                              |
| `security.md`        | Voters, access to boards and the login                                 |
| `live-components.md` | Forms, lists, and drag and drop                                        |
| `frontend.md`        | Bootstrap 6, icons, dialogs, dates, Markdown, charts and the dashboard |
| `calendar.md`        | Events on the calendars, and the API documentation                     |
| `tests.md`           | What to test, and how                                                  |

### Skills

| Skill         | What it does                                                                     |
| ------------- | -------------------------------------------------------------------------------- |
| `start`       | Starts with a conversation about your work, to find out together what would help |
| `crud`        | Adds an entity with a form, a list, an archive, access checks and tests          |
| `bootstrap-*` | Five skills of the Bootstrap project about version 6, installed in `.agents/`    |

Start a skill by its name, for example `/crud Customer name:string email:string`, or
describe what you need.

### Hook

After Claude edits a PHP file, `.claude/hooks/php-cs-fixer.sh` formats it with the Symfony
coding standards. The hook needs `jq`.

### Change the rules

If Claude does something that you don't want, tell Claude, and ask to add it to the rules.
