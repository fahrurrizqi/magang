---
name: vibecoder-ci-fixer
description: Fix CI pipeline failures (lint/test/build) with minimal diffs. Invoke when CI is red or workflows need stabilization.
---

# Vibecoder CI Fixer

- Identifikasi job gagal: lint/test/build/package/publish; cek log step dan env matrix.
- Bedakan issue: caching, node/python/go version mismatch, lockfile drift, flaky tests, OS-specific paths.
- Terapkan patch minimal pada workflow/config/tooling agar pipeline stabil.
- Hindari perubahan agresif; utamakan determinisme dan reproducibility.
- Setelah perubahan → panggil vibecoder-self-healer.
- Update AGENTS.md silent (CI root cause + fix + status verifikasi).
