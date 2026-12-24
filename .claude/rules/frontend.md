---
paths:
    - "templates/**/*.twig"
    - "assets/**"
    - "src/Form/**/*.php"
    - "src/Twig/**/*.php"
    - "src/Menu/**/*.php"
---

# Front end

- The project uses Bootstrap 6 (alpha). Many class names differ from version 5:
  `btn-subtle theme-primary`, not `btn btn-primary`. Look up a class in
  `node_modules/bootstrap/scss/` or the `bootstrap-*` skills before you use it.
- Use `btn-subtle` for every button, with a theme: `theme-primary` for the main
  action, `theme-secondary` for cancel, `theme-danger` for delete. Add `btn-sm` in a
  table. Toggle buttons use `btn-outline`, because a selected subtle
  toggle has the same background as the others.
- Put the actions of a table row in `<twig:ActionMenu>`, as in
  `templates/product/_actions.html.twig`: Edit is the default button, and the menu has
  all the actions, with Delete last.
- Confirm a delete with `<twig:ConfirmDialog>`, not with `confirm()`. Say in the dialog
  what happens to the item. Keep the dialog outside the menu that opens it.
  In a list, set `live` to a live action, so that the page doesn't reload. On other
  pages, set `action` to the URL of a controller.
- To open a form in a dialog, use `assets/controllers/dialog_controller.js` and a live
  action such as `openForm` in `Task/Index.php`. Keep the page of the form as the `href`,
  so that a link also opens in a new tab.
  Add `dialog-scrollable`, otherwise nobody can reach the buttons on a low screen.
- Above a list, use a `nav nav-underline` on the left to switch between the active and
  the archived items, and put the add button on the right. Both are part of the Live
  Component of the list, as in `templates/components/Product/Index.html.twig`.
- Below the tabs, put the search field and the tag filter. The search field uses
  `data-model="debounce(300)|search"`.
- Don't write comments in templates, CSS or JavaScript.
- Start each page below the home page with `<twig:Breadcrumb>`, as in
  `templates/product/`. It replaces a "Back to list" link. The login pages have none.
- The spacing scale also changed: `mb-5` is the `mb-3` of version 5.
- `templates/form/theme.html.twig` renders the forms. Fix the markup of a field
  there, not in one template. `tests/Form/BootstrapThemeTest.php` tests it.
- Vite+ and Reprise build the assets. Don't add a CDN link or another bundler.
- `vp build` overwrites `public/build/`, also when `--outDir` is set. This breaks
  the running dev server, so ask first.
- `templates/base.html.twig` has the layout. `src/Menu/MainMenu.php` builds the
  menu of the navbar with `spatie/menu`. Add links with its `link()` method, which
  escapes the label and marks the current section. Don't use KnpMenuBundle.
- To show a link only to some users, add it with `addIf()` and a voter check.

Dates and long text:

- The form theme turns each `DateType` into the datepicker of Bootstrap
  (`datepicker_controller.js`) and each `TextareaType` into EasyMDE
  (`markdown_controller.js`). Don't use another date picker or editor.
- The datepicker of Bootstrap removes the `name` of its input. That breaks a live form, so
  the theme keeps the value in a hidden input.
- The datepicker shows the error of a wrong date on save, not when the field loses focus.
  The message moves the buttons, and the first click on Cancel or Save then has no effect.
- An update of a Live Component does not change the editor or the text of the datepicker. A
  form in a dialog needs a new `key` each time it opens, and `data-dialog-target="body"` on
  the parent of the form. `dialog_controller.js` then removes the old form.
- Long text is Markdown. Show it with `text|default('')|markdown_to_html` in an element with the class
  `markdown`, and add `markdown-short` in a list or on a card.
- `config/packages/twig_extra.yaml` escapes HTML and removes unsafe links. Keep this,
  because users see the text of other users. EasyMDE has no preview button for the same
  reason: its preview does not escape HTML.

Use the installed Symfony UX packages before you write JavaScript:

- Searchable select: `'autocomplete' => true` on `ChoiceType` or `EntityType`.
  `assets/styles/tom-select.css` is its Bootstrap 6 theme. Keep the Tom Select
  stylesheets in `assets/controllers.json` set to `false`.
- Tags: `->add('tags', TagsType::class)`. It suggests tags and creates new ones.
  Show tags with `tag/_list.html.twig`.
- Pagination: `ListPaginator` and `ux_pagination()`, as in the `Index` component of
  Product. Don't use `ComponentWithPaginationTrait`.
- Calendar: FullCalendar 7, with `createCalendar()` in `assets/calendar.js`. Version 7 has one package,
  `fullcalendar`. Don't install the `@fullcalendar/*` packages, which are version 6. The
  colors in `assets/styles/calendar.css` come from Bootstrap.
- Charts: `ChartBuilderInterface` and `render_chart()`, as in `home/_chart.html.twig`.
  `chart_theme_controller.js` gives a chart the colors of Bootstrap, also in dark mode. Give
  each chart a title and a table with the same numbers.
- Show a date, an estimate or another short value of a task in a pill:
  `badge badge-subtle theme-secondary`. An overdue date uses `badge theme-danger`.
- Every button, tab and menu item has an icon before its text. Use the same icon for the
  same action: `plus-lg` new and add, `pencil` edit, `eye` show and open, `gear` settings,
  `trash` delete, `archive` archive, `arrow-counterclockwise` restore, `check-lg` save and
  update, `x-lg` cancel, `arrow-right` move. `<twig:ActionMenu>` needs an `icon`, and
  `<twig:ConfirmDialog>` has `bi:trash` as the default.
- Icons: `ux_icon('bi:pencil')`. Use the `bi` set (Bootstrap Icons), and commit
  the SVG files in `assets/icons/`.

Dashboard:

- `src/Twig/Components/Dashboard.php` is the homepage of a logged in user. Use
  `home/_stat.html.twig` for a number and `home/_chart.html.twig` for a chart.
- Check the voter around each block, and count only what the user can see.
