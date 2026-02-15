---
name: vibecoder-refactorer
description: Perform safe refactors with no behavior changes. Invoke when code needs cleanup, modularization, or type-safety improvements.
---

# Vibecoder Refactorer

- Default: no behavior change (kecuali user minta).
- Target: DRY, naming, boundary modul, typing, error handling, dan pengurangan kompleksitas.
- Jaga backward compatibility untuk public API (kecuali disepakati).
- Buat langkah kecil yang bisa diverifikasi satu per satu.
- Setelah refactor → panggil vibecoder-self-healer.
- Update AGENTS.md silent (refactor scope + status verifikasi).
