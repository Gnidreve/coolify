# Gerüst: PR-Beschreibung `coollabsio/coolify` (Ziel `next`)

> **Regeln für dieses Gerüst** (Details in PLAN.md 4.3 und 9.2):
> - Titel: `feat(notifications): add Firebase Cloud Messaging notification channel`
> - Alles unter der Linie `--- PR BODY ---` geht in den PR. Die Hinweise in `[[…]]` sind für den Owner und werden vor dem Absenden entfernt.
> - Die HTML-Kommentare des Original-Templates sind hier schon entfernt (Längenlimit 2500 Zeichen). Abschnittsüberschriften und das Contributor Agreement bleiben wörtlich.
> - **Changes** und **Why** schreibt der Owner selbst. Der Agent füllt sie nicht.
> - Keine Emojis, kein Attribution-Footer, höchstens 5 Code-Referenzen (keine Dateipfade, keine `name()`-Schreibweise), keine Zusatzabschnitte (der Live-Betrieb steht unter Testing).
> - Länge vor dem Absenden messen: `wc -m` auf den finalen Text. **Budget:** Das Gerüst ohne Platzhalter hat etwa 1400 Zeichen (gemessen 2026-12-18). Für Changes, Why, AI-Angabe und Zahlen bleiben also **etwa 1100 Zeichen**. Der Bot misst roh (siehe PLAN.md 4.3). Was nicht passt (ausführliches Testprotokoll, Live-Log), kommt als Kommentar in die Discussion und wird verlinkt.
> - PR mit „Allow edits by maintainers“ öffnen, und zwar vom Account des Owners.

--- PR BODY ---

## Changes

[[Owner, eigene Worte, 3–5 Bullets. Stichpunkte zur Orientierung, nicht zum Kopieren:
neuer Channel unter Notifications; Service-Account-JSON + Topic oder Device-Token; alle Events wie bei Gotify;
REST-API + MCP; Secret write-only im UI (falls D3 so entschieden, mit einem Halbsatz warum); keine neue Dependency]]

-

## Preview

[[Screenshot Settings-Seite + Screenshot der Notification auf dem Gerät]]

## Why

[[Owner, eigene Worte: warum FCM statt Pushover/Gotify/Webhook-Relay und warum es für andere nützlich ist. Use Case generisch halten, keine eigenen Projekte nennen (PLAN.md 4.5).]]

## Issues

- Discussion: [[#NNNN]]
- Docs: coollabsio/coolify-docs#[[NNN]]

## Category

- [ ] Bug fix
- [ ] Improvement
- [x] New feature
- [ ] Adding new one click service
- [ ] Fixing or updating existing one click service

## AI Assistance

- [ ] AI was NOT used to create this PR
- [x] AI was used (please describe below)

**If AI was used:**

- Tools used: Claude Code
- How extensively: [[ehrlich, konkret, kurz, z. B.: "Implementation with Claude Code, following the Gotify PR (#11746). I reviewed every change, made the design decisions, and run it in production. Changes and Why are my own."]]

## Testing

[[Agent füllt aus den Belegen (PLAN.md Abschnitt 8). So knapp bleiben, das Budget ist eng.]]
- [[N]] tests pass on SQLite and PostgreSQL.
- No device needed: Firebase project, service account with "Firebase Cloud Messaging API Admin", paste JSON, topic `coolify-test`, Send test, job succeeds in Horizon.
- Live on my instance (v4.7.12 backport) since [[Datum]], [[N]] notifications delivered.

## Contributor Agreement

> [!IMPORTANT]
>
> - [ ] I have read and understood the [contributor guidelines](https://github.com/coollabsio/coolify/blob/HEAD/CONTRIBUTING.md). If I have failed to follow any guideline, I understand that this PR may be closed without review.
> - [ ] I have searched [existing issues](https://github.com/coollabsio/coolify/issues) and [pull requests](https://github.com/coollabsio/coolify/pulls) (including closed ones) to ensure this isn't a duplicate.
> - [ ] I have tested all the changes thoroughly with a local development instance of Coolify and I am confident that they will work as expected when a maintainer tests them.

[[Die drei Kästchen hakt der Owner ab, wenn sie zutreffen.]]
