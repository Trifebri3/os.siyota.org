# Social Project OS — Architecture & Specification Index

> **Core Philosophy:** *"Make the work visible, make the responsibility clear, and make the impact measurable."*

This directory contains the complete foundational engineering documentation for **Social Project OS** (Laravel 12 + React + TypeScript + Inertia.js + Tailwind CSS + shadcn/ui + MySQL 8, Modular Monolith, PWA + Capacitor-ready).

## Documentation Map

1. **[01-srs.md](./01-srs.md)** — Complete Software Requirements Specification (functional requirements FR-01 through FR-20, non-functional requirements, ISO governance reference alignment).
2. **[02-system-architecture.md](./02-system-architecture.md)** — Modular Monolith architecture diagram, 20-domain backend structure, React/TypeScript/Inertia frontend layout, security/storage design, and PWA/Capacitor Android strategy.
3. **[03-erd.md](./03-erd.md)** — Complete Entity Relationship Diagram across all 15 table groups (70 normalized tables) with key relational invariants.
4. **[04-rbac-permission-matrix.md](./04-rbac-permission-matrix.md)** — Role & Permission Matrix for all 7 roles (Super Admin, Board, Project Officer, Program Leader, Volunteer, Partner, Public), Spatie permission conventions, and Policy scoping invariants.
5. **[05-user-flows.md](./05-user-flows.md)** — Detailed end-to-end user flows for every role plus sequence/state diagrams for Invitation OAuth Onboarding, QR Attendance (Selfie + GPS), Dual-Tier Expense Approval, and Mandatory Carbon Accounting.
6. **[06-database-schema-migration-plan.md](./06-database-schema-migration-plan.md)** — Phased MySQL 8 database schema and ordered migration plan across Phases 1–7.
7. **[07-ui-ux-sitemap.md](./07-ui-ux-sitemap.md)** — Human-Centered Design (HCD) visual system (`#144D29` Forest Green, muted sage, Inter, WCAG AA), complete sitemap, and role-tailored navigation.
8. **[08-implementation-roadmap.md](./08-implementation-roadmap.md)** — Incremental 7-phase implementation roadmap, dependency graph, deliverables, and testing/acceptance gates.
