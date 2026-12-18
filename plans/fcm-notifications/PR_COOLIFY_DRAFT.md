# Entwurf: PR-Body (Stand 2026-12-18)

> Aus den Texten des Owners zusammengesetzt. Platzhalter: Bild-URLs, `#00000`, `000`, `0000-00-00`. Länge mit realistischen Bild-URLs: 2467 von 2500 Zeichen.
> Messen: `awk 'f;/^--- PR BODY ---$/{f=1}' PR_COOLIFY_DRAFT.md | wc -m`

--- PR BODY ---
## Changes

- New notification channel "Firebase Cloud Messaging"
- Form to connect a Firebase project: service account JSON (write-only) and a topic or device token as target
- Provides the same events as every other notification provider
- REST API and MCP support

## Preview

![settings](https://github.com/user-attachments/assets/00000000-0000-0000-0000-000000000000) ![device](https://github.com/user-attachments/assets/00000000-0000-0000-0000-000000000000)

## Why

I started using Coolify around two years ago, and since then I never had to SSH into that server again. A project of mine would be so much better software if it could use push notifications via FCM.

Today you would have to host your own relay in Coolify, only to receive Coolify's webhook notifications and forward the parsed data to Firebase. Yes, I did this, and I am still doing it.

The recently merged ntfy and Gotify channels are pretty similar, so I followed the Gotify pull request closely. I hope it gets received as a good extension to the software we love to call Coolify.

## Issues

- Discussion: #00000
- Docs: coollabsio/coolify-docs#000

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
- How extensively: I used AI. Of course I did. Claude Code wrote most of the code. I made the design decisions, reviewed every change and run it on my own instance.

## Testing

- 000 tests pass (SQLite and PostgreSQL).
- No device needed: service account JSON, topic `coolify-test`, Send test, job succeeds in Horizon.
- Running on my instance (v4.7.12 backport) since 0000-00-00.

## Contributor Agreement

> [!IMPORTANT]
>
> - [ ] I have read and understood the [contributor guidelines](https://github.com/coollabsio/coolify/blob/HEAD/CONTRIBUTING.md). If I have failed to follow any guideline, I understand that this PR may be closed without review.
> - [ ] I have searched [existing issues](https://github.com/coollabsio/coolify/issues) and [pull requests](https://github.com/coollabsio/coolify/pulls) (including closed ones) to ensure this isn't a duplicate.
> - [ ] I have tested all the changes thoroughly with a local development instance of Coolify and I am confident that they will work as expected when a maintainer tests them.
