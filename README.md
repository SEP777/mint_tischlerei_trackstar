# Trackstar – Anfragen-Tracker der Tischlerei Brinkmann

**Ziel: Keine Kundenanfrage bleibt mehr liegen.** Jede offene Anfrage hat einen Zuständigen, einen nächsten Schritt und ein Fälligkeitsdatum, egal über welchen Kanal sie kam.

**Live-Demo:** https://tischlerei.sep-7.de (Zugang siehe Bewerbungsmail) · **Screenshots:** [docs/screenshots](docs/screenshots)

## 1. Start in unter 5 Minuten

Voraussetzung ist nur [Docker](https://www.docker.com/products/docker-desktop/).

```bash
git clone https://github.com/SEP777/mint_tischlerei_trackstar.git && cd mint_tischlerei_trackstar
docker compose up -d --build        # danach http://localhost:8080 öffnen
```

Anmelden mit `sabine@tischlerei.test` (Büro), `thomas@tischlerei.test` (Monteur) oder `herr.brinkmann@tischlerei.test` (Inhaber, verwaltet zusätzlich die Textbausteine). Passwort jeweils `trackstar`.

## 2. Entscheidungen

- **Der nächste Schritt steht im Mittelpunkt, nicht der Status.** Eine Anfrage bleibt liegen, wenn niemand weiß, was als Nächstes zu tun ist. Deshalb sind *nächster Schritt* und *Fälligkeit* Pflichtfelder. Ein fehlender Zuständiger blockiert nicht: Die Anfrage steht dann unter *Niemand zuständig*.
- **Web-App statt nativer App.** Monteure haben nur ihr Handy: Karten mit großen Knöpfen, ohne Installation.
- **Laravel und Vue über Inertia**, der Standardweg von Laravel, bewusst schlicht. Jeder hat einen eigenen Login, sonst gäbe es kein „Meine“ und kein „wer hat das geändert“.
- **Docker-Paket mit Apache im Container**, damit ein Betrieb ohne IT nichts konfigurieren muss ([docs/SERVER.md](docs/SERVER.md)).
- **Automatische Tests vor jedem Update:** 28 Tests gegen PostgreSQL und ein Docker-Build; nur wenn alles grün ist, wird deployt.
- **Design.** Das Design ist bewusst zum Thema Tischlerei gewählt, mit Braun- und Grüntönen und einem Dunkelmodus ([Entwürfe](docs/mockups/design-varianten.html)).

## 3. Annahmen

- Alle Mitarbeiter haben ein Smartphone mit Browser und meist Internet.
- Anfragen werden von Hand erfasst (Anruf mitschreiben, Mail oder WhatsApp kurz übertragen).
- Jeder Mitarbeiter darf alle Anfragen sehen und bearbeiten. Statt Rechten gibt es Transparenz: Jede Änderung wird mit Namen gespeichert.

## 4. Bewusst weggelassen

- **Automatische Anbindung von Postfach, WhatsApp und Website-Formular.** Zuerst muss geklärt werden, welche Programme der Betrieb nutzt und auf welche Weise. Technisch macht das viel aus: Nicht jeder arbeitet mit Outlook, und WhatsApp setzt für eine Anbindung ein Business-Konto voraus.
- **Benachrichtigungen, Kalender, Angebote und Rechnungen.** Auch hier sind zuerst Rahmenbedingungen zu klären. Eine eigene Verwaltung für Angebote und Rechnungen ginge zudem über eine schlanke Hilfssoftware hinaus; das wäre bereits der Einstieg in ein ERP.
- **Benutzerverwaltung und feinere Rechte.** Die Mitarbeiter sind für die Demo fest angelegt.
- **Verlauf und „Wieder öffnen“.** Änderungen werden bereits gespeichert, aber noch nicht angezeigt. Abgeschlossene Anfragen lassen sich noch nicht erneut öffnen.

## 5. Eigene Idee: Nachvollziehbarkeit ohne Mehraufwand

Nichts darf still liegen bleiben oder verschwinden, deshalb hinterlässt jede wichtige Aktion eine Spur:

- **Erledigen nur mit Vermerk.** Die App fragt „Was wurde gemacht?“; der Vermerk erscheint unter *Vergangene Aufträge*.
- **Löschen nur mit Begründung.** Unter *Gelöscht* bleibt sichtbar: wer, wann, warum.
- **„Zuletzt geändert von … um …“** steht in jeder geöffneten Anfrage.
- **Textbausteine für den nächsten Schritt.** Häufige Schritte wie „Aufmaß vor Ort“ sind mit einem Klick gewählt, die zuletzt genutzten stehen vorn. Eigener Text ist jederzeit möglich.

## 6. Was ich mit 2 weiteren Wochen machen würde

1. **Aus Anfragen werden Aufgaben, aus Kunden eine Kundenakte:** Beim Erledigen fragt die App „Folgeaufgabe anlegen?“ ([docs/IDEEN.md](docs/IDEEN.md)).
2. **Morgenübersicht per Mail oder Push**, damit der Chef in 10 Sekunden sieht, ob etwas brennt.
3. **Website-Formular anbinden**, Verlauf, „Wieder öffnen“, Benutzerverwaltung, Backups sowie das Hinterlegen von Fotos zum Sachstand und, bei der Umsetzung als Aufgaben, von Dokumenten wie Angeboten oder Lieferscheinen.

## 7. Drei Fragen an den Inhaber

1. **Über welchen Weg gehen heute die meisten Anfragen verloren?** WhatsApp, Anrufe, persönliche Gespräche oder das Postfach?
2. **Wer soll unverteilte Anfragen zuteilen, und wie schnell?** Das Büro oder Sie selbst?
3. **Wo endet Trackstar?** Beim Erfassen von Anfragen oder erst in Ihrer Rechnungssoftware?

## KI-Einsatz

Ich habe mit **Claude Code** als Pair-Programmer gearbeitet. **Von mir:** Konzept, Anforderungen und alle fachlichen Entscheidungen, Design und Logo, Serverbetrieb mit Domain und HTTPS sowie die Abnahme jedes Schritts im Browser. **Mit der KI umgesetzt:** Code, Tests, Docker- und CI-Konfiguration nach diesen Vorgaben; Texte hat sie vorformuliert und ich überarbeitet.
