# Release Notes for Nodecode AI

All notable changes to this plugin follow [Semantic Versioning](https://semver.org/) and the Craft Plugin Store changelog format.

## 1.0.0 - 2026-12-07

### Added

- Initial Craft CMS 5 release integrating the Nodecode Cyber v1 and Decide v1 Zero Data Retention AI API.
- Control Panel settings with environment variable support (`$NODECODE_API_KEY`), HTTPS validation, model selection, timeout, token limit, and retry controls.
- `ClientService` (`Plugin::getInstance()->client`) exposing `chat()`, `complete()`, `decide()`, `summarize()`, `generateMetaDescription()`, `models()`, and `testConnection()` over Craft's Guzzle client with automatic retry on HTTP 429/502/503/504 and API key redaction.
- Twig variable (`craft.nodecode`) for template helpers (`isConfigured`, `defaultModel`, `models`, `complete`, `summarize`, `generateMetaDescription`, `decide`).
- Control Panel utility (`Utilities -> Nodecode AI`) with admin-only live connection diagnostics.
- Craft CLI commands (`php craft nodecode/default/check`, `models`, `chat`, `decide`).
