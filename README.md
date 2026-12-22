# Trackstar – Anfragen-Tracker für die Tischlerei Brinkmann

**Ziel: Keine Kundenanfrage bleibt mehr liegen.** Jede offene Anfrage hat einen Zuständigen, einen nächsten Schritt und ein Fälligkeitsdatum, egal ob sie per Telefon, E-Mail, Website, WhatsApp oder persönlich kam.

**Live-Demo:** https://tischlerei.sep-7.de (Zugangsdaten für den Passwortschutz stehen in der Bewerbungsmail) · **Screenshots:** [docs/screenshots](docs/screenshots)

## 1. Start in unter 5 Minuten

Voraussetzung ist nur [Docker](https://www.docker.com/products/docker-desktop/), alles Weitere steckt im Container.

```bash
git clone https://github.com/SEP777/mint_tischlerei_trackstar.git && cd mint_tischlerei_trackstar
docker compose up -d --build        # danach http://localhost:8080 öffnen
```

Beispieldaten entstehen automatisch. Anmelden mit `sabine@tischlerei.test` (Büro), `thomas@tischlerei.test` (Monteur) oder `herr.brinkmann@tischlerei.test` (Inhaber, verwaltet zusätzlich die Textbausteine). Das Passwort ist jeweils `trackstar`.

## 2. Entscheidungen

- **Der nächste Schritt steht im Mittelpunkt, nicht der Status.** Eine Anfrage bleibt liegen, wenn niemand weiß, was als Nächstes zu tun ist. Deshalb sind *nächster Schritt* und *Fälligkeit* Pflichtfelder. Eine Statusspalte habe ich bewusst wieder entfernt: Pflegeaufwand, der nichts bewegt.
- **Erfassen wird nie blockiert.** Ohne Zuständigen landet die Anfrage sichtbar unter *Niemand zuständig*.
- **Eine Web-App statt einer nativen App.** Monteure haben nur ihr Handy. Dort zeigt die App Karten mit großen Knöpfen, ohne Installation.
- **Laravel und Vue über Inertia.** Das ist der Standardweg von Laravel, ohne eigene API, bewusst schlicht gehalten. Jeder Mitarbeiter hat einen eigenen Login, denn ohne ihn gäbe es kein „Meine“ und kein „wer hat das geändert“.
- **Docker-Paket mit Apache im Container**, damit ein Betrieb ohne IT nichts konfigurieren muss ([docs/SERVER.md](docs/SERVER.md)).
- **Automatisch getestet vor jedem Update.** Jeder Push läuft durch 28 Tests gegen PostgreSQL und einen Docker-Build. Nur wenn alles grün ist, wird automatisch deployt.
- **Design.** Aus [drei Entwürfen](docs/mockups/design-varianten.html) habe ich „Eiche & Kreide“ gewählt: ruhig, mit dezentem Holzbezug, dazu ein Dunkelmodus.

## 3. Annahmen

- Alle Mitarbeiter haben ein Smartphone mit Browser und meist Internet.
- Anfragen werden von Hand erfasst. Anrufe werden mitgeschrieben, Mails und WhatsApp-Nachrichten kurz übertragen.
- Bei 28 Mitarbeitern darf jeder alle Anfragen sehen und bearbeiten. Statt Rechten gibt es Transparenz: Jede Änderung wird mit Namen gespeichert.
- Angebote und Rechnungen bleiben in der bestehenden Software; Trackstar deckt die Zeit **bis** zum Auftrag ab.

## 4. Bewusst weggelassen

- **Automatische Anbindung** von Postfach, WhatsApp und Website-Formular. Das ist aufwendig, und zuerst sollte klar sein, wo am meisten verloren geht.
- **Benachrichtigungen, Kalender, Angebote und Rechnungen.**
- **Benutzerverwaltung** (die Demo-Benutzer kommen aus den Beispieldaten), feinere Rechte, „Wieder öffnen“ und die Anzeige des Verlaufs, der schon gespeichert wird.

## 5. Eigene Idee: Nachvollziehbarkeit ohne Mehraufwand

Der Inhaber muss sehen, **wo** etwas hängt, und nichts darf still verschwinden. Deshalb hinterlässt jede wichtige Aktion eine Spur:

- **Erledigen nur mit Vermerk.** Die App fragt „Was wurde gemacht?“, zum Beispiel „Angebot geschrieben und per Mail geschickt“. Der Vermerk erscheint unter *Vergangene Aufträge*.
- **Löschen nur mit Begründung.** Unter *Gelöscht* bleibt sichtbar: wer, wann, warum.
- **„Zuletzt geändert von … um …“** steht in jeder geöffneten Anfrage.
- **Textbausteine:** Die drei zuletzt verwendeten stehen oben, sodass das Büro in Sekunden erfasst. Freitext geht immer.

## 6. Was ich mit 2 weiteren Wochen machen würde

1. **Aus Anfragen werden Aufgaben, aus Kunden eine Kundenakte:** Beim Erledigen fragt die App „Folgeaufgabe anlegen?“ ([docs/IDEEN.md](docs/IDEEN.md)).
2. **Morgenübersicht per Mail oder Push:** was heute fällig, überfällig oder unverteilt ist, damit der Chef in 10 Sekunden sieht, ob etwas brennt.
3. **Website-Formular anbinden**, danach Verlauf, „Wieder öffnen“, Benutzerverwaltung, Baustellenfotos und Backups. Dazu ein Praxistest mit dem Büro und zwei Monteuren.

## 7. Drei Fragen an den Inhaber

1. **Über welchen Weg gehen heute die meisten Anfragen verloren?** WhatsApp, Anrufe auf der Baustelle oder das Postfach?
2. **Wer soll unverteilte Anfragen zuteilen, und wie schnell?** Das Büro oder Sie selbst?
3. **Wo endet Trackstar?** Beim Angebot oder erst in Ihrer Rechnungssoftware?

## KI-Einsatz

Ich habe mit **Claude Code** (Anthropic) als Pair-Programmer gearbeitet. **Von mir:** Anforderungen und alle fachlichen Entscheidungen (Pflichtfelder, Erledigen mit Vermerk, Löschen mit Begründung, Rechte, Wegfall des Status), Designauswahl, Logo, Betrieb auf meinem Server mit Domain und HTTPS sowie das Prüfen und Nachsteuern jedes Schritts. **Von der KI:** der größte Teil von Code, Tests, Docker- und CI-Konfiguration sowie Entwürfe von Mockups, Serveranleitung und README nach meinen Vorgaben.
