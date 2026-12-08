# CargoTrace (Nusa Freight): UI Architecture & Design System Notes

This document provides an overview of the curated editorial design system, component hierarchy, client-side modules, and responsive navigation architecture for **CargoTrace / Nusa Freight**.

---

## 1. Visual Language & Curated Editorial Palette

Nusa Freight implements a single curated editorial design system defined in [DESIGN.md](../DESIGN.md) and [resources/css/app.css](../resources/css/app.css). Landing and auth views alternate Warm Stone light bands and Deep Obsidian dark bands; the operations portal pairs a Deep Obsidian sidebar with a Warm Stone workspace and crisp white hairline cards.

### Color Palette Tokens
| Token | Hex / Value | Usage |
|---|---|---|
| `--bg-page` | `#F3F1EC` (Warm Stone) | Main workspace and light band canvas |
| `--bg-surface` | `#FFFFFF` | Hairline cards and structured manifest containers |
| `--bg-surface-elevated` | `#FAF8F4` | Secondary panels, table headers, callout boxes |
| `--bg-sidebar` | `#141413` (Deep Obsidian) | Persistent navigation sidebar and dark editorial bands |
| `--border-color` | `rgba(20, 20, 19, 0.12)` | Hairline borders and structural dividers |
| `--text-primary` | `#141413` | Primary editorial and body text on light surfaces |
| `--text-secondary` | `#4A4843` | Secondary descriptions and metadata |
| `--text-muted` | `#6B6760` | Captions, table metadata, and muted labels |
| `--accent-blue` (Amber) | `#9A4E1C` (light) / `#D4914A` (dark) | Primary interactive accent and focus ring |

### Typography
- **Display Headlines & Key KPI Figures:** `Fraunces` (weights 400, 500) for editorial statements, section headings, and primary metrics.
- **Interface & Body Copy:** `Inter` (weights 400, 500, 600) with `tabular-nums`.
- **Monospace Identifiers:** `JetBrains Mono` exclusively for tracking numbers (`CTG-SEA-2026-...`), ISO 6346 container IDs, IATA AWBs, UN/LOCODEs, coordinates, and currency rates.

---

## 2. Navigation Architecture & Responsive Sidebar

The portal organizes navigation into four role-scoped domain groups:

### Navigation Groups & Role Scoping
1. **Operations:**
   - `Global View` (`/dashboard`): Illuminated 3D NASA Blue Marble Globe / 2D Warm Daylight Leaflet map and live KPIs.
   - `Shipments` (`/shipments`): Multimodal waybill manifest across SEA, AIR, and ROAD with filters, CSV import/export, and lifecycle controls.
   - `Exceptions` (`/exceptions`): Incident logging and resolution (`admin` and `operator`), with open-count badge.
   - `Freight Quotes` (`/quotes`): Multimodal freight tariff estimation, customer submissions, and operator review.
   - `Invoices` (`/invoices`): Commercial invoicing, PDF receipt generation, and Stripe/Midtrans sandbox settlement.
2. **Intelligence:**
   - `Location Weather` (`/weather`): Live Open-Meteo atmospheric & marine wave telemetry and rule-based STS crane wind advisories.
   - `Currency FX` (`/currency`): Multi-currency reference rates via ExchangeRate-API, 30-day ECB historical chart, and scoped portfolio breakdown.
   - `Freight News` (`/news`): Multi-feed multimodal RSS syndication across Sea, Air, and Road publishers with corridor matching.
3. **Master Data & Account:**
   - `Carriers` (`/carriers`): Multimodal ocean, air, and road carriers.
   - `Locations` (`/locations`): Seaports (UN/LOCODE), airports (IATA), depots, and border crossings.
   - `Trade Profile` (`/account/trade-profile`): Customer B2B KYB onboarding and verification status.
4. **Administration** (`admin` only):
   - `Audit Logs` (`/audit-logs`): Immutable operational change ledger.
   - `Users` (`/admin/users`): Role management (`admin`, `operator`, `customer`) and KYB verification controls.
   - `Delay Thresholds` (`/admin/settings`): Per-mode configurable hours for LOW and MEDIUM delay severity.

### Responsive Behaviors
- **Desktop Expanded:** Fixed `w-64` Deep Obsidian sidebar with grouped links and user footer.
- **Desktop Collapsed (Icon Rail):** Collapses to `w-20` icon rail (`localStorage('cargotrace_sidebar_collapsed')`).
- **Mobile Drawer (`390px`):** Slide-out drawer toggled by the topbar button (`>= 44px` tap targets).

---

## 3. Geospatial & Visual Modules (`resources/js/`)

1. **`map.js`**: Leaflet.js map orchestration using Warm Daylight OpenStreetMap tiles (`https://tile.openstreetmap.org/{z}/{x}/{y}.png`) styled with calm desaturated slate-blue oceans (`#B9CDD7`) and warm stone continents for crisp country/port label legibility and high-contrast route polylines.
2. **`globe.js`**: Interactive 3D WebGL Earth globe rendered with `globe.gl` / `three` using self-hosted NASA Blue Marble (`public/images/globe/earth-blue-marble.jpg`) and Earth topology (`public/images/globe/earth-topology.png`) textures with balanced ambient/directional hemisphere lighting.
3. **`charts.js`**: Responsive Chart.js visualizers for shipment status distribution, mode mix, carrier volume breakdowns, and 30-day ECB currency historical trends.
4. **`app.js` / `ui.js` / `tracking.js`**: Application bootstrap, sidebar rail persistence, mobile navigation drawer controls, and public tracking lookup handlers.

---

## 4. Reusable Blade Components (`resources/views/components/`)

- `<x-brand-logo />`: Isometric Container Monogram `N` SVG mark.
- `<x-card>`: Hairline surface card (`theme-card`).
- `<x-mode-icon />` & `<x-mode-badge />`: Multimodal SEA / AIR / ROAD icon and label badges.
- `<x-data-source-badge>`: Truthful provenance indicator (`LIVE`, `CACHED`, or `SIMULATED`).
- `<x-status-stepper>`: Visual milestone stepper (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`).
- `<x-empty-state>`: Standardized empty state container with call to action.
