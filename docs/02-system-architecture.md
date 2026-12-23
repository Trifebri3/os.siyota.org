# 02. System Architecture
## Social Project OS — Modular Monolith Architecture

---

## 1. Architectural Style

Social Project OS is designed as a **Modular Monolith** built on **Laravel 12** (backend) and **React + TypeScript + Inertia.js** (frontend), backed by **MySQL 8**.

### Why Modular Monolith?
- **Simplicity & Reliability:** Single deployable unit, atomic cross-domain database transactions (e.g., Expense Approval -> Ledger -> Audit Log -> Notification), zero distributed-systems overhead.
- **Clear Domain Boundaries:** All 20 functional domains are isolated under `app/Domains/<Domain>/` with explicit Service/Action contracts, Policies, Form Requests, and Events.
- **Unified Web + PWA + Android Backend:** Inertia.js serves the responsive Web/PWA frontend directly from Laravel, while versioned REST API endpoints (`/api/v1/...`) backed by Laravel Sanctum reuse the exact same Domain Services and Policies for future Capacitor Android integration.

---

## 2. High-Level System Architecture Diagram

```mermaid
flowchart TB
    subgraph Clients["Client Layer (Web, PWA & Future Android)"]
        WEB["Desktop & Mobile Browser (React + TypeScript + Inertia.js)"]
        PWA["PWA Service Worker (Offline Shell, Camera QR, GPS)"]
        CAP["Future Android App (Capacitor Wrapper)"]
    end

    subgraph Edge["Edge & Web Server Layer"]
        NGINX["Nginx (SSL/TLS, Static Assets, Rate Limiting)"]
    end

    subgraph App["Laravel 12 Modular Monolith (PHP-FPM)"]
        MW["HTTP Middleware (Auth, Sanctum, Spatie RBAC, CSRF, Audit)"]
        INERTIA["Inertia Controllers (Web/PWA UI)"]
        API["REST API Controllers (/api/v1)"]
        DOMAINS["20 Functional Domains (Actions, Services, Policies, Models)"]
        EVENTS["Domain Events & Listeners (AuditLog, Notifications)"]
        EXPORT["Report & Export Engine (PDF, Excel, CSV)"]
    end

    subgraph Async["Background Processing"]
        QUEUE["Laravel Queue Worker (Emails, Exports, Media, Reminders)"]
        SCHED["Laravel Scheduler (Deadlines, Carbon Reminders, Backups)"]
    end

    subgraph Data["Data & Storage Layer"]
        MYSQL[("MySQL 8 (InnoDB, FKs, Indexes)")]
        REDIS[("Redis / Database Queue & Cache")]
        STORAGE["Laravel Storage (Private Evidence/Docs + Public Portal Assets)"]
    end

    subgraph External["External Integrations"]
        GOAUTH["Google OAuth 2.0 (Socialite)"]
        OSM["OpenStreetMap / Leaflet Tiles"]
        MAIL["SMTP / Transactional Email"]
    end

    WEB --> NGINX
    PWA --> NGINX
    CAP --> NGINX
    NGINX --> MW
    MW --> INERTIA
    MW --> API
    INERTIA --> DOMAINS
    API --> DOMAINS
    DOMAINS --> EVENTS
    DOMAINS --> EXPORT
    DOMAINS --> MYSQL
    DOMAINS --> STORAGE
    EVENTS --> QUEUE
    SCHED --> QUEUE
    QUEUE --> REDIS
    QUEUE --> MYSQL
    QUEUE --> MAIL
    DOMAINS --> GOAUTH
    WEB --> OSM
```

---

## 3. Domain Module Architecture (20 Functional Domains)

Every domain follows a consistent internal structure inside `app/Domains/<DomainName>/`:

```text
app/
├── Domains/
│   ├── Auth/                 # 1. Google OAuth, Invitations, Onboarding
│   ├── Organization/         # 2. Organization, Memberships, Agreements
│   ├── Project/              # 3. Projects, Phases, Project Members, Locations
│   ├── Program/              # 4. Programs, Program Members, Program Locations
│   ├── Team/                 # 5. Team Directory, Role Assignments, Profiles
│   ├── Task/                 # 6. 3-Tier Tasks, Assignments, Updates, Kanban
│   ├── Calendar/             # 7. Events, Participants, Minutes, Action Items
│   ├── Attendance/           # 8. QR Identity, Sessions, Selfie/GPS Verification
│   ├── Reporting/            # 9. Daily Logbooks, Weekly/Monthly Reports, Reviews
│   ├── Performance/          # 10. Self-Evaluation, KPI Engine, Performance Reviews
│   ├── Finance/              # 11. Project/Program RAB, Expense Requests, Approvals, Ledger
│   ├── Document/             # 12. Hierarchical Folders, Files, Versions, Permissions
│   ├── Sop/                  # 13. SOP Library, Versions, Mandatory Acknowledgments
│   ├── Complaint/            # 14. Confidential Feedback, Tickets, Handlers
│   ├── Impact/               # 15. ROI, SROI, Stakeholders, Valuations, Adjustments
│   ├── Carbon/               # 16. Emission Factors, Activities, Calculations, Verifications
│   ├── Geospatial/           # 17. Implementation Sites, Field Visits, Geotagged Media
│   ├── Notification/         # 18. In-App & Email Notifications, User Preferences
│   ├── PublicPortal/         # 19. Public Transparency Whitelisted Views & Resources
│   └── Governance/           # 20. Audit Logs, Approval Histories, Final Report Generator
├── Http/
│   ├── Controllers/          # Thin Inertia & API controllers delegating to Domain Actions
│   ├── Middleware/           # Role/Onboarding/Agreement enforcement, Inertia shared props
│   └── Requests/             # FormRequest validation (or colocated inside each Domain)
└── Support/                  # Shared value objects, enums, traits (HasAuditLog, HasUuid)
```

### Standard Internal Layout of Each Domain
```text
app/Domains/<Domain>/
├── Actions/          # Single-purpose business operations (e.g., ApproveExpenseAction)
├── DTOs/             # Typed data transfer objects
├── Enums/            # PHP 8.3+ backed enums (statuses, categories, scopes)
├── Events/           # Domain events (e.g., ExpenseApproved)
├── Models/           # Eloquent models with strict relationships & scopes
├── Policies/         # Laravel Authorization Policies (role + scope checks)
├── Requests/         # Form Request validation classes
└── Services/         # Multi-step domain services (e.g., KpiCalculatorService, CarbonCalculatorService)
```

---

## 4. Frontend Architecture (React + TypeScript + Inertia.js)

```text
resources/js/
├── app.tsx                       # Inertia + React entrypoint + PWA registration
├── types/                        # Shared TypeScript interfaces & Inertia page props
├── layouts/
│   ├── AppLayout.tsx             # Authenticated role-aware shell (Sidebar + Topbar + Mobile Nav)
│   ├── OnboardingLayout.tsx      # Clean distraction-free onboarding & agreement flow
│   └── PublicLayout.tsx          # Public Transparency Portal layout
├── components/
│   ├── ui/                       # shadcn/ui primitives (Button, Card, Table, Dialog, Badge...)
│   ├── shared/                   # Domain-agnostic reusables (DataTable, EmptyState, StatusBadge, ConfirmDialog, FileUploader)
│   ├── charts/                   # Recharts wrappers (KpiBar, BudgetGauge, CarbonTrend)
│   ├── qr/                       # PersonalQrCard, CameraQrScanner, SelfieGpsCapture
│   └── map/                      # LeafletMap, SiteMarkerPopup, MapFilterBar
├── pages/
│   ├── Auth/                     # Login, InvitationAccept, OnboardingProfile, AgreementAck
│   ├── Dashboards/               # Board, ProjectOfficer, ProgramLeader, Volunteer, Partner
│   ├── Projects/                 # Index, Show, Create/Edit, Phases
│   ├── Programs/                 # Index, Show (Dedicated Dashboard), Team
│   ├── Tasks/                    # List, Kanban, Calendar, DetailModal
│   ├── Calendar/                 # Month/Week/Day Views, EventModal, MinutesEditor
│   ├── Attendance/               # MyQr, ScannerSession, History, VerificationQueue
│   ├── Reports/                  # Logbooks, WeeklyProgress, MonthlyReview, FinalReport
│   ├── Evaluations/              # SelfEvaluationForm, PerformanceReview
│   ├── Kpi/                      # Individual, Program, Project Dashboards
│   ├── Finance/                  # RAB, ExpenseRequests, ApprovalQueue, Ledger
│   ├── Documents/                # Hierarchical Folder Explorer, Preview, Permissions
│   ├── Sop/                      # Library, Reader, AcknowledgmentTracker
│   ├── Complaints/               # SubmitTicket, HandlerInbox
│   ├── Carbon/                   # Dashboard, ActivityEntry, EmissionFactors, Verification
│   ├── Impact/                   # RoiCalculator, SroiModeler, EvidenceReview
│   ├── Map/                      # Geospatial Monitoring Dashboard
│   ├── Notifications/            # NotificationCenter, Preferences
│   ├── Admin/                    # OrganizationSettings, Invitations, Roles, AuditLogs
│   └── Public/                   # Home, Projects, ProjectDetail, Impact, Map, Documents
└── lib/
    ├── utils.ts                  # Tailwind merge (cn), formatters (IDR/currency, dates, CO2e)
    ├── permissions.ts            # Frontend UI visibility helpers (never replaces backend Policy)
    └── validation.ts             # Shared Zod schemas
```

---

## 5. Request, Authorization & Transaction Lifecycle

```mermaid
sequenceDiagram
    participant U as User (Web / PWA)
    participant C as Controller
    participant R as FormRequest
    participant P as Policy + Spatie RBAC
    participant A as Domain Action / Service
    participant DB as MySQL 8 (Transaction)
    participant E as Event / Queue

    U->>C: HTTP Request (Inertia or /api/v1)
    C->>R: Validate payload & file constraints
    R-->>C: Validated DTO
    C->>P: Authorize(user, action, resource/scope)
    P-->>C: Authorized (or 403 Forbidden)
    C->>A: Execute(DTO, actor)
    A->>DB: BEGIN TRANSACTION
    A->>DB: Persist domain changes + approval_histories + activity_logs
    A->>DB: COMMIT
    A->>E: Dispatch Domain Event (Queued Email / In-App Notification)
    A-->>C: Domain Result
    C-->>U: Inertia Redirect / JSON Response
```

---

## 6. Security & Storage Architecture

- **Two Storage Disks:**
  - `private` (default for all uploads): attendance selfies, expense receipts, confidential documents, complaints attachments, internal reports. Accessed **only** through authorized Laravel controller routes (`Storage::disk('private')->response(...)`) after Policy verification and `document_access_logs` insertion.
  - `public`: organization logo, explicitly approved public portal cover images, public documents.
- **Defense in Depth:**
  1. Route middleware (`auth`, `verified.member`, `agreement.accepted`, `role:...`).
  2. Laravel Policy checking both **Role** AND **Resource Scope** (e.g., Program Leader can only mutate tasks inside programs where they are the assigned leader).
  3. Eloquent Global/Local Scopes for public vs. internal records.
  4. Public Portal uses dedicated `PublicProjectResource` / `PublicProgramResource` classes that explicitly whitelist safe fields.

---

## 7. PWA & Future Capacitor Android Strategy

- **Single Source of Truth:** Zero business logic duplication. Both Web/PWA and future Android Capacitor app communicate with the same Laravel backend.
- **PWA Capabilities:** Web App Manifest (`#144D29` theme color), installable home-screen icon, responsive bottom navigation bar on mobile, camera (`getUserMedia`) for QR & selfie, and Geolocation API (`navigator.geolocation.getCurrentPosition`) on-demand only.
- **Capacitor Readiness:** All state-changing endpoints and data queries are structured cleanly so Capacitor can either wrap the deployed responsive web origin or invoke `/api/v1/*` with Sanctum bearer tokens without refactoring domain services.
