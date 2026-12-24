---
paths:
    - "src/Security/**/*.php"
    - "src/Controller/**/*.php"
    - "src/Twig/Components/**/*.php"
    - "src/Menu/**/*.php"
    - "config/packages/security.yaml"
    - "config/packages/rate_limiter.yaml"
---

# Security

Access:

- Check access with `#[IsGranted]` and a constant of a voter in
  `src/Security/Voter/`, not with a role name.
- A voter decides when and who. `ProductVoter` is the reference: it checks the state of the
  product (archived or not) and the role of the user. Use the same attribute in the
  controller, in the Live Component and in the template.
- A Live Component has its own URL, so a check on the page doesn't protect its actions.
  Put `#[IsGranted]` on the component, and check the item in each live action.
- Hiding a link or a button doesn't protect the action behind it.

Boards:

- Only the members of a board see the board and its tasks. Other users get a 404, so that
  the response doesn't show that the board exists. The owner is always a member.
- Only the owner changes the settings, archives the board and deletes a task permanently.
- A component with a `LiveProp` entity checks the voter in a `#[PostHydrate]` method. An
  `onUpdated` method runs before that, so it needs its own check if it changes data.
- Tags are shared by all entities. Get the tags for a user with
  `TagRepository::findVisible()`, so that the tags of a private board don't leak.

Login:

- There are no passwords. A user logs in with an emailed link or code, see
  `SecurityController`. For local use, `php bin/console app:login-link <email>`
  prints a link, and `php bin/console app:user:make-admin <email>` makes an admin.
- Keep these three protections. The link needs a POST request, so that an email scanner
  can't use it up. The IP limit comes before the email limit, so that one client can't use
  up the limit of another user. An unknown address gets an account, so that the response
  doesn't show who has one.
