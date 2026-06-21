# New Engineer Codebase Guide

## 1) What this project is
This repository is a Laravel 8 backend API for a multi-stream tax/revenue administration platform.

Main capabilities visible in the codebase:
- User lifecycle and authentication (signup, activation, OTP, login, password reset)
- Role-based access for revenue, corporate, and individual personas
- Assessment generation and appeals across many revenue streams
- Invoice generation and payment processing/callback handling
- Reporting and dashboard APIs
- Automated reminders, scheduled tasks, and queue-based notifications

Core evidence:
- composer setup: composer.json
- API routes: routes/api.php
- auth + authorization plumbing: app/Providers/AuthServiceProvider.php, app/Http/Middleware/Role.php, app/User.php

## 2) Runtime stack and dependencies
Backend:
- PHP: ^7.4
- Laravel framework: ^8.0
- Auth: laravel/passport (OAuth2 and personal access tokens)
- Auditing: owen-it/laravel-auditing
- Excel I/O: maatwebsite/excel
- PDF generation: barryvdh/laravel-dompdf
- HTTP integrations: guzzlehttp/guzzle and Illuminate HTTP client

Frontend/build tooling (for assets and views):
- laravel-mix + webpack
- axios, lodash, sass

Reference files:
- composer.json
- package.json
- webpack.mix.js

## 3) Codebase size and structure
Generated inventory summary (first-party only):
- Total indexed files: 940
- App files: 404
- Controllers: very large surface (80+ controller files)
- Models: 163 files
- Services: 41 files
- Commands: 13 files

Inventory files:
- Complete file index: docs/FIRST_PARTY_FILE_INDEX.md

Top-level first-party directories:
- app/
- bootstrap/
- config/
- database/
- resources/
- routes/
- tests/

## 4) Request lifecycle in this system
1. Request enters via Laravel HTTP kernel.
2. Global middleware applies (proxy handling, CORS, maintenance, trim/null conversion).
3. Route middleware applies (auth, role, throttle, client credentials, etc.).
4. Controller method handles use case (often with FormRequest validation).
5. Controller delegates to services/utilities/models.
6. Response is wrapped in a common structure (AppHttpUtils::responseStructure).
7. Custom logging is written to /logs via helper write_log.

Reference files:
- app/Http/Kernel.php
- routes/api.php
- app/Services/AppHttpUtils.php
- app/helpers/helpers.php

## 5) Authentication and authorization model
Authentication:
- API guard uses Passport.
- User model uses HasApiTokens.
- Passport routes/scopes/expiry configured in AuthServiceProvider.

Role authorization:
- Custom role middleware takes dot-separated allowed roles from route definition.
- Middleware checks:
  - user is authenticated
  - user changed default password
  - user role matches allowed route role
  - role application_id matches user application_id

Important behavioral note:
- Unauthorized/auth failures in role middleware return JSON with HTTP 200 and status=false message payload, not HTTP 401/403.

OTP and login behavior:
- Login requires email + password + otp.
- Login throttling configured by const values (authMaxAttempt, authThrottleTimeMin).
- OTP supports test bypass in local/staging with configured test OTP value.

Reference files:
- config/auth.php
- app/Providers/AuthServiceProvider.php
- app/Http/Middleware/Role.php
- app/Http/Controllers/Auth/AuthController.php
- app/Http/Controllers/OtpController.php
- app/Http/Controllers/RegisteredUserOtpController.php
- config/const.php

## 6) Routing architecture and API surface
API route file is monolithic and very large.

Quick metrics:
- Approximate explicit route declarations in routes/api.php: 410

Common route organization pattern:
- auth:api protection first
- nested role middleware groups
- feature prefixes per revenue stream

Detected major prefixes:
- mda_setup
- mda-report
- wht
- capital-gain
- stamp-duty
- land-use-charge
- business_premises
- tcc
- mda

Also present:
- no-auth/public routes (auth, OTP, setup/meta lookup)
- machine-to-machine merchant routes protected by client credentials middleware
- callback/payment bridge routes
- test/setup utility endpoints in the same production route file

Reference files:
- routes/api.php
- app/Providers/RouteServiceProvider.php
- app/Http/Kernel.php

## 7) Business domain map
### 7.1 Identity, users, and access
- Users, roles, applications, taxpayer types
- Corporate and individual taxpayer models

Key files:
- app/User.php
- app/Models/Role.php
- app/Models/Application.php
- app/Models/Corporate.php
- app/Models/Individual.php
- app/Http/Controllers/UserController.php

### 7.2 PAYE and annual filing workflows
- Monthly schedules/assessments
- Annual return schedules/uploads/assessments
- Reassessment and appeal lifecycle

Key files:
- app/Http/Controllers/ScheduleController.php
- app/Http/Controllers/AssessmentController.php
- app/Http/Controllers/AnnualReturnController.php
- app/Http/Controllers/ReassessmentController.php
- app/Http/Controllers/ReassessmentAppealController.php

### 7.3 Direct assessment workflows
- Direct assessment create/update/approval
- DA schedules and appeals

Key files:
- app/Http/Controllers/DirectAssessmentController.php
- app/Http/Controllers/DAScheduleController.php
- app/Http/Controllers/DAAppealController.php

### 7.4 Asset and taxpayer linkage domain
- Businesses, lands, buildings
- Asset-taxpayer linking and role-specific mappings

Key files:
- app/Http/Controllers/BusinessController.php
- app/Http/Controllers/LandController.php
- app/Http/Controllers/BuildingController.php
- app/Http/Controllers/AssetController.php

### 7.5 Special revenue streams
- WHT
- Stamp Duty
- Capital Gain
- Land Use Charge
- Business Premises
- MDA assessments and MDA reports

Key files:
- app/Http/Controllers/WHTController.php
- app/Http/Controllers/StampdutyAssessmentController.php
- app/Http/Controllers/CapitalGainAssessmentController.php
- app/Http/Controllers/LandUseChargeAssessmentController.php
- app/Http/Controllers/BusinessPremiseAssessmentController.php
- app/Http/Controllers/MDAAssessmentController.php
- app/Http/Controllers/MDAReportsController.php
- app/Http/Controllers/MDAsMasterDataController.php

### 7.6 Invoicing and payment domain
- Invoice generation from many assessment types
- Payment event persistence
- Transaction history and status updates
- Payment callback handling from external systems

Key files:
- app/Http/Controllers/InvoiceController.php
- app/Http/Controllers/PaymentController.php
- app/Http/Controllers/PaymentHistoryController.php
- app/Models/Invoice.php
- app/Models/Payment.php
- app/Models/Transaction.php

### 7.7 TCC and certificate workflows
- TCC application lifecycle and tax record handling

Key files:
- app/Http/Controllers/TCCApplicationController.php
- app/Http/Controllers/TCCApplicationTaxRecordController.php

## 8) Database design (high-level)
The schema evolved significantly through many migrations and supports:
- identity/access tables (users, roles, applications)
- taxpayer entities (corporates, individuals)
- assessment/invoice/payment core
- many stream-specific assessment tables + record/update/comment/appeal tables
- asset registry (business/land/building and mappings)
- workflow/logging/support tables (timelines, reminders, OTP, payment logs, help-us, newsletter, etc.)

Representative migration anchors:
- database/migrations/2020_03_01_110000_create_users_table.php
- database/migrations/2020_09_17_132719_create_monthly_assessments_table.php
- database/migrations/2020_09_17_180428_create_invoices_table.php
- database/migrations/2020_11_21_095919_create_payments_table.php
- database/migrations/2020_11_23_082400_create_transactions_table.php
- database/migrations/2021_02_01_134042_create_individuals_table.php
- database/migrations/2021_07_22_094659_create_businesses_table.php
- database/migrations/2021_08_02_073740_create_buildings_table.php
- database/migrations/2022_01_07_125140_create_land_use_charge_assessments_table.php
- database/migrations/2022_05_23_130139_create_m_d_a_assessments_table.php

For complete migration list:
- docs/FIRST_PARTY_FILE_INDEX.md (database section)

## 9) Service layer and utility design
Most business behavior is split between controllers and service/utility classes.

Key service clusters:
- Auth + token + OTP helpers
- Invoice generation/payload/callback preparation
- Assessment calculations
- Integration services for CBS/JTB/SMS
- Reminder/timeline/task helpers

Important service files:
- app/Services/AuthUitls.php
- app/Services/NewInvoiceServce.php
- app/Services/InvoiceUtils.php
- app/Services/AssessmentUtils.php
- app/Services/CbsService.php
- app/Services/JTBService.php
- app/Services/JTBTINGenerationService.php
- app/Services/SmsUtils.php
- app/Services/EmailUtils.php

## 10) External integrations map
CBS/payment platform:
- Token and invoice push behavior in Auth/Invoice services/controllers
- Callback handlers in PaymentController
- Config in const.php env keys

JTB:
- TIN validation and generation service classes
- API endpoints in routes/api.php

SMS:
- Template + dispatch in SmsUtils
- vanso credentials from config/const.php

Email:
- EmailUtils handles template sending and reminders
- payment notification job exists

Key files:
- app/Http/Controllers/PaymentController.php
- app/Http/Controllers/InvoiceController.php
- app/Http/Controllers/Auth/AuthController.php
- app/Services/CbsService.php
- app/Services/JTBService.php
- app/Services/JTBTINGenerationService.php
- app/Services/SmsUtils.php
- app/Jobs/SendPaymentNotifEmail.php
- config/const.php

## 11) Scheduling, jobs, events, listeners
Scheduler:
- Monthly and daily commands for assessments/invoices/reminders/retries
- queue worker command scheduled every minute

Reference:
- app/Console/Kernel.php

Commands (registered):
- AutoGenerateAssessment
- AutoGenerateInvoice
- AutoGenerateDirectAssessment
- AutoGenerateDirectAssessmentInvoice
- FailedTasksRetry
- RemindOfUnpaidInvoice
- RemindToFileAnnualReturn
- RemindToFileAnnualProjection
- RemindToFilePayeAssessment
- RemindToFileDirectAssessment
- SetOverdueAssessment
- GenerateStateTin
- TestTaskScheduler

Jobs:
- SendPaymentNotifEmail
- SendScheduleQueueEmail
- DASendScheduleQueueEmail
- SendEmailsToNewCorporates
- SendEmailsToNewIndividuals
- IndividualBulkUploadJob
- SendSmsNotification

Events/listeners:
- LoginSuccess -> LoginListener
- AnnualReturnScheduleEvent -> AnnualReturnScheduleListener

Reference files:
- app/Console/Commands/
- app/Jobs/
- app/Events/
- app/Listeners/
- app/Providers/EventServiceProvider.php

## 12) Validation, policy, observer, and rule systems
Validation:
- Mix of FormRequest classes and inline controller validation.

Policies:
- Mapped in AuthServiceProvider for user/corporate/individual/assessment/etc.

Observers:
- Registered in AppServiceProvider for corporate/individual/user/employee/walletlog.

Rules:
- Custom rules in app/Rules (e.g., phone number behavior in validation stack).

Key files:
- app/Http/Requests/
- app/Providers/AuthServiceProvider.php
- app/Providers/AppServiceProvider.php
- app/Policies/
- app/Observers/
- app/Rules/

## 13) Known technical debt and risk hotspots (from code reading)
1. Route monolith
- routes/api.php is very large and mixes production, setup, and test-style endpoints.

2. Naming inconsistencies/typos
- Examples: AuthUitls, NewInvoiceServce, BuildingDepenciesController.
- This increases onboarding and search friction.

3. Repository pattern partially wired
- Interface + implementation exist for annual projection.
- RepositoryServiceProvider currently has no bindings.

4. HTTP code semantics
- Role middleware commonly returns HTTP 200 with status=false on authz failures.
- Some payment paths manage HTTP code manually and may be inconsistent.

5. Potential logic concerns to review
- Annual projection repo flow has rollback/commit behavior inside loops and mixed validation flow.
- Payment callback branch uses validRequest flag but current handler flow may not set it true before response.
- Public utility/test endpoints should be reviewed for environment gating.

Files to inspect first for risk validation:
- app/Http/Middleware/Role.php
- app/Repository/AnnualProjectionRepo.php
- app/Http/Controllers/PaymentController.php
- routes/api.php

## 14) Recommended learning sequence for you
1. Framework/runtime setup
- composer.json
- config/app.php
- app/Providers/*

2. Request and auth pipeline
- app/Http/Kernel.php
- app/Http/Middleware/Role.php
- app/Http/Controllers/Auth/AuthController.php

3. Revenue workflow core
- app/Http/Controllers/AssessmentController.php
- app/Http/Controllers/InvoiceController.php
- app/Http/Controllers/PaymentController.php

4. Domain-specific streams
- Read one stream at a time (WHT, stamp duty, LUC, capital gain, MDA)

5. Data model grounding
- app/Models/
- database/migrations/

6. Background processing and automation
- app/Console/Kernel.php
- app/Jobs/
- app/Events/ + app/Listeners/

7. Exhaustive component lookup
- docs/FIRST_PARTY_FILE_INDEX.md

## 15) Companion documents generated for completeness
- docs/NEW_ENGINEER_CODEBASE_GUIDE.md (this document)
- docs/FIRST_PARTY_FILE_INDEX.md (complete first-party file inventory)

If you want, the next iteration can include:
- a controller-to-route matrix (every endpoint grouped by controller)
- a model-to-migration mapping table
- a sequence diagram for login -> OTP -> token -> role gate -> invoice -> payment callback
