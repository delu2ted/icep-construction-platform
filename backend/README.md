# ICEP – Integrated Construction Engineering Platform
## Development Progress Report
**Version:** 1.0  
**Development stage:** Backend Foundation and Authorization  
**Status:** In Progress

---

# 1. Project Overview

ICEP (Integrated Construction Engineering Platform) is a construction industry management and engineering platform intended to bring different construction professionals, companies, and project stakeholders together in one integrated system.

The platform is intended to support:

- Civil engineers
- Structural engineers
- Architects
- Mechanical and electrical engineers
- Quantity surveyors
- Project managers
- Contractors
- Site engineers and supervisors
- Laboratory technicians
- Health and safety officers
- Clients and other project stakeholders

The initial target markets are Rwanda and Uganda, with the intention of expanding internationally.

ICEP is being developed as a commercial SaaS product, with future support for web, Android, and iOS applications.

## 1.1 Main Objectives

The platform aims to:

1. Centralize construction project information.
2. Improve collaboration between construction professionals.
3. Manage drawings, documents, revisions, and approvals.
4. Monitor construction progress and project activities.
5. Manage quantities, materials, costs, and procurement.
6. Support engineering calculations and technical documentation.
7. Improve site reporting and quality control.
8. Integrate CAD/BIM technologies.
9. Introduce AI-assisted document processing and project analysis.
10. Provide reliable project records and audit trails.

---

# 2. Technology Stack

The following technology stack has been selected.

| Component | Technology | Purpose |
|---|---|---|
| Backend | Laravel 12 | Business logic, authentication, APIs and authorization |
| Backend language | PHP 8.2 | Server-side development |
| Database | PostgreSQL 19 | Primary relational database |
| Frontend | React + TypeScript | Web application |
| Mobile | Flutter | Android and iOS applications |
| Engineering services | Python + FastAPI | Engineering calculations, BIM processing and AI |
| File storage | S3-compatible storage | Drawings, documents, images and reports |
| Cache and queues | Redis | Caching and background processing |
| Offline mobile database | SQLite | Local data storage and synchronization |
| Version control | Git and GitHub | Source code management |

## 2.1 Architectural Approach

The initial backend follows a **modular monolith architecture**.

This means that the application will initially operate as one Laravel backend, but its functionality will be organized into separate modules.

Potential modules include:

- Identity and access management
- Company management
- Project management
- Document management
- Drawing collaboration
- Scheduling
- Site management
- Quantity surveying
- Procurement and inventory
- Engineering calculations
- Laboratory management
- Quality assurance
- Financial management
- Notifications
- Subscription and billing
- AI services

This approach reduces unnecessary complexity during the initial development stages while allowing selected services to become independent services in the future.

---

# 3. Foundational Architecture and Documentation

Before beginning implementation, we prepared several foundational documents.

## 3.1 Software Requirements Specification (SRS)

**Version:** 1.0

The SRS establishes the functional and non-functional requirements of ICEP.

It covers:

- Product scope
- User categories
- Functional requirements
- Non-functional requirements
- Project management
- Document management
- Drawing collaboration
- Engineering calculations
- Procurement
- Site reporting
- Laboratory management
- Financial management
- AI functionality
- Offline capabilities
- Subscription management
- Security and access control

The initial SRS contains functional requirements numbered FR-001 to FR-212.

It is a baseline document and will be refined as development progresses.

## 3.2 System Architecture Document (SAD)

**Version:** 1.0

The architecture document establishes the recommended technologies, application structure, communication between components, data management, security and integration strategy.

Important architectural decisions:

- Laravel will handle the main business application.
- React will provide the web interface.
- Flutter will support mobile applications.
- PostgreSQL will serve as the primary database.
- Python will handle specialized engineering, BIM and AI services.
- File storage will be separated from relational database storage.
- APIs will use versioning, initially `/api/v1`.
- AI services must respect user permissions and reference source documents.
- Engineering calculations must retain their inputs, assumptions and results.

## 3.3 Database Design and ERD

**Version:** 1.0

We prepared a conceptual database design and a detailed logical database design.

The database is organized around the following hierarchy:

**Company → Project → Disciplines → Work Packages → Activities/Tasks**

The database design covers:

- Users and company memberships
- Roles and permissions
- Projects and project memberships
- Documents and revisions
- Tasks and schedules
- Site reports
- Materials and quantities
- BoQs and estimates
- Procurement and suppliers
- Engineering calculations
- Rebar and bar bending schedules
- Inspections and non-conformance reports
- Laboratory tests
- Conversations and notifications
- Audit logs
- Subscriptions and billing
- AI processing
- Offline synchronization

We also prepared five Mermaid ERD views:

1. Core System ERD
2. Project Operations ERD
3. Document Management ERD
4. Engineering and Construction ERD
5. Platform Services ERD

These represent different views of the same database architecture, not five separate databases.

---

# 4. Development Environment Setup

Development is taking place on Windows.

## 4.1 Installed Environment

| Software | Version / Configuration |
|---|---|
| Windows | Windows desktop environment |
| PHP | 8.2.12 |
| Composer | 2.10.2 |
| Node.js | 24.18.1 |
| npm | 11.17.1 |
| Laravel | 12.75.0 |
| PostgreSQL | 19.0 |
| Git | Configured |
| Database | `icep_development` |
| Database user | `icep_user` |

PHP PostgreSQL extensions were enabled:

- `pdo_pgsql`
- `pgsql`

The PostgreSQL executable directory was added to the Windows PATH.

The PHP `intl` extension is not currently enabled. This caused an issue with Laravel's `db:table` command, so PostgreSQL inspection was performed using `psql`.

## 4.2 Project Directory Structure

The project was created at:

`C:\Users\vanut\Projects\ICEP`

Current structure:

```text
ICEP/
│
├── backend/
│   └── Laravel application
│
├── frontend/
│
├── mobile/
│
├── engineering/
│
├── database/
│
└── documentation/
```

The Laravel application is inside the `backend` directory.

The other directories are reserved for their respective development components.

## 4.3 Database Configuration

PostgreSQL database:

```text
icep_development
```

Database user:

```text
icep_user
```

Laravel is configured to use PostgreSQL through its `.env` file.

The application was successfully connected to PostgreSQL.

Sensitive credentials are stored locally in `.env` and must never be committed to GitHub.

---

# 5. Git and GitHub Setup

The Git repository was initialized at the ICEP project root.

GitHub repository:

https://github.com/delu2ted/icep-construction-platform

The main branch is:

```text
main
```

The first commit was:

```text
Initialize ICEP platform and Laravel backend
```

Commit:

```text
0ca9c77
```

The initial push to GitHub was successful.

The root `.gitignore` excludes environment files, dependencies and generated files.

---

# 6. Backend Database Implementation

We began implementing the database using Laravel migrations and Eloquent models.

The following components have been created.

## 6.1 Users

Laravel's default user migration was adapted to use UUID primary keys.

The User model uses:

```php
HasUuids
```

The user table is the foundation of ICEP's identity management system.

A development test user was also created.

## 6.2 Companies

Created:

```text
companies
```

The companies table includes:

- UUID primary key
- Company name
- Legal name
- Unique slug
- Registration number
- Country code
- Default currency
- Time zone
- Contact information
- Company status
- Creator
- Timestamps
- Soft deletion

The default currency is initially RWF, and the default time zone is Africa/Kigali.

Created the `Company` model with relationships to:

- Creator
- Memberships
- Users
- Roles
- Projects

## 6.3 Company Memberships

Created:

```text
company_memberships
```

This table connects users to companies.

It supports:

- Pending memberships
- Active memberships
- Suspended memberships
- Former memberships

It also records:

- Who invited the user
- Invitation date
- Date the user joined

A unique constraint prevents duplicate memberships for the same user and company.

This allows one user to belong to multiple companies.

## 6.4 Roles

Created:

```text
roles
```

The role system supports three scopes:

| Scope | Description |
|---|---|
| System | Platform-wide roles |
| Company | Roles within a particular company |
| Project | Roles within a particular project |

Roles have:

- UUID primary keys
- Name
- Slug
- Description
- Scope
- Company association where applicable
- Project association where applicable
- Active/inactive status
- System role indicator

Database constraints ensure that roles are associated with the correct scope.

## 6.5 Permissions

Created:

```text
permissions
```

Permissions are separate from roles.

Each permission has:

- Name
- Unique slug
- Module
- Description
- Active/inactive status

This allows the platform to assign multiple permissions to a role.

## 6.6 Role-Permission Relationship

Created:

```text
role_permissions
```

This pivot table connects roles to permissions.

It uses a composite primary key:

```text
role_id + permission_id
```

This prevents duplicate permission assignments.

## 6.7 Company Membership Roles

Created:

```text
company_membership_roles
```

This connects company memberships to company-scoped roles.

A user can therefore have multiple roles within the same company.

Database-level constraints prevent assigning a role belonging to another company.

## 6.8 Projects

Created:

```text
projects
```

The projects table includes:

- UUID primary key
- Company ID
- Creator ID
- Project name
- Project code
- Description
- Project type
- Client name
- Location
- Country code
- Currency
- Project status
- Start date
- Expected completion date
- Actual completion date
- Timestamps
- Soft deletion

Projects belong to companies.

A unique constraint prevents duplicate project codes within the same company.

Created the `Project` model and its relationships to companies, memberships, users and roles.

## 6.9 Project Memberships

Created:

```text
project_memberships
```

This table connects users to individual projects.

It records:

- Project
- Company
- User
- Associated company membership
- Membership status
- Inviter
- Invitation date
- Joining date

A user must have an appropriate company membership before joining a project belonging to that company.

Database composite foreign keys enforce these relationships.

## 6.10 Project Roles

Added project-specific role support to the roles architecture.

Created:

```text
project_membership_roles
```

This table connects project memberships to project-scoped roles.

A user can have different roles in different projects.

For example, the same person may be:

- Project Manager in Project A
- Site Engineer in Project B
- Viewer in Project C

Database constraints ensure that project roles cannot be assigned across unrelated projects or companies.

---

# 7. Authorization System

We have started implementing ICEP's permission-based authorization system.

The objective is to ensure that users can only perform actions permitted by their active memberships, roles and permissions.

## 7.1 PermissionService

Created:

```text
app/Services/Authorization/PermissionService.php
```

The service currently provides two main methods.

### Company-level authorization

```php
userCanInCompany(
    User $user,
    Company $company,
    string $permission
): bool
```

It checks:

1. Whether the company exists and is not soft-deleted.
2. Whether the company is active.
3. Whether the user has an active company membership.
4. Whether the user has an active company-scoped role.
5. Whether the role contains the requested active permission.

### Project-level authorization

```php
userCanInProject(
    User $user,
    Project $project,
    string $permission
): bool
```

It checks:

1. Whether the project exists and is not soft-deleted.
2. Whether the user has an active project membership.
3. Whether the associated company membership is active.
4. Whether the company is active.
5. Whether the user has an active project-scoped role.
6. Whether the role contains the requested active permission.

An important distinction is that company permissions and project permissions are currently checked separately. Company-level permissions are not automatically inherited by project memberships.

## 7.2 PostgreSQL Ambiguous Column Issue

During testing, PostgreSQL returned an ambiguous column error involving `project_id`.

The problem occurred because both the roles table and the project-role pivot table contained columns with the same names.

We corrected the queries by explicitly qualifying the columns:

```php
roles.project_id
roles.company_id
roles.scope
roles.is_active
permissions.slug
permissions.is_active
```

After this correction, all authorization service tests passed.

## 7.3 CompanyPolicy

Created:

```text
app/Policies/CompanyPolicy.php
```

The policy uses Laravel's authorization system and injects `PermissionService`.

The following methods have been implemented:

| Method | Purpose |
|---|---|
| `viewAny()` | Company listing authorization |
| `view()` | Viewing a particular company |
| `create()` | Creating a company |
| `update()` | Updating company information |
| `delete()` | Deleting a company |
| `restore()` | Restoring a deleted company |
| `forceDelete()` | Permanently deleting a company |

The `view()` method checks:

```text
companies.view
```

The `update()` method checks:

```text
companies.update
```

The `delete()` method checks:

```text
companies.delete
```

The `restore()` method checks:

```text
companies.restore
```

The `forceDelete()` method checks:

```text
companies.force-delete
```

Two methods remain temporary:

- `viewAny()` currently returns `true`.
- `create()` currently returns `true`.

These are placeholders, not the final production authorization rules.

Company listing must eventually be restricted to companies where the user has appropriate membership. Company creation will need a separate platform-level rule.

---

# 8. Automated Testing

Testing has been used throughout the implementation to validate database relationships and authorization rules.

The following test files have been created.

| Test file | Main purpose | Tests |
|---|---|---:|
| `CompanyMembershipTest` | Company membership relationships and role assignments | 6 |
| `RolePermissionTest` | Role-permission assignments | 2 |
| `ProjectMembershipTest` | Project membership relationships | 6 |
| `ProjectRoleTest` | Project-specific roles | 4 |
| `PermissionServiceTest` | Company and project authorization | 8 |
| `ExampleTest` (Unit) | Laravel baseline test | 1 |
| `ExampleTest` (Feature) | Basic application response | 1 |

## 8.1 Company Membership Tests

Verified that:

- A user can belong to multiple companies.
- A company can have multiple users.
- A membership can have multiple roles.
- Duplicate role assignments are prevented.
- Roles from another company cannot be assigned.
- Duplicate company memberships are prevented.

## 8.2 Role Permission Tests

Verified that:

- Permissions can be assigned to roles.
- Duplicate role-permission assignments are prevented.

## 8.3 Project Membership Tests

Verified that:

- A company can have multiple projects.
- A project can have multiple members.
- A user can participate in multiple projects.
- Project memberships retrieve their associated company membership.
- Users cannot join projects using another company's membership.
- Duplicate project memberships are prevented.

## 8.4 Project Role Tests

Verified that:

- A project member can have multiple project roles.
- Users can have different roles in different projects.
- Duplicate project role assignments are prevented.
- Roles from another project cannot be assigned.

## 8.5 Permission Service Tests

Verified that:

- Users with the correct company permission are authorized.
- Users without the required company permission are denied.
- Users with the correct project permission are authorized.
- Project permissions do not transfer between projects.
- Suspended company memberships are denied.
- Suspended project memberships are denied.
- Inactive roles are denied.
- Inactive permissions are denied.

## 8.6 Latest Test Result

The complete test suite previously reported:

```text
Tests:    28 passed (39 assertions)
Duration: 5.40s
```

After implementing `CompanyPolicy`, the user ran the test suite again and confirmed that it passed.

---

# 9. Current Development Status

The following table summarizes the work completed.

| Component | Status |
|---|---|
| Product requirements planning | Completed – initial baseline |
| System architecture planning | Completed – initial baseline |
| Conceptual database design | Completed – initial baseline |
| Logical database design | Completed – initial baseline |
| Development environment | Set up |
| Laravel backend | Initialized |
| PostgreSQL connection | Working |
| GitHub repository | Initialized and pushed |
| User model and UUID configuration | Implemented |
| Companies table and model | Implemented |
| Company memberships | Implemented |
| Roles | Implemented |
| Permissions | Implemented |
| Role-permission relationships | Implemented |
| Company membership roles | Implemented |
| Projects | Implemented |
| Project memberships | Implemented |
| Project-scoped roles | Implemented |
| Project membership role assignments | Implemented |
| PermissionService | Implemented and tested |
| CompanyPolicy | Implemented; some methods remain temporary |
| ProjectPolicy | Not yet implemented |
| Authentication API | Not yet implemented |
| API route protection | Not yet implemented |
| React frontend | Not yet started |
| Flutter mobile application | Not yet started |
| Engineering services | Not yet started |

---

# 10. Next Development Steps

The next stages should follow this order.

## Stage 1: Complete Authorization

1. Implement `ProjectPolicy`.
2. Review and finalize `CompanyPolicy`.
3. Introduce a centralized permission catalogue.
4. Define system-level permissions and company/project permissions.
5. Implement company and project access middleware.
6. Register and verify policies.
7. Test authorization through HTTP requests.
8. Verify that users cannot access records belonging to unrelated companies or projects.

## Stage 2: Authentication

1. Select and configure the API authentication approach.
2. Implement registration and login.
3. Implement logout.
4. Implement password reset.
5. Implement email verification.
6. Support secure session or token management.
7. Test authentication endpoints.

## Stage 3: Company Management APIs

Develop endpoints for:

- Creating companies
- Listing accessible companies
- Viewing company information
- Updating company information
- Inviting members
- Accepting invitations
- Suspending memberships
- Assigning company roles

## Stage 4: Project Management APIs

Develop endpoints for:

- Creating projects
- Listing accessible projects
- Viewing project information
- Updating projects
- Inviting project members
- Managing project memberships
- Assigning project roles

## Stage 5: Frontend Development

Begin the React and TypeScript frontend.

Start with:

- Authentication screens
- Company selection
- Company dashboard
- Company settings
- Project listing
- Project creation
- Project dashboard
- User and role management

## Stage 6: Core Construction Modules

Once the company and project foundations are stable, proceed with:

1. Document management.
2. Drawing management and revision history.
3. Drawing annotations and collaboration.
4. Tasks and work packages.
5. Daily site reporting.
6. Scheduling and progress monitoring.
7. Quantity takeoff and material calculations.
8. BoQ and cost estimation.
9. Procurement and inventory.
10. Inspections and laboratory management.

Engineering calculations, BIM integrations, AI services, offline synchronization and subscription billing will be developed in subsequent stages.

---

# 11. Important Development Principles

The following principles should guide all future implementation.

1. **Multi-tenancy:** Every company-owned record must be correctly associated with its company.
2. **Project isolation:** Project records must be accessible only to appropriately authorized project members.
3. **Database integrity:** Use foreign keys, composite constraints and unique indexes wherever appropriate.
4. **Authorization:** Never rely on knowing a record's UUID as proof of access.
5. **Auditability:** Important changes should eventually be recorded in an audit trail.
6. **Security:** Never commit `.env` files, passwords or API secrets.
7. **Testing:** Each major feature should have automated tests.
8. **Modularity:** Keep different business domains organized into logical modules.
9. **Traceability:** Engineering calculations and project records should preserve inputs, assumptions, revisions and results.
10. **Offline support:** Future synchronization must prevent silent data overwrites and duplicate operations.
11. **AI safety:** AI can assist with engineering and project decisions, but must not independently approve safety-critical calculations or formal instructions.
12. **Incremental development:** Build, test and validate each stage before moving to the next.

---

# 12. Final Development Position

ICEP has progressed beyond initial planning.

We have established the technology stack, created the Laravel backend, connected PostgreSQL, implemented the foundational company and project database structures, and built a working role-and-permission authorization service.

The most important achievement so far is the foundation for a multi-company, multi-project platform in which users can belong to different companies and have different roles in different projects.

The next immediate task is to complete Laravel authorization policies, beginning with `ProjectPolicy`, followed by access middleware and protected API endpoints.

**Current milestone: Backend Foundation – Company, Project and Authorization Architecture.**