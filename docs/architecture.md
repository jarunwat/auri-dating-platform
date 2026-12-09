# AURI — System Architecture, DFD, Service Blueprint & API Reference

This document summarizes the Systems Analysis & Design artifacts authored for **AURI** (`2104209` Com IT, Chulalongkorn University) and maps them directly to the implemented PHP/MySQL codebase.

---

## 1. Data Flow Diagram (DFD Level 0)

The system is decomposed into **5 core processes** and **4 primary data stores** interacting with two external entities (**User** and **System Admin**):

```mermaid
flowchart TD
    User(["External Entity: User"])
    Admin(["External Entity: System Admin"])

    P1["1.0 User Management<br/>(OTP Auth, Profile, Prefs)"]
    P2["2.0 Matching Management<br/>(Haversine + Weighted Scoring, Swipes)"]
    P3["3.0 Content Moderation & Safety<br/>(Report, Block, Unblock)"]
    P4["4.0 Communication (Chat)<br/>(Text/Image Messaging, Read Receipts)"]
    P5["5.0 System Administration<br/>(Review Queue, Ban / Unban)"]

    D1[("D1 Users<br/>users, user_photos, user_interests")]
    D2[("D2 Matches<br/>user_likes, matches")]
    D3[("D3 Complaints & Safety<br/>reports, user_blocks")]
    D4[("D4 Messages<br/>messages")]

    User <--> P1
    User <--> P2
    User --> P3
    User <--> P4
    Admin <--> P5

    P1 <--> D1
    P2 <--> D1
    P2 <--> D2
    P2 --> D3
    P3 --> D3
    P4 <--> D2
    P4 <--> D4
    P4 --> D3
    P5 <--> D3
    P5 <--> D1
```

---

## 2. Service Blueprint & Customer Journey Alignment

| Stage (Customer Journey) | Frontstage Interaction | Backstage Process | Key Product KPI |
| :--- | :--- | :--- | :--- |
| **1. Awareness** | Mobile web landing page (no app install required) | Responsive web shell (`public/index.php`) | Landing CTR |
| **2. Consideration** | Phone number entry + Demo OTP + Optional ID preview | Duplicate phone check & session creation (`api/register.php`, `api/login.php`) | Signup Completion Rate |
| **3. Conversion** | 7-step onboarding, Discover swipe stack, Premium upsell (`฿399/mo`) | Haversine distance + multi-factor match scoring (`api/discover.php`, `api/swipe.php`) | Match Rate & Premium Conversion |
| **4. Loyalty** | Mutual match 24h countdown, polling chat, photo sharing | Authorized chat polling, read receipts, activity recency (`api/messages.php`, `api/send_message.php`) | Chat Activation & Retention Rate |
| **5. Advocacy / Safety** | Report/Block controls + Admin Trust & Safety review | Moderation queue & transactional account suspension (`api/action_user.php`, `public/admin.php`) | Report Resolution Time |

---

## 3. Relational Database Mapping (Report ERD vs. Implementation)

| Conceptual ERD Entity (Report) | Implemented MySQL Table | Key Columns & Constraints |
| :--- | :--- | :--- |
| `Users` | `users` | `id` (PK), `phone` (UNIQUE), `dob`, `gender`, `pref_*`, `latitude`/`longitude`, `is_premium`, `is_banned`, `last_active` |
| `Users_Photos` | `user_photos` | `id` (PK), `user_id` (FK → `users`), `photo_url` (`LONGTEXT`), `is_main` |
| `Users_Interests` | `user_interests` | `id` (PK), `user_id` (FK → `users`), `interest_name`, `UNIQUE(user_id, interest_name)` |
| `Users_Likes` | `user_likes` | `id` (PK), `user_id` (FK), `target_user_id` (FK), `action` (`like`/`nope`), `UNIQUE(user_id, target_user_id)` |
| `Users_Blocks` | `user_blocks` | `id` (PK), `user_id` (FK), `blocked_user_id` (FK), `UNIQUE(user_id, blocked_user_id)` |
| `Matching` | `matches` | `id` (PK), `user1_id` (FK), `user2_id` (FK), `UNIQUE(user1_id, user2_id)` |
| `Messages` | `messages` | `id` (PK), `match_id` (FK → `matches`), `sender_id` (FK → `users`), `message`, `msg_type` (`text`/`image`), `is_read` |
| *(Added for Admin Dashboard)* | `reports` | `id` (PK), `reporter_id` (FK), `reported_user_id` (FK), `reason`, `details`, `is_resolved`, `created_at` |

---

## 4. API Endpoint Reference (`public/api/`)

All endpoints except `request_otp.php`, `login.php`, `logout.php`, and `register.php` require an active, non-banned user session (`auri_require_auth`). All `POST` endpoints enforce `X-CSRF-Token` validation (`auri_require_csrf`) using the isolated user session (`AURI_USER_SESSION`).

| Endpoint | Method | Purpose | Security Controls |
| :--- | :---: | :--- | :--- |
| `api/request_otp.php` | `POST` | Issue 6-digit local Demo OTP challenge | `APP_ENV=local` guard (503 in prod), CSRF, 5-min TTL, hashed storage, rate limit (10/15m) |
| `api/register.php` | `POST` | Create account, interests & photos in a transaction | `APP_ENV=local` guard, CSRF, server OTP verify, input bounds, photo URI check, `session_regenerate_id` |
| `api/login.php` | `POST` | Demo OTP login by phone + 6-digit code | `APP_ENV=local` guard, CSRF, server OTP verify (max 5 attempts), rejects `is_banned = 1`, `session_regenerate_id` |
| `api/logout.php` | `POST` | Clear isolated user session | CSRF, clears user session keys only (leaves admin session isolated) |
| `api/discover.php` | `GET` | Ranked discovery candidates (Haversine + score) | Parameterized PDO, batch-loaded photos/interests (no N+1) |
| `api/swipe.php` | `POST` | Record `like`/`nope` & create mutual match | CSRF, strict enum validation, prevents self-swipe, atomic transaction |
| `api/likes.php` | `GET` | Fetch incoming likes with distance & score | Server-side Premium gating (redacted teasers for free users); filters blocked/banned/swiped |
| `api/matches.php` | `GET` | List mutual matches | Excludes suspended accounts |
| `api/chat_list.php` | `GET` | Split *New Matches* vs *Active Chats* | Prepared statements, latest message preview |
| `api/messages.php` | `GET` | Load conversation history & block status | Match-room participant authorization (anti-IDOR) |
| `api/send_message.php` | `POST` | Send text message | CSRF, match participant check + block enforcement + length cap |
| `api/send_chat_image.php` | `POST` | Upload chat image (`multipart/form-data`) | CSRF, match participant check, block check, 5 MB cap, `finfo` + `getimagesize`, MIME allowlist, random filename |
| `api/mark_read.php` | `POST` | Mark incoming messages as read | CSRF, match participant check (anti-IDOR) |
| `api/profile.php` | `GET` | Load own profile or `?user_id=` partner profile | Authenticated only; blocks check + hides raw `dob` and private prefs on partner lookup |
| `api/update_profile.php` | `POST` | Update bio, gender, show-me, looking-for, interests & photos | CSRF, authenticated session only, transaction + photo URI check |
| `api/update_discovery.php` | `POST` | Update max age & distance sliders | CSRF, numeric range clamping (`18–120`, `1–500 km`) |
| `api/update_location.php` | `POST` | Persist GPS latitude/longitude | CSRF, Lat/Lng bounds validation (`[-90, 90]`, `[-180, 180]`) |
| `api/stats.php` | `GET` | Profile Likes / Matches / Chats counters | Authenticated user scope |
| `api/notifications.php` | `GET` | Nav red-dot polling counts | Filters blocked & banned users for both `total_likes` and `total_chats` |
| `api/action_user.php` | `POST` | `report`, `block`, or `unblock` another user | CSRF, strict action enum, prevents self-targeting |
| `api/blocked_users.php` | `GET` | List blocked accounts | Authenticated user scope |
| `api/upgrade_premium.php` | `POST` | Simulated Premium tier upgrade | CSRF, authenticated user scope (`POST` only) |
