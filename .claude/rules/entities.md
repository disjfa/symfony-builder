---
paths:
    - "src/Entity/**/*.php"
    - "src/Repository/**/*.php"
    - "src/Migrations/**/*.php"
---

# Entities

`src/Entity/Product.php` is the reference.

- Use a `Uuid` id with `doctrine.uuid_generator`, not an auto-increment id.
- Use `TimestampableTrait` for the creation and update dates. The entity also
  needs `#[ORM\HasLifecycleCallbacks]`, otherwise the dates stay null.
- Use `SoftDeletableTrait`. To delete an entity, call `setDeletedAt()` and flush.
  Only the live action `purge` of the archive calls `EntityManager::remove()`.
- Use `TaggableTrait` on each new entity, except on `Tag` itself. Doctrine
  creates a join table for each entity, such as `product_tag`.
- The slug identifies a tag. To create a tag from user input, use `TagsType`,
  which looks up the slug first. `Tag` has no soft delete, because a deleted row
  would keep its unique slug.
- `User` and `LoginCode` have no soft delete and no tags. A deleted user would keep
  the unique email address, and a login code is removed after use.
- `Swimlane` has no soft delete and no tags. It is a setting of a board. When a swimlane
  is deleted, its tasks move to another swimlane.
- A board decides which fields of a task are on the kanban cards. For a new optional field
  on `Task`, add it to `Board/Fields.php` and check `isFieldVisible()` in
  `templates/task/_card.html.twig`. The form and the lists always have all fields.
- A unique constraint still counts the deleted rows. Say so when you add one.
- Put validation on the entity with `Assert` attributes, not in the form type.

After a mapping change:

- Generate a migration with `php bin/console make:migration --no-interaction` and show it.
  Do this before the database is updated, otherwise the migration is empty.
- Ask before you change the database. If the user updates it with
  `doctrine:schema:update`, the migration is not recorded, and the next
  `doctrine:migrations:migrate` fails. Record the migration with
  `doctrine:migrations:version --add <version>`. If the metadata storage is not
  initialized, run `doctrine:migrations:sync-metadata-storage` first.
