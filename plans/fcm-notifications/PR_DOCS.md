# Gerüst: PR-Beschreibung `coollabsio/coolify-docs` (Ziel `next`, D11 prüfen)

> - Das Docs-Repo hat kein PR-Template. Pflicht ist nur eine Beschreibung, sonst schließt `enforce-pr-standards.yml` den PR.
> - Titel (Präzedenz Gotify `coolify-docs#696`): `docs(notifications): add Firebase Cloud Messaging channel`
> - Kurz halten. Der Owner formuliert in eigenen Worten, die Stichpunkte unten sind nur Orientierung.

--- PR BODY ---

## Summary

[[1–2 Sätze: Docs für den neuen FCM-Channel aus coollabsio/coolify#NNNN.]]

## Changes

- New page: Notifications > Channels > Firebase Cloud Messaging (setup with a least-privilege service account, topic vs device token, troubleshooting)
- Added the channel to the channel overview table and the events page
- Sidebar entry in the channels `meta.json`

## Related

- Code: coollabsio/coolify#[[NNNN]]
- Discussion: https://github.com/coollabsio/coolify/discussions/12973

## Notes

- Should be merged together with or after the code PR. The feature ships with [[4.8.x]].
- AI assistance: [[gleiche ehrliche Angabe wie im Code-PR, ein Satz]]
- Checked locally with `bun run types:check` and `bun run build`.
