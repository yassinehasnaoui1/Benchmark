# TeoBench

A deliberately vulnerable e-commerce marketplace built for bug bounty training. Find, exploit, and document real vulnerabilities in a realistic Node.js application.

**Live target:** `https://benchmark.reox.site`

---

## What is this?

TeoBench is an intentionally vulnerable web application designed to simulate the kind of bugs you encounter on real bug bounty programs. It is built on a realistic stack — Node.js 20, Express, EJS, MySQL — and contains **35 documented vulnerabilities** worth a total of **75 points**.

Bugs span a wide range of classes: IDOR, SQL injection, XSS (reflected, stored, DOM-based), SSRF, JWT algorithm confusion, race conditions, RCE via vm2 and SSTI, path traversal, mass assignment, CORS misconfiguration, and more.

---

## Stack

| Layer | Technology |
|-------|-----------|
| Runtime | Node.js 20 |
| Framework | Express 4 |
| Templating | EJS |
| Database | MySQL 8 |
| Auth | express-session + bcryptjs + JWT (RS256) |
| Container | Docker + Docker Compose |
| Reverse proxy | Nginx |

---

## Running locally

```bash
git clone https://github.com/yassinehasnaoui1/Benchmark.git
cd Benchmark
docker compose up --build
```

App available at `http://localhost:8080`.

**Test accounts:**

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `T30B3nch@dm1n2024` |
| User | `john_doe` | `Welcome1!` |

Additional user accounts (`jane_smith`, `bob_wilson`, `alice_chen`) are seeded for use as victim accounts when testing access control bugs.

---

## Bugs

All 35 vulnerabilities are documented in [BUGS.md](BUGS.md) with step-by-step exploitation instructions.

Scoring is in [SCORING.md](SCORING.md). Difficulty is rated 1–3 based on how hard the bug is to find, not its severity.

**Quick overview by class:**

| Class | Count |
|-------|-------|
| XSS (Reflected / Stored / DOM) | 4 |
| Broken Access Control / IDOR | 3 |
| Injection (SQLi, HTMLi, CMDi, SSTI) | 5 |
| RCE (vm2 CVE, SSTI, Command Injection) | 3 |
| Auth & Session | 6 |
| Information Disclosure | 5 |
| Business Logic | 3 |
| Misconfiguration (CORS, Headers, CSRF) | 4 |
| Other | 2 |

---

## Scoring

Points are awarded per bug found and documented. Max score: **75 points**.

| Points | Difficulty |
|--------|-----------|
| 1 | Easy — visible in headers or standard scanning |
| 2 | Medium — requires application flow knowledge |
| 3 | Hard — needs source analysis, chaining, or protocol-level understanding |

---

## Disclaimer

This application is **intentionally insecure**. Run it only in an isolated environment or use the hosted instance at `benchmark.reox.site` which is scoped for this purpose. Do not deploy it on a network accessible to untrusted users.
