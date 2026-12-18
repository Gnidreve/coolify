# Gerüst: GitHub Discussion (Phase 0)

> **Der Owner schreibt diesen Text selbst, auf Englisch.** Hier stehen nur Struktur und Stichpunkte.
> Ort: `coollabsio/coolify` → Discussions → General (Link aus CONTRIBUTING.md).
> Vorher nach Duplikaten suchen: `fcm`, `firebase`, `push notification`, auch in geschlossenen Issues und PRs.

**Titel (Vorschlag):** `Firebase Cloud Messaging (FCM) as a notification channel`

## Abschnitte und Stichpunkte

1. **Who I am / context**
   - nutzt Coolify seit langem, eigene Live-Instanz
   - Use Case **generisch** halten (PLAN.md 4.5): Alerts sollen in Apps landen, deren Firebase-Projekt man selbst kontrolliert. Keine eigenen Projekte nennen.

2. **Problem**
   - Pushover und Gotify brauchen eine separate App. Viele Teams haben schon ein Firebase-Projekt (für eine eigene App oder Web Push) und wollen Alerts dort empfangen.
   - Webhook-Channel + eigener Relay-Dienst wäre der Umweg: zusätzlicher Service, zusätzliche Angriffsfläche

3. **Proposal (kurz, technisch)**
   - neuer Channel neben Gotify/ntfy, gleiches Muster (Settings-Tabelle, Channel, Job, DTO, Livewire, API, MCP)
   - FCM HTTP v1, fester Host, Service-Account-JSON, Ziel = Topic oder Device-Token
   - keine neue Dependency (`firebase/php-jwt` ist schon da)

4. **Scope / non-goals**
   - kein Legacy-API, kein Multicast, keine Conditions

5. **Offer**
   - „I'd implement it following the Gotify PR (#11746) and run it on my own instance before opening the PR. Docs PR included.“
   - Frage an die Maintainer: Ist das gewünscht? Präferenz für Topic vs Token?

## Später ergänzen (als Kommentar in der Discussion, nicht im PR)

- ausführliches Testprotokoll (PLAN.md, Abschnitt 8): Live-Zeitraum, Events, Testergebnisse
- Links zu Code-PR und Docs-PR
