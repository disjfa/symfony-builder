---
name: crud
description: Create a CRUD for a Doctrine entity in this project, with Live Components for the form and the list. Use when the user asks for a CRUD, admin pages or management pages for an entity.
argument-hint: <Entity> [field:type ...]
---

# Create a CRUD

Request: $ARGUMENTS

Product is the reference. Read its files and all the rules in `.claude/rules/` before
you write code, and copy the structure. Do not use `make:crud`: it generates controllers that handle the
forms, and this project uses Live Components for that.

If the entity doesn't exist and the request doesn't give its fields, ask for
them. Delete is always a soft delete, with `SoftDeletableTrait`.

Every entity has tags, unless the user says otherwise: `TaggableTrait` on the
entity, `TagsType` in the form, `tag/_list.html.twig` in the list and on the
`show` page, and a join on the tags in the repository.

These parts are shared. Use them, and do not make a copy for the new entity:

- `AbstractListQuery`, `PaginatorQuery` and `ListPaginator` in `src/Query/`
- `WithDeletedTrait` in `src/Repository/`
- `SoftDeleteFilter`, and the traits in `src/Entity/`
- `Tag`, `TagsType` and `TagAutocompleter`
- `<twig:Breadcrumb>`, `<twig:ActionMenu>` and `<twig:ConfirmDialog>`
- `ResetDatabaseTrait` in `tests/`

## Files

Replace `Product` and `product` with the name of the entity:

1. `src/Entity/Product.php`
2. `src/Query/ProductQuery.php`: the route and the sortable fields of the entity.
   `src/Repository/ProductRepository.php`: `paginate()`, `findDeleted()` and
   `createListQueryBuilder()`
3. `src/Form/ProductType.php`
4. `src/Twig/Components/Product/Form.php` and `Index.php`, with the live actions `show`,
   `goToPage`, `delete`, `restore` and `purge`
5. `templates/components/Product/Form.html.twig` and `Index.html.twig`
6. `src/Controller/ProductController.php`
7. `templates/product/`: `index`, `new`, `show`, `edit`, `_actions`,
   `_archive_actions` and `_delete_dialog`
8. `src/Security/Voter/ProductVoter.php`, with `MANAGE`, `EDIT`, `DELETE`, `RESTORE` and
   `PURGE`
9. A link in `src/Menu/MainMenu.php`, with an icon and the voter check
10. `tests/Controller/ProductControllerTest.php`
11. `tests/Twig/Components/Product/`: `FormTest.php`, `IndexTest.php` and
    `ArchiveTest.php`
12. `tests/Query/ProductQueryTest.php`

Adapt these parts to the fields of the entity:

- The sortable fields in the query class are the sortable columns in the `Index` template.
- The search in the repository uses the text fields of the entity.
- The `colspan` of the empty row is the number of columns.

- The icons of the actions stay the same, see `.claude/rules/frontend.md`. Choose a new icon
  only for the menu link, and save its SVG file in `assets/icons/bi/`.
- If the entity has a date that users plan with, ask if it belongs on the calendar. If so,
  add a listener as `.claude/rules/calendar.md` describes.

After you copy a file, search the new files for `product`, so that no route, voter or
template of Product stays behind.

## Check

1. `php bin/phpunit`
2. `php bin/console lint:container`
3. `php bin/console lint:twig templates/`
4. `vendor/bin/php-cs-fixer fix --dry-run`
5. `php bin/console make:migration --no-interaction`. If `DATABASE_URL` points to
   a database in `compose.yaml`, use `symfony console` instead.

Show the migration and check that it contains only the changes for this entity.
Then ask how to update the database: with the migration or with
`doctrine:schema:update`. Report any check that failed or was skipped.
