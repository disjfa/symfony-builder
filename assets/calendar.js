import { Calendar } from "fullcalendar";
import dayGridPlugin from "fullcalendar/daygrid";
import interactionPlugin from "fullcalendar/interaction";
import classicThemePlugin from "fullcalendar/themes/classic";
import "fullcalendar/skeleton.css";
import "fullcalendar/themes/classic/theme.css";
import "fullcalendar/themes/classic/palette.css";
import "./styles/calendar.css";

export const createSource = (url, errorElement) => ({
    url,
    startParam: "from",
    endParam: "until",
    success: () => {
        errorElement.hidden = true;
    },
    failure: () => {
        errorElement.hidden = false;
    },
});

export const createCalendar = (element, options) =>
    new Calendar(element, {
        plugins: [classicThemePlugin, dayGridPlugin, interactionPlugin],
        headerToolbar: { start: "title", end: "today prev,next" },
        height: "auto",
        firstDay: 1,
        dayMaxEvents: 4,
        ...options,
    });
