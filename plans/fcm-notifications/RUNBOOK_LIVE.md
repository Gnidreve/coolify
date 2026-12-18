# Runbook: Fork-Image auf die Live-Instanz bringen

Gilt für Coolify **v4.7.12** und das Image aus dem Workflow `fork-image` (Branch `live/v4.7.12-fcm`). Alle Schritte führt der Owner **auf dem Server als root** aus. `<TAG>` steht für den festen Tag, z. B. `4.7.12-fcm-e28243d`, nie für `4.7.12-fcm` ohne Commit.

Geprüft gegen `scripts/upgrade.sh` aus v4.7.12:
- Argumente: `LATEST_IMAGE`, `LATEST_HELPER_VERSION`, `REGISTRY_URL`, `SKIP_BACKUP`.
- `docker-compose.custom.yml` wird in den Zeilen 143–144 und 382–384 eingebunden.
- Helper-Version für 4.7.12 ist `1.0.19` (`upstream.json`).

## 0. Vorbedingungen

- [ ] Die Instanz läuft stabil auf 4.7.12: `docker inspect coolify --format '{{.Config.Image}}'` zeigt `…/coollabsio/coolify:4.7.12`.
- [ ] Das Image ist öffentlich und lässt sich holen: `docker pull ghcr.io/gnidreve/coolify:<TAG>`. Ist das Paket privat, vorher `docker login ghcr.io` mit einem Token mit `read:packages` ausführen. `upgrade.sh` reicht `/root/.docker/config.json` an den Helper weiter.

## 1. Auto-Update ausschalten

Im Coolify-UI: **Settings → Updates → „Automatic updates“ ausschalten** (`/settings/updates`). Sonst setzt ein nächtliches Update die Instanz auf das offizielle Image zurück, oder es scheitert an der Override-Datei.

## 2. Backup

```bash
DATE=$(date +%Y%m%d-%H%M%S)
docker exec coolify-db pg_dump -U coolify -d coolify -Fc > /root/coolify-db-before-fcm-$DATE.dump
cp /data/coolify/source/.env /root/coolify-env-before-fcm-$DATE
ls -lh /root/coolify-db-before-fcm-$DATE.dump   # muss deutlich größer als 0 sein
```

Benutzer und Datenbank stehen in `/data/coolify/source/.env` (`DB_USERNAME`, `DB_DATABASE`). Bei einer Standardinstallation sind beide `coolify`.

## 3. Override-Datei schreiben

**Zuerst prüfen, ob es die Datei schon gibt:**

```bash
cat /data/coolify/source/docker-compose.custom.yml 2>/dev/null || echo "keine vorhanden"
```

- **Keine vorhanden:** neu anlegen.
- **Vorhanden:** die beiden `image:`-Zeilen in die bestehenden Services einfügen, nichts anderes überschreiben. Vorher eine Kopie anlegen: `cp …custom.yml /root/custom.yml.bak-$DATE`.

```yaml
services:
  soketi:
    image: "ghcr.io/gnidreve/coolify:<TAG>"
  coolify:
    image: "ghcr.io/gnidreve/coolify:<TAG>"
```

`soketi` hat 0 Replikas, nutzt aber dasselbe Image. So holt `upgrade.sh` kein zweites Image.

Prüfen, dass Compose die Datei liest:

```bash
cd /data/coolify/source && docker compose --env-file .env \
  -f docker-compose.yml -f docker-compose.prod.yml -f docker-compose.custom.yml config --images | sort -u
```

Die Ausgabe muss `ghcr.io/gnidreve/coolify:<TAG>` enthalten und darf `coollabsio/coolify:` nicht mehr enthalten.

## 4. Wechseln

```bash
bash /data/coolify/source/upgrade.sh 4.7.12 1.0.19
```

Das Skript holt die Images, sichert `.env`, startet die Container neu und führt dabei die Migrationen aus. Das Protokoll liegt unter `/data/coolify/source/upgrade-*.log`. Mit `tail -f` auf die neueste Datei mitlesen.

## 5. Prüfen

- [ ] Das richtige Image läuft: `docker inspect coolify --format '{{.Config.Image}}'` zeigt `ghcr.io/gnidreve/coolify:<TAG>`.
- [ ] Die Migration ist gelaufen. `docker exec coolify php artisan migrate:status | grep fcm` zeigt `2026_12_18_000000_create_fcm_notification_settings_table … Ran`.
- [ ] Container und Horizon sind gesund: `docker ps` zeigt `coolify` als healthy, und `docker exec coolify php artisan horizon:status` meldet „running“.
- [ ] Im UI gibt es **Notifications → Firebase**. Die anderen Kanäle (E-Mail, Discord …) zeigen weiter ihre Einstellungen.
- [ ] **FCM einrichten:** Service-Account-JSON einfügen (wird nicht wieder angezeigt), Ziel Token oder Topic, aktivieren, „Send test“. Die Nachricht kommt an.
- [ ] **Ein echtes Event:** Für eine unkritische Anwendung „Deployment success“ aktivieren und deployen. Die Nachricht kommt an.
- [ ] In der Ansicht `/horizon` sind keine fehlgeschlagenen `SendMessageToFcmJob` zu sehen.

Ab hier läuft der **Beobachtungszeitraum** von 14 Tagen (PLAN.md, Phase 5, Gate 5). Beobachtungen nach Abschnitt 8 notieren: Startdatum, Image-Tag, Auffälligkeiten.

## 6. Ein neues Fork-Image einspielen

1. Neuer Push auf `live/v4.7.12-fcm` startet den Build.
2. Den neuen festen Tag in die Override-Datei eintragen.
3. Schritt 2 (Backup) wiederholen, dann Schritt 4 und 5.

### 6a. Schnell-Update mit wanderndem Tag (vom Owner so gewählt)

Die Override-Datei zeigt auf `ghcr.io/gnidreve/coolify:4.7.12-fcm`. Jeder Build verschiebt diesen Tag. **`docker restart` holt kein neues Image**, nötig sind `pull` und `up`. Aus dem Coolify-Web-Terminal heraus muss das mit `nohup` laufen, weil das Terminal beim Neustart von `coolify` abbricht:

```bash
cd /data/coolify/source
nohup sh -c 'F="--env-file .env -f docker-compose.yml -f docker-compose.prod.yml -f docker-compose.custom.yml"; docker compose $F pull coolify && docker compose $F up -d --no-deps coolify' > /root/fcm-redeploy.log 2>&1 &
```

Nachteil: Es gibt keinen festen Stand mehr, auf den man zurückgehen kann. Der feste Tag `…-fcm-<sha7>` jedes Builds bleibt aber in GHCR erhalten und lässt sich bei Bedarf wieder eintragen.

## 7. Zurück zum offiziellen Image (Rollback)

```bash
# Override entfernen bzw. die zwei image-Zeilen löschen
mv /data/coolify/source/docker-compose.custom.yml /root/custom.yml.fcm-$DATE   # nur, wenn sie allein für FCM da war
bash /data/coolify/source/upgrade.sh 4.7.12 1.0.19
```

- **Tabelle `fcm_notification_settings`:** Sie bleibt in der Datenbank. Das offizielle Image kennt sie nicht und ignoriert sie, sie stört also nicht.
- **Ganz sauber zurück:** das Backup aus Schritt 2 einspielen. Dabei gehen Änderungen seit dem Wechsel verloren:

  ```bash
  docker exec -i coolify-db pg_restore -U coolify -d coolify --clean --if-exists < /root/coolify-db-before-fcm-$DATE.dump
  ```

  Alternativ, ohne Datenverlust:

  ```sql
  DROP TABLE fcm_notification_settings;
  DELETE FROM migrations WHERE migration = '2026_12_18_000000_create_fcm_notification_settings_table';
  ```

## 8. Später: Update auf ein offizielles Release

**Vor jedem offiziellen Update** muss der Override weg (Schritt 7). Sonst läuft nach dem Update weiter das Fork-Image mit dem alten Code.

- **FCM ist upstream gemergt:**
  - Ist die Migration im Merge unverändert (gleicher Dateiname), läuft das offizielle Release ohne weiteres Zutun.
  - Hat der Maintainer die Migration geändert oder umbenannt, scheitert die offizielle Migration an der schon vorhandenen Tabelle. Dann vor dem Update die beiden SQL-Befehle aus Schritt 7 ausführen. Die FCM-Einstellungen müssen danach neu eingetragen werden.
- **FCM ist upstream nicht gemergt:** Für das neue Release braucht es einen neuen Backport-Branch und einen neuen Build.
