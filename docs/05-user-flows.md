# 05. Detailed User Flows by Role
## Social Project OS — End-to-End Operational Workflows

This document maps the core user journeys for all **7 roles** and the **4 critical cross-role workflows** (Onboarding, QR Attendance, Expense Approval, and Carbon Accounting).

---

## 1. Invitation-Only Google OAuth Onboarding Flow (All Invited Roles)

```mermaid
flowchart TD
    A["PO / Admin enters Email, Role, Project/Program"] --> B["System checks duplicate email & creates Invitation (expiry + token)"]
    B --> C["Queued Email sent with signed Invitation URL"]
    C --> D["Invitee opens link -> Validates token (unexpired, unrevoked)"]
    D --> E["Invitee clicks 'Continue with Google'"]
    E --> F{"Google email matches Invitation email?"}
    F -- No --> G["Reject login & show clear email mismatch message"]
    F -- Yes --> H["Create User + OrganizationMember (status: onboarding)"]
    H --> I["Step 1: Complete Profile (Name, Phone, Avatar)"]
    I --> J["Step 2: Read Rights, Obligations & Code of Conduct"]
    J --> K["Step 3: Submit Electronic Acknowledgment (records version, IP, timestamp)"]
    K --> L["Status -> active, Generate Personal QR Token"]
    L --> M["Redirect to Role-Specific Dashboard"]
```

---

## 2. Role-Specific User Flows

### A. Super Administrator
1. **Initial Setup:** Sign in -> Configure Organization Profile (name, logo, PO expense approval threshold, carbon reminder schedule, public portal toggle).
2. **Governance & Agreements:** Draft/publish Membership Agreement v1.0 and core SOPs.
3. **Access Management:** Invite Board members & Project Officers -> Manage role/permission definitions -> Review `activity_logs` and backup health.

### B. Board / Advisory Board
1. **Strategic Oversight:** Open Board Dashboard -> Review Project Health cards, Strategic KPIs, Budget Utilization vs. Approved RAB, Carbon Footprint summary, and SROI status.
2. **High-Level Approvals:** Open Pending Board Approvals queue -> Inspect escalated Expense Requests (above PO threshold) or Monthly Project Reviews -> Approve or Reject with mandatory audit notes -> System notifies PO and logs to `approval_histories`.
3. **Final & Impact Review:** Review compiled Final Reports and SROI verification evidence -> Approve for publication to Public Transparency Portal.

### C. Project Officer (PO)
1. **Project & Program Launch:** Create Project (metadata, phases, budget, carbon baseline) -> Auto-provisions folder tree -> Create Programs -> Assign Program Leaders -> Invite team members.
2. **Operational Oversight:** Monitor PO Dashboard (program progress, pending approvals, overdue tasks, carbon completeness warnings) -> Schedule General Team / PO meetings -> Record minutes & convert action items to tasks.
3. **Financial Control:** Review Program RAB -> Review Expense Requests -> Approve within PO delegated limit OR forward to Board -> Verify realization receipts after expenditure.
4. **Verification & Reporting:** Approve Weekly Progress Reports -> Enter & verify mandatory Carbon Accounting activities -> Submit Monthly Project Review -> Compile & approve Automatic Final Report (PDF/Excel).

### D. Program Leader
1. **Program Setup:** Open Dedicated Program Dashboard -> View assigned members -> Define proposed program targets & KPIs -> Submit Program RAB.
2. **Execution:** Create Program Tasks (Kanban/List) -> Assign volunteers with deadlines -> Schedule Program Meetings & Field Activities.
3. **Field Attendance:** Open Attendance Session for event -> Scan volunteer personal QRs via browser camera -> Verify selfie & GPS check-in -> Review Pending Verification items.
4. **Supervision & Reporting:** Review Volunteer Daily Logbooks (Approve / Request Revision) -> Submit Expense Requests with line items & upload realization receipts -> Submit Weekly Progress Report -> Complete periodic Volunteer Performance Reviews.

### E. Volunteer / Member
1. **Daily Routine (Mobile-First):** Open Volunteer Dashboard -> View "My Tasks" (update status To Do -> In Progress -> Review) and "My Calendar".
2. **Event Check-In:** Open "My QR" card -> Officer scans QR (or self-check-in via event token) -> Grant one-time camera & GPS permission -> Capture selfie -> Check-in recorded in Attendance History.
3. **Daily Logbook:** Submit Daily Logbook linked to task/program with time spent, result, challenges, and supporting photo/file.
4. **Growth & Governance:** View Personal KPI breakdown -> Complete periodic Self-Evaluation -> Read & acknowledge mandatory SOPs -> Submit confidential/anonymous Complaint or Feedback if needed.

### F. Partner
1. **Scoped Portal Access:** Accept Partner invitation via Google OAuth -> Open Partner Dashboard showing ONLY granted projects.
2. **Monitoring:** View approved project progress summaries, shared folders/documents (logged in `document_access_logs`), approved Weekly/Monthly/Final reports, and granted geospatial sites.

### G. Public (Unauthenticated Visitor)
1. **Transparency Browsing:** Visit Public Transparency Portal -> Browse Organization Profile, Published Projects & Programs, Approved Achievements, Impact Statistics, Public Map of Implementation Sites, Environmental/Carbon Summary, and Public Documents.
2. **Hard Boundary:** No login required; zero access to internal tasks, private documents, personal member data, attendance, complaints, or internal budgets.

---

## 3. Critical Cross-Role Workflows

### 3.1 QR Attendance with Selfie & GPS Workflow

```mermaid
sequenceDiagram
    participant L as Officer (PO / Program Leader)
    participant V as Volunteer
    participant S as Social Project OS Backend
    participant ST as Private Storage

    L->>S: Open Attendance Session for Event (require_selfie, require_gps)
    S-->>L: Active Session + Short-Lived Token
    V->>V: Opens Personal QR Card
    L->>S: Scans Volunteer QR Token
    S->>S: Verify Membership, Event Schedule & Duplicate Check
    S-->>V: Prompt Selfie Capture + One-Time GPS Permission
    V->>S: Submit Selfie Photo + Lat/Lng/Accuracy
    S->>ST: Store Selfie in Private Disk (with retention_until)
    S->>S: Record Attendance (Present / Late / Pending Verification)
    S-->>L: Check-in Confirmed
    S-->>V: Attendance Visible in Profile
```

### 3.2 Dual-Tier Expense Approval & Realization Workflow

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Submitted : Program Leader submits request
    Submitted --> UnderPOReview : PO opens review
    UnderPOReview --> RevisionRequired : PO requests changes
    RevisionRequired --> Submitted : Leader resubmits
    UnderPOReview --> Rejected : PO rejects
    UnderPOReview --> Approved : Amount <= PO Limit & PO approves
    UnderPOReview --> PendingBoardApproval : Amount > PO Limit & PO endorses
    PendingBoardApproval --> Approved : Board approves
    PendingBoardApproval --> Rejected : Board rejects
    Approved --> RealizationUploaded : Leader uploads receipts
    RealizationUploaded --> Verified : PO verifies & posts to Ledger (TX)
    Verified --> [*]
```

### 3.3 Mandatory Carbon Accounting Workflow (PO)

```mermaid
flowchart LR
    A["1. Set Project Carbon Baseline"] --> B["2. Configure / Select Versioned Emission Factors"]
    B --> C["3. Record Activity Data + Evidence"]
    C --> D["4. Compute CO2e (kg & tonnes) Separated by Scope 1/2/3 & Avoided"]
    D --> E["5. PO / Reviewer Verifies Evidence"]
    E --> F["6. Completeness Check & Monthly Trend Dashboard"]
    F --> G["7. Include Verified Carbon Data in Final Report & Public Summary"]
```
