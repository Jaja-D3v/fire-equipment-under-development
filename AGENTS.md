# KP SAFEHUB – AI DEVELOPMENT GUIDELINES

## 1. Purpose

This document contains the mandatory development guidelines for any AI assistant or developer working on the KP SAFEHUB codebase.

Before inspecting, modifying, debugging, or adding features, read and follow this document.

The objective is to maintain:
- Consistent architecture.
- Safe database operations.
- Existing module functionality.
- Readable and maintainable code.
- Minimal and controlled modifications.
- Consistent UI and user experience.

When instructions are unclear, inspect the existing implementation first. Never assume.

---

## 2. Technology Stack

The project currently uses:

- PHP 8.3
- MariaDB / MySQL
- MySQLi with strict error handling
- JavaScript
- HTML and CSS
- Bootstrap
- CoreUI 5.5
- XAMPP local development environment

### Mandatory restrictions

- Use procedural PHP.
- Use MySQLi only.
- Do not use PDO.
- Do not introduce OOP/classes into existing procedural modules.
- Do not introduce Laravel or another framework.
- Do not introduce Docker.
- Do not replace existing libraries without approval.

Follow the existing implementation and dependencies.

---

## 3. Architecture Rules

Follow this architecture:

Frontend → Controller → Model → Controller → Frontend

### Frontend
Responsible for:
- HTML structure.
- CSS styling.
- JavaScript interactions.
- Displaying data.
- Sending requests to controllers.

### Controller
Responsible for:
- Receiving requests.
- Authentication and authorization checks.
- Input validation.
- Calling model functions.
- Returning responses.

### Model
Responsible for:
- Database queries.
- INSERT, SELECT, UPDATE, and DELETE operations.
- Database transactions.
- Data retrieval and processing.

### Strict rule

All SQL queries must remain inside Model files.

Do not place SQL queries directly in:
- Frontend PHP files.
- JavaScript files.
- Controller files.

Do not bypass the existing architecture just to make implementation faster.

---

## 4. Database Rules

- Reuse existing database tables whenever appropriate.
- Inspect the actual database schema before writing queries.
- Verify column names, indexes, foreign keys, and relationships.
- Do not assume that IDs or relationships work a certain way.
- Use prepared statements.
- Handle database errors properly.
- Use transactions for related multi-step database updates.
- Avoid duplicate records and unintended data changes.

### Strict approval requirement

Never perform the following without explicit user approval:

- CREATE TABLE
- ALTER TABLE
- DROP TABLE
- DROP COLUMN
- Database migrations
- Destructive database operations
- Bulk updates or deletes
- Changes to production records or inventory

If a schema change appears necessary, explain why and present the proposed SQL or migration first.

### Existing database structures

Reuse existing shared tables and mechanisms.

Examples:
- `transactions_tbl` is the existing shared inspection transaction table.
- `activity_logs_tbl` and the existing `addActivityLog()` mechanism must be reused for activity logging.

Do not create duplicate transaction, audit, or activity log tables.

---

## 5. Existing Module Protection

KP SAFEHUB contains established modules with existing workflows.

Important modules include:
- Fire Extinguisher
- Chemical Spill Kit
- Daily Inspection
- Monthly Inspection
- Inventory Management
- Inspection Record Management
- Dashboard
- Activity Logs

### Regression prevention

When implementing a new feature:

1. Inspect the existing implementation.
2. Identify shared dependencies.
3. Identify affected modules.
4. Make only necessary modifications.
5. Verify existing functionality after changes.

Do not modify unrelated modules.

Do not rewrite working code simply because another implementation seems cleaner.

Preserve existing business rules unless the user explicitly requests a change.

---

## 6. Authentication and Authorization

Existing authentication and session mechanisms must be reused.

Important rules:
- Respect the existing session-based authentication.
- Follow the existing Role and Branch/Location session values.
- Enforce authorization on the server side.
- Do not rely on hiding buttons or menu items as the only security control.
- Protect every relevant controller endpoint.

Role-specific behavior must follow the existing module rules.

Never assume a user has permission based only on frontend visibility.

---

## 7. Branch-Based Data Handling

Branch filtering is important throughout KP SAFEHUB.

Reuse existing branch-filtering functions and authorization rules.

General expectations:
- Super Admin: follows existing all-branch and branch-selection behavior.
- Admin: follows existing permitted branch behavior.
- Inspector: restricted to their assigned branch.

Never trust a frontend-supplied branch value without server-side validation.

When grouping records, include all necessary scope fields such as branch, category, date, and location.

Do not merge records from different branches or locations unintentionally.

---

## 8. Coding Standards

- Write beginner-friendly and readable code.
- Use descriptive function and variable names.
- Add useful comments for non-obvious logic.
- Avoid unnecessary nested conditions.
- Avoid overly complicated abstractions.
- Avoid unnecessary helper files and duplicate functions.
- Follow the existing naming conventions.
- Keep changes minimal and focused.

Do not introduce advanced patterns or abstractions when a simple procedural solution is sufficient.

Do not add dependencies without approval.

---

## 9. Frontend and UI Standards

Follow the existing KP SAFEHUB visual style.

- Use existing CoreUI and Bootstrap components.
- Reuse existing CSS classes and UI patterns.
- Maintain responsive layouts.
- Support desktop, tablet, and mobile screens.
- Keep modals, buttons, pagination, and AJAX interactions functional.
- Maintain consistency with existing cards and dashboards.

When adding a new card or component, inspect existing equivalent components first.

Do not redesign unrelated UI elements.

---

## 10. Activity Logging

Use the existing Activity Logs implementation.

- Reuse `addActivityLog()` from the existing ActivityLogModel.
- Do not create a separate audit log table.
- Log important successful administrative modifications.
- Include relevant record identifiers and modification details.
- Use the existing logging conventions.

When activity logging is part of a database update, maintain transaction consistency where appropriate.

---

## 11. AI Workflow – Mandatory Before Coding

For every new task:

### Step 1: Inspect
Inspect relevant files, functions, database relationships, and existing workflows.

### Step 2: Explain
Identify:
- Files involved.
- Existing implementation.
- Proposed changes.
- Potential side effects.
- Whether database changes are necessary.

### Step 3: Wait for approval when necessary
If the task requires schema changes, destructive operations, or decisions that affect existing business rules, present the findings and wait for approval.

For clearly authorized implementation tasks that do not require additional approval, proceed without unnecessary delays.

### Step 4: Implement
Modify only the necessary files.

### Step 5: Validate
Perform:
- PHP syntax checks.
- JavaScript syntax checks.
- `git diff --check`.
- Relevant query validation.
- Regression checks.
- Browser testing when an authorized test environment is available.

### Step 6: Report
Always report:
- Modified files.
- What changed.
- Database changes, if any.
- Validation results.
- Remaining limitations.
- Tests that could not be performed.

Never claim a test passed if it was not actually performed.

---

## 12. Things AI Must Never Do Without Approval

- Create unnecessary database tables.
- Create duplicate registries.
- Create duplicate audit or transaction systems.
- Rewrite unrelated modules.
- Change established business rules.
- Modify production records for testing.
- Execute unapproved migrations.
- Delete existing files or functionality without justification.
- Introduce unnecessary dependencies.
- Claim successful testing without evidence.

---

## 13. Most Important Principle

**INSPECT FIRST. UNDERSTAND THE EXISTING SYSTEM. MAKE MINIMAL CHANGES. PRESERVE WORKING FUNCTIONALITY.**

The goal is not to make the codebase unnecessarily complicated.

The goal is to improve KP SAFEHUB while keeping it stable, organized, secure, and maintainable.

When in doubt, ask before making a risky change.