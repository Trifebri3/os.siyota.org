# 08. Implementation Roadmap & Dependencies
## Social Project OS — Incremental Delivery Plan (Phases 1–7)

---

## 1. Phase Dependency Graph

```mermaid
flowchart LR
    P1["Phase 1: Foundation\n(Laravel 12, React/TS/Inertia,\nMySQL, Google OAuth, Invitations,\nRBAC, Org, Profiles, Audit)"]
    P2["Phase 2: Project & Program\n(Projects, Phases, Programs,\nLeaders, Members, Nested Folders,\nDocument Permissions)"]
    P3["Phase 3: Operations\n(3-Tier Tasks, Calendar & Minutes,\nQR Attendance + Selfie/GPS,\nSOP Center, Complaints)"]
    P4["Phase 4: Reporting & KPI\n(Daily Logbooks, Weekly/Monthly\nReports, Review Workflow,\nSelf-Evaluation, KPI Engine)"]
    P5["Phase 5: Finance\n(Project/Program RAB,\nExpense Requests, PO/Board\nDual-Tier Approval, Ledger)"]
    P6["Phase 6: Impact & Geo\n(Mandatory Carbon Accounting,\nROI & SROI Modeler,\nLeaflet Geospatial Monitoring)"]
    P7["Phase 7: Public, Reports & Mobile\n(Public Transparency Portal,\nFinal Report PDF/Excel Generator,\nNotifications, PWA & Capacitor)"]

    P1 --> P2
    P2 --> P3
    P2 --> P5
    P3 --> P4
    P2 --> P6
    P4 --> P7
    P5 --> P7
    P6 --> P7
```

---

## 2. Detailed Phase Breakdown & Acceptance Gates

### Phase 1: Foundation (Current Next Step)
- **Dependencies:** None.
- **Deliverables:**
  - Laravel 12 + React + TypeScript + Inertia.js + Tailwind CSS + shadcn/ui project scaffold.
  - MySQL 8 configuration (`.env.example` documented) + SQLite in-memory test config for fast Pest/PHPUnit runs.
  - Modular Monolith folder structure (`app/Domains/Auth`, `Organization`, `Governance`).
  - Phase 1 migrations (`users`, `organizations`, `organization_members`, Spatie RBAC, `invitations`, `membership_agreements`, `agreement_acceptances`, `activity_logs`, `approval_histories`).
  - Seeders for the 7 roles, granular permissions, default Organization, initial Membership Agreement v1.0, and Super Admin bootstrap.
  - Google OAuth (`laravel/socialite`) + Invitation-Only registration workflow (expiration, revocation, duplicate email prevention, email match check).
  - Onboarding flow (Profile completion + Electronic Acknowledgment of Membership Agreement with disclaimer, version, IP, timestamp).
  - Personal QR token generation + User Profile & Membership Center page.
  - Forest Green `#144D29` HCD Design System shell (`AppLayout`, `OnboardingLayout`, role-aware navigation, base dashboards).
  - Automated Feature Tests: invitation creation/revocation/expiry, OAuth email match enforcement, onboarding agreement gate, RBAC middleware.
- **Exit Gate:** All Phase 1 tests pass; a Super Admin can invite a PO/Volunteer, who completes Google OAuth onboarding + agreement acknowledgment and lands on their role dashboard.

### Phase 2: Project, Program & Multi-Folder Document Management
- **Dependencies:** Phase 1.
- **Deliverables:**
  - Projects CRUD, phases, members, locations; Programs CRUD, leader assignment, dedicated Program Dashboard.
  - Hierarchical Folder & Document Repository with auto-provisioned standard project/program folder trees, versioning, confidentiality levels, `document_permissions`, private storage streaming, and `document_access_logs`.
  - Policies ensuring Program Leaders only manage assigned programs and private folders are never leaked via parent project access.
  - Automated Feature Tests for project/program scoping and folder/document access control.

### Phase 3: Operations (Tasks, Calendar, QR Attendance, SOPs, Complaints)
- **Dependencies:** Phase 2.
- **Deliverables:**
  - 3-tier Task Management (List, Kanban, Calendar, My/Team/Overdue filters, activity history).
  - Centralized Calendar (Month/Week/Day views, 9 categories, Meeting Minutes, Action Item -> Task conversion).
  - QR Attendance module (Personal QR card, Officer browser-camera QR scanner, on-demand Selfie + GPS capture, duplicate prevention, schedule validation, private retention).
  - SOP Center (9 categories, versioning, mandatory read acknowledgments).
  - Confidential & Anonymous Complaints/Feedback ticketing with isolated handler routing.
  - Automated Tests covering attendance security rules, task workflows, and complaint access isolation.

### Phase 4: Reporting, Self-Evaluation & KPI Engine
- **Dependencies:** Phase 3.
- **Deliverables:**
  - Daily Logbook (Volunteer), Weekly Progress Report (Program Leader), Monthly Project Review (PO) with full review workflow (`draft -> submitted -> under_review -> revision_required / approved`).
  - Independent Self-Evaluation module (8 dimensions, 6 reflection questions, strictly separated from leader reviews).
  - Configurable KPI Engine (Individual weighted 0–100, Program normal/inverse/threshold, Project weighted aggregation) with reproducible calculation service and historical trends.
  - Automated Unit & Feature Tests verifying KPI math and report approval immutability.

### Phase 5: Financial Management
- **Dependencies:** Phase 2 (can run in parallel with Phase 3–4 once Programs exist).
- **Deliverables:**
  - Project RAB & Program RAB management.
  - Expense Request submission (itemized), configurable PO approval threshold, Board escalation & approval, delegation audit trail.
  - Realization receipt upload, PO verification, transactional ledger posting (idempotent, duplicate-safe), Budget Utilization & Variance dashboard.
  - Automated Tests verifying separation of duties, threshold escalation, transaction atomicity, and variance formulas.

### Phase 6: Carbon Accounting, Impact (ROI/SROI) & Geospatial Monitoring
- **Dependencies:** Phase 2.
- **Deliverables:**
  - Mandatory Carbon Accounting module: versioned emission factors, activity entry, Scope 1/2/3 vs. Avoided separation, kg & tonnes CO2e calculation snapshots, verification workflow, completeness indicators & missing-data warnings.
  - ROI & SROI Modeler: stakeholders, financial proxies, deadweight/attribution/displacement/drop-off adjustments, verification gate before claiming verified SROI.
  - Leaflet + OpenStreetMap Geospatial Dashboard: project & implementation sites, field visits, geotagged media, filters, beneficiary privacy consent controls.
  - Automated Tests verifying Carbon scope separation, factor snapshotting, and SROI calculations.

### Phase 7: Public Transparency Portal, Final Report Generator, Notifications & PWA/Android
- **Dependencies:** Phases 4, 5, 6.
- **Deliverables:**
  - Public Transparency Portal with explicit publication approval workflow and strict whitelisted Public Resources.
  - Automatic Final Report Generator compiling all 17 verified sections into PDF, Excel, and CSV with PO approval gate.
  - Unified Notification Center (in-app + queued email across all 14 triggers + user preferences + scheduled deadline/carbon reminders).
  - PWA optimization (`manifest.json`, service worker, mobile installability) + Sanctum `/api/v1` readiness check for Capacitor Android wrapper.
  - End-to-End Acceptance Suite verifying all 20 Acceptance Criteria from Section 32.
