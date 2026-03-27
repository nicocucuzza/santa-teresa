# Architecture Rules

This project follows a service-oriented Laravel structure.

- Controllers stay thin and only coordinate HTTP concerns.
- Business rules belong in classes under `app/Services`.
- Complex service inputs should be represented with DTOs under `app/DTOs`.
- Eloquent models should be limited to relationships and framework metadata such as casts, fillable attributes, and hidden attributes.
- New business behavior starts with tests, with service unit tests as the default.

These rules are intended to keep cost calculation, profitability tracking, and stock behavior maintainable as the project grows.
