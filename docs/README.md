# Documentation

This directory contains the Java rebuild's requirements, design, migration, verification and
deployment material. It replaces the PHP-era documents; the old files remain in Git history.

| Document | Purpose |
| --- | --- |
| [SRS.md](SRS.md) | IEEE-style software requirements specification for the Java system |
| [design.md](design.md) | Architecture, domain model, patterns, route inventory and scale ranking |
| [migration-report.md](migration-report.md) | PHP-to-Java inventory, parity decisions, removals and risks |
| [test-report.md](test-report.md) | Automated and HTTP smoke-test evidence, coverage and limitations |
| [deployment.md](deployment.md) | Runtime configuration, Docker, free/student hosting comparison and deployment steps |
| [jira.md](jira.md) | Jira workstream and traceability note; no remote Jira access was available |
| [jira-workstream.csv](jira-workstream.csv) | Importable epic/story/task backlog with evidence links |
| [diagrams/README.md](diagrams/README.md) | Diagram album, source files and regeneration instructions |

## Diagrams at a glance

![System context](diagrams/png/01-system-context.png)

The full album includes layered architecture, request lifecycle, deployment, ERD, use cases, the
interest/contact activity and the listing state model.

## Evidence

Raw verification output is stored under [`evidence/`](evidence/). It records what was actually run
on 2026-12-11; it is not a projection or a substitute for a remote CI run.
