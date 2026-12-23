# 03. Complete Entity Relationship Diagram (ERD)
## Social Project OS — Normalized Relational Data Model

This document presents the complete Entity Relationship Diagram across all 15 table groups (68 core tables) in MySQL 8. To keep the diagrams readable and renderable, the ERD is presented as a **High-Level Cross-Domain Overview** followed by **5 Detailed Domain ERDs**.

---

## 1. High-Level Cross-Domain Overview

```mermaid
erDiagram
    organizations ||--o{ organization_members : has
    organizations ||--o{ projects : operates
    organizations ||--o{ membership_agreements : publishes
    organizations ||--o{ sops : maintains
    users ||--o{ organization_members : belongs_to
    users ||--o{ invitations : sends
    projects ||--o{ programs : contains
    projects ||--o{ project_phases : has
    projects ||--o{ project_budgets : allocates
    projects ||--o{ folders : organizes
    projects ||--o{ carbon_activities : tracks
    projects ||--o{ impact_indicators : measures
    projects ||--o{ implementation_sites : maps
    programs ||--o{ program_members : assigns
    programs ||--o{ tasks : contains
    programs ||--o{ events : schedules
    programs ||--o{ program_budgets : allocates
    programs ||--o{ progress_reports : reports
    events ||--o{ attendance_sessions : opens
    attendance_sessions ||--o{ attendances : records
    users ||--o{ logbooks : submits
    users ||--o{ self_evaluations : completes
    users ||--o{ complaints : submits
```

---

## 2. Identity, Organization, Membership & Governance ERD

```mermaid
erDiagram
    organizations {
        bigint id PK
        string name
        string slug UK
        string legal_name
        text vision
        text mission
        string logo_path
        json settings
        timestamp created_at
    }

    users {
        bigint id PK
        string name
        string email UK
        string google_id UK
        string avatar_path
        string phone
        string qr_token UK
        string membership_status
        timestamp email_verified_at
        timestamp deleted_at
    }

    organization_members {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK
        string member_code UK
        string status
        date joined_at
        date left_at
        bigint invited_by FK
    }

    invitations {
        bigint id PK
        bigint organization_id FK
        string email
        string token UK
        string role_name
        bigint project_id FK
        bigint program_id FK
        bigint invited_by FK
        string status
        timestamp expires_at
        timestamp accepted_at
        timestamp revoked_at
    }

    membership_agreements {
        bigint id PK
        bigint organization_id FK
        string version
        string title
        longtext rights_content
        longtext obligations_content
        longtext code_of_conduct
        boolean is_active
        bigint published_by FK
        timestamp published_at
    }

    agreement_acceptances {
        bigint id PK
        bigint membership_agreement_id FK
        bigint user_id FK
        string ip_address
        string user_agent
        timestamp accepted_at
    }

    roles {
        bigint id PK
        string name UK
        string guard_name
    }

    permissions {
        bigint id PK
        string name UK
        string guard_name
    }

    activity_logs {
        bigint id PK
        bigint actor_id FK
        string action
        string subject_type
        bigint subject_id
        json properties
        string ip_address
        timestamp created_at
    }

    approval_histories {
        bigint id PK
        string approvable_type
        bigint approvable_id
        bigint actor_id FK
        string from_status
        string to_status
        string decision
        text notes
        timestamp acted_at
    }

    organizations ||--o{ organization_members : has
    users ||--o{ organization_members : membership
    organizations ||--o{ invitations : issues
    users ||--o{ invitations : invites
    organizations ||--o{ membership_agreements : defines
    membership_agreements ||--o{ agreement_acceptances : acknowledged_by
    users ||--o{ agreement_acceptances : accepts
    users ||--o{ activity_logs : performs
    users ||--o{ approval_histories : decides
    roles }o--o{ permissions : role_has_permissions
    users }o--o{ roles : model_has_roles
    users }o--o{ permissions : model_has_permissions
```

---

## 3. Projects, Programs, Files & SOPs ERD

```mermaid
erDiagram
    projects {
        bigint id PK
        bigint organization_id FK
        string code UK
        string name
        text description
        text background
        text objectives
        date start_date
        date end_date
        string status
        bigint project_officer_id FK
        bigint board_supervisor_id FK
        decimal total_budget
        int target_beneficiaries
        decimal carbon_baseline_kg
        string publication_status
        timestamp deleted_at
    }

    project_phases {
        bigint id PK
        bigint project_id FK
        string name
        int sort_order
        date start_date
        date end_date
        string status
    }

    project_members {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        string role_in_project
        timestamp joined_at
    }

    project_locations {
        bigint id PK
        bigint project_id FK
        string name
        string address
        decimal latitude
        decimal longitude
        boolean is_public
    }

    programs {
        bigint id PK
        bigint project_id FK
        string code
        string name
        text description
        text objectives
        bigint program_leader_id FK
        date start_date
        date end_date
        decimal budget_allocation
        decimal progress_percent
        string status
        string publication_status
        timestamp deleted_at
    }

    program_members {
        bigint id PK
        bigint program_id FK
        bigint user_id FK
        string role_in_program
        timestamp assigned_at
    }

    program_locations {
        bigint id PK
        bigint program_id FK
        string name
        string address
        decimal latitude
        decimal longitude
    }

    folders {
        bigint id PK
        bigint organization_id FK
        bigint project_id FK
        bigint program_id FK
        bigint parent_id FK
        string name
        string confidentiality_level
        bigint created_by FK
    }

    documents {
        bigint id PK
        bigint folder_id FK
        string document_number UK
        string title
        string category
        int current_version
        bigint owner_id FK
        string approval_status
        string confidentiality_level
        boolean is_public
        timestamp deleted_at
    }

    document_versions {
        bigint id PK
        bigint document_id FK
        int version_number
        string file_path
        string original_name
        string mime_type
        bigint file_size
        bigint uploaded_by FK
        text change_notes
    }

    document_permissions {
        bigint id PK
        string permissionable_type
        bigint permissionable_id
        string grantee_type
        bigint grantee_id
        string access_level
    }

    document_access_logs {
        bigint id PK
        bigint document_id FK
        bigint user_id FK
        string action
        string ip_address
        timestamp accessed_at
    }

    sops {
        bigint id PK
        bigint organization_id FK
        string sop_number UK
        string title
        string category
        bigint owner_id FK
        bigint approved_by FK
        date effective_date
        date review_date
        string status
        boolean requires_acknowledgment
    }

    sop_versions {
        bigint id PK
        bigint sop_id FK
        string version
        longtext content
        string file_path
        bigint created_by FK
        timestamp published_at
    }

    sop_acknowledgments {
        bigint id PK
        bigint sop_version_id FK
        bigint user_id FK
        timestamp acknowledged_at
    }

    projects ||--o{ project_phases : has
    projects ||--o{ project_members : includes
    projects ||--o{ project_locations : located_at
    projects ||--o{ programs : contains
    programs ||--o{ program_members : staffed_by
    programs ||--o{ program_locations : operates_at
    projects ||--o{ folders : owns
    programs ||--o{ folders : owns
    folders ||--o{ folders : nests
    folders ||--o{ documents : stores
    documents ||--o{ document_versions : versions
    documents ||--o{ document_access_logs : audits
    sops ||--o{ sop_versions : versions
    sop_versions ||--o{ sop_acknowledgments : read_by
```

---

## 4. Operations: Tasks, Calendar, Attendance, Reporting & KPI ERD

```mermaid
erDiagram
    tasks {
        bigint id PK
        bigint project_id FK
        bigint program_id FK
        string scope
        string title
        text description
        text expected_output
        string priority
        string status
        datetime deadline
        bigint created_by FK
        bigint reviewer_id FK
        timestamp completed_at
        timestamp deleted_at
    }

    task_assignments {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        timestamp assigned_at
    }

    task_updates {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        string from_status
        string to_status
        text comment
        timestamp created_at
    }

    task_attachments {
        bigint id PK
        bigint task_id FK
        string file_path
        string original_name
        bigint uploaded_by FK
    }

    events {
        bigint id PK
        bigint project_id FK
        bigint program_id FK
        string title
        text description
        string category
        datetime starts_at
        datetime ends_at
        string location
        string online_url
        bigint organizer_id FK
        string dress_code
        text equipment_required
        boolean attendance_required
    }

    event_participants {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        string requirement_type
        string rsvp_status
    }

    meeting_minutes {
        bigint id PK
        bigint event_id FK
        longtext summary
        longtext decisions
        bigint recorded_by FK
        timestamp approved_at
    }

    meeting_action_items {
        bigint id PK
        bigint meeting_minute_id FK
        bigint task_id FK
        string title
        bigint assignee_id FK
        date due_date
        string status
    }

    attendance_sessions {
        bigint id PK
        bigint event_id FK
        bigint opened_by FK
        string session_token UK
        boolean require_selfie
        boolean require_gps
        datetime opens_at
        datetime closes_at
        string status
    }

    attendances {
        bigint id PK
        bigint attendance_session_id FK
        bigint event_id FK
        bigint user_id FK
        bigint scanner_officer_id FK
        datetime checked_in_at
        datetime checked_out_at
        boolean qr_verified
        string status
        string verification_status
    }

    attendance_evidence {
        bigint id PK
        bigint attendance_id FK
        string selfie_path
        decimal latitude
        decimal longitude
        decimal gps_accuracy_m
        timestamp captured_at
        timestamp retention_until
    }

    logbooks {
        bigint id PK
        bigint user_id FK
        bigint project_id FK
        bigint program_id FK
        bigint task_id FK
        date log_date
        string activity
        text work_description
        text result
        text challenges
        text next_action
        int time_spent_minutes
        string status
    }

    progress_reports {
        bigint id PK
        string report_type
        bigint project_id FK
        bigint program_id FK
        bigint author_id FK
        date period_start
        date period_end
        json structured_data
        string status
        timestamp approved_at
    }

    report_attachments {
        bigint id PK
        string reportable_type
        bigint reportable_id
        string file_path
        string original_name
    }

    report_reviews {
        bigint id PK
        string reviewable_type
        bigint reviewable_id
        bigint reviewer_id FK
        string decision
        text feedback
        timestamp reviewed_at
    }

    self_evaluations {
        bigint id PK
        bigint user_id FK
        bigint project_id FK
        bigint program_id FK
        string period_label
        json dimension_scores
        string status
        timestamp submitted_at
    }

    evaluation_answers {
        bigint id PK
        bigint self_evaluation_id FK
        string question_key
        text answer
    }

    kpi_indicators {
        bigint id PK
        string level
        bigint project_id FK
        bigint program_id FK
        string name
        string unit
        decimal weight
        string direction
        boolean is_active
    }

    kpi_targets {
        bigint id PK
        bigint kpi_indicator_id FK
        string period_label
        decimal target_value
        decimal threshold_min
    }

    kpi_measurements {
        bigint id PK
        bigint kpi_indicator_id FK
        bigint user_id FK
        string period_label
        decimal actual_value
        decimal achievement_percent
        string verification_status
        bigint verified_by FK
    }

    performance_reviews {
        bigint id PK
        bigint user_id FK
        bigint reviewer_id FK
        bigint program_id FK
        string period_label
        decimal final_kpi_score
        text notes
        timestamp reviewed_at
    }

    tasks ||--o{ task_assignments : assigned_to
    tasks ||--o{ task_updates : logs
    tasks ||--o{ task_attachments : attaches
    events ||--o{ event_participants : invites
    events ||--o{ meeting_minutes : documents
    meeting_minutes ||--o{ meeting_action_items : spawns
    events ||--o{ attendance_sessions : hosts
    attendance_sessions ||--o{ attendances : tracks
    attendances ||--o| attendance_evidence : proves
    self_evaluations ||--o{ evaluation_answers : contains
    kpi_indicators ||--o{ kpi_targets : defines
    kpi_indicators ||--o{ kpi_measurements : records
```

---

## 5. Finance, Carbon, Impact, Geospatial & Complaints ERD

```mermaid
erDiagram
    project_budgets {
        bigint id PK
        bigint project_id FK
        string fiscal_period
        string category
        string line_item
        decimal planned_amount
        decimal approved_amount
        string status
    }

    program_budgets {
        bigint id PK
        bigint program_id FK
        bigint project_budget_id FK
        string category
        string line_item
        decimal planned_amount
        decimal approved_amount
        string status
    }

    expense_requests {
        bigint id PK
        string request_number UK
        bigint project_id FK
        bigint program_id FK
        bigint program_budget_id FK
        bigint requested_by FK
        string title
        text justification
        decimal total_amount
        boolean requires_board_approval
        string status
        timestamp deleted_at
    }

    expense_request_items {
        bigint id PK
        bigint expense_request_id FK
        string description
        decimal quantity
        string unit
        decimal unit_price
        decimal subtotal
    }

    expense_approvals {
        bigint id PK
        bigint expense_request_id FK
        string tier
        bigint approver_id FK
        string decision
        text notes
        timestamp decided_at
    }

    expenses {
        bigint id PK
        bigint expense_request_id FK
        bigint project_id FK
        bigint program_id FK
        decimal actual_amount
        date transaction_date
        string payment_reference
        bigint verified_by FK
        timestamp verified_at
    }

    expense_attachments {
        bigint id PK
        bigint expense_id FK
        string file_path
        string original_name
        string type
    }

    emission_factors {
        bigint id PK
        string category
        string scope_type
        string name
        string unit
        decimal factor_kg_co2e
        string source
        int reference_year
        string methodology
        int version
        boolean is_active
    }

    carbon_activities {
        bigint id PK
        bigint project_id FK
        bigint program_id FK
        bigint emission_factor_id FK
        date activity_date
        decimal quantity
        string unit
        text notes
        string evidence_path
        bigint responsible_officer_id FK
        string verification_status
    }

    carbon_calculations {
        bigint id PK
        bigint carbon_activity_id FK
        decimal factor_snapshot_kg
        decimal co2e_kg
        decimal co2e_tonnes
        string scope_type
        timestamp calculated_at
    }

    carbon_verifications {
        bigint id PK
        bigint carbon_activity_id FK
        bigint verifier_id FK
        string status
        text notes
        timestamp verified_at
    }

    impact_indicators {
        bigint id PK
        bigint project_id FK
        bigint program_id FK
        string type
        string name
        string unit
        decimal target_value
        boolean is_public
    }

    impact_measurements {
        bigint id PK
        bigint impact_indicator_id FK
        date measured_at
        decimal actual_value
        string evidence_path
        string verification_status
    }

    impact_stakeholders {
        bigint id PK
        bigint project_id FK
        string group_name
        text role_description
        int estimated_count
    }

    impact_valuations {
        bigint id PK
        bigint project_id FK
        bigint impact_stakeholder_id FK
        string outcome_name
        string financial_proxy
        decimal proxy_value
        decimal total_investment
        decimal discount_rate
        string verification_status
    }

    impact_adjustments {
        bigint id PK
        bigint impact_valuation_id FK
        decimal deadweight_pct
        decimal attribution_pct
        decimal displacement_pct
        decimal dropoff_pct
        decimal present_value
    }

    implementation_sites {
        bigint id PK
        bigint project_id FK
        bigint program_id FK
        bigint site_leader_id FK
        string name
        string address
        decimal latitude
        decimal longitude
        int beneficiary_target
        int actual_beneficiaries
        string status
        boolean is_public
        boolean consent_verified
    }

    field_visits {
        bigint id PK
        bigint implementation_site_id FK
        bigint visitor_id FK
        date visit_date
        text summary
        text findings
    }

    geotagged_documentation {
        bigint id PK
        bigint implementation_site_id FK
        bigint field_visit_id FK
        string file_path
        decimal latitude
        decimal longitude
        string caption
        boolean is_public
    }

    complaints {
        bigint id PK
        string ticket_number UK
        bigint submitter_id FK
        boolean is_anonymous
        boolean is_confidential
        string category
        string severity
        string subject
        text description
        string status
    }

    complaint_assignments {
        bigint id PK
        bigint complaint_id FK
        bigint handler_id FK
        timestamp assigned_at
    }

    complaint_updates {
        bigint id PK
        bigint complaint_id FK
        bigint actor_id FK
        text note
        string status_after
        boolean is_internal
        timestamp created_at
    }

    project_budgets ||--o{ program_budgets : funds
    program_budgets ||--o{ expense_requests : draws_from
    expense_requests ||--o{ expense_request_items : itemizes
    expense_requests ||--o{ expense_approvals : reviewed_by
    expense_requests ||--o| expenses : settles_into
    expenses ||--o{ expense_attachments : evidenced_by
    emission_factors ||--o{ carbon_activities : applies_to
    carbon_activities ||--o| carbon_calculations : computes
    carbon_activities ||--o{ carbon_verifications : audited_by
    impact_indicators ||--o{ impact_measurements : tracked_by
    impact_stakeholders ||--o{ impact_valuations : values
    impact_valuations ||--o| impact_adjustments : adjusts
    implementation_sites ||--o{ field_visits : visited_in
    implementation_sites ||--o{ geotagged_documentation : documented_by
    complaints ||--o{ complaint_assignments : routed_to
    complaints ||--o{ complaint_updates : progresses
```

---

## 6. Key Relational Invariants
1. **Single Organization, Multi-Project, Multi-Program:** `organizations (1) -> projects (N) -> programs (N)`.
2. **Scoped Participation:** A user can participate in multiple projects (`project_members`) and multiple programs (`program_members`) simultaneously.
3. **Multi-Assignee Tasks:** `tasks (1) -> task_assignments (N) -> users (1)` supports both single and collaborative tasks.
4. **Strict Financial Traceability:** Every `expense` references an approved `expense_request` (unique 1:1 or explicitly linked) and every approval step writes to both `expense_approvals` and `approval_histories`.
5. **Carbon Integrity:** `carbon_calculations` stores `factor_snapshot_kg` at calculation time so future emission factor updates never corrupt historical carbon reports.
6. **Public Safety:** Public queries filter strictly on `publication_status = 'published'` or `is_public = true` and never join private tables (`complaints`, `attendances`, `self_evaluations`, `expenses`).
