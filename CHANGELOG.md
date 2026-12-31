# Changelog

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Webhook for `discord-gateway` with signature verification and protection against duplicate events
- Handlers for slash commands, buttons, select menus and events, global or per bot
- Replies with text, embeds, buttons and select menus
- `DiscordClient` for your own Discord API calls
- Commands `discord:connect`, `discord:register`, `discord:status` and `make:discord-command`
- `Discord::fake()` for tests
