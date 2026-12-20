# Trackstar auf einem Linux-Server installieren

Ziel: **https://tischlerei.sep-7.de** auf einem Server, auf dem schon andere Anwendungen laufen.

Trackstar bringt alles im Container mit (PHP 8.3, Apache, Laravel, PostgreSQL 17).
Was auf dem Server schon installiert ist (PHP, Postgres, npm), wird **nicht** benutzt und **nicht** verändert.
Der vorhandene Webserver (Nginx oder Apache) leitet nur die neue Subdomain an den Container weiter und kümmert sich um HTTPS.

```
Internet ──HTTPS──> Nginx/Apache auf dem Server ──> 127.0.0.1:8080 ──> Trackstar-Container ──> Postgres-Container
                     (wie bisher, + 1 Subdomain)     (nur lokal erreichbar)
```

Alle Befehle als Benutzer mit `sudo`-Rechten. Annahme: Ubuntu oder Debian.

---

## Schritt 0 – Subdomain bei IONOS

Im IONOS-Kundenbereich: Domains & SSL → `sep-7.de` → Subdomain `tischlerei` anlegen → DNS:
**A-Record** auf die IP des Servers (dieselbe IP wie die Notes-Domain; ggf. auch AAAA für IPv6).

Prüfen (kann ein paar Minuten dauern):

```bash
dig +short tischlerei.sep-7.de     # muss die Server-IP zeigen
```

## Schritt 1 – Bestandsaufnahme auf dem Server

```bash
docker --version && docker compose version     # Docker da?
sudo ss -tlnp | grep -E ':(80|443|8080) '      # welcher Webserver läuft, ist 8080 frei?
```

- **Docker fehlt** → installieren: `curl -fsSL https://get.docker.com | sudo sh`
- In der `ss`-Ausgabe steht `nginx` oder `apache2` bei Port 80/443 → merken, das entscheidet Schritt 4.
- **Port 8080 ist belegt** → in Schritt 2 einen freien Port nehmen, z. B. `APP_PORT=8091`.

## Schritt 2 – Projekt holen und einstellen

```bash
sudo git clone https://github.com/SEP777/mint_tischlerei_trackstar.git /opt/trackstar
cd /opt/trackstar
```

> Das Repo ist privat? Dann entweder auf GitHub auf *Public* stellen oder einen **Deploy Key** nutzen:
> `sudo ssh-keygen -t ed25519 -f /root/.ssh/trackstar -N ""`, den Inhalt von `/root/.ssh/trackstar.pub`
> auf GitHub unter Repo → Settings → Deploy keys eintragen (nur lesen), dann klonen mit
> `sudo GIT_SSH_COMMAND="ssh -i /root/.ssh/trackstar" git clone git@github.com:SEP777/mint_tischlerei_trackstar.git /opt/trackstar`

Einstellungen anlegen (eigenes, zufälliges Datenbank-Passwort):

```bash
sudo tee /opt/trackstar/.env > /dev/null <<EOF
APP_URL=https://tischlerei.sep-7.de
APP_PORT=8080
DB_PASSWORD=$(openssl rand -hex 16)
EOF
```

## Schritt 3 – Container bauen und starten

```bash
cd /opt/trackstar
sudo docker compose up -d --build          # erster Build: ein paar Minuten
curl -sI http://127.0.0.1:8080 | head -1   # → HTTP/1.1 200 OK
```

Datenbank, Tabellen und Beispieldaten werden beim ersten Start automatisch angelegt.
Die Container starten nach einem Server-Neustart von selbst (`restart: unless-stopped`).

## Schritt 4 – Subdomain im Webserver einrichten

Zuerst einen Passwortschutz anlegen. **Trackstar hat im Prototyp noch kein Login** – ohne diesen Schutz
könnte jeder mit dem Link Anfragen sehen und ändern.

### Variante A: Nginx

```bash
sudo apt install -y apache2-utils
sudo htpasswd -c /etc/nginx/.htpasswd-trackstar mintcode     # Passwort wird abgefragt

sudo tee /etc/nginx/sites-available/tischlerei.sep-7.de > /dev/null <<'EOF'
server {
    listen 80;
    server_name tischlerei.sep-7.de;

    auth_basic "Trackstar";
    auth_basic_user_file /etc/nginx/.htpasswd-trackstar;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
EOF
sudo ln -s /etc/nginx/sites-available/tischlerei.sep-7.de /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### Variante B: Apache

```bash
sudo a2enmod proxy proxy_http headers
sudo htpasswd -c /etc/apache2/.htpasswd-trackstar mintcode    # Passwort wird abgefragt

sudo tee /etc/apache2/sites-available/tischlerei.sep-7.de.conf > /dev/null <<'EOF'
<VirtualHost *:80>
    ServerName tischlerei.sep-7.de

    <Location />
        AuthType Basic
        AuthName "Trackstar"
        AuthUserFile /etc/apache2/.htpasswd-trackstar
        Require valid-user
    </Location>

    ProxyPreserveHost On
    RequestHeader set X-Forwarded-Proto expr=%{REQUEST_SCHEME}
    ProxyPass        / http://127.0.0.1:8080/
    ProxyPassReverse / http://127.0.0.1:8080/
</VirtualHost>
EOF
sudo a2ensite tischlerei.sep-7.de
sudo apache2ctl configtest && sudo systemctl reload apache2
```

Port 8080 anders gewählt? Dann in der Konfiguration oben ebenfalls anpassen.

## Schritt 5 – HTTPS (Let's Encrypt)

```bash
sudo certbot --nginx  -d tischlerei.sep-7.de    # bei Nginx
sudo certbot --apache -d tischlerei.sep-7.de    # bei Apache
```

Certbot ist auf dem Server vermutlich schon da (für Notes). Sonst: `sudo apt install -y certbot python3-certbot-nginx` (bzw. `-apache`).
Bei der Frage nach Weiterleitung von HTTP auf HTTPS: **ja**.

Fertig → **https://tischlerei.sep-7.de** (Benutzer `mintcode` + das gewählte Passwort).

---

## Schritt 6 – Automatisches Deployment über GitHub (einmalig einrichten)

Ablauf danach bei **jedem Push oder Merge auf `main`**:

```
Push auf main ──> GitHub Actions: Tests gegen Postgres + Docker-Build
                     │ alles grün?
                     ├── nein → Abbruch, Server bleibt unverändert
                     └── ja   → SSH zum Server → scripts/deploy.sh (git pull + docker compose up -d --build)
```

Bei Pull Requests laufen nur die Tests, deployt wird erst nach dem Merge.

**1. Auf dem Server** einen eigenen Schlüssel nur fürs Deployment anlegen. Die Zeile in `authorized_keys`
erzwingt, dass dieser Schlüssel **ausschließlich** das Deploy-Skript ausführen darf – keine Shell, kein Tunnel.

```bash
cd /opt/trackstar && git pull                    # holt scripts/deploy.sh auf den Server
ssh-keygen -t ed25519 -f /root/.ssh/github_deploy -N "" -C github-deploy
echo "command=\"sh /opt/trackstar/scripts/deploy.sh\",no-port-forwarding,no-agent-forwarding,no-X11-forwarding,no-pty $(cat /root/.ssh/github_deploy.pub)" >> /root/.ssh/authorized_keys
```

**2. Drei Werte für GitHub ausgeben:**

```bash
cat /root/.ssh/github_deploy              # → DEPLOY_SSH_KEY (alles, inkl. BEGIN/END-Zeilen)
ssh-keyscan -t ed25519 tischlerei.sep-7.de  # → DEPLOY_KNOWN_HOSTS (die Zeile ohne #)
```

**3. Auf GitHub** im Repo → Settings → Secrets and variables → Actions → *New repository secret*:

| Name | Wert |
|---|---|
| `DEPLOY_SSH_KEY` | privater Schlüssel aus Schritt 2 |
| `DEPLOY_KNOWN_HOSTS` | Zeile aus `ssh-keyscan` (schützt davor, mit einem falschen Server zu reden) |
| `DEPLOY_HOST` | `tischlerei.sep-7.de` |

**4. Privaten Schlüssel vom Server löschen** – er wird dort nicht gebraucht, nur bei GitHub:

```bash
rm /root/.ssh/github_deploy
```

**5. Testen:** auf GitHub unter *Actions* den letzten Lauf von „Tests und Deploy“ öffnen → *Re-run all jobs*.
Im Job „deploy“ steht am Ende `Deploy fertig: <Commit>`.

Empfohlen: Repo → Settings → Branches → Regel für `main` → *Require status checks to pass* mit „tests“.
Dann lässt sich auch kein Pull Request mit roten Tests mergen.

---

## Betrieb

| Aufgabe | Befehl (in `/opt/trackstar`) |
|---|---|
| Neue Version einspielen | passiert automatisch (Schritt 6); von Hand: `sh scripts/deploy.sh` |
| Logs ansehen | `sudo docker compose logs -f app` |
| Stoppen / Starten | `sudo docker compose stop` / `sudo docker compose start` |
| Beispieldaten komplett zurücksetzen | `sudo docker compose down -v && sudo docker compose up -d` |
| Datenbank-Backup | `sudo docker compose exec db pg_dump -U trackstar trackstar > backup.sql` |

**Was Notes betrifft:** nichts. Trackstar nutzt eigene Container, eine eigene Datenbank im Container
(nicht den Postgres des Servers) und lauscht nur auf `127.0.0.1:8080`. Am Server ändert sich nur:
Docker (falls neu), eine Webserver-Datei für die Subdomain und ein Zertifikat.
