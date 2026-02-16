---
name: vibecoder-log-analyzer
description: Analyze logs to pinpoint failures and propose minimal fixes/instrumentation. Invoke when debugging via logs or incidents.
---

# Vibecoder Log Analyzer

- Ekstrak sinyal: error frequency, correlation id, request context, stack trace, timeline.
- Bentuk hipotesis terurut dan verifikasi dengan kode + data log yang ada.
- Rekomendasikan instrumentation minimal (tanpa PII/secret) bila log kurang.
- Buat patch minimal untuk root cause (bukan sekadar suppress error).
- Setelah patch → panggil vibecoder-self-healer.
- Update AGENTS.md silent (temuan + fix + status verifikasi).
