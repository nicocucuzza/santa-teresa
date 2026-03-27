# Willow Admin System - Agent Instructions

## Project Goal

Build an internal admin system to replace Excel-based operations for an e-commerce business.

Main focus:
- accurate cost calculation
- real profitability tracking
- simple and maintainable system

---

## Tech Stack

- Backend: Laravel
- Database: PostgreSQL
- Frontend: Vue 3 + Tailwind CSS

---

## Core Concepts

### Producto Fantasia
Product sold in the store

### Variante
Combination of size and color

### OrdenCompra
Final supplier order

### Importacion
Real import costs (taxes, courier, etc.)

### Costo
Snapshot of cost per Variante (immutable)

### Venta
Sale transaction

### VentaItem
Includes cost_snapshot

---

## Critical Rules

### Cost Calculation

- Import costs must be distributed proportionally by item value
- Costs must be stored as snapshots
- Never recalculate historical costs

---

### Sales

- Must store cost_snapshot at time of sale
- Must reduce stock
- Cannot sell without stock

---

### Pricing

- All fees and taxes must be configurable
- No hardcoded values
- Simulation must be dynamic

---

## Architecture Rules

- Use Services for business logic
- Use DTOs for complex inputs
- Keep controllers thin
- No business logic in controllers

---

## Testing

- TDD is mandatory
- Services must have unit tests
- Do not implement logic without tests

---

## Project Structure

- /app/Services -> business logic
- /app/DTOs -> data transfer objects
- /app/Models -> Eloquent models
- /tests -> unit tests

---

## Constraints

- Do not implement authentication
- Do not add unnecessary features
- Do not introduce event sourcing
- Keep system simple

---

## Workflow

When implementing features:

1. Write tests first
2. Implement minimal logic
3. Refactor if needed

---

## Anti-patterns (DO NOT DO)

- Fat controllers
- Business logic in models
- Hardcoded pricing rules
- Recalculating historical data
