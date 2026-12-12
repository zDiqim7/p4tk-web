# Project Guidelines — Kopisthetics (Laravel / PHP)

## Project Context & Source of Truth
- **Domain:** Kopisthetics is a configurable **Digital Catalog, Online Ordering & Staff Management System** (currently seeded with coffee shop catalog data: ready-to-drink menu, coffee beans, food/snacks, product detail with category-driven options, cart, checkout, Coffee Matcher, and staff admin panel).
- **UI & Design System:** Responsive **Neobrutalism** supporting both **Light and Dark themes** (thick black borders, hard offset shadows, high-contrast primary accents—match existing Blade/CSS conventions). Maintain consistent **Indonesian UI copy** across storefront and admin views (avoid mixing English and Indonesian labels).
- **Live Data Inspection (Read Before Acting):** Do not look for `TASK.md`, `PRODUCTS.md`, or `.ai/rules/index.md`. Inspect live table structures, categories, and product records directly via Laravel Boost MCP (`database-schema` / `database-query`) before changing catalog or order logic.
- **Media & Storage Architecture:** Catalog images are stored in **Supabase Storage** (`catalog-images` bucket). Database records must store clean, case-exact **object keys** matching files in the bucket—never hardcoded full URLs or ignored local paths (`public/assets/img/{menu,products}`). Resolve public URLs dynamically via `config/filesystems.php` (`s3` disk URL) in a single model accessor, and **never call `Storage::disk('s3')->exists()` inside view loops**.
- **Category-Driven Options:** Product customization fields (e.g., temperature, sugar level, grind size, add-ons) must be scoped by product category rather than hardcoded globally across all items.

---

## Core Engineering Principles

### 1. Think Before Coding
- **No silent assumptions:** If a requirement, bucket path, or product schema is ambiguous, inspect the database schema/records first—or ask before writing code.
- **Challenge complexity:** Do not introduce unnecessary service layers, repositories, or abstractions when a clean Eloquent accessor, config helper, or standard controller action solves the problem.
- **Plan in chat, not files:** For multi-file changes, outline affected files, edge cases, and verification steps briefly in chat before editing. Do not generate `docs/plan/` files unless explicitly requested.

### 2. Simplicity First
- Write the minimum code that cleanly satisfies the active task.
- Reuse existing Blade components, layouts, and Neobrutalism utility styles instead of creating duplicate markup.
- Only create documentation files when explicitly requested.

### 3. Surgical Changes
- Touch only the files and lines strictly required for the active task.
- Do not reformat, rename, or refactor unrelated code nearby.
- Clean up orphaned imports, unused variables, or obsolete seed/asset references when replacing them.

### 4. Goal-Driven Execution
- Define verifiable success criteria before implementing (e.g., all 36 catalog items resolve valid Supabase image URLs; non-drink items do not render drink-only options; feature tests pass).
- Loop until tests pass and code formatting is clean.

---

## Stack & Hard Constraints

- **Runtime Compatibility:** Local dev runs **PHP 8.5** on Linux (case-sensitive filesystem), while production (`https://www.tikitikihub.diskon.cloud/`) runs **PHP 8.4 (CGI)**. Write PHP 8.4-compatible syntax and avoid PHP 8.5-only language features.
- **Structure & Dependencies:** Do not create new root directories or add/update Composer/NPM dependencies without explicit approval (production uses partial folder uploads without re-uploading `vendor/`).
- **Context Discovery:** Check relevant domain skills in `skills/` before creating or editing files.
- **Boost MCP Tools:** Prefer Laravel Boost MCP tools (`database-schema`, `database-query`, `search-docs`, `browser-logs`, `get-absolute-url`) over manual `tinker` commands or guessing Laravel syntax.

---

## Testing & Verification

- **Tests over Tinker:** Do not write ad-hoc verification scripts or use `tinker` to prove code works—write or update Feature/Unit tests using model factories.
- **Scope:** Add tests only for changed behavior and critical failure modes (skip for pure copy/styling edits).
- **Run narrowest tests:**
  ```bash
  php artisan test --compact --filter=TestName
- **Code Formatting (Mandatory after PHP edits):**
  ```bash
  vendor/bin/pint --dirty --format agent
- Frontend Assets: If UI changes do not appear or Vite throws a manifest error, run npm run build (or ask the user to run npm run dev).
- Untuk **`CLAUDE.md`**, karena aturan Boost MCP, Pint, dan testing sudah tercakup rapi di bagian bawah `AGENTS.md`, cukup ganti seluruh isi `CLAUDE.md` menjadi dua baris penunjuk saja (`Read and follow AGENTS.md as the primary source of truth for this project.`) supaya tidak ada instruksi ganda. Setelah `AGENTS.md` disimpan, langsung suruh agent jalanin audit *accessor* gambar dan data bucket Supabase.