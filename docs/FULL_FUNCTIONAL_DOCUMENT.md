# Full Functional Requirements Document (FRD)

## 1. Document Control
- Project: USTC Niger RAS Backend API
- Repository Type: Laravel 8 REST API
- Version: 1.0
- Date: 2026-06-16
- Authoring Basis: Existing code implementation and route inventory
- Primary Audience: Developers, QA Engineers, Technical Leads, Functional Analysts

## 2. Purpose and Scope
This document defines functional behavior of the backend platform so developers can implement, extend, and maintain features with minimal ambiguity.

Scope covered in this FRD:
- Features and functional capabilities
- End-to-end workflows
- Validations and business rules
- Role-based authorization expectations
- API behavior contracts
- Data and side-effect expectations
- Acceptance criteria and test scenarios

Out of scope:
- UI wireframes
- Detailed database ERD diagrams
- Infrastructure deployment topology

## 3. System Context
The platform is a multi-stream tax and revenue administration backend supporting:
- User onboarding, authentication, OTP, authorization
- Taxpayer management (corporate and individual)
- Assessment lifecycle across multiple streams
- Invoice generation and payment processing
- Payment callbacks and transaction history
- TCC processing
- MDA setup and MDA reporting
- Notifications, jobs, and scheduled automation

## 4. Core Functional Principles
1. API response envelope is standardized as:
   - status (boolean)
   - response (payload or null)
   - message (business outcome)
2. Most protected routes use auth:api middleware and role middleware.
3. Request validation is enforced via Request validation and controller-level validation.
4. Logging is expected for major business actions and failures.
5. Side effects may include events, jobs, notifications, and timeline entries.

## 5. Actors and Personas
- Revenue Super Admin
- Revenue Manager
- Revenue Editor
- Revenue Viewer
- Executive Chairman
- Executive Director
- Corporate Manager
- Corporate Editor
- Individual User
- Merchant/System Client (machine-to-machine)

## 6. Functional Modules and Features

### 6.1 Authentication and Access Control
Feature Set:
1. User signup and activation
2. OTP send and verify (registered and unregistered)
3. Login with OTP
4. Credential verification
5. Logout and profile retrieval
6. Default password reset/change
7. Role-based route protection

Primary Endpoints (representative):
- POST api/auth/signup/step1
- POST api/auth/signup
- GET api/auth/signup/activate/{token}
- POST api/auth/login
- POST api/auth/credentials-verify
- GET api/auth/logout
- GET api/auth/user
- POST api/otp/send
- POST api/otp/verify
- POST api/otp/registered-send

Key Validations:
- email required and valid
- password required
- otp required numeric for login flow
- throttle login attempts using configured max attempts and decay window
- only active and verified users can fully proceed
- user may be forced to change default password before full access

Authorization Rules:
- Protected APIs require auth:api
- role middleware validates role membership and application consistency
- authorization denial message may return in response body with status false

### 6.2 User, Taxpayer, and Master Identity Management
Feature Set:
1. User listing and management
2. Corporate and individual taxpayer operations
3. Employee and business-related identity association
4. Role-aligned data visibility

Primary Endpoints (representative):
- POST api/users/list
- POST api/corporates/*
- POST api/individuals/*
- POST api/employees/*

Key Validations:
- entity existence checks by id
- application scoping for role and user alignment
- required profile attributes by taxpayer type

### 6.3 Assessment Lifecycle (Core)
Feature Set:
1. Assessment generation
2. Assessment listing/search/details
3. Annual return assessments
4. Direct assessments and approvals
5. Reassessments and updates
6. Appeals workflow for assessment disputes

Primary Endpoints (representative):
- POST api/assessments
- POST api/assessments-list
- POST api/assessments/list
- POST api/assessments-search
- POST api/annual-return-assessments
- POST api/annual-return-assessments-approve
- POST api/direct-assessments
- POST api/direct-assessments/approval
- POST api/reassessments
- POST api/reassessments/update

Key Validations:
- mandatory assessment fields by stream
- period and due-date consistency rules
- taxpayer existence and eligibility checks
- approval actions limited to authorized roles
- duplicate prevention for equivalent assessment contexts

### 6.4 Revenue Stream Specific Modules

#### 6.4.1 WHT
Feature Set:
- Bulk upload
- Assessment create/list/detail/update
- Appeals create/list/approve/invite

Representative Endpoints:
- POST api/wht/uploads
- POST api/wht/assessments/add
- POST api/wht/assessments/list
- GET api/wht/assessments/{id}
- POST api/wht/assessment-appeals/add
- POST api/wht/assessment-appeals/approve

Validations:
- upload structure validation
- assessment amount and participant validation
- appeal eligibility based on assessment state

#### 6.4.2 Capital Gain
Feature Set:
- Assessment lifecycle and stream-specific computations

Representative Endpoints:
- POST api/capital-gain/*

Validations:
- transaction value and taxable base fields
- stream-specific amount checks and state transitions

#### 6.4.3 Stamp Duty
Feature Set:
- Stamp duty assessment lifecycle and related updates

Representative Endpoints:
- POST api/stamp-duty/*

Validations:
- instrument/chargeable item presence
- amount and due-date rules

#### 6.4.4 Land Use Charge
Feature Set:
- Assessment generation and management for land-use-charge

Representative Endpoints:
- GET/POST api/land-use-charge/*

Validations:
- property and ownership references
- location and valuation attributes

#### 6.4.5 Business Premises
Feature Set:
- Business premises assessment and bulk operations

Representative Endpoints:
- GET/POST api/business_premises/*

Validations:
- business eligibility checks
- duplicate assessment prevention for same period

#### 6.4.6 MDA Setup and MDA Assessments
Feature Set:
- MDA, heads, subheads, item setup
- MDA assessment generation and objections
- MDA appeals and approvals

Representative Endpoints:
- POST api/mda_setup/create_an_mda
- POST api/mda_setup/create_mda_revenue_head
- POST api/mda/assessment/all
- POST api/mda/generate_assessment
- POST api/mda/approve_objection
- POST api/mda/forward-objection

Validations:
- hierarchical integrity (MDA > head > subhead > item)
- active item checks
- objection approval role restrictions

### 6.5 Invoice and Payment Management
Feature Set:
1. Invoice generation from assessments
2. Invoice listing and detail retrieval
3. Payment list/history/reporting
4. Payment callback handling and reversal handling
5. Transaction record creation

Primary Endpoints (representative):
- POST api/invoices
- POST api/invoices-list
- GET api/invoices/{id}
- POST api/payments-list
- POST api/payments/list
- GET api/payments/{id}
- POST api/transactions/*

Payment Callback Functional Rules:
1. Invoice number must exist.
2. Payment reference duplicate handling must be deterministic.
3. Reversal rules:
   - cannot reverse non-existent payment
   - cannot reverse already reversed payment
   - reversal amount must match prior payment amount rule
4. Invoice paid status updated when amount paid reaches amount due.
5. Transaction history entry is created for valid payment events.
6. Payment notification email may be dispatched on successful full payment.

Key Validations:
- InvoiceNumber required string
- PaymentRef required string
- AmountPaid required numeric
- RequestReference required string
- business rule checks for reversal and duplicates

### 6.6 TCC (Tax Clearance Certificate)
Feature Set:
1. Eligibility check
2. Income details retrieval
3. TCC application submission
4. Status update and approvals
5. Certificate download and email
6. Tax record capture

Representative Endpoints:
- POST api/tcc/check_TCC_eligibility_and_return_the_data
- POST api/tcc/get_income_details
- POST api/tcc/apply
- POST api/tcc/application_status_update
- POST api/tcc/download-certificate
- POST api/tcc/email-certificate
- POST api/tcc/save

Validations:
- eligibility prerequisites
- role checks on approval and certificate operations
- application stage transition controls

### 6.7 Reporting and Dashboard
Feature Set:
1. Dashboard summaries and active taxpayer insights
2. MDA report views by MDA, collection, assessment, transaction drilldowns

Representative Endpoints:
- POST api/active-taxpayers
- GET api/mda-report/
- POST api/mda-report/by-mda
- POST api/mda-report/by-assessment-collection

Validations:
- date range and filter input correctness
- role-based report visibility

### 6.8 Notifications, Scheduler, and Background Processing
Feature Set:
1. Reminder generation
2. Automated assessment/invoice generation tasks
3. Queue-based email and SMS jobs
4. Retry mechanisms for failed tasks

Functional Expectations:
- scheduler executes daily/monthly periodic operations
- asynchronous jobs are idempotent where possible
- failures are logged and retried based on policy

## 7. End-to-End Workflow Specifications

### 7.1 Workflow A: Signup to Active Account
1. User initiates signup request.
2. System validates payload and creates pending account.
3. System sends activation reference.
4. User calls activation endpoint with token.
5. System activates account and allows authentication path.

Failure Paths:
- invalid or expired activation token
- duplicate signup identity data

### 7.2 Workflow B: Login with OTP
1. User submits email, password, and otp.
2. System checks throttle limits.
3. System authenticates credentials.
4. System verifies account active status and default password state.
5. System validates OTP.
6. On success, system issues access token and returns user and role context.

Failure Paths:
- invalid credentials
- invalid OTP
- account not active
- default password not changed
- lockout due to too many attempts

### 7.3 Workflow C: Assessment to Invoice
1. Authorized actor creates assessment.
2. Assessment enters review/approval as applicable.
3. On approval, invoice is generated.
4. Invoice status is available for payment processing.

Failure Paths:
- invalid taxpayer linkage
- unauthorized approval action
- duplicate assessment context

### 7.4 Workflow D: Invoice Payment Callback Processing
1. External/payment source submits callback payload.
2. System validates payment payload basics.
3. System locates invoice and existing payment reference.
4. System applies one of: new payment, duplicate handling, reversal handling.
5. System updates invoice paid amount and payment status.
6. System writes payment and transaction records.
7. System dispatches payment notification if conditions are met.

Failure Paths:
- invoice not found
- duplicate event
- invalid reversal event
- invalid reversal amount

### 7.5 Workflow E: Reassessment and Appeal
1. Existing assessment is reassessed.
2. Reassessment is submitted and reviewed.
3. Appeal may be raised by authorized actor.
4. Appeal goes through review, invite, and approve/decline actions.

Failure Paths:
- appeal raised on ineligible assessment state
- unauthorized appeal approval

### 7.6 Workflow F: TCC Application Lifecycle
1. User checks eligibility.
2. User submits application and supporting tax context.
3. Revenue authority reviews and updates status.
4. Certificate becomes downloadable and emailable when approved.

Failure Paths:
- ineligible applicant
- unauthorized stage transition

### 7.7 Workflow G: MDA Assessment and Objection
1. MDA master data is configured.
2. MDA assessment is generated for eligible entities.
3. Objection can be submitted/forwarded.
4. Authorized role approves objection outcomes.

Failure Paths:
- invalid MDA hierarchy references
- unauthorized objection approval

## 8. Validation Rulebook

### 8.1 Validation Categories
1. Payload field validation:
   - required, nullable, type, format, range
2. Referential validation:
   - exists checks for referenced entities
3. State validation:
   - only valid transitions are allowed
4. Authorization validation:
   - role and application scope checks
5. Duplicate and idempotency validation:
   - no duplicate operations for same business key
6. Integration validation:
   - required callback/payment fields and response integrity

### 8.2 Common Functional Validation Patterns
- Authentication required for protected routes.
- Role authorization required for privileged actions.
- Approval actions restricted to manager-level roles in many flows.
- Payment reversal must reference valid prior payment context.
- Amount validations must reject non-numeric and invalid range values.

### 8.3 Validation Output Contract
On validation failure, response must include:
- status false
- response null or validation detail object
- clear business message for developer and client interpretation

## 9. Role and Permission Matrix (High Level)

| Capability | Revenue Super Admin | Revenue Manager | Revenue Editor | Revenue Viewer | Corporate Manager | Corporate Editor | Individual User | Executive Chairman/Director |
|---|---|---|---|---|---|---|---|---|
| Create assessments | Yes | Yes | Limited by flow | No | Limited by flow | Limited by flow | No | No |
| Approve assessments/appeals | Yes | Yes | Usually No | No | No | No | No | Some TCC stages |
| Generate invoices | Yes | Yes | Yes where allowed | No | Limited by flow | Limited by flow | No | No |
| View invoices/payments | Yes | Yes | Yes | Yes | Limited to own scope | Limited to own scope | Own scope | Oversight scope |
| TCC status update | Policy-based | Yes | Yes where configured | No | No | No | No | Yes |
| MDA objection approval | Policy-based | Yes | No | No | No | No | No | No |

Note: Exact permission details are route middleware dependent and must be verified per endpoint.

## 10. API Functional Contract Standards
1. Request Method and Path must be explicit.
2. Authentication requirement must be explicit.
3. Allowed roles must be explicit.
4. Required payload fields and types must be explicit.
5. Success response and business meaning must be explicit.
6. Failure response and business meaning must be explicit.
7. Side effects (DB/event/job/log) must be explicit.

### 10.1 Canonical Success Contract
- status true
- message describes business success
- response contains relevant payload

### 10.2 Canonical Failure Contract
- status false
- message describes business/validation/auth failure
- response null or error details

## 11. Data and Side-Effect Expectations
Each feature specification should identify:
1. Primary entities created/updated
2. Related entities updated indirectly
3. Audit/logging obligations
4. Event/job dispatch obligations
5. Transaction boundaries where consistency is required

Examples:
- Login flow updates user last_login and login_count and emits login event.
- Payment callback updates invoice amounts/status, payment records, and transaction records.
- Successful full payment may dispatch email notification job.

## 12. Non-Functional Functional Constraints
1. Security:
- token-based auth required for protected endpoints
- role-based authorization on sensitive actions

2. Reliability:
- callback handlers should be idempotent for duplicate events
- transaction blocks should preserve consistency in payment operations

3. Auditability:
- key operations should be logged with request context and result

4. Maintainability:
- route and module ownership should be documented per domain

## 13. Acceptance Criteria by Critical Feature

### 13.1 Login with OTP
- Given valid user credentials, active account, changed default password, and valid OTP,
  when login is called,
  then token and user role context are returned with success status.
- Given invalid OTP,
  when login is called,
  then operation fails with status false and message indicates invalid OTP.

### 13.2 Payment Callback
- Given valid invoice and new payment reference,
  when callback is processed,
  then payment and transaction records are created and invoice paid amount is updated.
- Given duplicate payment reference without reversal,
  when callback is processed,
  then operation is rejected as duplicate event.

### 13.3 Assessment Approval
- Given authorized role and valid pending assessment,
  when approval endpoint is called,
  then assessment moves to approved path and downstream invoice flow can proceed.

### 13.4 TCC Application
- Given eligible taxpayer and complete payload,
  when TCC apply endpoint is called,
  then application is created and can progress through review stages.

## 14. Test Scenario Matrix (Functional)
1. Positive path scenarios for each critical workflow.
2. Negative validation scenarios for required fields and invalid formats.
3. Authorization denial scenarios per restricted endpoint.
4. State-transition invalid scenarios.
5. Duplicate and idempotency scenarios for payment callbacks.
6. Boundary conditions for amount, date, and list inputs.

## 15. Developer Implementation Guidance
For each new or modified feature, implementation ticket must include:
1. Feature objective and actor
2. Endpoint contract and payload schema
3. Validation rules and error messages
4. Role restrictions and expected denial behavior
5. Entities to create/update
6. Side effects (events/jobs/logs)
7. Acceptance criteria and tests

## 16. Traceability Matrix (Seed)

| Requirement ID | Feature | Representative Route | Controller | Validation Source | Data Entities | Role Control | Test Type |
|---|---|---|---|---|---|---|---|
| FRD-AUTH-001 | Login with OTP | POST api/auth/login | AuthController@login | Controller validate + OTP utility + throttle | users, oauth tokens | auth + role-dependent access after login | Feature + negative |
| FRD-AUTH-002 | Registered OTP Send | POST api/otp/registered-send | RegisteredUserOtpController@sendOtpToRegisteredUser | request validation | otp records, users | auth context depends on route | Feature |
| FRD-ASM-001 | Create assessment | POST api/assessments | AssessmentController@store | controller/form request | assessments, taxpayers | role middleware | Feature + authz |
| FRD-INV-001 | Generate invoice | POST api/invoices | InvoiceController@generateInvoice | controller/service validation | invoices, assessments | role middleware | Feature |
| FRD-PAY-001 | Payment callback process | payment notification endpoint | PaymentController@makePayment / callback handler | payload + business validation | invoices, payments, transactions, logs | integration boundary | Feature + idempotency |
| FRD-TCC-001 | Apply for TCC | POST api/tcc/apply | TCCApplicationController@applyForTCC | controller/request validation | tcc applications, tax records | role-based restrictions in stage ops | Feature |
| FRD-MDA-001 | Generate MDA assessment | POST api/mda/generate_assessment | MDAAssessmentController@generateAssessment | controller/request validation | mda assessments | role middleware | Feature |

## 17. Known Functional Risks and Clarifications Needed
1. Some unauthorized/auth failures may return HTTP 200 with status false; clients must parse response body.
2. Route file is large and includes mixed concern endpoints; domain ownership can be ambiguous.
3. Callback and reversal behavior should be explicitly validated in integration test suites.
4. Naming inconsistencies in classes/services can affect onboarding and traceability.

## 18. Recommended Documentation Governance
1. Maintain this FRD as source-of-truth for behavior.
2. Add module supplements when introducing new revenue streams.
3. Update traceability matrix on every new endpoint.
4. Require FRD acceptance criteria in every feature PR.

## 19. Appendix A: Representative Endpoint Domains
- auth
- otp
- users
- assessments
- annual-return-assessments
- direct-assessments
- reassessments
- invoices
- payments
- transactions
- wht
- stamp-duty
- capital-gain
- land-use-charge
- business_premises
- tcc
- mda
- mda_setup
- mda-report

## 20. Appendix B: Required Fields Checklist for Functional Specs
For every endpoint specification include:
1. Method and path
2. Actor and role
3. Preconditions
4. Required and optional fields
5. Business validations
6. Success response
7. Failure responses
8. State changes
9. Side effects
10. Acceptance tests
