---
paths:
    - "src/Controller/**/*.php"
---

# Controllers

`src/Controller/ProductController.php` is the reference.

- Make controllers `final` and extend `AbstractController`.
- Set `methods` on each route. Name the routes `app_<entity>_<action>`.
- Type-hint the entity in the action to load it from the route.
- A GET action only renders a template. Live Components handle the forms and
  the lists.
- Put the controllers of the API in `src/Controller/Api/`, with `#[Route('/api')]` on the
  class. They return JSON, as `Api/CalendarController.php` does.
- An action that changes data accepts POST, checks a CSRF token and redirects
  with `Response::HTTP_SEE_OTHER`.
- The delete action calls `setDeletedAt()`. The `show` and `edit` pages use it. The list
  has its own live actions.
