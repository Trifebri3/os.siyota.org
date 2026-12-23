# 06. Database Schema & Phased Migration Plan
## Social Project OS — MySQL 8 Normalized Schema

**Engine:** MySQL 8 (InnoDB, `utf8mb4_unicode_ci`)  
**Conventions:**
- Primary keys: `id` (`BIGINT UNSIGNED AUTO_INCREMENT`).
- Soft deletes (`deleted_at`) on core business entities (`users`, `projects`, `programs`, `tasks`, `documents`, `expense_requests`, `sops`, `complaints`).
- Foreign keys use explicit `ON DELETE` rules (`restrict` on financial/audit/reference records, `cascade` on pure child items like `expense_request_items` or pivot rows, `set null` on optional assignees).
- All monetary columns use `DECIMAL(15,2)`. Coordinates use `DECIMAL(10,7)`. Emission quantities & factors use `DECIMAL(16,6)`.

---

## Phase 1: Foundation Migrations (Identity, Organization, RBAC, Audit)

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 01 | `users` | `id`, `name`, `email` (UK), `password` (nullable, OAuth-first), `google_id` (UK, nullable), `avatar_path`, `phone`, `bio`, `qr_token` (UK, char 64), `membership_status` (`invited`,`onboarding`,`active`,`inactive`,`suspended`), `email_verified_at`, `remember_token`, `timestamps`, `softDeletes` | `idx(membership_status)` |
| 02 | `organizations` | `id`, `name`, `slug` (UK), `legal_name`, `tagline`, `description`, `vision`, `mission`, `logo_path`, `email`, `phone`, `website`, `address`, `settings` (JSON: `po_approval_limit`, `default_currency`, `public_portal_enabled`, `selfie_retention_days`), `timestamps` | `uk(slug)` |
| 03 | `organization_members` | `id`, `organization_id` (FK), `user_id` (FK), `member_code` (UK), `job_title`, `status`, `joined_at`, `left_at`, `invited_by` (FK->users), `timestamps` | `uk(organization_id, user_id)` |
| 04 | Spatie Tables | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (standard Spatie Laravel Permission v6 migration) | Standard Spatie indexes |
| 05 | `invitations` | `id`, `organization_id` (FK), `email`, `token` (UK, char 64), `role_name`, `project_id` (nullable bigint, indexed; FK added in Phase 2), `program_id` (nullable bigint), `invited_by` (FK->users), `status` (`pending`,`accepted`,`revoked`,`expired`), `expires_at`, `accepted_at`, `revoked_at`, `timestamps` | `idx(email, status)`, `idx(expires_at)` |
| 06 | `membership_agreements` | `id`, `organization_id` (FK), `version`, `title`, `rights_content` (LONGTEXT), `obligations_content` (LONGTEXT), `code_of_conduct` (LONGTEXT), `confidentiality_content` (LONGTEXT), `is_active` (bool), `published_by` (FK->users), `published_at`, `timestamps` | `uk(organization_id, version)`, `idx(is_active)` |
| 07 | `agreement_acceptances` | `id`, `membership_agreement_id` (FK), `user_id` (FK), `ip_address` (45), `user_agent`, `accepted_at` | `uk(membership_agreement_id, user_id)` |
| 08 | `activity_logs` | `id`, `actor_id` (FK->users, nullable), `action` (string 100), `subject_type`, `subject_id`, `description`, `properties` (JSON), `ip_address` (45), `user_agent`, `created_at` | `idx(subject_type, subject_id)`, `idx(actor_id, created_at)`, `idx(action)` |
| 09 | `approval_histories` | `id`, `approvable_type`, `approvable_id`, `actor_id` (FK->users), `from_status`, `to_status`, `decision` (`approved`,`rejected`,`revision_required`,`escalated`), `notes`, `acted_at` | `idx(approvable_type, approvable_id)` |
| 10 | `personal_access_tokens` & Laravel System | Sanctum tokens, `sessions`, `cache`, `jobs`, `failed_jobs`, `notifications` | Standard Laravel indexes |

---

## Phase 2: Project, Program & Document Management Migrations

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 11 | `projects` | `id`, `organization_id` (FK), `code` (UK), `name`, `description`, `background`, `objectives`, `expected_outputs`, `expected_outcomes`, `expected_impact`, `start_date`, `end_date`, `status` (`planning`,`preparation`,`active`,`on_hold`,`completed`,`archived`), `project_officer_id` (FK->users), `board_supervisor_id` (FK->users, nullable), `total_budget` (15,2), `target_beneficiaries` (int), `carbon_baseline_kg` (16,6, nullable), `publication_status` (`internal`,`pending_approval`,`published`), `published_at`, `timestamps`, `softDeletes` | `idx(status)`, `idx(publication_status)`, `idx(project_officer_id)` |
| 12 | `project_phases` | `id`, `project_id` (FK), `name`, `description`, `sort_order`, `start_date`, `end_date`, `status`, `timestamps` | `idx(project_id, sort_order)` |
| 13 | `project_members` | `id`, `project_id` (FK), `user_id` (FK), `role_in_project`, `joined_at`, `timestamps` | `uk(project_id, user_id)` |
| 14 | `project_locations` | `id`, `project_id` (FK), `name`, `address`, `latitude` (10,7), `longitude` (10,7), `is_public` (bool), `timestamps` | `idx(project_id)` |
| 15 | `programs` | `id`, `project_id` (FK), `code`, `name`, `description`, `objectives`, `targets_summary`, `program_leader_id` (FK->users, nullable), `start_date`, `end_date`, `budget_allocation` (15,2), `progress_percent` (5,2), `status`, `publication_status`, `timestamps`, `softDeletes` | `uk(project_id, code)`, `idx(program_leader_id)` |
| 16 | `program_members` | `id`, `program_id` (FK), `user_id` (FK), `role_in_program`, `assigned_at`, `timestamps` | `uk(program_id, user_id)` |
| 17 | `program_locations` | `id`, `program_id` (FK), `name`, `address`, `latitude`, `longitude`, `timestamps` | `idx(program_id)` |
| 18 | `folders` | `id`, `organization_id` (FK), `project_id` (FK, nullable), `program_id` (FK, nullable), `parent_id` (FK->folders, nullable), `name`, `slug`, `confidentiality_level` (`public`,`internal`,`restricted`,`confidential`), `is_system_folder` (bool), `created_by` (FK->users), `timestamps`, `softDeletes` | `idx(parent_id)`, `idx(project_id, program_id)` |
| 19 | `documents` | `id`, `folder_id` (FK), `document_number` (UK), `title`, `description`, `category`, `current_version` (int default 1), `owner_id` (FK->users), `approval_status` (`draft`,`pending`,`approved`,`archived`), `confidentiality_level`, `is_public` (bool), `timestamps`, `softDeletes` | `idx(folder_id)`, `idx(category)`, `idx(is_public)` |
| 20 | `document_versions` | `id`, `document_id` (FK), `version_number` (int), `file_path`, `original_name`, `mime_type`, `file_size` (bigint), `checksum_sha256`, `uploaded_by` (FK->users), `change_notes`, `created_at` | `uk(document_id, version_number)` |
| 21 | `document_permissions` | `id`, `permissionable_type` (`folder`\|`document`), `permissionable_id`, `grantee_type` (`role`\|`user`), `grantee_id`, `access_level` (`none`,`view`,`download`,`upload`,`manage`), `timestamps` | `uk(permissionable_type, permissionable_id, grantee_type, grantee_id)` |
| 22 | `document_access_logs` | `id`, `document_id` (FK), `user_id` (FK, nullable), `action` (`view`,`download`,`upload`,`delete`), `ip_address`, `accessed_at` | `idx(document_id, accessed_at)` |

---

## Phase 3: Operations Migrations (Tasks, Calendar, QR Attendance, SOPs, Complaints)

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 23 | `tasks` | `id`, `project_id` (FK, nullable), `program_id` (FK, nullable), `scope` (`project`,`program`,`individual`), `title`, `description`, `expected_output`, `priority` (`low`,`medium`,`high`,`urgent`), `status` (`todo`,`in_progress`,`review`,`completed`,`blocked`), `deadline`, `created_by` (FK->users), `reviewer_id` (FK->users, nullable), `completed_at`, `timestamps`, `softDeletes` | `idx(program_id, status)`, `idx(deadline)` |
| 24 | `task_assignments` | `id`, `task_id` (FK), `user_id` (FK), `assigned_at` | `uk(task_id, user_id)` |
| 25 | `task_updates` | `id`, `task_id` (FK), `user_id` (FK), `from_status`, `to_status`, `comment`, `created_at` | `idx(task_id, created_at)` |
| 26 | `task_attachments` | `id`, `task_id` (FK), `file_path`, `original_name`, `mime_type`, `file_size`, `uploaded_by` (FK->users), `created_at` | `idx(task_id)` |
| 27 | `events` | `id`, `project_id` (FK, nullable), `program_id` (FK, nullable), `title`, `description`, `category`, `starts_at`, `ends_at`, `location`, `online_url`, `organizer_id` (FK->users), `dress_code`, `equipment_required`, `agenda_notes`, `attendance_required` (bool), `timestamps`, `softDeletes` | `idx(starts_at, ends_at)`, `idx(category)` |
| 28 | `event_participants` | `id`, `event_id` (FK), `user_id` (FK), `requirement_type` (`required`,`optional`), `rsvp_status` (`pending`,`accepted`,`declined`), `timestamps` | `uk(event_id, user_id)` |
| 29 | `meeting_minutes` | `id`, `event_id` (FK), `summary`, `decisions`, `recorded_by` (FK->users), `approved_by` (FK->users, nullable), `approved_at`, `timestamps` | `idx(event_id)` |
| 30 | `meeting_action_items` | `id`, `meeting_minute_id` (FK), `task_id` (FK->tasks, nullable), `title`, `assignee_id` (FK->users, nullable), `due_date`, `status`, `timestamps` | `idx(meeting_minute_id)` |
| 31 | `attendance_sessions` | `id`, `event_id` (FK), `opened_by` (FK->users), `session_token` (UK, char 64), `allow_self_checkin` (bool), `require_selfie` (bool), `require_gps` (bool), `opens_at`, `closes_at`, `late_after`, `status` (`open`,`closed`), `timestamps` | `idx(event_id, status)` |
| 32 | `attendances` | `id`, `attendance_session_id` (FK), `event_id` (FK), `user_id` (FK), `scanner_officer_id` (FK->users, nullable), `checked_in_at`, `checked_out_at`, `qr_verified` (bool), `status` (`present`,`late`,`excused`,`absent`,`pending_verification`), `verification_status` (`unverified`,`verified`,`flagged`), `notes`, `timestamps` | `uk(attendance_session_id, user_id)`, `idx(user_id, checked_in_at)` |
| 33 | `attendance_evidence` | `id`, `attendance_id` (FK, UK), `selfie_path`, `latitude` (10,7), `longitude` (10,7), `gps_accuracy_m` (8,2), `captured_at`, `retention_until`, `created_at` | `idx(retention_until)` |
| 34 | `sops` | `id`, `organization_id` (FK), `sop_number` (UK), `title`, `category`, `owner_id` (FK->users), `approved_by` (FK->users, nullable), `effective_date`, `review_date`, `status` (`draft`,`active`,`archived`), `requires_acknowledgment` (bool), `timestamps`, `softDeletes` | `idx(category, status)` |
| 35 | `sop_versions` | `id`, `sop_id` (FK), `version`, `content` (LONGTEXT), `file_path`, `created_by` (FK->users), `published_at`, `created_at` | `uk(sop_id, version)` |
| 36 | `sop_acknowledgments` | `id`, `sop_version_id` (FK), `user_id` (FK), `acknowledged_at` | `uk(sop_version_id, user_id)` |
| 37 | `complaints` | `id`, `ticket_number` (UK), `submitter_id` (FK->users, nullable if anonymous), `is_anonymous` (bool), `is_confidential` (bool), `category`, `severity` (`low`,`medium`,`high`,`critical`), `subject`, `description`, `status` (`open`,`in_progress`,`resolved`,`closed`), `resolution_notes`, `resolved_at`, `timestamps`, `softDeletes` | `idx(category, status)`, `idx(severity)` |
| 38 | `complaint_assignments` | `id`, `complaint_id` (FK), `handler_id` (FK->users), `assigned_by` (FK->users), `assigned_at` | `idx(complaint_id, handler_id)` |
| 39 | `complaint_updates` | `id`, `complaint_id` (FK), `actor_id` (FK->users), `note`, `status_after`, `is_internal` (bool), `created_at` | `idx(complaint_id, created_at)` |

---

## Phase 4: Reporting, Self-Evaluation & KPI Engine Migrations

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 40 | `logbooks` | `id`, `user_id` (FK), `project_id` (FK, nullable), `program_id` (FK, nullable), `task_id` (FK->tasks, nullable), `log_date`, `activity`, `work_description`, `result`, `challenges`, `next_action`, `time_spent_minutes` (int), `status` (`draft`,`submitted`,`under_review`,`revision_required`,`approved`), `timestamps`, `softDeletes` | `idx(user_id, log_date)`, `idx(program_id, status)` |
| 41 | `progress_reports` | `id`, `report_type` (`weekly_program`,`monthly_project`), `project_id` (FK), `program_id` (FK, nullable), `author_id` (FK->users), `period_start`, `period_end`, `title`, `structured_data` (JSON), `status` (`draft`,`submitted`,`under_review`,`revision_required`,`approved`), `approved_at`, `timestamps`, `softDeletes` | `idx(project_id, report_type, status)` |
| 42 | `report_attachments` | `id`, `reportable_type`, `reportable_id`, `file_path`, `original_name`, `mime_type`, `file_size`, `uploaded_by` (FK->users), `created_at` | `idx(reportable_type, reportable_id)` |
| 43 | `report_reviews` | `id`, `reviewable_type`, `reviewable_id`, `reviewer_id` (FK->users), `decision` (`approved`,`revision_required`,`rejected`), `feedback`, `reviewed_at` | `idx(reviewable_type, reviewable_id)` |
| 44 | `self_evaluations` | `id`, `user_id` (FK), `project_id` (FK, nullable), `program_id` (FK, nullable), `period_label`, `scale_max` (tinyint default 5), `dimension_scores` (JSON), `status` (`draft`,`submitted`), `submitted_at`, `timestamps` | `uk(user_id, program_id, period_label)` |
| 45 | `evaluation_answers` | `id`, `self_evaluation_id` (FK), `question_key`, `question_text`, `answer`, `timestamps` | `idx(self_evaluation_id)` |
| 46 | `kpi_indicators` | `id`, `level` (`individual`,`program`,`project`), `project_id` (FK, nullable), `program_id` (FK, nullable), `code`, `name`, `description`, `unit`, `weight` (5,2), `direction` (`higher_is_better`,`lower_is_better`,`threshold`), `is_active` (bool), `timestamps` | `idx(level, project_id, program_id)` |
| 47 | `kpi_targets` | `id`, `kpi_indicator_id` (FK), `period_label`, `target_value` (15,4), `threshold_min` (15,4, nullable), `threshold_max` (15,4, nullable), `timestamps` | `uk(kpi_indicator_id, period_label)` |
| 48 | `kpi_measurements` | `id`, `kpi_indicator_id` (FK), `user_id` (FK, nullable), `period_label`, `actual_value` (15,4), `achievement_percent` (7,2), `evidence_path`, `verification_status` (`unverified`,`verified`), `verified_by` (FK->users, nullable), `verified_at`, `timestamps` | `idx(kpi_indicator_id, period_label)` |
| 49 | `performance_reviews` | `id`, `user_id` (FK), `reviewer_id` (FK->users), `program_id` (FK, nullable), `period_label`, `task_score`, `quality_score`, `attendance_score`, `collaboration_score`, `final_kpi_score` (5,2), `notes`, `reviewed_at`, `timestamps` | `uk(user_id, program_id, period_label)` |

---

## Phase 5: Financial Management Migrations

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 50 | `project_budgets` | `id`, `project_id` (FK), `fiscal_period`, `category`, `line_item`, `planned_amount` (15,2), `approved_amount` (15,2), `status` (`draft`,`approved`,`locked`), `approved_by` (FK->users, nullable), `timestamps` | `idx(project_id, fiscal_period)` |
| 51 | `program_budgets` | `id`, `program_id` (FK), `project_budget_id` (FK, nullable), `category`, `line_item`, `planned_amount` (15,2), `approved_amount` (15,2), `status`, `timestamps` | `idx(program_id)` |
| 52 | `expense_requests` | `id`, `request_number` (UK), `project_id` (FK), `program_id` (FK, nullable), `program_budget_id` (FK, nullable), `requested_by` (FK->users), `title`, `justification`, `total_amount` (15,2), `requires_board_approval` (bool), `status` (`draft`,`submitted`,`under_po_review`,`revision_required`,`pending_board_approval`,`approved`,`rejected`,`realized`,`verified`), `timestamps`, `softDeletes` | `idx(project_id, status)`, `idx(program_id, status)` |
| 53 | `expense_request_items` | `id`, `expense_request_id` (FK cascade), `description`, `quantity` (12,3), `unit`, `unit_price` (15,2), `subtotal` (15,2), `timestamps` | `idx(expense_request_id)` |
| 54 | `expense_approvals` | `id`, `expense_request_id` (FK), `tier` (`po`,`board`), `approver_id` (FK->users), `delegated_from` (FK->users, nullable), `decision` (`approved`,`rejected`,`revision_required`,`escalated`), `notes`, `decided_at` | `idx(expense_request_id, tier)` |
| 55 | `expenses` | `id`, `expense_request_id` (FK, UK — prevents duplicate realization), `project_id` (FK), `program_id` (FK, nullable), `actual_amount` (15,2), `transaction_date`, `payment_reference`, `verified_by` (FK->users, nullable), `verified_at`, `timestamps` | `idx(project_id, transaction_date)` |
| 56 | `expense_attachments` | `id`, `expense_id` (FK), `file_path`, `original_name`, `mime_type`, `type` (`receipt`,`invoice`,`transfer_proof`), `uploaded_by` (FK->users), `created_at` | `idx(expense_id)` |

---

## Phase 6: Carbon Accounting, Impact (ROI/SROI) & Geospatial Migrations

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 57 | `emission_factors` | `id`, `category`, `scope_type` (`scope_1_direct`,`scope_2_energy`,`scope_3_indirect`,`avoided`), `name`, `unit`, `factor_kg_co2e` (16,6), `source`, `reference_year` (smallint), `methodology`, `version` (int), `is_active` (bool), `timestamps` | `idx(category, is_active)` |
| 58 | `carbon_activities` | `id`, `project_id` (FK), `program_id` (FK, nullable), `emission_factor_id` (FK), `activity_date`, `quantity` (16,6), `unit`, `notes`, `evidence_path`, `responsible_officer_id` (FK->users), `verification_status` (`draft`,`submitted`,`verified`,`rejected`), `timestamps`, `softDeletes` | `idx(project_id, activity_date)`, `idx(verification_status)` |
| 59 | `carbon_calculations` | `id`, `carbon_activity_id` (FK, UK), `factor_snapshot_kg` (16,6), `co2e_kg` (16,6), `co2e_tonnes` (16,6), `scope_type`, `calculated_at` | `idx(scope_type)` |
| 60 | `carbon_verifications` | `id`, `carbon_activity_id` (FK), `verifier_id` (FK->users), `status` (`verified`,`rejected`), `notes`, `verified_at` | `idx(carbon_activity_id)` |
| 61 | `impact_indicators` | `id`, `project_id` (FK), `program_id` (FK, nullable), `type` (`output`,`outcome`,`impact`), `name`, `unit`, `target_value` (15,4), `methodology`, `is_public` (bool), `timestamps` | `idx(project_id, type)` |
| 62 | `impact_measurements` | `id`, `impact_indicator_id` (FK), `measured_at`, `actual_value` (15,4), `evidence_path`, `verification_status`, `verified_by` (FK->users, nullable), `timestamps` | `idx(impact_indicator_id, measured_at)` |
| 63 | `impact_stakeholders` | `id`, `project_id` (FK), `group_name`, `role_description`, `estimated_count`, `timestamps` | `idx(project_id)` |
| 64 | `impact_valuations` | `id`, `project_id` (FK), `impact_stakeholder_id` (FK), `valuation_type` (`roi`,`sroi`), `outcome_name`, `financial_proxy`, `proxy_value` (15,2), `total_investment` (15,2), `discount_rate` (5,2), `duration_years` (tinyint), `evidence_notes`, `verification_status` (`draft`,`under_review`,`verified`), `verified_by` (FK->users, nullable), `timestamps` | `idx(project_id, verification_status)` |
| 65 | `impact_adjustments` | `id`, `impact_valuation_id` (FK, UK), `deadweight_pct` (5,2), `attribution_pct` (5,2), `displacement_pct` (5,2), `dropoff_pct` (5,2), `present_value` (15,2), `calculated_ratio` (10,4), `timestamps` | `uk(impact_valuation_id)` |
| 66 | `implementation_sites` | `id`, `project_id` (FK), `program_id` (FK, nullable), `site_leader_id` (FK->users, nullable), `name`, `address`, `latitude` (10,7), `longitude` (10,7), `beneficiary_target` (int), `actual_beneficiaries` (int), `status` (`planned`,`active`,`completed`,`paused`), `is_public` (bool), `consent_verified` (bool), `last_updated_at`, `timestamps` | `idx(project_id, status)`, `idx(is_public)` |
| 67 | `field_visits` | `id`, `implementation_site_id` (FK), `visitor_id` (FK->users), `visit_date`, `summary`, `findings`, `timestamps` | `idx(implementation_site_id, visit_date)` |
| 68 | `geotagged_documentation` | `id`, `implementation_site_id` (FK), `field_visit_id` (FK, nullable), `file_path`, `latitude` (10,7), `longitude` (10,7), `caption`, `is_public` (bool), `uploaded_by` (FK->users), `created_at` | `idx(implementation_site_id)` |

---

## Phase 7: Notifications, Final Reports & Portal Support Migrations

| Order | Table Name | Key Columns & Constraints | Indexes |
|---|---|---|---|
| 69 | `notification_preferences` | `id`, `user_id` (FK), `event_key`, `in_app_enabled` (bool), `email_enabled` (bool), `timestamps` | `uk(user_id, event_key)` |
| 70 | `final_reports` | `id`, `project_id` (FK), `version` (int), `title`, `compiled_snapshot` (JSON — 17 verified sections), `pdf_path`, `excel_path`, `status` (`draft`,`pending_approval`,`approved`,`published`), `generated_by` (FK->users), `approved_by` (FK->users, nullable), `approved_at`, `timestamps` | `idx(project_id, status)` |
