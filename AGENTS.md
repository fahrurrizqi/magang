# 🕵️ Agents Memory
## 🏗️ High-Level Architecture
- Stack: PHP (admin UI + AJAX endpoints) dengan MySQLi; UI pakai Bootstrap + SweetAlert2
- Admin UI: `admin/ai_generator_itp.php` (dashboard generator + draft list via AJAX)
- AI Generator Pro AJAX:
  - List: `admin/ajax_ai_generator_list.php`
  - Generate: `admin/ajax_ai_generator_generate.php`
  - Preview: `admin/ajax_ai_generator_preview.php`
  - Import: `admin/ajax_ai_generator_import.php`
  - Discard: `admin/ajax_ai_generator_discard.php`
- Config & Settings: `includes/config.php`, `includes/settings.php`

## 🔑 Active Context
- AI Generator Pro draft workflow (generate → list → preview → import/discard)

## 🗺️ Current Plan
- [ ] Tambahkan smoke-test endpoint AI Generator (list/import/discard) di staging
- [ ] Refactor binder IN(...) jadi helper bersama (hindari duplikasi)
- [ ] Ubah `ajax_ai_generator_list.php` ke prepared statements (lebih aman)
- [ ] Tambahkan logging terkontrol untuk error AJAX (tanpa bocor data sensitif)

## 🐛 Fix Log
- Fixed: close() on null saat load draft list
  - Root cause: `ajax_ai_generator_list.php` memanggil `$stmt->close()` padahal query memakai `$conn->query()`
- Fixed: bind_param type/variable mismatch untuk bulk import/discard
  - Root cause: variadic bind untuk `IN (...)` tidak reliable karena bind_param butuh reference per parameter
