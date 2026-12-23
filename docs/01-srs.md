# 01. Software Requirements Specification (SRS)
## Social Project OS — Integrated Social Project, Volunteer & Impact Management System

**Version:** 1.0.0  
**Status:** Baseline Specification  
**Architecture:** Modular Monolith (Laravel 12 + React 19 / TypeScript + Inertia.js + MySQL 8)  
**Platform:** Responsive Web Application + PWA (Capacitor-ready for Android)  
**Design Philosophy:** Human-Centered Design (HCD), ISO-Aligned Management, Simplicity First  

> **Core Philosophy:** *"Make the work visible, make the responsibility clear, and make the impact measurable."*

---

## 1. Purpose & Scope

### 1.1 Purpose
This Software Requirements Specification (SRS) defines the functional, non-functional, security, governance, and integration requirements for **Social Project OS**. The system serves a single social organization operating multiple projects, each comprising multiple programs, leaders, volunteers, partners, and public transparency outputs.

### 1.2 Scope
Social Project OS unifies 20 operational domains into a single modular monolith:
1. Authentication & Identity (Google OAuth + Invitation-Only)
2. Organization & Membership (Agreements, Rights & Obligations)
3. Project Management
4. Program Management
5. Team Management
6. Task & To-Do Management (3-tier)
7. Calendar & Events Center (with Minutes & Action Items)
8. QR Attendance with Selfie & GPS Verification
9. Reporting & Digital Logbook (Daily / Weekly / Monthly)
10. Self-Evaluation, Performance & KPI Engine
11. Financial Management (RAB, Expense Workflow, Dual-Tier Approval)
12. Document & Multi-Folder File Management
13. SOP Center (with Mandatory Read Acknowledgment)
14. Complaints & Confidential Feedback Center
15. Impact Measurement (ROI & SROI)
16. Carbon Accounting & Environmental Impact (Mandatory)
17. Geospatial Project Monitoring (Leaflet / OSM)
18. Notification Center (In-App & Email)
19. Public Transparency Portal
20. Audit, ISO-Aligned Governance & System Administration + Final Report Generator

### 1.3 Out of Scope (Phase 1–7 Initial Release)
- Multi-tenant SaaS billing or cross-organization data isolation (single-organization model).
- Legally qualified digital signatures (e-Sign / CA certificates); electronic acknowledgments are explicitly recorded as consent acknowledgments with version & timestamp.
- Native iOS/Android duplicate business logic (Android uses PWA + future Capacitor wrapper pointing to the same backend).
- Automated WhatsApp delivery (designed as an optional future notification channel).
- Automated ISO certification claims (standards are used strictly as governance design references).

---

## 2. Stakeholders & User Classes

| Role | Scope | Primary Objective |
|---|---|---|
| **Super Administrator** | Organization-wide | Technical configuration, role administration, backups, audit review, system settings. |
| **Board / Advisory Board** | Organization-wide (Strategic) | Monitor project health, review strategic KPIs, approve high-threshold expenses, review impact/carbon/final reports. |
| **Project Officer (PO)** | Assigned Projects (Operational Lead) | Create/manage projects & programs, invite members, assign leaders, set KPIs, approve operational expenses, verify reports, maintain mandatory carbon accounting, consolidate final reports. |
| **Program Leader** | Assigned Programs only | Manage program team, create/assign tasks, manage attendance, review daily logbooks, submit program budgets & expense requests, submit weekly progress reports, evaluate team. |
| **Volunteer / Member** | Personal + Assigned Programs | Execute assigned tasks, view calendar, check in via personal QR (+ selfie/GPS), submit daily logbooks & self-evaluations, view personal KPI, access SOPs, submit feedback/complaints. |
| **Partner** | Explicitly Granted Projects/Docs | View authorized project progress, shared documents, and approved reports. |
| **Public** | Approved Public Portal only | View organization profile, approved project/program summaries, impact statistics, public locations, and environmental summaries. |

---

## 3. Functional Requirements

### FR-01: Authentication & Invitation-Only Onboarding
- **FR-01.1:** Users MUST NOT self-register publicly. Access requires a valid, unexpired, unrevoked invitation tied to a specific email address.
- **FR-01.2:** Invitations include `token`, `email`, `role`, optional `project_id` / `program_id`, `expires_at`, `invited_by`, and `status` (`pending`, `accepted`, `revoked`, `expired`).
- **FR-01.3:** Duplicate active invitations or registration of an already-active email MUST be prevented.
- **FR-01.4:** Invited users authenticate via **Google OAuth (Socialite)**; the authenticated Google email MUST match the invitation email (case-insensitive).
- **FR-01.5:** Upon first OAuth login, users complete their profile, read the current active **Membership Agreement** (rights, obligations, code of conduct, confidentiality), and submit an **electronic acknowledgment** storing `agreement_version`, `accepted_at`, `ip_address`, and `user_agent`.
- **FR-01.6:** UI MUST clearly state that electronic acknowledgment is an organizational consent record, not a legally qualified digital signature.

### FR-02: Organization & Membership Center
- **FR-02.1:** Maintain a single Organization profile (name, legal identity, vision, mission, logo, contact info, public portal settings).
- **FR-02.2:** Each member has a profile containing photo, personal info, email, role, program affiliations, membership status (`invited`, `onboarding`, `active`, `inactive`, `suspended`), unique QR identity token, personal KPI, attendance/task/logbook/evaluation history, achievements, and certificates.
- **FR-02.3:** POs and Super Admins can version and publish Membership Agreements; updated versions prompt re-acknowledgment without overwriting historical acceptance records.

### FR-03: Project Management
- **FR-03.1:** POs can create and manage projects with: name, unique project code, description, background, objectives, start/end dates, status (`planning`, `preparation`, `active`, `on_hold`, `completed`, `archived`), PO assignment, Board supervisor, total budget, location, target beneficiaries, phases, project KPIs, expected outputs/outcomes/impact, and carbon baseline.
- **FR-03.2:** Projects support ordered phases (`project_phases`) with date ranges and completion status.

### FR-04: Program Management
- **FR-04.1:** Each project contains zero or more programs.
- **FR-04.2:** Program fields: name, description, assigned Program Leader, assigned members, objectives, targets, KPI indicators, start/end dates, budget allocation, activities, tasks, progress percentage, reports, documentation, implementation locations.
- **FR-04.3:** Every program has a dedicated dashboard showing completion %, task completion, member participation, budget utilization, KPI achievement, timeline, upcoming activities, and outstanding issues.
- **FR-04.4:** Program Leaders are strictly scoped to programs they lead or are explicitly assigned to.

### FR-05: Multi-Folder & File Management
- **FR-05.1:** Hierarchical folder tree supporting Organization -> Projects -> Project A -> (Administration, Planning, Programs/Program A/{TOR, RAB, Reports, Documentation, Evaluation}, Finance, Meeting Minutes, Final Reports, Carbon Accounting).
- **FR-05.2:** Auto-provision standard folder templates when a Project or Program is created.
- **FR-05.3:** Support PDF, DOCX, XLSX, images (JPG/PNG/WebP), and videos (MP4/WebM) with MIME validation, size limits, preview (where browser-supported), search, filtering, and version history (`document_versions`).
- **FR-05.4:** Metadata: document number, title, category, version, owner, created/updated dates, approval status, confidentiality level (`public`, `internal`, `restricted`, `confidential`).
- **FR-05.5:** Enforce folder-level and document-level permissions (`document_permissions`). Parent project access MUST NOT automatically expose private/restricted subfolders.
- **FR-05.6:** Log every view/download/upload/delete in `document_access_logs`.

### FR-06: Task & To-Do Management
- **FR-06.1:** Support 3 task scopes: `project`, `program`, and `individual`.
- **FR-06.2:** Attributes: title, description, multi-assignee support (`task_assignments`), program link, deadline, priority (`low`, `medium`, `high`, `urgent`), status (`todo`, `in_progress`, `review`, `completed`, `blocked`), expected output, attachments, reviewer, completion timestamp.
- **FR-06.3:** Views: List, Kanban board, Calendar, My Tasks, Team Tasks, Overdue Tasks, and immutable task activity history (`task_updates`).
- **FR-06.4:** Automated notifications on assignment, status change, approaching deadline (e.g., 24h), and overdue status.

### FR-07: Calendar & Agenda Center
- **FR-07.1:** Centralized calendar supporting categories: General Team Meeting, Project Officer Meeting, Program Meeting, Board Meeting, Partner Meeting, Field Activities, Training, Internal Events, Personal Deadlines.
- **FR-07.2:** Event attributes: title, description, category, date, start/end time, location, online URL, organizer, required/optional participants, dress code, required equipment, meeting agenda, supporting docs, attendance requirement flag.
- **FR-07.3:** Views: Monthly, Weekly, Daily, Upcoming list, category/project/program filters.
- **FR-07.4:** Post-meeting workflow: attach `meeting_minutes` and convert `meeting_action_items` directly into tracked Tasks.

### FR-08: QR Attendance with Selfie & GPS
- **FR-08.1:** Each active member has a unique, signed personal QR identity (`qr_token`).
- **FR-08.2:** Authorized officers (PO / Program Leader) open the browser-camera QR scanner tied to an `attendance_session` for a valid event.
- **FR-08.3:** Workflow: scan member QR -> verify membership & event eligibility -> capture selfie photo (if required) -> request one-time GPS coordinates + accuracy -> record check-in (and optional check-out).
- **FR-08.4:** Statuses: `present`, `late`, `excused`, `absent`, `pending_verification`.
- **FR-08.5:** Security & privacy:
  - QR alone is insufficient when selfie/GPS verification is enabled.
  - Prevent duplicate check-ins per user per session.
  - Validate event schedule window and scanner authorization.
  - Use short-lived signed tokens for self-check-in sessions.
  - NEVER perform continuous background GPS tracking; request camera/location only during active check-in.
  - Store selfie evidence in private storage with configurable retention policy.

### FR-09: Reporting & Digital Logbook
- **FR-09.1:** Three-tier reporting:
  - **Daily Logbook** (Volunteer): date, activity, work description, result, challenges, next action, evidence, time spent (minutes), related task.
  - **Weekly Progress Report** (Program Leader): program progress, completed activities, KPI achievements, volunteer participation, challenges, budget updates, documentation, follow-up plan.
  - **Monthly Project Review** (PO): overall project progress, program performance, budget realization, KPI achievement, operational issues, environmental impact, corrective actions, strategic recommendations.
- **FR-09.2:** Review workflow: `draft` -> `submitted` -> `under_review` -> (`revision_required` -> `submitted`) | `approved`.
- **FR-09.3:** Approved reports are immutable snapshots referenced by the Final Report Generator.

### FR-10: Self-Evaluation Module
- **FR-10.1:** Periodic volunteer self-assessment across 8 dimensions: Responsibility, Task Completion, Quality of Work, Communication, Collaboration, Initiative, Discipline, Learning & Development (configurable scale, default 1–5).
- **FR-10.2:** Structured reflection prompts (6 mandatory reflection questions).
- **FR-10.3:** Strictly labeled and stored separately from Leader/PO performance evaluations; MUST NOT automatically count as verified objective KPI scores.

### FR-11: KPI & Performance Management
- **FR-11.1:** **Individual KPI** (0–100 normalized): default weights — Task Completion 35%, Quality of Work 25%, Attendance & Commitment 20%, Collaboration & Initiative 20%. Formula: $\text{KPI} = \sum (\text{Indicator Score} \times \text{Weight})$.
- **FR-11.2:** **Program KPI**: measures activity completion, beneficiary reach, output/outcome achievement, quality, budget efficiency, timeline performance. Formula: $\text{Achievement} = (\text{Actual} / \text{Target}) \times 100\%$, with support for inverse ("lower is better") and threshold-based indicators.
- **FR-11.3:** **Project KPI**: weighted aggregation of approved program KPIs displaying target, actual, achievement %, variance, trend, evidence, and verification status.

### FR-12: Financial Management
- **FR-12.1:** Support Project RAB (`project_budgets`) and Program RAB (`program_budgets`) line items.
- **FR-12.2:** Expense workflow: Program Leader submits `expense_request` (with line items) -> PO reviews -> PO approves within configurable threshold OR escalates to Board -> Board approves/rejects -> authorized expenditure -> receipt/evidence uploaded -> PO verifies realization -> `expenses` ledger updated.
- **FR-12.3:** Formulas:
  - $\text{Budget Utilization} = (\text{Actual Expenditure} / \text{Approved Budget}) \times 100\%$
  - $\text{Budget Variance} = \text{Approved Budget} - \text{Actual Expenditure}$
- **FR-12.4:** All approval transitions and ledger postings MUST run inside database transactions, prevent duplicate postings (idempotency keys / unique request-to-expense link), prevent spending beyond unauthorized limits, and write to `approval_histories` and `activity_logs`.

### FR-13: Carbon Accounting & Environmental Impact (Mandatory)
- **FR-13.1:** Mandatory project-level module owned by the Project Officer.
- **FR-13.2:** Categories: Transportation, Electricity, Fuel Consumption, Air Travel, Material Consumption, Food Consumption, Waste Management, Other.
- **FR-13.3:** Configurable, versioned `emission_factors` storing value, unit, source citation, reference year, scope classification (`scope_1_direct`, `scope_2_energy`, `scope_3_indirect`, `avoided`), and methodology.
- **FR-13.4:** Formula: $\text{CO}_2\text{e} = \text{Activity Data} \times \text{Emission Factor}$ (displayed in both $\text{kg CO}_2\text{e}$ and $\text{t CO}_2\text{e}$).
- **FR-13.5:** Avoided emissions MUST be reported separately and NEVER subtracted from gross generated emissions.
- **FR-13.6:** Completeness tracker highlights missing monthly/category records and triggers scheduled reminders to the PO.

### FR-14: Impact Measurement (ROI & SROI)
- **FR-14.1:** Financial ROI: $\text{ROI} = \frac{\text{Financial Benefit} - \text{Total Cost}}{\text{Total Cost}} \times 100\%$.
- **FR-14.2:** Social Return on Investment: $\text{SROI} = \frac{\text{Present Value of Social Impact}}{\text{Total Investment}}$, capturing stakeholders, inputs, outputs, outcomes, financial proxies, deadweight, attribution, displacement, drop-off, and evidence.
- **FR-14.3:** SROI results remain marked `unverified` / `draft` until assumptions and supporting evidence pass formal PO/Board verification.

### FR-15: Geospatial Project Monitoring
- **FR-15.1:** Interactive map using Leaflet + OpenStreetMap (configurable tile provider).
- **FR-15.2:** Display project locations, implementation sites, field visits, partner sites, and (only with explicit consent + privacy controls) generalized beneficiary locations.
- **FR-15.3:** Site cards display name, address, coordinates, program, site leader, beneficiary target vs. actual, status, geotagged photos, and last update. Filter by project, program, status, and date.

### FR-16: SOP Center
- **FR-16.1:** Centralized library across 9 categories (Organization, Project, Financial, Program, Volunteer Guidelines, Reporting, Safety, Code of Conduct, Emergency).
- **FR-16.2:** Versioned SOP documents with SOP number, owner, approval authority, effective date, review date, status, and mandatory reading acknowledgment tracking (`sop_acknowledgments`).

### FR-17: Complaints & Feedback Center
- **FR-17.1:** Ticket-based confidential reporting across 7 categories (Operational, Team Conflicts, Safety, Ethical Violations, Financial Concerns, Suggestions, Other).
- **FR-17.2:** Supports anonymous and confidential submissions with ticket numbers, severity, assigned handler, status tracking, and resolution notes.
- **FR-17.3:** Strictly restricted to authorized complaint handlers (Super Admin / designated Board / designated PO depending on category; e.g., financial/ethical complaints about a PO route to Board).

### FR-18: Notification Center
- **FR-18.1:** In-app notification bell + queued email notifications across all 14 trigger events.
- **FR-18.2:** Per-user notification channel preferences (in-app / email) with opt-out where non-mandatory.

### FR-19: Public Transparency Portal
- **FR-19.1:** Publicly accessible routes showing ONLY explicitly approved (`publication_status = 'published'`) organization profile, project/program overviews, achievements, public implementation locations, impact stats, public documents, and environmental summaries.
- **FR-19.2:** Hard API & policy boundary: public controllers MUST use dedicated Public API Resources / DTOs that whitelist public columns only.

### FR-20: Automatic Final Report Generator
- **FR-20.1:** Compiles verified data across all 17 required sections from approved reports, KPIs, finances, carbon calculations, SROI, geospatial sites, and documentation.
- **FR-20.2:** Exportable to PDF (DomPDF / Browsershot), Excel (Maatwebsite Excel), and CSV.
- **FR-20.3:** Requires PO review & approval before publication or external download.

---

## 4. Non-Functional Requirements

| Category | Requirement |
|---|---|
| **Usability (HCD / ISO 9241-210)** | Mobile-first responsive UI; Forest Green `#144D29` primary theme; WCAG 2.1 AA contrast; keyboard accessible; 1 primary action per page; clear loading & empty states; role-tailored navigation (volunteers never see admin clutter). |
| **Performance** | P95 page response < 500ms on indexed queries; eager-loading to prevent N+1 queries; queued heavy jobs (emails, PDF/Excel exports, image compression). |
| **Security (ISO/IEC 27001)** | HTTPS/TLS in production; CSRF protection; Sanctum + session auth; Spatie RBAC + Laravel Policies; strict MIME/size upload checks; private storage signed URLs; rate limiting on auth/public endpoints; comprehensive audit logging. |
| **Reliability & Data Integrity** | MySQL 8 InnoDB with foreign keys, unique constraints, and ACID transactions for financial, approval, and attendance writes; soft deletes on business entities; automated daily database backups. |
| **Maintainability** | Modular Monolith (`app/Domains/<Domain>`); Form Requests for validation; Actions/Services for business logic; thin Controllers; strict TypeScript on frontend; Pest/PHPUnit automated tests for all core workflows. |
| **PWA & Android Readiness** | Valid `manifest.json`, service worker for app shell & offline read resilience, camera/geolocation permission prompts only on user action, API-compatible architecture for future Capacitor Android wrapper. |

---

## 5. ISO Standards Alignment Matrix (Reference Only)

> **Disclaimer:** Alignment with ISO standards guides system design and governance controls; using this software does not constitute formal ISO certification.

| Standard | System Controls Implemented |
|---|---|
| **ISO 9001:2015 (Quality)** | Document control, version history, SOP acknowledgments, report review & corrective action workflow, KPI tracking. |
| **ISO 21502:2020 (Project Mgmt)** | Project phases, clear governance roles (Board, PO, Program Leader), structured planning, monitoring, and final project closure reporting. |
| **ISO 14001:2015 (Environment)** | Environmental impact monitoring, operational waste/resource tracking, monthly environmental review. |
| **ISO 14064-1:2018 (GHG)** | Scope 1/2/3 separation, avoided emissions separation, documented emission factor sources & reference years, verification workflow. |
| **ISO/IEC 27001:2022 (InfoSec)** | Least-privilege RBAC, document confidentiality levels, access logs, immutable audit trails, data retention policies. |
| **ISO 9241-210:2019 (HCD)** | Role-focused dashboards, progressive disclosure, minimal form friction, accessible contrast & mobile workflows. |
| **ISO 45001:2018 (OH&S)** | Safety SOPs, emergency SOPs, confidential safety incident/complaint reporting, field visit tracking. |
