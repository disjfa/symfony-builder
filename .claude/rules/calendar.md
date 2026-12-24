---
paths:
    - "src/Calendar/**/*.php"
    - "src/Event/**/*.php"
    - "src/EventListener/**/*.php"
    - "src/Controller/Api/CalendarController.php"
    - "config/packages/nelmio_api_doc.yaml"
---

# Calendars and API

The dashboard loads `GET /api/calendar?from=&until=`, and a board loads
`GET /api/board/{board}/calendar?from=&until=`. Both accept `search` and `tags[]`, and both
dispatch a `CalendarLoadEvent`. `getBoard()` is `null` on the dashboard. Each listener adds the
`CalendarEvent`s of one part of the app. `TaskCalendarListener` is the reference.

To show more on the calendar:

1. Add a method to the repository that finds the items between two dates. `from` is
   included, `until` is not.
2. Add a listener with `#[AsEventListener]` in `src/EventListener/`, and call
   `addCalendarEvent()` for each item. Don't change the controller or the JavaScript.
3. Return only the items that `$event->getUser()` can see. The API has no other check.
4. Test the listener as `tests/Controller/Api/CalendarControllerTest.php` does, with a user
   who must not see the items.

`setLastDay()` takes the last day of the event itself. `CalendarEvent` adds the extra day
that FullCalendar expects.

`setEditable(true)` lets a user drag an event. Only the tasks of a board use it, because
the drag calls the `reschedule` action of the board.

# API docs

- NelmioApiDocBundle builds `/api/doc` from the routes that start with `/api/`. It needs a
  login.
- Check access with `#[IsGranted]` and a voter on the action. The docs list the attribute
  as a scope. A check inside the method works, but the docs don't show it.
- Describe the response with `#[OA\Response]` and a `Model`. The parameters come from
  `#[MapQueryString]`.
