---
name: vibecoder-self-healer
description: Smart test runner + auto-fix loop (max 3x) for any stack. Invoke after code changes or when verification is required.
---

# Vibecoder Self-Healer (Universal)

Smart detection urutan:

1. package.json → jalankan script "test" (npm/yarn/pnpm/bun test)
2. go.mod → go test ./... -v
3. Cargo.toml → cargo test
4. pyproject.toml / requirements.txt / setup.py → pytest --tb=no || python -m unittest
5. pom.xml → mvn test -q
6. build.gradle / build.gradle.kts → ./gradlew test --quiet
7. *.csproj → dotnet test
8. composer.json → ./vendor/bin/phpunit
9. mix.exs → mix test
10. Gemfile → bundle exec rspec || bundle exec rails test
11. Jika tidak ketemu → cari Makefile / justfile / taskfile → jalankan target test, atau tanya user.

Jalankan dengan quiet flag jika ada.
Jika gagal → analisis error → fix code → retry (max 3x).
Jika pass → mark ✅ Verified di AGENTS.md.
