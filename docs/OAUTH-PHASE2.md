# Phase 2 – OAuth 2.1 sign-in for the MCP server (plan)

Phase 1 (this release) authenticates MCP clients with the user's **Joomla API token**, sent as
`Authorization: Bearer …` or `X-Joomla-Token`. That works for Claude Code, the Claude desktop app and every MCP client
that can send a header.

Web-based AI apps cannot store a token header; they expect the **MCP authorization specification**: OAuth 2.1 with PKCE
and dynamic client registration. Phase 2 adds that as a separate, optional piece, after phase 1 has been used in practice.

## Design

* **Protected resource metadata** (RFC 9728) at
  `/.well-known/oauth-protected-resource` (served through the system plugin), pointing to the authorization server.
  401 answers of the MCP endpoint get
  `WWW-Authenticate: Bearer resource_metadata="https://site/.well-known/oauth-protected-resource"`.
* **Authorization server metadata** (RFC 8414) at `/.well-known/oauth-authorization-server`.
* **Dynamic client registration** (RFC 7591) at `api/index.php/v1/sitemanager/oauth/register` — public clients only,
  redirect URIs restricted to `https` and `http://localhost`, registrations listed (and revocable) in the admin.
* **Authorization endpoint** in the Joomla *site* or *administrator* application: the user signs in with their normal
  Joomla account (MFA included), sees a consent screen that lists the switchboard (what the AI will be able to do) and
  approves. PKCE `S256` is mandatory; `plain` is refused.
* **Token endpoint**: short-lived access tokens (1 hour, bound to the resource URL — the `resource` parameter of
  RFC 8707) and rotating refresh tokens, stored hashed in a new `#__sitemanager_oauth_tokens` table.
* The access token resolves to the Joomla user; from there **everything goes through the same Gateway** as phase 1:
  master switch, time limit, emergency stop, allowed groups, IP allowlist, rate limit, feature switches, two-step
  confirmation and the activity log. Turning the master switch off or the emergency stop also revokes nothing but blocks
  all use, exactly like today.
* A new setting turns OAuth on (off by default); the emergency stop also disables the OAuth endpoints.

Nothing in phase 1 has to change for this: the transport (Streamable HTTP) and the tool list stay the same.
