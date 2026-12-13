# Security & Development Workflow Rules

## Security
- Never expose credentials, API keys, passwords, or tokens.
- Never commit secrets or real credentials to source control.
- Validate authorization on the backend, not only in frontend routes or components.
- Verify account active status for authenticated requests.
- Follow existing Laravel Sanctum authentication patterns.
- Review permission requirements before modifying protected endpoints.
- Never execute destructive database operations without explicit approval.

## Development Workflow
- Analyze existing implementations before creating new features.
- Reuse existing components, services, models, and conventions.
- Avoid unnecessary architectural changes.
- Do not install packages without explicit approval.
- Do not delete existing files without explicit approval.
- Explain the purpose and impact of proposed changes.
- Keep changes focused and avoid unrelated refactoring.

## Testing & Verification
- Verify existing behavior before making changes.
- Run relevant backend tests after modifications.
- Run frontend lint and build checks when appropriate.
- Verify API integration and authorization behavior.
- Report tests that could not be executed.
- Never claim a feature works without appropriate verification.

## Agent Execution
- In Plan Mode, analyze and propose changes only.
- In Agent Mode, implement only the approved scope.
- Ask before executing destructive commands.
- Summarize modified files and explain each change.
- Report remaining issues and potential regressions.