# 07. UI/UX Sitemap & Human-Centered Design System
## Social Project OS — Simplicity First, Mobile-First PWA

---

## 1. Visual Design System (HCD / ISO 9241-210)

| Token | Value | Usage |
|---|---|---|
| **Primary Brand** | `#144D29` (Forest Green) | Primary buttons, active nav, key headers, PWA theme color |
| **Primary Hover** | `#0F3B1F` | Hover/active states for primary controls |
| **Secondary Accent** | `#6B8E78` (Muted Sage) | Secondary badges, subtle highlights, progress tracks |
| **Soft Sage Tint** | `#EDF4EF` | Active sidebar item fill, info banners, soft card accents |
| **Page Background** | `#F8F9F7` (Warm White) | Main application canvas |
| **Card Surface** | `#FFFFFF` | Clean restrained cards with `1px solid #E5E7EB` borders |
| **Primary Text** | `#111827` | Headings and high-contrast body text |
| **Muted Text** | `#526058` | Labels, metadata, helper text (WCAG AA compliant) |
| **Semantic Status** | Success `#15803D`, Warning `#B45309`, Danger `#B91C1C`, Info `#1D4ED8` | Status badges, KPI thresholds, validation alerts |
| **Typography** | `Inter`, system-ui, sans-serif | Clear hierarchy, tabular numerals (`tabular-nums`) for KPI/finance/CO2e |
| **Radii & Elevation** | `rounded-lg` (8px) cards, subtle `shadow-xs` | Restrained, calm, zero excessive gradients or distracting animations |

### 10 Human-Centered Design Rules Enforced Across All Screens
1. **One clear primary action per page** (top-right primary button).
2. **Minimal form fields** — group optional details under collapsible sections.
3. **Reuse existing data** — auto-fill project/program/user context whenever known.
4. **Understandable error messages** — human-readable Zod + Laravel validation hints inline.
5. **Progressive disclosure** — summary cards first, drill-down drawers/tabs for detail.
6. **Clear empty states** — explain what belongs here + single call-to-action.
7. **Keyboard navigation** — full Radix/shadcn focus rings and Escape/Enter handling.
8. **Readable contrast** — WCAG 2.1 AA minimum across all text and badges.
9. **Mobile-first efficiency** — bottom navigation bar on mobile (`<= 768px`) for Volunteer & Leader field workflows (Tasks, Calendar, QR, Logbook).
10. **Role-trimmed navigation** — volunteers never see Finance Admin, Carbon Setup, or System Audit menus.

---

## 2. Complete Application Sitemap

```mermaid
flowchart LR
    ROOT["Social Project OS"] --> PUB["Public Portal (/public)"]
    ROOT --> AUTH["Auth & Onboarding (/login, /invite/:token)"]
    ROOT --> APP["Authenticated Workspace (/app)"]

    PUB --> P1["Organization Profile"]
    PUB --> P2["Published Projects & Programs"]
    PUB --> P3["Impact & Carbon Summary"]
    PUB --> P4["Public Map"]
    PUB --> P5["Public Documents"]

    AUTH --> A1["Google OAuth Sign-In"]
    AUTH --> A2["Profile Completion"]
    AUTH --> A3["Membership Agreement Ack"]

    APP --> D["Role Dashboard (/dashboard)"]
    APP --> PRJ["Projects & Programs (/projects, /programs)"]
    APP --> OPS["Operations (/tasks, /calendar, /attendance)"]
    APP --> REP["Reporting & KPI (/logbooks, /reports, /evaluations, /kpi)"]
    APP --> FIN["Finance (/finance/budgets, /finance/expenses)"]
    APP --> IMP["Impact & Geo (/carbon, /impact, /map)"]
    APP --> DOC["Knowledge (/documents, /sops, /complaints)"]
    APP --> ADM["Governance (/admin/invitations, /admin/settings, /admin/audit)"]
```

---

## 3. Role-Tailored Navigation Map

### Volunteer / Member (Minimal, Zero Clutter)
- **Mobile Bottom Bar:** Home | My Tasks | My QR | Logbook | Calendar
- **Sidebar / Menu:**
  - My Dashboard
  - My Tasks (List / Kanban / Calendar)
  - My Calendar
  - My QR & Attendance History
  - Daily Logbook
  - My KPI & Self-Evaluation
  - SOP Center (with unread badge)
  - Documents (Permitted folders only)
  - Complaints & Feedback
  - My Profile & Membership Agreement

### Program Leader
- **Sidebar:**
  - Program Dashboard (Dedicated per assigned program)
  - Program Team & Attendance Scanner
  - Tasks (Program & Team)
  - Calendar & Meeting Minutes
  - Logbooks (Review Queue) & Weekly Progress Reports
  - Program KPI & Team Evaluations
  - Program Budget (RAB) & Expense Requests
  - Program Documents & SOP Center
  - Field Sites Map
  - Complaints & Feedback

### Project Officer (PO)
- **Sidebar:**
  - PO Operational Dashboard
  - Projects & Programs (Create/Manage, Assign Leaders)
  - Team & Invitations
  - Tasks & Calendar Center
  - Attendance Sessions & Verification
  - Reports & Reviews (Logbooks, Weekly, Monthly, **Final Report Generator**)
  - KPI & Performance Management
  - Finance (Project/Program RAB, Expense Approvals, Realization Ledger)
  - **Carbon Accounting** (Mandatory Dashboard, Factors, Verification)
  - Impact (ROI / SROI) & Geospatial Map
  - Document Repository & SOP Center
  - Complaints & Public Portal Publishing

### Board / Advisory Board
- **Sidebar:**
  - Board Strategic Dashboard
  - Projects & Programs Overview (Read-Only)
  - Approval Queue (High-Value Expenses, Monthly Reviews, Final Reports, SROI)
  - Financial Summary
  - Carbon & Impact Summary
  - Geospatial Overview
  - Governance & Escalated Complaints

### Partner
- **Sidebar:**
  - Partner Dashboard
  - Authorized Projects & Programs
  - Approved Reports
  - Shared Documents
  - Public/Authorized Map Sites

### Super Administrator
- All governance & configuration sections: Organization Settings, Membership Agreements, Invitations & Roles, Audit Logs, Data Retention & Backup Status, plus oversight access across modules.
