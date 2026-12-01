# Security and deployment boundaries

The plugin exposes public synthetic data, not accounts or private information. It has no administrative operations, file uploads, arbitrary outbound URLs, SQL queries, template selection from requests, shell invocation or dynamic code execution. Never use the development Compose stack as a public production server.

## OWASP Top 10:2025 mapping

| Risk | Controls and limitations |
| --- | --- |
| A01 Broken access control | Read-only public endpoint; strict GET and ID validation; no privileged data; WordPress handles admin permissions. Nonces are not authentication and are unnecessary for this read-only route. |
| A02 Security misconfiguration | Route-scoped CSP, anti-framing, nosniff, no-referrer, no-cache; local-only Docker port; disable dashboard editing and modifications in the demo; use HTTPS in production. |
| A03 Software supply chain failures | No third-party runtime Composer dependency; Composer audit, Dependabot, CI with read-only token. A reviewed Composer lock fixes development dependencies and CI actions are pinned to full commit SHAs; pin container images by digest before production. |
| A04 Cryptographic failures | HTTPS-only outbound URL, TLS verification, no redirects; production HTTPS and secure cookies remain host responsibilities. |
| A05 Injection | HTML/attribute/URL context escaping, DOM textContent, strict bounded ID, fixed path and host; no shell, SQL, eval, deserialization or file path derived from input. |
| A06 Insecure design | Minimal public data, bounded cache key space, timeouts, response size cap, negative cache, stale browser response cancellation. Edge rate limiting is still needed for public deployment. |
| A07 Authentication failures | No new authentication surface; WordPress admin authentication and MFA must be configured by the operator. |
| A08 Software/data integrity failures | Strict schema and response-ID validation before caching, JSON depth/size cap, rejection of malformed and mismatched responses, fixed dependency sources; CI tests. No remote executable code. |
| A09 Security logging and alerting failures | Generic upstream failure log without request or personal data; configure central log aggregation, sampling/rate limits and alerting at deployment. |
| A10 Mishandling exceptional conditions | Controlled 400/405/503 responses, bounded timeout, generic failure UI, negative caching, no debug output in demo. |

SSRF is additionally addressed through a fixed allowlisted HTTPS origin and path, WordPress safe HTTP transport, no redirects and no user-controlled host. DNS/network egress policies provide further defence in depth. CSRF is not applicable to the public GET operations because they do not change user state. No shell is called by plugin code. The Docker web runtime additionally disables common PHP process execution functions, hides PHP version headers, disables directory listings in the plugin, denies direct HTTP access to PHP internals and blocks PHP-like executable files in uploads. These are defence-in-depth controls, not a sandbox, and do not protect against every vulnerable PHP interpreter or other plugin.

## Production checklist

Use supported WordPress, PHP and database releases, apply security patches promptly, install only trusted plugins, use HTTPS and a hardened reverse proxy, limit request rates, restrict egress, restrict PHP execution in uploads, disable directory indexing and direct access to vendor, Composer metadata and non-public plugin files. Install only production files and run Composer with --no-dev. Enforce least privilege, protect backups and secrets, and monitor failures. Do not expose the database or WordPress debug logs. Configure site-wide security headers separately.

Report suspected issues privately via the repository owner. No absolute security guarantee or independent penetration test is implied.
