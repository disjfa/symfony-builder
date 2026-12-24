---
paths:
    - "src/Query/**/*.php"
    - "src/Repository/**/*.php"
    - "src/Twig/Components/**/Index.php"
---

# Lists and queries

Each class has one job. `ProductQuery`, `ProductRepository` and the `Index` component of
Product are the reference.

- The query class in `src/Query/` has the values: archived, search, tags, sort, direction,
  page and page size. It extends `AbstractListQuery`, which has the shared values, and it
  has no `QueryBuilder`. It adds the route, the sortable fields and its own values, as
  `TaskQuery` does. The first sortable field is the default.
- The repository builds the query from these values, in `createListQueryBuilder()`.
  Don't write queries in controllers or components.
- `ListPaginator` loads the page with the paginator of Symfony UX. All entities share it.
  Don't use the `Paginator` of Doctrine.

The query class:

- The constructor takes the `Request` and reads the URL parameters. After that, change a
  value with its setter.
- Check each value in its setter, and replace an invalid value with the default. DQL can't
  bind a field name or a sort direction as a parameter, so check these against a fixed list.
- `getBoolean()` and `getInt()` of Symfony throw an exception on a value such as
  `?archived=maybe`. Read the URL as `AbstractListQuery` does.

`CalendarQuery` is different, because the API uses it and not a list. `#[MapQueryString]`
fills it, so it is `readonly`, has no setters and does not extend `AbstractListQuery`. An
invalid value gives a 422 response, not the default.

Deleted rows:

- `SoftDeleteFilter` hides the deleted rows from Doctrine queries, but not from raw SQL.
- To read the deleted rows, use `withDeleted()` of `WithDeletedTrait` in the repository, as `findDeleted()` and
  `paginate()` do. It switches the filter off for one query. The query must run inside the
  callback, so return a result and not a `QueryBuilder`.

To add a filter to a list:

1. Add a property with a getter and a setter to the query class. Read it in the
   `readParameters()` and add it to `toUrlParameters()`, otherwise the page links lose it.
2. Add a condition to `createListQueryBuilder()`.
3. Add a `LiveProp` to the `Index` component, copy it to the query in `load()`, and add
   the field to the template.
4. Add a test for the query class and for the list.
