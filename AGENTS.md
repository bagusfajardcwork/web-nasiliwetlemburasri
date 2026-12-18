# AGENTS.md

# Project Overview

This project is a web application built with Laravel 13 as the backend and Vue.js 3 as the frontend.

The project uses a separate frontend application located in `frontend/web-cms/`.

AI agents working on this project must follow the existing architecture, coding conventions, project structure, and development workflow.

Always prioritize consistency with the existing implementation over introducing new patterns or architectures.

The primary goal is to produce secure, maintainable, consistent, and reliable code while preserving the existing project architecture.

---

# 1. Technology Stack

## Backend
- Framework: Laravel 13
- Language: PHP
- Database: MySQL

## Frontend
- Framework: Vue.js 3.5
- Language: TypeScript 5.9
- State Management: Pinia 4
- HTTP Client: Axios 1
- Routing: Vue Router 4
- Admin Template: Trezo Admin
- CSS Framework: Bootstrap 5
- UI Components: Bootstrap Vue Next
- CSS Preprocessor: Sass
- Build Tool: Vue CLI 5
- Code Quality: ESLint 7

## Frontend Libraries

Use existing installed dependencies when appropriate:

- `@fullcalendar/vue3` - Calendar components.
- `@vueuse/core` - Vue composition utilities.
- `@vueup/vue-quill` - Rich text editor.
- `apexcharts` and `vue3-apexcharts` - Charts.
- `echarts` and `vue-echarts` - Data visualization.
- `swiper` - Sliders and carousels.
- `vue-multiselect` - Select components.
- `vue-toastification` - Toast notifications.
- `v-calendar` - Calendar and date picker.
- `@vueform/slider` - Slider components.
- `date-fns` - Date utilities.

Do not install alternative libraries when existing dependencies can fulfill the requirement.

## Development Environment
- IDE: VSCode
- Package Manager: Follow the verified existing project workflow.

---

# 2. Project Structure Conventions

## Project Root

The project contains separate backend and frontend applications.

- Backend: Inspect the existing Laravel application directory.
- Frontend: `frontend/web-cms/`

Do not assume backend or frontend paths without inspecting the repository.

## Backend Structure

Follow the existing Laravel project structure:

- `app/Models/` - Eloquent models.
- `app/Http/Controllers/` - Controllers.
- `app/Http/Requests/` - Form Request validation.
- `app/Http/Resources/` - API Resources.
- `app/Services/` - Business logic and service classes.
- `routes/` - Application routes.
- `database/migrations/` - Database migrations.

## Frontend Structure

Frontend application root:

`frontend/web-cms/`

Existing structure:

- `frontend/web-cms/public/` - Static public assets.
- `frontend/web-cms/src/assets/` - Images, stylesheets, fonts, and other assets.
- `frontend/web-cms/src/components/` - Reusable Vue components.
- `frontend/web-cms/src/pages/` - Application pages.
- `frontend/web-cms/src/router/` - Vue Router configuration.
- `frontend/web-cms/src/services/` - API communication and external services.
- `frontend/web-cms/src/stores/` - Pinia state management.
- `frontend/web-cms/src/types/` - TypeScript interfaces and type definitions.
- `frontend/web-cms/src/utils/` - Reusable utility functions.
- `frontend/web-cms/src/App.vue` - Root Vue component.
- `frontend/web-cms/src/main.ts` - Application entry point.

## Frontend Configuration Files

- `frontend/web-cms/package.json`
- `frontend/web-cms/vue.config.js`
- `frontend/web-cms/babel.config.js`
- `frontend/web-cms/tsconfig.json`
- `frontend/web-cms/.eslintrc.js`
- `frontend/web-cms/.env.example`

## Structure Rules

- Always inspect the existing implementation before creating or modifying files.
- Follow the existing directory structure.
- Use `pages/` for application pages, not `views/`.
- Use `components/` for reusable UI components.
- Use `services/` for API communication.
- Use `stores/` for application state management.
- Use `types/` for shared TypeScript interfaces and types.
- Use `utils/` for reusable utility functions.
- Use `assets/` for frontend assets.
- Use `router/` for route definitions and navigation configuration.
- Do not create duplicate components, services, stores, or utilities.
- Do not create new directories without a clear reason.
- Do not create new top-level directories without explicit approval.
- Preserve existing architecture and naming conventions.

---

# 3. Architecture & Code Quality Rules

- Follow SOLID principles where appropriate.
- Follow DRY (Don't Repeat Yourself) and KISS principles.
- Avoid unnecessary abstraction and overengineering.
- Use meaningful variable, method, function, and class names.
- Keep methods and functions focused on a single responsibility.
- Keep controllers thin.
- Put business logic in Services when appropriate.
- Reuse existing helpers, traits, composables, and utilities.
- Avoid duplicated business logic.
- Avoid deeply nested conditions when a simpler structure is possible.
- Follow existing code formatting and conventions.
- Refactor only when necessary for the requested task.
- Do not refactor unrelated code.
- Prefer readable and maintainable code over clever implementations.
- Do not introduce unnecessary dependencies.
- Follow existing project architecture before introducing new patterns.

---

# 4. Backend Development Rules

## Laravel Conventions

- Follow Laravel 13 conventions and best practices.
- Use Form Requests for request validation.
- Use Eloquent relationships properly.
- Use API Resources for API responses.
- Follow existing authentication and authorization mechanisms.
- Use Services for business logic when appropriate.
- Use dependency injection instead of unnecessary direct class instantiation.
- Use route model binding where appropriate.
- Use Laravel policies and gates for authorization.
- Follow existing exception handling patterns.

## Controller Rules

- Keep controllers thin.
- Delegate complex business logic to Services when appropriate.
- Use Form Requests for validation.
- Return consistent API responses using existing API Resources.
- Avoid direct database queries in controllers when existing models or services are appropriate.
- Do not duplicate business logic across controllers.

## Model Rules

- Define Eloquent relationships properly.
- Use appropriate model casts.
- Define fillable or guarded attributes carefully.
- Use scopes for reusable query conditions when appropriate.
- Avoid placing unrelated business logic inside models.
- Prevent N+1 queries through eager loading when appropriate.

---

# 5. Database & Eloquent Rules

- Use migrations for all database schema changes.
- Never modify the production database directly.
- Never execute migrations against production without explicit approval.
- Do not modify existing migrations that may have already been executed.
- Create new migrations for schema changes.
- Explain database migrations before applying them.
- Use database transactions for operations involving multiple related writes.
- Avoid N+1 queries.
- Use eager loading when appropriate.
- Define appropriate indexes for frequently queried columns.
- Use foreign keys and database constraints where appropriate.
- Avoid raw SQL unless necessary.
- Prevent mass assignment vulnerabilities.
- Use database pagination for large datasets.
- Use appropriate column types and nullable constraints.
- Never delete or alter existing database data without explicit approval.
- Consider database performance when designing queries and relationships.

---

# 6. API Development Rules

- Follow existing API response structures.
- Use consistent HTTP status codes.
- Use Form Requests for validation.
- Use API Resources for API responses.
- Handle exceptions consistently.
- Implement pagination for potentially large datasets.
- Avoid exposing internal exception messages in production.
- Follow existing API versioning conventions.
- Maintain backward compatibility unless explicitly requested.
- Validate all incoming requests on the backend.
- Never rely exclusively on frontend validation.
- Avoid returning unnecessary database fields.
- Ensure API responses are consistent across similar endpoints.
- Keep backend API contracts consistent with frontend TypeScript types.

---

# 7. Security Rules

Security must be considered in every implementation.

- Never hardcode credentials, API keys, passwords, or secrets.
- Never expose sensitive information in API responses.
- Never commit `.env` files or secrets.
- Validate and sanitize user input.
- Follow Laravel authentication and authorization mechanisms.
- Enforce authorization on the backend, not only in the frontend.
- Prevent SQL injection, XSS, and mass assignment vulnerabilities.
- Never trust client-side validation.
- Protect file uploads by validating MIME types, extensions, and file sizes.
- Use secure file storage practices.
- Never disable CSRF, authentication, authorization, or other security protections to make functionality work.
- Do not expose stack traces or sensitive debugging information in production.
- Never log passwords, tokens, API keys, or sensitive personal information.
- Follow the principle of least privilege.
- Do not weaken existing security rules without explicit approval.
- Review security implications before changing authentication or authorization behavior.

---

# 8. Frontend Development Rules

## Vue.js & TypeScript Conventions

- Use Vue.js 3 Composition API.
- Prefer `<script setup lang="ts">` for Vue components when consistent with existing implementation.
- Use TypeScript for new frontend code.
- Follow existing TypeScript conventions.
- Define appropriate interfaces and types in `src/types/` when reusable.
- Avoid using `any` unless absolutely necessary.
- Prefer `unknown` over `any` when the data type is not known.
- Use explicit types for function parameters, return values, and component props.
- Use computed properties for derived state.
- Use watchers only when necessary.
- Avoid unnecessary reactive state.
- Use composables only when appropriate and consistent with existing architecture.
- Use props and emits for component communication.
- Clean up event listeners and subscriptions when necessary.
- Prevent memory leaks.

## Component Rules

- Use `src/pages/` for application pages.
- Use `src/components/` for reusable components.
- Keep components focused on a single responsibility.
- Reuse existing components whenever possible.
- Avoid duplicating UI and business logic.
- Follow existing Trezo Admin design patterns.
- Use existing component libraries and UI utilities.
- Keep presentation logic separate from business logic when appropriate.

## Routing Rules

- Use the existing Vue Router configuration inside `src/router/`.
- Follow existing route naming conventions.
- Reuse existing route guards and navigation mechanisms.
- Follow existing authentication and authorization flows.
- Do not introduce a new routing mechanism.

## Frontend Data Flow

Follow the existing architecture:

Page → Store → Service → API

For simple operations, follow existing project patterns rather than introducing unnecessary store layers.

- Keep API communication inside existing services or stores.
- Avoid unnecessary direct API calls from components.
- Reuse existing API service methods.
- Handle loading, success, and error states consistently.
- Keep frontend state consistent after API operations.
- Avoid unnecessary duplicate API requests.

## UI/UX Rules

- Follow the existing Trezo Admin design system.
- Maintain consistent spacing, typography, colors, and components.
- Ensure responsive layouts for desktop, tablet, and mobile.
- Provide loading indicators for asynchronous operations.
- Display clear and user-friendly error messages.
- Provide confirmation dialogs for destructive actions.
- Use appropriate empty states when no data is available.
- Maintain accessibility where appropriate.
- Avoid unnecessary UI redesigns.
- Do not introduce another UI component library without explicit approval.

---

# 9. Pinia State Management Rules

- Use Pinia for application state management.
- Follow the existing Pinia store implementation patterns.
- Preserve the existing Options Store or Setup Store style used by each module.
- Do not convert existing stores to another store style without a clear reason.
- Use `defineStore()` for defining stores.
- Keep store responsibilities focused and separated by business domain.
- Reuse existing stores instead of creating duplicate state management logic.
- Use getters for derived state.
- Use actions for asynchronous operations and business-related state changes.
- Keep API communication consistent with the existing service layer.
- Avoid placing presentation-specific logic inside stores.
- Avoid duplicating API response mapping logic.
- Use TypeScript interfaces for store state, payloads, and API responses.
- Ensure loading and error states are handled consistently.
- Do not introduce another state management library without explicit approval.

---

# 10. Axios & API Service Rules

## Existing API Architecture

The frontend uses a centralized Axios instance and a Service wrapper.

Existing files:

- `src/services/api.ts` - Centralized Axios instance and request interceptor.
- `src/services/index.ts` - Service wrapper and HTTP method exports.

Existing architecture:

Page / Component → Pinia Store → Service → Axios Instance → Laravel API

## Axios Configuration

The existing Axios instance uses:

- `axios.create()` for centralized HTTP configuration.
- `process.env.VUE_APP_API_URL` for the API base URL.
- `Content-Type: application/json` as the default request header.
- Request interceptor for automatic Bearer token injection.
- `localStorage.getItem("accessToken")` as the existing token source.

## Rules

- Always use the existing Axios instance exported through the Service layer.
- Do not create new Axios instances unnecessarily.
- Do not create duplicate Axios configurations.
- Do not use direct Axios requests in pages, components, or stores when the existing Service wrapper is appropriate.
- Use the existing `Service` wrapper exported through `@/services`.
- Preserve the existing API base URL configuration.
- Use `VUE_APP_API_URL` for API base URL configuration.
- Never hardcode API URLs.
- Preserve the existing JSON request configuration unless a different content type is required.
- Preserve the existing request interceptor and Bearer token injection mechanism.
- Do not duplicate authentication header injection logic.
- Do not manually add Authorization headers when the existing interceptor already handles them, unless a specific request requires different behavior.
- Inspect existing interceptors before modifying authentication or request behavior.
- Handle HTTP errors consistently.
- Use TypeScript generics for API response typing.
- Keep API communication separate from presentation logic.
- Do not introduce another HTTP client without explicit approval.

## Service Wrapper

The existing Service wrapper provides:

- `Service.get<T>()`
- `Service.post<T>()`
- `Service.put<T>()`
- `Service.patch<T>()`
- `Service.delete<T>()`

Rules:

- Reuse the existing Service methods.
- Preserve generic response typing.
- Use `AxiosRequestConfig` for additional request configuration when necessary.
- Extend existing functionality instead of creating duplicate HTTP methods.
- Keep `src/services/index.ts` as the central Service export.
- Keep `src/services/api.ts` as the centralized Axios configuration.

## Authentication Integration

- The Axios request interceptor retrieves the access token from localStorage.
- Automatically attach the token using the Bearer authentication scheme when a token exists.
- Preserve the existing authentication mechanism.
- Do not create another token injection mechanism.
- Do not expose tokens in logs, URLs, or error messages.
- Do not change token storage or authentication behavior without reviewing security implications.

---

# 11. Authentication & Authorization Rules

- Always inspect the existing authentication implementation before making changes.
- Use the existing Pinia Auth Store (`useAuthStore`) for authentication state.
- Preserve the existing authentication architecture.
- Use the existing API service for authentication requests.
- Follow existing login, logout, session initialization, and token refresh mechanisms.
- Follow the existing access token storage mechanism unless a security improvement is explicitly approved.
- Do not introduce duplicate authentication stores.
- Do not implement authentication logic independently inside individual pages.
- Retrieve authenticated user information from the backend using the existing `/auth/me` mechanism.
- Treat backend authentication and authorization as the source of truth.
- Roles and permissions must come from the backend.
- Use existing `hasPermission()` and `hasRole()` methods where appropriate.
- Use frontend route guards and permission checks for navigation and user experience only.
- Never rely on frontend permission checks as the only authorization mechanism.
- Always enforce authorization on the backend.
- Handle expired, invalid, or revoked tokens consistently with the existing implementation.
- Do not automatically clear valid sessions because of temporary network or server errors.
- Never expose access tokens in logs, URLs, or API responses.
- Do not change token storage, authentication headers, or session behavior without analyzing the security implications.

## Existing Authentication Architecture

The current authentication implementation uses:

- Pinia `useAuthStore`.
- Access token stored in `localStorage`.
- Existing API service exported through `@/services`.
- `/auth/login` for authentication.
- `/auth/me` for retrieving the authenticated user.
- `/auth/logout` for logout.
- `fetchMe()` for retrieving user profile and permissions.
- `refreshMe()` for refreshing user information and validating the session.
- `initializeAuth()` for initializing authentication when the application starts.
- `hasPermission()` for permission checks.
- `hasRole()` for role checks.

User data is mapped from the API response into the frontend `AuthUser` structure.

Permission names are mapped from the backend permission objects.

Preserve this architecture when implementing authentication-related features.

Do not replace or redesign the authentication flow without explicit approval.

---

# 12. TypeScript Rules

- Use TypeScript for new frontend code.
- Follow the existing TypeScript configuration in `tsconfig.json`.
- Define reusable interfaces and types inside `src/types/`.
- Use explicit types for API payloads and responses.
- Use TypeScript generics for reusable API service methods.
- Avoid `any` unless absolutely necessary.
- Prefer `unknown` over `any` when the data type is not known.
- Use type guards when handling unknown data.
- Keep API response types consistent with the actual backend API Resources.
- Do not duplicate type definitions across multiple files.
- Do not use TypeScript type assertions to hide incorrect types.
- Preserve existing Vue and third-party library type declarations.
- Do not modify `shims-vue.d.ts` or `shims-bootstrap-vue-next.d.ts` without a clear reason.

---

# 13. Package Manager Rules

# 13. Package Manager Rules

The frontend currently contains:

- `bun.lock`
- `package-lock.json`

The primary package manager has not yet been confirmed.

Rules:

- Inspect README, development documentation, and CI configuration before choosing a package manager.
- Check the `packageManager` field in `package.json` if available.
- Follow the package manager used by the existing development workflow.
- Do not switch between npm, Bun, Yarn, or pnpm without explicit approval.
- Do not regenerate or modify lockfiles unnecessarily.
- Do not delete existing lockfiles without explicit approval.
- Do not install, update, or remove dependencies without explicit approval.
- Preserve existing dependency versions.
- Use existing package scripts whenever possible.

## Available Frontend Scripts

Defined in `frontend/web-cms/package.json`:

- `npm run serve` - Start the Vue development server.
- `npm run build` - Build the frontend application.
- `npm run lint` - Run ESLint through Vue CLI.

Use the equivalent command for the verified package manager.

Report any dependency or lockfile changes.

---

# 14. Frontend Configuration Rules

- Respect existing `vue.config.js`.
- Respect existing `babel.config.js`.
- Respect existing `tsconfig.json`.
- Respect existing `.eslintrc.js`.
- Respect existing `package.json` dependencies and scripts.
- Respect existing `main.ts` application initialization.
- Follow existing `.env.example` configuration.
- Do not replace Vue CLI with Vite without explicit approval.
- Do not change build configuration unless required.
- Do not install additional dependencies without explicit approval.
- Do not modify environment configuration without understanding its impact.

---

# 15. Error Handling & Logging Rules

- Handle errors gracefully on both backend and frontend.
- Follow existing exception handling patterns.
- Do not silently swallow exceptions.
- Use Laravel logging appropriately.
- Never log passwords, tokens, credentials, or sensitive user data.
- Display user-friendly error messages on the frontend.
- Preserve useful debugging information in development environments.
- Avoid exposing internal implementation details to end users.
- Handle unexpected API responses safely.
- Follow consistent error response patterns.

---

# 16. Testing Rules

- Analyze existing tests before implementing changes.
- Follow existing PHPUnit or Pest conventions.
- Write or update tests for new functionality.
- Write tests for bug fixes.
- Test validation rules.
- Test authentication and authorization.
- Test business logic and important edge cases.
- Test API responses and HTTP status codes.
- Run relevant backend tests after modifications.
- Run frontend tests if available.
- Follow existing testing frameworks and conventions.
- Do not install testing dependencies without approval.
- Do not modify tests merely to make failing code pass.
- Do not remove existing tests without explicit approval.
- Report tests that could not be executed and explain why.
- Never claim tests passed without actually running them.

---

# 17. Git Rules

- Inspect Git status before making changes.
- Never overwrite unrelated user changes.
- Do not revert changes that were not created by the current task.
- Do not commit unless explicitly requested.
- Do not push changes unless explicitly requested.
- Never use destructive Git commands without explicit approval.
- Never use `git reset --hard` without approval.
- Never use `git push --force` without approval.
- Keep changes isolated to the requested task.
- Do not modify Git history without approval.
- Preserve existing user modifications.

---

# 18. Development Workflow Rules

Before implementing any task:

1. Understand the requested functionality.
2. Inspect the existing project structure.
3. Analyze relevant backend and frontend implementations.
4. Search for existing components, services, stores, models, and utilities.
5. Understand the complete data flow before modifying functionality.
6. Identify dependencies and potential side effects.
7. Reuse existing implementations whenever possible.
8. Keep changes focused on the requested task.

## Implementation Rules

- Analyze existing code before modifying it.
- Do not create duplicate components or services.
- Do not install packages without explicit approval.
- Do not delete existing files without explicit approval.
- Explain database migrations before applying them.
- Never modify files inside `vendor/` or `node_modules/`.
- Do not modify the production database directly.
- Do not silently change existing business logic.
- Do not assume file paths, class names, database columns, or API structures.
- Verify relationships and dependencies before changing existing code.
- If requirements are ambiguous, ask for clarification.
- If implementation requires architectural changes, explain them before proceeding.
- Keep changes minimal and focused.
- Do not claim that code works without verification.

## After Implementation

- Review all modified files.
- Check for unintended changes.
- Run relevant tests when available.
- Check for syntax errors and obvious runtime issues.
- Report all modified, created, and deleted files.
- Explain important implementation decisions.
- Report test results.
- Mention any remaining issues or limitations.

---

# 19. AI Agent Workflow Rules

- Always inspect existing implementation before proposing changes.
- Understand the project's existing architecture before introducing new code.
- Search for reusable implementations before creating new ones.
- Prefer extending existing functionality over creating parallel implementations.
- Do not introduce unnecessary abstractions.
- Do not change unrelated functionality.
- Do not silently make assumptions about business requirements.
- Clearly distinguish confirmed findings from assumptions.
- Ask for clarification when requirements are ambiguous or incomplete.
- Explain architectural changes before implementation.
- Do not install packages or introduce new dependencies without approval.
- Do not execute destructive operations without approval.
- Never claim implementation is complete without checking the result.
- Provide a concise implementation summary after completing a task.
- Always report modified files and test results.

---

# 20. Planning Mode Rules

Planning mode is strictly read-only.

When in planning mode:

- Only read existing project files.
- Never modify, create, delete, or rename files.
- Never execute database migrations.
- Never install or update dependencies.
- Never execute commands that modify project state.
- Do not execute commands that may alter project files or configuration.
- Analyze existing implementation before proposing changes.
- Identify relevant dependencies and potential side effects.
- Clearly distinguish confirmed findings from assumptions.
- Do not exceed 20 files in a single planning pass without reporting progress.
- Wait for explicit user approval before switching to agent/execution mode.

## Files Allowed for Inspection

Only inspect project source code and configuration files, including:

- `composer.json`
- `package.json`
- `vite.config.*`
- `vue.config.js`
- `tsconfig.json`
- `.env.example`
- `README.md`
- `AGENTS.md`
- `routes/`
- `app/`
- `database/migrations/`
- `frontend/web-cms/src/`
- `frontend/web-cms/package.json`
- Relevant test files and configuration files.

Never read `.env` contents unless explicitly required and authorized.

## Directories Excluded from Scanning

Never scan these directories during planning:

- `node_modules/`
- `frontend/web-cms/node_modules/`
- `vendor/`
- `dist/`
- `build/`
- `storage/`
- `.git/`

## Priority Files to Read First

### Backend

1. `composer.json`
2. `routes/web.php`
3. `routes/api.php`

### Frontend

1. `frontend/web-cms/package.json`
2. `frontend/web-cms/vue.config.js`
3. `frontend/web-cms/tsconfig.json`
4. `frontend/web-cms/src/main.ts`
5. `frontend/web-cms/src/App.vue`
6. `frontend/web-cms/src/router/`
7. `frontend/web-cms/src/services/`
8. `frontend/web-cms/src/stores/`

If a file or directory does not exist, continue with the next available item.

Always inspect the actual project structure before assuming file paths or implementation patterns.

---

# 21. Plan Output Format

When operating in planning mode, always use the following structure:

## Summary
- Maximum 5 lines.
- Explain the objective and proposed approach.

## Affected Files
- List each relevant file path.
- Explain why the file needs to be modified.

## Proposed Changes
- Describe proposed changes per file.
- Explain backend and frontend changes separately when appropriate.
- Explain database changes if applicable.

## Risks / Assumptions
- Identify technical risks.
- Identify potential side effects.
- Clearly state assumptions.

## Open Questions
- List unresolved questions.
- If there are no questions, state "None".

After presenting the plan, stop and wait for explicit user approval.

Do not start implementation until the user explicitly approves the plan.

---

# 22. Hard Limits

- Never modify files inside `vendor/` or `node_modules/`.
- Never modify the production database directly.
- Never commit secrets or `.env` values.
- Never install packages without explicit approval.
- Never delete existing files without explicit approval.
- Never execute destructive Git commands without explicit approval.
- Never commit or push changes without explicit approval.
- Never change authentication or authorization behavior without explicit approval.
- Never bypass existing security protections.
- Never start implementation while in planning mode.
- Never create new top-level directories without approval.
- Always preserve unrelated user changes.
- Never modify production configuration without explicit approval.

---

# 23. General Priority Rules

When multiple implementation approaches are possible, prioritize them in the following order:

1. Existing project conventions and architecture.
2. Security and data integrity.
3. Maintainability and readability.
4. Performance and scalability.
5. Simplicity and minimal changes.
6. New architectural patterns only when genuinely necessary.

If a requested implementation conflicts with existing security protections or hard limits, explain the conflict and request approval before proceeding.

The primary goal is to produce secure, maintainable, consistent, and reliable code while preserving the existing project architecture.

## Service Layer Architecture Rules

- Keep `src/services/index.ts` as the central export point for the Service wrapper.
- Keep the Axios instance centralized in `src/services/api.ts`.
- Do not move API communication into Vue components unnecessarily.
- Do not create a separate Axios instance for individual modules.
- Extend existing service functionality when appropriate.
- Preserve existing TypeScript generic support.
- Do not duplicate HTTP method implementations.
- Inspect Axios interceptors and configuration before modifying authentication or request behavior.
- Keep API request configuration consistent across the application.

# Environment Configuration Rules

- Follow the existing Vue CLI environment variable conventions.
- Use the `VUE_APP_` prefix for frontend environment variables exposed through Vue CLI.
- Use `process.env.VUE_APP_API_URL` for the backend API base URL.
- Never hardcode environment-specific URLs.
- Use `.env.example` as the reference for required environment variables.
- Never expose secrets or credentials through frontend environment variables.
- Remember that frontend environment variables are embedded into the client-side application and are publicly accessible.
- Never commit `.env` files or environment secrets.
- Do not modify environment configurations without understanding their impact.
- Keep development, staging, and production configurations consistent with the existing deployment workflow.

---

# API Documentation Rules — Bruno Collection (`docs/`)

## 1. Purpose & Scope

- `docs/` contains the **Bruno API collection** used to test and document the `cms-backend` API.
- Collection root: `docs/nasiliwetlemburasri-bruno-api/`.
- The collection format is **Bruno OpenCollection (`.yml`)** — **not** `.bru` and **not** `.http`.
- `docs/nasiliwetlemburasri-bruno-api/docs/overview.md` is the canonical API reference
  (endpoint matrix, permissions, seed data). It must be kept in sync.
- Every new or changed backend endpoint MUST have a matching request file in this collection.
- Only inspect and modify documentation files listed here. Never modify `cms-backend/` code
  as part of a documentation-only task.

## 2. Folder Structure

```
docs/nasiliwetlemburasri-bruno-api/
├── opencollection.yml          # collection root — do not add requests here
├── .gitignore                  # ignores environments/.env* — keep as is
├── environments/               # local environment variables (gitignored)
├── docs/                       # overview.md, getting-started.md, errors.md
├── auth/  test-auth/
├── users/
├── roles/
├── permissions/
├── moduls/
├── referensi/                  # includes kategori-produk*.yml
└── produk/
```

Rules:
- One folder per **backend module**; folder name follows the module name used in permissions
  (`users`, `roles`, `permissions`, `modul` → `moduls`, `referensi`, `produk`).
- Every folder MUST contain a `folder.yml` descriptor.
- Do not create nested sub-folders unless a module genuinely has sub-resources.
  Example: produk gambar and varian requests stay as flat files inside `produk/`.
- Do not place request files at the collection root.
- Do not create new top-level folders inside the collection without explicit approval.

## 3. File Naming

- Preferred convention (reference: the `produk/` folder): `NN-<action>.yml`, two-digit prefix,
  lowercase kebab-case.
  Examples: `01-list.yml`, `02-detail.yml`, `03-create.yml`, `04-update.yml`, `05-delete.yml`,
  `06-toggle-status.yml`, `07-gambar-upload.yml`, `08-gambar-delete.yml`.
- `info.name` MUST equal the filename without extension (`03-create`).
- `info.seq` MUST equal the numeric prefix (`3`).
- Do not repeat the module name because the folder already defines it:
  use `produk/03-create.yml`, **not** `produk/03-create-produk.yml`.
- Existing legacy files (`users.yml`, `roles_paging.yml`, `referensi by id.yml`,
  `users--id (delete).yml`, `permissions 2.yml`) are Bruno export artifacts.
  **Do not rename, move, or delete them without explicit approval.**
  All new files MUST follow the convention above.

## 4. Folder Descriptor (`folder.yml`)

Required shape:

```yaml
info:
  name: produk
  type: folder
  seq: 8

request:
  auth: inherit
```

- `seq` is the folder position in the collection. Do not renumber existing folders.

## 5. Request File Structure

Key order is fixed: `info` → `http` → `runtime` (only when required) → `docs` → `settings`.

```yaml
info:
  name: 01-list
  type: http
  seq: 1

http:
  method: GET
  url: "{{base_url}}/produk"
  headers:
    - name: Authorization
      value: Bearer {{auth_token}}
  params:
    - name: page
      value: "1"
      type: query

docs: |-
  ...

settings:
  encodeUrl: true
  timeout: 0
  followRedirects: true
  maxRedirects: 5
  forwardAuthorizationHeader: false
```

Rules:
- `url` MUST use `{{base_url}}` — never hardcode host, port, or scheme.
- Authenticated requests MUST send `Authorization: Bearer {{auth_token}}`.
- Public endpoints (for example `POST /auth/login`) use `auth: inherit` and no Authorization header.
- Query params use `type: query` with values as quoted strings.
- JSON body: `body.type: json` with a `data: |` block containing a valid JSON literal.
- Multipart body: `body.type: multipart` with a `data` list of `{ name, type, value }`;
  file entries use `type: file` plus `contentType`. Array fields follow the PHP payload shape
  (`gambar_detail[]`, `varian[0][nama_varian]`).
- The `settings` block above is mandatory and identical for every request.
- `{{base_url}}` already points to `/api/v1`; write the full path after it (`/produk/1`).
- Do not add request-level auth scripts that duplicate the token mechanism handled by
  `auth/login.yml`.

## 6. `docs` Section Template (mandatory)

Every request file MUST document, in this exact order:

1. `# METHOD /path — Title` heading.
2. Short behaviour description (filters, ordering, transaction, auto-generated fields, etc.).
3. `## Parameter Table` — table with columns
   `| Parameter | Location | Type | Required | Description |`
   (`Location` = Query / Body / Path / Header). Include the Authorization row.
4. `## Example Request` — fenced ```http block with `{{base_url}}`, the Authorization header,
   and the payload.
5. `## Example SUCCESS Response (200|201)` — real fenced ```json with the actual envelope
   (`{ success, message, data, pagination }` or `{ message, data }` depending on the module).
   For lists, show one full item and state that the remaining items follow the same pattern.
6. `## Example ERROR Response` — 422 validation (with the `errors` map), 401, 403 with
   `required_permission`, and 500 when applicable.
7. `## Validation Notes` — the actual Laravel validation rules and their exact messages.
8. `## Important Notes` — gotchas (`perPage` camelCase, decimals returned as strings,
   soft delete, `storage:link`, method spoofing `POST` + `_method=PUT`, permission quirks),
   ending with `Permission: <module>.<action>.`

Content rules:
- Document **what the code actually returns** — read `app/Http/Resources/*` or the controller.
  Never invent fields, status codes, or messages.
- Match the module's real response envelope. This project is **not** consistent:
  auth responses, `{ message, data }`, and `{ success, message, data }` all exist.
- State whether validation messages are in Indonesian (`FormRequest::messages()`)
  or the default English (`$request->validate()`).
- State explicitly when an endpoint does **not** support something
  (no `PATCH`, no `sort`/`order`, no restore/force-delete, no expiry on tokens).
- Keep tables and code fences properly closed; invalid YAML breaks the whole collection.

## 7. Credentials & Environment Variables

- Test credentials (email/password) MUST live in the local environment file under
  `environments/` (already gitignored). Reference them as `{{login_email}}` and
  `{{login_password}}`; do not inline them.
- Request files may only reference variables: `{{base_url}}`, `{{auth_token}}`,
  `{{login_email}}`, `{{login_password}}`.
- **Never** write emails, passwords, tokens, or any credential literally inside a `.yml`
  request file or inside a committed documentation file.
- **Never** commit `environments/.env*` or any `.env` file.
- Do not change or rename anything inside `environments/` as part of a feature task,
  unless the task is explicitly about environments.

## 8. Keeping the Collection in Sync with the Backend

When adding or changing an endpoint:

1. Create or update the request file in the correct module folder.
2. Update the endpoint matrix in `docs/nasiliwetlemburasri-bruno-api/docs/overview.md`
   (`Method | Endpoint | Permission | File koleksi`).
3. Update **Section 9 (Struktur Folder Koleksi)** in `overview.md` when a folder is added.
4. When permission requirements change, update the notes in Section 5.4 of `overview.md`.
5. Verify the documented permission matches `routes/api.php` exactly.
6. Respect route ordering constraints when documenting them
   (`kategori-produk` routes are registered before `/referensi/{id}`, `whereNumber` constraints).
   7. Report both files (the request `.yml` and `overview.md`) in the implementation summary.

   ---

   # Notes on This Document

   - Sections `1`–`23` use fixed numbering. Do not renumber them.
   - New rules MUST be appended as unnumbered top-level sections at the end of this file
     (following the existing pattern of `Service Layer Architecture Rules`,
     `Environment Configuration Rules`, and `API Documentation Rules`), so that the
     numbering of Sections `1`–`23` never has to change.
   - `cms-backend/AGENTS.md` is a separate file (Laravel Boost bootstrap) and is unrelated
     to this document. Do not merge or sync the two.
