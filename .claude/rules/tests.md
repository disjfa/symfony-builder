---
paths:
    - "tests/**/*.php"
    - "src/**/*.php"
---

# Tests

- Add or update a test when you change behavior. Run `php bin/phpunit` before you
  say that the work is done. Don't run two PHPUnit processes at the same time, because
  they share one test database.
- Test pages with `WebTestCase`, as in `tests/Controller/ProductControllerTest.php`.
- Test Live Components with `InteractsWithLiveComponents`, as in
  `tests/Twig/Components/Product/`.
- Test a query class with `TestCase`, as in `tests/Query/ProductQueryTest.php`. Test
  malformed URL parameters too: they must not give a server error.
- Use `ResetDatabaseTrait` when a test needs the database. It recreates the
  schema of the test database. `createUser()` in the same trait creates a user.
- Log in with `$client->loginUser($user)` on a page, and with `actingAs($user)` on a
  Live Component.
