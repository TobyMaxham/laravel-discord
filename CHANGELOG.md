# Changelog

Das Format folgt [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
die Versionen folgen [Semantic Versioning](https://semver.org/lang/de/).

## [Unreleased]

### Hinzugefügt

- Webhook für `discord-gateway` mit Signaturprüfung und Schutz vor doppelten Events
- Handler für Slash-Commands, Buttons, Select-Menüs und Events, global oder je Bot
- Antworten mit Text, Embeds, Buttons und Select-Menüs
- `DiscordClient` für eigene Aufrufe der Discord-API
- Befehle `discord:connect`, `discord:register`, `discord:status` und `make:discord-command`
- `Discord::fake()` für Tests
