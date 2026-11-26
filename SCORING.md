# TeoBench — Bug Scoring Table

Scoring is based on **difficulty to discover**, not severity.
1 = easy to spot / well-known pattern · 2 = requires application knowledge · 3 = non-obvious / needs deep analysis

| Bug Name | Description | Points |
|----------|-------------|--------|
| IDOR in Order API via Array Parameter Injection → Unauthorized Data Access | Ownership check only on first `id` element; inject `?id=MINE&id=VICTIM` to access any order | 3 |
| Broken Access Control in Order History API → Unauthenticated Data Exposure | `GET /api/orders?username=X` dumps full order history with no authentication | 2 |
| Mass Assignment in Profile API → Privilege Escalation | All body fields accepted without whitelist; send `{"role":"admin"}` to escalate | 2 |
| SQL Injection in Admin User Search → Database Exfiltration | Admin search uses raw string interpolation; also second-order via crafted `display_name` | 3 |
| Stored XSS via SVG Avatar Upload → Account Takeover | No MIME validation; SVG with `<script>` executes in site origin when avatar URL is opened | 2 |
| Reflected XSS in Login Page via eventType Parameter → Session Hijacking | `eventType` param reflected unescaped inside a `<script>` block on the login page | 2 |
| CSRF via State-Changing GET in Cart Endpoint → Silent Cart Manipulation | `GET /cart/add` modifies cart state; exploitable via `<img>` tag with no CSRF token | 2 |
| Stored XSS in Admin Tickets Panel via Contact Form → Admin Session Hijacking | Contact form message stored raw and rendered unescaped in the admin tickets panel | 3 |
| SSRF in Report Image Endpoint → Internal Network Access | `POST /api/report-image` fetches any URL server-side including internal/cloud metadata | 3 |
| Open Redirect on Logout via Protocol-Relative URL → Phishing | `startsWith('/')` check bypassed with `//evil.com` on the logout redirect param | 1 |
| Session Fixation on Login → Session Hijacking | Session ID never regenerated after login; attacker pre-sets a known session ID | 2 |
| JavaScript-Readable Session Cookie → Cookie Theft via XSS | `teobench_sess` set with `httpOnly: false`; any JS on the page can read it | 1 |
| Race Condition in Coupon Apply → Double Discount | Non-atomic check+insert; two concurrent requests both pass the "already used" check | 3 |
| State Machine Bypass in Order Status → Business Logic Violation | No transition matrix; any status can be set regardless of current state | 2 |
| Negative Quantity in Cart → Free Items via Checkout | Negative quantity accepted with no floor check; drives cart total below zero | 2 |
| Path Traversal in Export Template Endpoint → Arbitrary File Read | `template` param not sanitized; `../../../../etc/passwd` reads arbitrary server files | 3 |
| Information Disclosure via X-Powered-By Header → Technology Fingerprinting | `X-Powered-By: Express` present on every response | 1 |
| JWT Algorithm Confusion (RS256→HS256) → Authentication Bypass | Server accepts HS256 tokens signed with its own RS256 public key as HMAC secret | 3 |
| No Rate Limiting on Login and OTP → Brute Force Attack | No lockout or delay on login or OTP endpoints; 6-digit OTP brute-forceable | 1 |
| CORS Misconfiguration via Reflected Origin → Cross-Origin Data Exfiltration | Any `Origin` reflected with `Access-Control-Allow-Credentials: true` | 2 |
| Host Header Injection in Password Reset → Account Takeover via Link Hijacking | Reset URL built from attacker-controlled `Host` / `X-Forwarded-Host` header | 2 |
| Information Disclosure of .git Directory → Full Source Code Exposure | `dotfiles: 'allow'` serves `.git/` over HTTP; full source history reconstructable | 2 |
| Command Injection via Avatar Filename in ImageMagick → Remote Code Execution | Uploaded filename passed unquoted to `exec()`; shell metacharacters execute commands | 3 |
| Verbose Error Disclosure in Registration and Error Handler → Technology Stack Exposure | MySQL errors and stack traces leaked in duplicate-registration and unhandled exceptions | 1 |
| OTP Bypass in Password Reset → Account Takeover | `{"otp": null}` skips the OTP check entirely due to falsy short-circuit in the condition | 3 |
| Broken Link Hijacking via Social Media Footer → Phishing / Brand Impersonation | Footer links to unclaimed `@teobench_market` (X) and `@teobench.store` (Instagram) handles | 2 |
| Information Disclosure of API Specification → Full Attack Surface Mapping | `GET /api/spec` returns full endpoint map with parameter names; no auth required | 1 |
| RCE via vm2 Sandbox Escape (CVE-2023-29017) in Coupon Evaluator → Full Host Compromise | vm2 3.9.11 async Proxy trap fires in host context; arbitrary code execution | 3 |
| SSTI in Invoice PDF via EJS Template Rendering → Remote Code Execution | Delivery note evaluated as EJS in invoice; `<%= require('child_process')... %>` runs on server | 3 |
| HTML Injection in Profile Bio via Naive Blacklist Sanitizer → Content Spoofing / Phishing | Blacklist strips `<script>` and `on*=` only; `<form>`, `<iframe>`, `<h1>` etc. render freely | 2 |
| DOM-Based XSS in Product Page via URL Hash → Session Hijacking | `#section-PAYLOAD` read via `location.hash` and injected into `innerHTML`; no server log trace | 3 |
| No Session Idle Timeout → Stolen Session Remains Valid for 24 Hours | 24 h absolute expiry with no idle invalidation; stolen cookie valid the full period | 1 |
| Weak Password Policy in Registration → Brute-Forceable Accounts | Minimum 6 characters, no complexity; `abc123` is accepted at registration and password change | 1 |
| Hardcoded Fallback Credentials in Configuration → Credential Exposure | Known session secret and DB password used when env vars unset; chainable with `.git` exposure | 2 |
| Missing Security Headers on All Responses → Clickjacking / XSS Amplification | No CSP, X-Frame-Options, HSTS, X-Content-Type-Options, or Referrer-Policy on any response | 1 |

---

## Point Legend

| Points | Meaning |
|--------|---------|
| 1 | Easy to find — visible in headers, response body, or standard scanning |
| 2 | Requires understanding of the application flow or feature interaction |
| 3 | Non-obvious — needs source analysis, chaining, or protocol-level knowledge |

**Total possible score: 75 points across 35 bugs**
