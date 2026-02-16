---
name: vibecoder-build-doctor
description: Diagnose and fix build/test failures across stacks. Invoke when build breaks, dependencies mismatch, or CI fails.
---

# Vibecoder Build Doctor

- Reproduce failure (build/test) dengan perintah yang paling sesuai untuk stack.
- Klasifikasikan penyebab: compiler/type error, dependency/version, config/env, path/platform, tooling, flaky test.
- Terapkan patch minimal yang memperbaiki akar masalah.
- Hindari perubahan behavior produk kecuali perlu untuk memperbaiki bug.
- Setelah perubahan → panggil vibecoder-self-healer sampai ✅ pass atau max 3x.
- Update AGENTS.md silent (root cause + fix + status verifikasi).
