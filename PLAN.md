# Campus Lost & Found — Development Guide

**Stack:** HTML5, plain CSS, vanilla JS (minimal), PHP 8 (procedural + PDO), MySQL
**Environment:** XAMPP / WAMP — project lives in `htdocs/lostNfound`, served at `http://localhost/lostNfound`

**Scope:** accounts, report lost/found, browse+search, item detail, claims, comments, dashboard, admin panel.
No email notifications, no auto-matching, no multi-photo, single image per item.

---

## 1. Conventions (follow these everywhere)

- All DB access through **PDO with prepared statements**. No string-concatenated SQL, ever.
- All user-supplied output printed with `htmlspecialchars($x, ENT_QUOTES, 'UTF-8')` — wrap it in a helper `e()`.
- Every page that changes data is **POST only** and checks a **CSRF token**.
- Every protected page starts with `require_login();` before any HTML output.
- Redirect after a successful POST (`header('Location: ...'); exit;`) so refresh doesn't resubmit.
- Passwords: `password_hash()` / `password_verify()`. Never store plaintext.
- Indentation 4 spaces, snake_case for PHP functions and DB columns.

---

## 2. Final file structure

```
lostNfound/
├── config/
│   ├── config.php        # constants: BASE_URL, UPLOAD_DIR, CATEGORIES[]
│   └── db.php            # PDO connection ($pdo)
├── includes/
│   ├── auth.php          # session start, current_user(), require_login(), require_admin(), csrf helpers
│   ├── functions.php     # e(), flash(), get_flash(), upload_image(), time_ago(), redirect()
│   ├── header.php        # <head>, navbar, flash message area
│   └── footer.php
├── assets/
│   ├── css/style.css
│   ├── js/main.js        # image preview, delete confirm, filter auto-submit
│   └── img/placeholder.png
├── uploads/              # item photos (chmod writable, .htaccess denies PHP execution)
├── auth/
│   ├── register.php
│   ├── login.php
│   └── logout.php
├── items/
│   ├── report.php        # ?type=lost | ?type=found
│   ├── browse.php
│   ├── view.php          # ?id=N — detail + claims + comments
│   ├── edit.php
│   ├── delete.php
│   └── resolve.php
├── claims/
│   ├── create.php
│   └── update.php        # approve / reject
├── comments/
│   ├── create.php
│   └── delete.php
├── admin/
│   ├── index.php         # stats
│   ├── users.php
│   ├── items.php
│   └── claims.php
├── dashboard.php
├── index.php             # home
└── database.sql
```

---

## 3. Database schema (`database.sql`)

```sql
CREATE DATABASE IF NOT EXISTS lostnfound DEFAULT CHARSET utf8mb4;
USE lostnfound;

CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('student','admin') NOT NULL DEFAULT 'student',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    title            VARCHAR(150) NOT NULL,
    category         VARCHAR(50)  NOT NULL,
    description      TEXT         NOT NULL,
    status           ENUM('lost','found') NOT NULL,
    item_date        DATE         NOT NULL,          -- date lost / date found
    location         VARCHAR(150) NOT NULL,          -- last seen / where found
    holding_location VARCHAR(150) DEFAULT NULL,      -- only for 'found' items
    contact_info     VARCHAR(150) NOT NULL,
    image            VARCHAR(255) DEFAULT NULL,
    is_resolved      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (status), INDEX (category), INDEX (created_at)
) ENGINE=InnoDB;

CREATE TABLE claims (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT NOT NULL,
    user_id     INT NOT NULL,                        -- claimant
    message     TEXT NOT NULL,                       -- proof of ownership
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY one_claim_per_user (item_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT NOT NULL,
    user_id     INT NOT NULL,
    body        VARCHAR(500) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (item_id, created_at)
) ENGINE=InnoDB;
```

Seed one admin at the end of the file (generate the hash with `password_hash('admin123', PASSWORD_DEFAULT)` and paste it):

```sql
INSERT INTO users (name, email, password, role)
VALUES ('Admin', 'admin@campus.edu', '<bcrypt-hash-here>', 'admin');
```

Categories are a constant, not a table:
`['Electronics','ID Card','Books & Notes','Bags','Keys','Clothing','Wallet & Purse','Jewellery','Water Bottle','Other']`

---

## 4. Build order

Each step must run in the browser before moving to the next.

### Step 1 — Skeleton & config
1. Create the folder tree from §2 (empty files are fine).
2. `config/config.php`: define `BASE_URL`, `UPLOAD_DIR`, `UPLOAD_URL`, `CATEGORIES`, `MAX_UPLOAD_BYTES` (2 MB), `ALLOWED_MIME` (jpeg/png/webp).
3. `config/db.php`: PDO connect to `lostnfound`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `emulate_prepares = false`. Die with a friendly message on failure.
4. `uploads/.htaccess` containing `php_flag engine off` so uploaded files can never execute.
5. **Verify:** a temp page prints "DB connected".

### Step 2 — Database
1. Write `database.sql` exactly as §3.
2. Import via phpMyAdmin.
3. **Verify:** four tables exist, admin row present.

### Step 3 — Helpers & layout
1. `includes/functions.php`:
   - `e($s)` → escaped output
   - `redirect($path)` → header + exit
   - `flash($type, $msg)` / `get_flash()` → one-shot session messages
   - `time_ago($datetime)` → "3 hours ago"
   - `upload_image($file)` → validates size + real MIME via `finfo`, generates a random filename with `bin2hex(random_bytes(8))`, moves into `uploads/`, returns filename or `null`; returns an error string on invalid file
   - `old($key, $default='')` → repopulate form fields after a validation error
2. `includes/auth.php`:
   - `session_start()` (once, guarded)
   - `current_user()` → cached row from `users` or `null`
   - `is_logged_in()`, `is_admin()`
   - `require_login()`, `require_admin()`
   - `csrf_token()` and `check_csrf()` (dies with 403 on mismatch)
3. `includes/header.php`: doctype, `<title>`, CSS link, navbar (Home · Browse · Report Lost · Report Found · Dashboard · Admin* · Login/Logout), and the flash message block. Nav items shown conditionally by login state and role.
4. `includes/footer.php`: closing tags, JS include.
5. **Verify:** a blank page including header+footer renders with a working navbar.

### Step 4 — CSS base
Write `assets/css/style.css` in this order: CSS variables (colors, radius, shadow) → reset → layout containers → navbar → buttons → forms → cards grid → badges → tables → alerts → media queries.

- Palette: one primary (indigo/blue), one accent, neutral greys. Red badge = lost, green badge = found, grey badge = resolved.
- Card grid: `display:grid; grid-template-columns: repeat(auto-fill, minmax(260px,1fr)); gap:1.25rem;`
- Breakpoints at 768px (stack nav into a simple column) and 480px.
- Keep it one file, under ~500 lines.

### Step 5 — Authentication
1. `auth/register.php` — name, email, password, confirm password.
   Validate: all fields required, valid email format, password ≥ 6 chars, passwords match, email not already registered. Insert with `password_hash`. Flash success → redirect to login.
2. `auth/login.php` — email + password, `password_verify`, on success `session_regenerate_id(true)` and store `$_SESSION['user_id']`, redirect to dashboard.
3. `auth/logout.php` — destroy session, redirect home.
4. **Verify:** register a student, log out, log back in, hit `dashboard.php` while logged out and get bounced to login.

### Step 6 — Report an item
`items/report.php` handles both types via `?type=lost|found` (default `lost`; reject anything else).

- Fields: title, category (select from `CATEGORIES`), description, item_date (`<input type="date">`, cannot be in the future), location, contact_info (prefill with user's email), image (optional), plus **holding_location** shown only when `type=found`.
- Server-side validation for every field; on error re-render the form with messages and previous values.
- Insert into `items` with `user_id = current_user()['id']`, then redirect to the new item's detail page.
- `assets/js/main.js`: show a thumbnail preview when a file is chosen.
- **Verify:** post one lost and one found item, confirm rows and that the file landed in `uploads/`.

### Step 7 — Browse & search
`items/browse.php`, GET form with: `q` (keyword), `category`, `status`, `from`, `to`, `location`, plus a "hide resolved" checkbox (default hidden).

- Build the WHERE clause dynamically into an array of conditions + a params array, then `implode(' AND ', ...)`. Still fully parameterised.
- Keyword searches `title` and `description` with `LIKE :q` (`%term%`).
- Sort newest first. Paginate at 12 per page (`LIMIT`/`OFFSET`, with a `COUNT(*)` query for total pages). Preserve filters in the pagination links.
- Each card: image (or placeholder), status badge, title, category, location, `time_ago`, and a **comment count** (subquery or `LEFT JOIN comments GROUP BY`).
- Empty state: "No items match your search."
- **Verify:** every filter works alone and combined; pagination keeps filters.

### Step 8 — Item detail
`items/view.php?id=N` — 404-style message if the item doesn't exist.

Sections in order:
1. Photo + all details + status/resolved badges.
2. **Contact info: only rendered if logged in**; otherwise a "Log in to see contact details" prompt.
3. Owner-only action bar (Edit · Delete · Mark as resolved) shown when `item.user_id === current_user id` or admin.
4. **Claim box** — visible to logged-in non-owners when the item isn't resolved. If the user already claimed it, show their claim's status instead of the form.
5. **Claims list** — visible only to the item owner and admin: claimant name, message, timestamp, Approve/Reject buttons on pending ones.
6. **Comments section** (Step 10).

### Step 9 — Claims
1. `claims/create.php` (POST): require login, check CSRF, verify item exists, is not resolved, and isn't the user's own; require a message of 10–500 chars; insert with status `pending`. Catch duplicate-key violation → flash "You already claimed this item."
2. `claims/update.php` (POST): require login, check CSRF, load the claim + its item, **verify the current user owns that item or is admin**, accept action `approve|reject`.
   - Approve → set claim `approved`, set `items.is_resolved = 1`, and set all other pending claims on that item to `rejected`. Wrap in a transaction.
   - Reject → set claim `rejected` only.
3. `items/resolve.php` (POST): owner/admin toggles `is_resolved`.
4. **Verify:** two accounts — B claims A's item, A approves, item shows Resolved, B's dashboard shows Approved, B cannot claim twice, B cannot approve their own claim (try forging the POST — it must 403).

### Step 10 — Comments
1. On `items/view.php`, below claims:
   - Heading with count: "Comments (3)".
   - If logged in: textarea (maxlength 500) + Post button. If not: "Log in to comment."
   - List oldest → newest: commenter name, `time_ago`, body rendered with `e()` and `nl2br()`.
   - Delete button (small ✕) shown when the viewer is the comment author, the item owner, or an admin.
2. `comments/create.php` (POST): require login, CSRF, item must exist, body trimmed and 1–500 chars, insert, redirect back to `items/view.php?id=N#comments`.
3. `comments/delete.php` (POST): require login, CSRF, load comment + item, allow only author / item owner / admin, delete, redirect back.
4. **Verify:** post a comment as two different users; each can delete only their own; the item owner can delete both; posting `<script>alert(1)</script>` renders as literal text.

### Step 11 — Edit & delete items
1. `items/edit.php` — same validation as report; owner/admin only; replacing the image deletes the old file from `uploads/`; keep the old image if no new file is chosen.
2. `items/delete.php` (POST) — owner/admin only, CSRF, `unlink()` the image, delete the row (claims and comments cascade). Confirm dialog in `main.js`.
3. **Verify:** a second student cannot edit or delete someone else's item, even by typing the URL directly.

### Step 12 — Dashboard
`dashboard.php`, three sections:
1. **My reports** — table of the user's items: title, status badge, date, resolved?, claim count, actions (View/Edit/Delete/Resolve).
2. **Claims I made** — item title (linked), my message, status badge, date.
3. **Claims on my items** — pending first, with Approve/Reject buttons.
Small stat strip at the top: my items / my open items / claims received.

### Step 13 — Admin panel
Every file starts with `require_admin();`.
1. `admin/index.php` — stat cards: total users, total items, lost count, found count, resolved count, pending claims, total comments. Plus 5 most recent items.
2. `admin/users.php` — table of users, promote/demote role, delete user (never allow deleting or demoting yourself).
3. `admin/items.php` — all items with a search box, view/delete.
4. `admin/claims.php` — all claims with status filter.
5. **Verify:** a student hitting `/admin/index.php` is rejected.

### Step 14 — Home page & final pass
1. `index.php`: hero with a one-line pitch, a quick search box that submits to `browse.php`, two big CTA buttons (Report Lost / Report Found), the 6 most recent unresolved items, and a small "X items returned so far" counter.
2. Final sweep:
   - Every `echo` of DB data goes through `e()`.
   - Every state-changing page is POST + CSRF + permission-checked.
   - No PHP warnings on any page (`display_errors` on while developing, off at the end).
   - Consistent page titles and navbar active states.
   - Mobile check at 375px width.
   - Placeholder image renders for items with no photo.

---

## 5. Security checklist (must all pass before you call it done)

- [ ] All queries use prepared statements with bound parameters
- [ ] All output escaped with `e()` — test by posting `<script>alert(1)</script>` in title, description, and comment
- [ ] Passwords hashed with `password_hash`, verified with `password_verify`
- [ ] `session_regenerate_id(true)` on login
- [ ] CSRF token on every POST form and checked server-side
- [ ] Uploads: extension + real MIME + size validated, randomly renamed, `uploads/` cannot execute PHP
- [ ] Ownership re-checked server-side on edit / delete / resolve / claim-approve / comment-delete — never trust a hidden field
- [ ] Admin pages call `require_admin()`
- [ ] No credentials committed anywhere but `config/db.php`

## 6. Manual test script

1. Register student A and student B; log in as each.
2. A reports a lost item with a photo; B reports a found item without one.
3. Browse: search by keyword, filter by category, filter by status, filter by date range — each returns the right rows.
4. B opens A's item, comments, and submits a claim.
5. A sees the claim on the dashboard and approves it → item shows **Resolved**, B's dashboard shows **Approved**.
6. B tries to claim again → blocked. B tries to edit A's item by URL → blocked.
7. A deletes B's comment on A's item → works. B tries to delete A's comment → blocked.
8. Admin logs in, sees correct stats, deletes a spam item.
9. Log out → contact info is hidden, comment box replaced by a login prompt.
10. Resize to 375px → nav, cards, forms, and tables all usable.
