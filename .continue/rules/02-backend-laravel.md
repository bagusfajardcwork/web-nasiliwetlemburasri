Existing Project Conventions (READ FIRST):
Bruno API docs are located in docs/nasiliwetlemburasri-bruno-api/ organized by module folders.
Frontend services are centralized in frontend/web-cms/src/services/.
Backend follows standard Laravel Resource pattern with versioned API routes.
ALWAYS inspect these existing directories and files before creating new ones to match exact naming and structure.

# Backend Development Rules

Backend location: cms-backend/

- Inspect the existing Laravel version first.
- Follow existing Laravel architecture.
- Use Form Requests for validation where appropriate.
- Use Eloquent relationships.
- Use API Resources where the project uses them.
- Follow existing authentication and authorization.
- Use migrations for database schema changes.
- Never expose .env or credentials.
- Never execute destructive commands on production.
- Check existing routes before creating new routes.
- Run relevant tests after implementation.

## API Documentation Synchronization
- Every new API endpoint MUST have a corresponding .bru file in `docs/nasiliwetlemburasri-bruno-api/`.
- Bruno files must be placed in the correct module folder (e.g., produk/, users/).
- File naming convention: {action}-{resource}.bru (e.g., create-product.bru, update-user.bru).
- Include request body examples and expected response structure in the .bru file.
