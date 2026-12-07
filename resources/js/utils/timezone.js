// Tijdzone waarin agenda-datums worden weergegeven.
// Moet overeenkomen met config('app.display_timezone') in Laravel.
// De API stuurt datums mee met offset (bijv. "2026-12-10T19:00:00+01:00"),
// dus `new Date(...)` is altijd correct; deze tijdzone zorgt ervoor dat de
// weergave ook klopt voor bezoekers met een andere systeemtijdzone.
export const APP_TIMEZONE = 'Europe/Amsterdam'
