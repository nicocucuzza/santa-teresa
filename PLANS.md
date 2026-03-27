# Current Plan

## Phase 1 - Cost System

- Implement OrdenCompra
- Implement Importacion
- Implement CostService

Goal:
Calculate real cost per product

---

## Phase 2 - Sales

- Implement Venta
- Implement stock reduction
- Store cost snapshot

---

## Phase 3 - Pricing

- Refine PricingService (DO NOT rewrite)
- Enforce correct financial formulas:
  - fees = price * (gateway_fee + financing_fee)
  - taxes = IVA + IIBB (applied on price)
  - profit_before_income_tax = price - cost - fees - taxes
  - income_tax applies ONLY on positive profit
- Expose all intermediate values:
  - fees_amount
  - iva_amount
  - iibb_amount
  - profit_before_income_tax
  - income_tax
  - final_profit
  - margin
- Add defensive validations:
  - no negative income tax
  - avoid division by zero
- Configure payment methods

---

## Phase 4 - UI

- Minimal admin interface
