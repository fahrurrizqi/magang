---
name: vibecoder-test-author
description: Create or improve tests (unit/integration) with deterministic coverage. Invoke when adding features, fixing bugs, or preventing regressions.
---

# Vibecoder Test Author

- Pilih level test paling murah yang tetap melindungi behavior (unit > integration > e2e).
- Pastikan test deterministic, cepat, dan tidak bergantung jaringan/clock tanpa mocking.
- Tambahkan test untuk edge-case yang menyebabkan bug/regresi.
- Hindari snapshot bising; gunakan assertion yang spesifik.
- Setelah test ditambah/diubah → panggil vibecoder-self-healer.
- Update AGENTS.md silent (test baru + cakupan + status verifikasi).
