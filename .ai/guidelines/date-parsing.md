## Parsing Dates

Parse dates from untrusted input (API responses, request data, imported files, email headers) with `CanyonGBS\Common\Support\DateParser::parse($value)`, or `DateParser::parse($value, format: 'm-d-Y')` when the value has an exact format. Pass `timezone:` when a value without its own offset is in a timezone other than the app's, such as a Filament date-time picker's value in the user's display timezone. It returns a `CarbonImmutable`, or `null` when the value is not a string that can be parsed. Do not write a local `try { Carbon::parse(...) } catch (...)` helper.
