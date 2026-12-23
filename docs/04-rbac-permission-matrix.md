# 04. Role & Permission Matrix
## Social Project OS — RBAC & Resource-Scoped Authorization

Social Project OS uses **Spatie Laravel Permission** for role/permission assignments combined with **Laravel Policies** for **resource-level scoping** (Project, Program, Folder/Document, and Confidential Ticket ownership).

> **Rule:** Permissions grant *capability*; Policies enforce *scope*. A Program Leader with `tasks.create` can ONLY create tasks inside programs where they are the assigned leader.

---

## 1. Role Definitions & Scope Boundaries

| Role Slug | Display Name | Scope Boundary |
|---|---|---|
| `super_admin` | Super Administrator | Full organization & system configuration; technical governance. |
| `board` | Board / Advisory Board | Read-all strategic visibility across projects; high-level expense & report approval; no routine operational editing. |
| `project_officer` | Project Officer (PO) | Full operational control over assigned projects & their programs; carbon accounting owner; operational expense approver. |
| `program_leader` | Program Leader | Operational control strictly limited to assigned programs, their members, tasks, attendance, logbooks, and budgets. |
| `volunteer` | Volunteer / Member | Self-service access to own tasks, calendar, QR, attendance, logbooks, self-evaluations, KPI, SOPs, and complaints. |
| `partner` | Partner | Read-only access strictly limited to explicitly granted projects, shared folders/documents, and approved reports. |
| `public` | Public (Unauthenticated) | Read-only access strictly to explicitly published Public Transparency Portal pages. |

---

## 2. Master Permission Matrix by Domain

**Legend:** `F` = Full (CRUD + Manage) | `S` = Scoped (Own Project / Own Program / Own Records) | `A` = Approve / Verify | `R` = Read-Only (All) | `RS` = Read-Only (Scoped / Granted) | `Sub` = Submit Only | `—` = No Access

| # | Domain / Module | Super Admin | Board | Project Officer | Program Leader | Volunteer | Partner | Public |
|---|---|---|---|---|---|---|---|---|
| 1 | **System Settings & Audit Logs** | F | R | — | — | — | — | — |
| 2 | **Invitations & Role Assignment** | F | — | S (Project/Program) | — | — | — | — |
| 3 | **Organization & Agreements** | F | R | F (Agreements) | R | R + Ack | R (Public) | R (Public) |
| 4 | **Projects** | F | R | S (Assigned) | RS | RS | RS (Granted) | R (Published) |
| 5 | **Programs** | F | R | S (Own Projects) | S (Assigned) | RS | RS (Granted) | R (Published) |
| 6 | **Team & Volunteer Profiles** | F | R | S | RS (Program) | S (Own Profile) | — | — |
| 7 | **Tasks (Project / Program / Individual)** | F | R | S (Project) | S (Program) | S (Assigned) | — | — |
| 8 | **Calendar, Events & Minutes** | F | R / S (Board) | S (Project) | S (Program) | RS | RS (Partner Mtgs) | — |
| 9 | **QR Attendance & Scanner** | F | R (Summary) | S (Scan + Verify) | S (Scan + Verify) | S (Own QR + History) | — | — |
| 10 | **Daily Logbooks** | R | — | RS + A | RS + A (Program) | S (Own) | — | — |
| 11 | **Weekly Progress Reports** | R | R (Approved) | RS + A | S (Program) | — | RS (Approved) | — |
| 12 | **Monthly Project Reviews** | R | R + A | S (Project) | — | — | RS (Approved) | — |
| 13 | **Self-Evaluations** | R | — | RS (Read-Only) | RS (Program) | S (Own) | — | — |
| 14 | **KPI & Performance Reviews** | F | R | S (Set + Verify) | S (Program + Rate) | RS (Own KPI) | RS (Summary) | R (Published) |
| 15 | **Finance: RAB (Budgets)** | F | R + A | S (Project/Prog) | Sub (Program) | — | — | — |
| 16 | **Finance: Expense Requests** | R | A (Above Limit) | A (Within Limit) + Escalate | Sub (Program) | — | — | — |
| 17 | **Finance: Realization & Ledger** | R | R | S (Verify) | Sub (Receipts) | — | — | — |
| 18 | **Documents & Nested Folders** | F | RS (Permitted) | S (Project + Perms) | S (Program + Perms) | RS (Permitted) | RS (Granted) | R (Public Docs) |
| 19 | **SOP Center** | F | R + A | F | R + Ack | R + Ack | — | — |
| 20 | **Complaints & Feedback** | F (Handler) | A (Escalated/Gov) | S (Ops Handler) | Sub | Sub | Sub | — |
| 21 | **Carbon Accounting (Mandatory)** | R | R + A | F (Owner + Verify) | Sub (Field Data) | — | RS (Summary) | R (Published) |
| 22 | **Impact (ROI / SROI)** | R | R + A | F (Model + Verify) | Sub (Outputs) | — | RS (Approved) | R (Published) |
| 23 | **Geospatial Monitoring Map** | F | R | S (Project Sites) | S (Program Sites) | RS | RS (Granted) | R (Public Sites) |
| 24 | **Public Portal Publishing** | F | A | S (Submit/Publish) | — | — | — | R (Published) |
| 25 | **Final Report Generator** | F | R + A | F (Generate + Approve) | — | — | RS (Approved) | R (If Published) |

---

## 3. Granular Spatie Permission Naming Convention

All permissions follow `<domain>.<action>` in snake_case:

- **Identity & Admin:** `invitations.manage`, `roles.manage`, `organization.manage`, `agreements.manage`, `audit_logs.view`
- **Projects & Programs:** `projects.view`, `projects.create`, `projects.update`, `projects.archive`, `programs.view`, `programs.create`, `programs.update`, `programs.assign_leader`, `programs.manage_members`
- **Operations:** `tasks.view`, `tasks.create`, `tasks.update`, `tasks.review`, `events.view`, `events.create`, `events.manage_minutes`, `attendance.scan`, `attendance.verify`, `attendance.view_own`
- **Reporting & KPI:** `logbooks.submit`, `logbooks.review`, `reports.weekly.submit`, `reports.weekly.approve`, `reports.monthly.submit`, `reports.monthly.approve`, `evaluations.self.submit`, `evaluations.leader.submit`, `kpi.configure`, `kpi.verify`, `kpi.view_own`
- **Finance:** `budgets.manage`, `expenses.request`, `expenses.approve_po`, `expenses.approve_board`, `expenses.verify_realization`, `finance.view_summary`
- **Documents & SOP:** `folders.manage`, `documents.upload`, `documents.approve`, `documents.manage_permissions`, `sops.manage`, `sops.acknowledge`
- **Impact, Carbon & Geo:** `carbon.manage`, `carbon.verify`, `impact.manage`, `impact.verify`, `sites.manage`, `field_visits.record`
- **Governance & Portal:** `complaints.submit`, `complaints.handle`, `portal.publish`, `final_reports.generate`, `final_reports.approve`

---

## 4. Critical Authorization Invariants (Policy Rules)

1. **Folder Confidentiality Rule:** Having `projects.view` on Project A does **NOT** grant access to `Project A/Finance` or any folder with `confidentiality_level = 'restricted'` unless explicitly allowed by role or `document_permissions`.
2. **Separation of Duties (Finance):** A user who submitted an `expense_request` MUST NOT approve their own request. Requests above `organization.settings.po_approval_limit` MUST require a Board approval step before becoming authorized.
3. **Self-Evaluation Integrity:** Volunteers can only read/write their own `self_evaluations`. Leaders/POs can read them for coaching but cannot overwrite them.
4. **Confidential Complaints Isolation:** Complaints marked `financial_concerns` or `ethical_violations` involving a PO are automatically hidden from that PO and routed to Board / Super Admin handlers.
5. **Public Portal Hard Boundary:** Anonymous routes never resolve private models without `->published()` scope and strictly return whitelisted public fields.
