# STEP 15 — Planning settings

## What changed
- `web/admin/planning.php` now contains a timetable settings panel visible only to `department_head` (N1), `faculty_head` (N2), and `rectorate` (N3).
- The panel includes a language selector (French, Arabic, English), class duration, and seven ordered timetable rows.
- Default timetable: 08:00–09:30, 09:30–11:00, 11:00–12:30, lunch 12:30–13:00, 13:00–14:30, 14:30–16:00, 16:00–17:30.
- Class duration defaults to 90 minutes. The calendar time-grid uses the configured first and last timetable times.
- Other roles do not see the settings panel. No other page was given this timetable panel.

## Database migration
Run only `database/step15_university_schedule_settings.sql` in phpMyAdmin against the existing `ubma_smart_rooms` database. This is an additive migration: it creates one new settings table and inserts the default row if absent. It does not drop, truncate, reset, or overwrite existing project tables or records.

Do not import `schema.sql`, demo SQL files, or reset the database.

## Validation
The PHP file passed `php -l`. The inline JavaScript passed `node --check`. Runtime testing with the user's XAMPP/MySQL instance is still required.
