# AURI — Mobile-Responsive Dating Web Platform (System Analysis, Design & Prototype)

A full-stack academic prototype and Systems Analysis & Design project for **AURI**, a browser-based, mobile-responsive dating platform designed to address scam/fake-profile friction through phone OTP onboarding, optional ID verification, geospatial & interest-weighted matching, and a **Trust & Safety Admin Control Center**.

Built for **2104209 Computer and Information Technology in Industrial Engineering** (`Mar 2026 – May 2026`, Chulalongkorn University, 6-member team).

**Tech Stack:** `PHP 8 (PDO)` · `MySQL (InnoDB)` · `HTML5` · `CSS3` · `Vanilla JavaScript` · `Figma` · `Systems Analysis (CJM, Service Blueprint, DFD, ERD)`

---

## UI & Systems Design Showcase

*Screenshots below are captured from the course prototype and UX/Systems design deliverables (with synthetic demo accounts).*

<p align="center">
  <img src="docs/images/ui_landing_pdf.png" width="23%" alt="AURI Landing Screen" />
  <img src="docs/images/ui_discover_pdf.png" width="23%" alt="Discover Swipe Feed with Match Score" />
  <img src="docs/images/ui_likes_upsell.png" width="23%" alt="Who Liked You Premium Upsell" />
  <img src="docs/images/ui_match_countdown.png" width="23%" alt="Mutual Match 24-Hour Countdown Modal" />
</p>

<p align="center">
  <em>Left to right: Mobile Landing Page · Discover Feed (Haversine distance &amp; weighted match score badge) · Premium Upsell · 24-Hour Match Countdown</em>
</p>

### Trust & Safety Moderation Dashboard (`public/admin.php`)
<p align="center">
  <img src="docs/images/admin_dashboard_pdf.png" width="88%" alt="AURI Admin Trust and Safety Dashboard" />
</p>

*(Note: The initial prototype UI shown above was hardened in [public/admin.php](public/admin.php) with `.env`-backed admin authentication, login rate limiting, CSRF tokens, and full report reason/detail columns.)*

### Customer Journey Map & Service Blueprint (`2104209` Systems Analysis)
<p align="center">
  <img src="docs/images/customer_journey_map.png" width="88%" alt="AURI 5-Stage Customer Journey Map" />
</p>
<p align="center">
  <img src="docs/images/service_blueprint.png" width="88%" alt="AURI Service Blueprint" />
</p>

---

## Project Scope & Individual Ownership

To keep attribution transparent for engineering and product reviews:

- **My Individual Ownership (Jarunwat Multakan):**
  - **System Architecture & Analysis:** Customer Journey Map (5 stages), Service Blueprint (Frontstage/Backstage/Support & KPIs), Data Flow Diagram (DFD Level 0), and relational database ERD design.
  - **Backend & Database (`PHP` / `MySQL`):** Normalized relational schema (`sql/schema.sql`), REST-style JSON API endpoints (`public/api/`), geospatial Haversine distance filtering, and weighted multi-factor candidate scoring in SQL.
  - **Trust & Safety Admin Dashboard (`public/admin.php`):** Pending user report moderation queue and transactional Ban/Unban workflows.
  - **UI Design & Frontend (`Figma` / `HTML` / `CSS` / `JS`):** Mobile-first web prototype covering 7-step onboarding, card swiping, likes/premium flow, real-time polling chat, and safety settings.
- **Team Evaluation (`6-member team`):**
  - Teammates conducted the **15-participant Usability Testing** sessions across 5 core tasks using Task Success Rate, Time on Task, and the **Smith (1996) Lostness Metric**.

---

## System Architecture & Core Features

```mermaid
flowchart LR
    U["Mobile Web Client<br/>(public/index.php + app.js)"] -->|"JSON / FormData API"| API["PHP PDO API Layer<br/>(public/api/*.php)"]
    A["Trust & Safety Admin<br/>(public/admin.php)"] -->|"Session + CSRF Protected"| DB[("MySQL 8 / InnoDB<br/>8 Normalized Tables")]
    API -->|"Prepared Statements"| DB
    API -->|"Validated Image Uploads"| FS["public/uploads/chat/"]
```

### Implemented Functional Modules
1. **Phone Onboarding & 7-Step Profile Setup:** Server-issued local Demo OTP verification (`api/request_otp.php`), optional ID card preview step, DOB/gender selection, multi-photo gallery (`2–6` photos), bio/job/education, interest pills (`3–5` tags), discovery preferences, and relationship intent.
2. **Geospatial Discovery & Weighted Match Scoring (`public/api/discover.php`):**
   - Excludes banned accounts, mutual blocks, and previously swiped profiles.
   - Filters by normalized gender preference (`Men`/`Women`/`Everyone`), max age, and Haversine radius (`km`).
   - Ranks candidates using a transparent multi-factor SQL scoring heuristic:

   | Signal | Weight / Rule | Rationale |
   | :--- | :---: | :--- |
   | Premium Membership (`is_premium`) | `+500` | Priority visibility perk for Premium tier (`฿399/month`) |
   | Activity Recency (`last_active`) | `+100` (`≤ 1 day`), `+50` (`≤ 3 days`) | Prioritizes active users to improve reply rates |
   | Relationship Intent Alignment (`looking_for`) | `+50` | Aligns long-term / casual / friends intent |
   | Shared Interests (`user_interests`) | `+20` per shared tag | Surfaces higher profile compatibility |
   | Popularity Signal (incoming likes) | `+2` per received like | Light collaborative quality signal |
   | Geospatial Distance (Haversine `km`) | `-1.0 × distance_km` | Penalizes distant candidates smoothly |

3. **Swipe, Mutual Matching & Likes Flow:** Drag-and-button swipe (`like` / `nope`), atomic mutual match creation (`matches`), 24-hour first-message countdown modal, server-redacted blurred *"Who Liked You"* grid (`#likes-locked-view`) for free users, unlocked swipe/quick-match list for Premium users, and a **client-side UI rewind prototype** for Undo Swipe (rewinds the in-memory card stack without reverting persisted `user_likes` rows; full backend undo was left out of scope for the course timeline).
4. **Polling Chat & Media Sharing:** Match list split into *New Matches* and *Active Chats*, real-time search filter, unread indicators, partner online recency (`Active now`, `Xm ago`), text & image messaging, and slide-up partner profile viewer.
5. **Trust & Safety Controls & Admin Dashboard (`public/admin.php`):**
   - Users can **Report** (categorized reason + optional details) or **Block/Unblock** from Discover, Likes, Chat, and Settings.
   - Administrators authenticate via an isolated admin session (`AURI_ADMIN_SESSION`) backed by `.env` credentials with rate limiting to review pending reports and **Ban/Unban** accounts. Suspended users are immediately rejected across all API endpoints.

### As-Is vs. To-Be Systems Analysis Context
- **As-Is Pain Points:** Existing native dating apps require app-store installation, expose users to unmoderated spam/scam profiles, and bury safety escalation flows.
- **To-Be Design:** Browser-first mobile web access (zero install friction), structured 7-step onboarding with phone OTP & optional ID verification flow, transparent SQL compatibility ranking, and a dedicated Trust & Safety Admin moderation queue.

---

## Database Schema (ERD)

The conceptual Systems Analysis report defined 7 core entities (`Users`, `Messages`, `Matching`, `Users_Photos`, `Users_Likes`, `Users_Blocks`, `Users_Interests`). During implementation, table names were standardized to lowercase `snake_case` and an 8th table (`reports`) was added to back the Trust & Safety Admin Control Center. See [sql/schema.sql](sql/schema.sql) and [docs/architecture.md](docs/architecture.md) for full details.

```mermaid
erDiagram
    users ||--o{ user_photos : has
    users ||--o{ user_interests : selects
    users ||--o{ user_likes : swipes
    users ||--o{ user_blocks : blocks
    users ||--o{ matches : participates
    matches ||--o{ messages : contains
    users ||--o{ reports : files_or_receives
```

---

## Team Usability Evaluation Results (`n = 15`)

The team evaluated the interactive prototype with **15 test users** across **5 structured tasks**, measuring Task Success Rate, Time on Task, and **Smith (1996) Lostness** (`> 0.4` indicates user disorientation):

| Task | Description | Success Rate | Avg. Time | Smith Lostness | Key Observation |
| :--- | :--- | :---: | :---: | :---: | :--- |
| **Task 1** | Sign up & OTP verification | `100%` | `42s` | `0.05` | Smooth onboarding flow |
| **Task 2** | Profile setup, photo upload & preferences | `93.3%` | `85s` | `0.18` | Slowed by missing photo file-size tooltips and long preference options |
| **Task 3** | Matching (swipe left/right ≥ 5 profiles) | `100%` | `20s` | `0.02` | Intuitive swipe mechanics |
| **Task 4** | View "Who Liked You" & simulate Premium upgrade | **`80.0%`** | `65s` | **`0.35`** | **3 of 15 users** struggled to locate the Premium upgrade entry buried inside Likes |
| **Task 5** | Chat messaging with a match | `100%` | `30s` | `0.08` | Clear chat entry and message delivery |

**UX Action Item:** Based on Task 4 (`80.0%` success, `0.35` Lostness), the team recommended surfacing a dedicated *"Upgrade to Premium"* entry directly in Profile/Account Settings and the main Discover flow.

---

## Security Hardening & Prototype Limitations

Before publishing this repository, the codebase was refactored from a classroom prototype monolith into a clean web-root architecture with baseline security controls:
- **Zero Hardcoded Secrets & Isolated Sessions:** Database and Admin credentials are loaded via `config/env.php` from `.env` (`.env` is gitignored; see `.env.example`). User and Admin sessions use separate cookie names (`AURI_USER_SESSION` vs. `AURI_ADMIN_SESSION`) with `HttpOnly` and `SameSite=Lax`.
- **Server-Side OTP Challenge, CSRF & Rate Limiting:** Local Demo OTP codes are generated and hashed server-side (`api/request_otp.php`, 5-minute TTL, max 5 attempts, rate-limited) and **fail closed (`503`) when `APP_ENV !== 'local'`**. All state-changing `POST` API endpoints require `X-CSRF-Token`, `admin.php` enforces CSRF + login rate limiting (5 failures / 15 min), and both `index.php` and `admin.php` emit `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy`.
- **Prepared Statements, Privacy & Authorization:** All SQL queries use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), chat endpoints verify match-room membership (`auri_require_match_participant`), partner profile lookups withhold raw `dob` and check `user_blocks`, `api/likes.php` redacts admirer PII for free users server-side, and `api/notifications.php` filters banned/blocked users across both likes and chat counters.
- **Upload & XSS Protection:** Chat image uploads enforce a 5 MB limit, magic-byte MIME (`finfo`) + `getimagesize()` checks, strict extension allowlists, random filenames, and `.htaccess` script execution denial. Frontend rendering sanitizes dynamic fields with `escapeHtml()` and `safeImageUrl()`.

**Intentional Academic Prototype Limitations (Out of Scope for Course Prototype):**
1. **Local Demo OTP & Simulated Billing:** Without a live SMS gateway or payment processor, `api/request_otp.php` returns `demo_otp` in the response strictly when `APP_ENV=local`, and `api/upgrade_premium.php` toggles `is_premium = 1` without a payment webhook.
2. **Simulated UI-Only Controls:** The optional ID card upload preview (`step-1-7`), 24-hour match countdown timer, *Show me on Discover* / *Notification* toggles, *Activate Spotlight* button, *Deactivate/Delete Account* buttons, and client-side *Undo Swipe* rewind are interactive UI prototypes without backend persistence.
3. **Media Storage & Messaging Transport:** Profile photos are stored as base64 data URIs in `user_photos.photo_url` (`LONGTEXT`), and chat uses 3-second HTTP polling rather than WebSockets + object storage (S3/GCS).
4. **Production Compliance:** Real-world deployment in Thailand requires explicit PDPA consent logging before collecting phone numbers, location coordinates, and identity verification photos.

---

## Project Structure

```text
auri-dating-platform/
├── README.md
├── LICENSE
├── .env.example
├── .gitignore
├── config/
│   ├── env.php                  # Zero-dependency .env loader
│   ├── db.php                   # PDO MySQL connection bootstrap
│   └── helpers.php              # Session, auth, OTP, IDOR, CSRF & validation helpers
├── sql/
│   ├── schema.sql               # 8-table MySQL DDL (FKs, unique keys & indexes)
│   └── seed_demo.sql            # Synthetic demo accounts (no PII)
├── docs/
│   ├── architecture.md          # DFD Level 0, Service Blueprint, ERD & API reference
│   └── images/                  # UI, Admin Dashboard, CJM & Service Blueprint visuals
└── public/                      # Web root
    ├── index.php                # Mobile-responsive web application shell
    ├── admin.php                # Trust & Safety Admin Control Center
    ├── assets/
    │   ├── css/styles.css       # Application stylesheet
    │   └── js/app.js            # Sanitized client-side application logic
    ├── api/                     # 22 PHP/PDO JSON endpoints
    │   ├── request_otp.php / login.php / logout.php / register.php
    │   ├── discover.php / swipe.php / likes.php / matches.php
    │   ├── chat_list.php / messages.php / send_message.php / send_chat_image.php / mark_read.php
    │   ├── profile.php / update_profile.php / update_discovery.php / update_location.php
    │   ├── stats.php / notifications.php / action_user.php / blocked_users.php / upgrade_premium.php
    └── uploads/chat/
        ├── .gitkeep
        └── .htaccess            # Disables PHP execution inside uploads (Apache)
```

---

## Local Quickstart

### Prerequisites
- PHP `8.0+` with `pdo_mysql` and `fileinfo` extensions (e.g., XAMPP, MAMP, or native PHP)
- MySQL `8.0+` or MariaDB `10.4+`

### Setup Steps
```bash
# 1. Create environment configuration
cp .env.example .env
# Edit .env with your local MySQL credentials and ADMIN_DEMO_PASSWORD (or ADMIN_PASSWORD_HASH)

# 2. Initialize database schema & synthetic demo data
mysql -u root -p < sql/schema.sql
mysql -u root -p < sql/seed_demo.sql

# 3. Start PHP built-in development server (pointing to public/ as document root)
php -S localhost:8000 -t public
```

### Demo Accounts (from `sql/seed_demo.sql`)
- **Web App:** Open `http://localhost:8000` → click **Log In** → enter `0800000001` (Alex, Free) or `0800000002` (Maya, Premium) → click **Send Code** and enter the 6-digit server-issued local demo code shown in the blue banner (`APP_ENV=local`).
- **Trust & Safety Admin Dashboard:** Open `http://localhost:8000/admin.php` and sign in using `ADMIN_USERNAME` and `ADMIN_DEMO_PASSWORD` (or `ADMIN_PASSWORD_HASH`) from your `.env`. A sample pending report against `FakePromo99` is pre-seeded for testing Ban/Unban workflows.

> **Local Runtime Notes:**
> - When registering with multiple base64 profile photos, ensure `post_max_size >= 16M` in `php.ini`.
> - PHP's built-in server (`php -S`) ignores `.htaccess` rules; Apache/XAMPP enforces `public/uploads/chat/.htaccess` automatically, while `api/send_chat_image.php` enforces MIME/magic-byte validation in all environments.

---

## Author

**Jarunwat Multakan** — Department of Industrial Engineering, Faculty of Engineering, Chulalongkorn University (`Mar 2026 – May 2026`)
