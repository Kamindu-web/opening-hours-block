# Opening Hours Block

A WordPress block that shows weekly opening hours with a live "Open now / Closed" status.

A personal project to work with the modern block stack: `block.json`, a React editor UI, server rendering and the Interactivity API. Built with Claude Code.

## What it does

- Edit hours directly in the canvas, with several ranges per day (lunch breaks) and a button to copy Monday to all weekdays
- Handles overnight hours (18:00–02:00), 24-hour opening (00:00–00:00), overlapping ranges and daylight saving changes
- Highlights today in the business's time zone, not the visitor's
- Supports theme colors, spacing, typography and wide alignment

## How it works

Full-page caching is the usual problem with "open now" widgets: the status is frozen at the moment the page was cached.

Here, PHP does all the time zone work and renders the next 8 days as absolute timestamps. The browser only compares its clock with those timestamps, so a cached page switches status at the right moment. If a page stays cached for more than 8 days, the status is hidden instead of being wrong. The status is also in the initial HTML, so it shows without JavaScript.

| File | Purpose |
| --- | --- |
| `src/block.json` | Block metadata, attributes and supports |
| `src/edit.js` | Editor UI (React) |
| `src/hours.js` | Immutable updates for the hours attribute |
| `src/render.php` | Server-rendered markup |
| `src/view.js` | Front-end store (Interactivity API) |
| `includes/schedule.php` | Schedule logic, independent of WordPress |

## Development

```sh
npm install
npm run build
npm test            # Vitest, plus PHP tests run in WordPress Playground
npm run lint
npm run playground  # local WordPress with a demo page, no PHP or Docker needed
```

Requires WordPress 6.6+ and PHP 7.4+. The time zone and time format come from **Settings → General**.

## License

GPL-2.0-or-later
