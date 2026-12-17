# Publish log — Whats360

Newest block first. Each block records what was published, where, on which account, at which version, and every link that proves it. The secrets index names where each secret lives; it never contains a value.

## 2026-12-16 · IFTTT · whats360-api · v1.0.0 (submitted for review)

- **Platform:** IFTTT (Service API, protocol v1)
- **Account:** IFTTT developer account that owns the `whats360` service; GitHub org `whats360-api`
- **Version:** v1.0.0 — commit [`0e60fed`](https://github.com/whats360-api/whats360-ifttt-service/commit/0e60fed)
- **Status:** submitted for review. Publish page reads "Your service is currently being reviewed. Stay tuned for updates!"
- **Service:** `whats360` — trigger `new_message`, query `connected_devices`, action `send_message`

### Links

| What | Where |
|---|---|
| Service (live API host) | https://w360oct.alwaysdata.net/ifttt-staging |
| Live documentation served by the service | https://w360oct.alwaysdata.net/ifttt-staging/docs |
| Health check | https://w360oct.alwaysdata.net/ifttt-staging/health |
| Endpoint tests (IFTTT) | https://ifttt.ai/services/whats360/api/endpoint_tests |
| Authentication test (IFTTT) | https://ifttt.ai/services/whats360/api/authentication_test |
| Review page (IFTTT) | https://ifttt.ai/services/whats360/publish/review |
| Repository | https://github.com/whats360-api/whats360-ifttt-service |
| Service definition (scrubbed JSON) | https://github.com/whats360-api/whats360-ifttt-service/blob/main/service-definition.json |
| Docs — Arabic | https://github.com/whats360-api/whats360-ifttt-service/tree/main/docs/ar |
| Docs — English | https://github.com/whats360-api/whats360-ifttt-service/tree/main/docs/en |

### Test results at publication

| Test | Result |
|---|---|
| IFTTT endpoint tests | 186/186 assertions passing, "Success! All endpoint tests passed." |
| IFTTT authentication test | "Authentication tests successful." (authorization code, access token, user information) |
| IFTTT progress checklist | Passing, no unmet item |
| Local acceptance suite | 56/56 passing |

### Platform notes

- **Applet logo (platform limit).** IFTTT's Branding tab accepts only an uploaded file; there is no URL field, so the platform cannot read the icon from a repository. The asset itself lives in the repo at `assets/whats360-applet-logo.svg` (620x620, 1:1, white only, which is IFTTT's stated requirement), and the icon IFTTT actually serves for the service is https://assets.ifttt.com/images/channels/1749863646/icons/monochrome_large.webp. Changing the icon means uploading the repo asset again on that tab.

### Secrets index (paths only, no values)

| Secret | Where it lives |
|---|---|
| OAuth client secret | service `config.php`, key `client_secret`, on the server only; never in the repo |
| IFTTT service key | service `config.php`, key `service_key`, on the server only |
| Per-user Whats360 API token | table `ifttt_accounts`, column `api_token`, AES-256-GCM encrypted with `enc_key` |
| Session identity | PHP session holds `account_id`, `instance_id`, `name` only — never the token |
| Demo account credentials | IFTTT service settings (Authentication tab), not in the repo |
| Vault items used | alwaysdata account, IFTTT OAuth client secret, Whats360 API token (whats360user), GitHub whats360-api token |
