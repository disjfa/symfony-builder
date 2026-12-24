---
paths:
    - "src/Twig/Components/**/*.php"
    - "templates/components/**/*.twig"
---

# Live Components

`src/Twig/Components/Product/` and `templates/components/Product/` are the
reference.

- Group components by entity: `Product/Form.php` is `<twig:Product:Form/>`.
- Make components `final`, with `#[AsLiveComponent]` and `DefaultActionTrait`.
- Render `{{ attributes }}` on the root element of the template.

Forms:

- Use `ComponentWithFormTrait` and save in a `#[LiveAction]`.
- When a `LiveProp` has the same name as the form, set `fieldName` on the
  `LiveProp` to avoid a conflict.
- Someone can archive the item while the form is open. Check the item again in `save`, as
  `Product/Form.php` does, otherwise the form creates a new item.

- `onUpdated` doesn't run when one field in an array changes. Use a live action on
  `change`, as `Board/Swimlanes.php` does.
- After you reset a form that stays on the page, also reset `isValidated` and
  `validatedFields`, as `Board/Members.php` does. Otherwise the next action shows errors.

Drag and drop:

- Use `assets/controllers/sortable_controller.js`. It calls a live action with `id`,
  `list` and `before` (the id of the next item). Don't send an index, because a filter can
  hide items.
- Keep `forceFallback` on. Without it, the board does not scroll when a finger drags a
  task to the edge of the screen.
- Give each item a `.drag-handle`. Without a handle, a touch on a phone can't both scroll
  and drag.
- Offer the same move with a button or a menu item, for people who use a keyboard.

Lists:

- Keep the state in `#[LiveProp(url: true)]`. Only the fields that the user edits, such as
  `search` and `tags`, are `writable`. They have `onUpdated: 'showFirstPage'`.
- The tabs and the sort headers use one live action, `show`. The page links use
  `goToPage`.
- `load()` copies the `LiveProp`s to the query class and loads the page. The request of a
  live update has another URL, without the parameters of the page, so the `Request` alone
  is not enough.
- `delete`, `restore` and `purge` are live actions with the id of the item. They return
  without an error when the item is gone, and check the voter before the change.
- On a link, prevent the page load with `live_action('show:prevent', params)`. Give the
  link a `href` with the same parameters.
