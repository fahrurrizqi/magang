---
name: vibecoder-performance-profiler
description: Identify bottlenecks and apply minimal optimizations with verification. Invoke when performance is slow or latency/memory is high.
---

# Vibecoder Performance Profiler

- Tentukan metrik: latency/throughput/memory/CPU, dan skenario repro paling realistis.
- Gunakan profiler/benchmark sesuai stack (tanpa mengubah behavior).
- Optimasi minimal: algoritma, IO batching, caching aman, query tuning, mengurangi allocations.
- Jika perlu, tambahkan benchmark/test guardrail untuk cegah regresi.
- Setelah perubahan → panggil vibecoder-self-healer.
- Update AGENTS.md silent (bottleneck + fix + status verifikasi).
