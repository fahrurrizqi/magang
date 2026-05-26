# 🕵️ Agents Memory
## 🏗️ High-Level Architecture
- Stack: PHP (Native/Vanilla), MySQL
- Core:
  - `admin/`: Admin panel logic and assessment management
  - `api/`: API endpoints for assessment generation and validation
  - `includes/`: Shared logic, helper classes (AssessmentEngine, etc.)
  - `user/`: User-facing assessment interface
- Entry Points: `index.php`, `login.php`

## 🔑 Active Context
- Timer & Session Management Fixes Applied:
  - `getRemainingTimeForSection` now validates `current_section` before trusting `section_started_at` (prevents stale section timestamps from skipping all sections).
  - Timer values are clamped to never exceed max per-section time and never go negative (handles clock drift / timezone mismatch).
  - Starting a new test now uses `abandonSessionsByType()` instead of `abandonAllActiveSessions()` — trial no longer kills an active exam, and exam A no longer kills exam B.
  - `packages.php` now shows both "Lanjutkan Tes" and "Mulai Ulang" when an active session exists.
    - "Mulai Ulang" (restart) is intentionally restricted to **free or unlimited-retake packages only**. For paid packages with a retake limit, the restart button is hidden because abandoned sessions do not increment the retake counter (`getUserRetakeCount()` only counts `status='completed'`). Without this restriction, a user could restart indefinitely without ever consuming a retake.
  - `result.php` only marks a session completed if `checkSectionCompleted('reading')` (or trial section) is true — prevents premature completion on accidental result visits.
  - JS timer now sets `isTimeUp = true` so the form submit prevention event listener does not block auto-submission when time expires.
- Setting up git repository and pushing to GitHub.

## 📝 Task Log
- [ ] Push to GitHub `https://github.com/rein3400/itp`
