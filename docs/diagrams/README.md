# Diagram Album

Eight Java-specific diagrams replace the PHP-era diagram set. Every diagram is generated from a
Graphviz source file so it can be reviewed, changed and regenerated without a drawing tool.

| # | Diagram | Shows | Source |
| --- | --- | --- | --- |
| 01 | System context | Actors, Spring Boot application, MySQL, upload volume | [`src/01-system-context.dot`](src/01-system-context.dot) |
| 02 | Layered architecture | Presentation, security, application, domain, infrastructure | [`src/02-layered-architecture.dot`](src/02-layered-architecture.dot) |
| 03 | Request lifecycle | Security filter, dispatcher, controller, service, repository, view | [`src/03-request-lifecycle.dot`](src/03-request-lifecycle.dot) |
| 04 | Deployment | TLS proxy, JAR, MySQL, persistent uploads, CI | [`src/04-deployment.dot`](src/04-deployment.dot) |
| 05 | Entity relationship | Seven tables, keys and relationships | [`src/05-erd.dot`](src/05-erd.dot) |
| 06 | Use cases | Visitor, registered user, owner and administrator goals | [`src/06-use-case.dot`](src/06-use-case.dot) |
| 07 | Interest activity | Sign-in, ownership, duplicate and contact-disclosure decisions | [`src/07-interest-activity.dot`](src/07-interest-activity.dot) |
| 08 | Listing state | Available, reserved, rented, deletion and legacy removed value | [`src/08-listing-state.dot`](src/08-listing-state.dot) |

PNG files at 150 dpi are in [`png/`](png/) and scalable SVGs are in [`svg/`](svg/).

## 01 — System context

![System context](png/01-system-context.png)

## 02 — Layered architecture

![Layered architecture](png/02-layered-architecture.png)

## 03 — Request lifecycle

![Request lifecycle](png/03-request-lifecycle.png)

## 04 — Deployment

![Deployment](png/04-deployment.png)

## 05 — Entity relationship diagram

![ERD](png/05-erd.png)

## 06 — Use cases

![Use cases](png/06-use-case.png)

## 07 — Interest and contact activity

![Interest activity](png/07-interest-activity.png)

## 08 — Listing state model

![Listing state](png/08-listing-state.png)

## Regenerating

Install Graphviz and run from the repository root:

```powershell
$dot = "C:\Program Files\Graphviz\bin\dot.exe"
Get-ChildItem docs\diagrams\src -Filter *.dot | ForEach-Object {
    $name = $_.BaseName
    & $dot -Tpng -Gdpi=150 $_.FullName -o "docs\diagrams\png\$name.png"
    & $dot -Tsvg $_.FullName -o "docs\diagrams\svg\$name.svg"
}
```

On Linux/macOS:

```bash
for f in docs/diagrams/src/*.dot; do
  name=$(basename "$f" .dot)
  dot -Tpng -Gdpi=150 "$f" -o "docs/diagrams/png/$name.png"
  dot -Tsvg "$f" -o "docs/diagrams/svg/$name.svg"
done
```

The diagrams use a light background and high-contrast labels so they remain readable in printed reports
and IEEE submissions. The application UI itself uses the Obsidian Black dark palette.
