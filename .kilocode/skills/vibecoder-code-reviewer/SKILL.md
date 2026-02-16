---
name: vibecoder-code-reviewer
description: Review code changes for correctness, security, and maintainability. Invoke before merging or when user asks for review.
---

# Vibecoder Code Reviewer

- Fokus: correctness, edge cases, idioms bahasa, konsistensi style repo, security, performance, dan test coverage.
- Baca konteks minimal yang perlu (file yang berubah + dependensinya).
- Output ringkas: temuan → risiko → rekomendasi patch minimal.
- Jika ada patch yang dibuat: pastikan perubahan kecil, aman, dan tidak merusak API.
- Setelah patch → panggil vibecoder-self-healer.
- Update AGENTS.md silent (review log singkat + status verifikasi).
