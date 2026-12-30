# Multi-world servers

MyAAC supports a TFS multi-world server: one database, several worlds, each run by
its own game process. The worlds come from the `worlds` table (`id`, `name`, `ip`,
`port`, `port_status`). Characters, houses and guilds carry a `world_id`; accounts,
coins and premium are shared by every world.

No setup needed: with two or more rows in `worlds` (and `players.world_id`), the
site switches to multi-world. The only option is about character names (below).

## What changes

- **World selector** on Who is online, Highscores, Guilds and Houses
  (`?world=<id>`, `?world=0` for every world). The choice is kept for the session.
  Houses always show one world, because house ids repeat in every world.
- **Character creation** (account registration and Create Character) asks for the
  world. `characters_per_account` counts the characters of the chosen world.
- **Character names** are unique in every world by default. A server that allows
  the same name in different worlds can turn off *Unique Character Names in every
  World* (`core.multiworld_unique_names`, Settings > Accounts): new names and name
  changes are then checked in the character's own world only.
- **Character page**: links name the world (`characters/<name>?world=<id>`). A name
  that exists in more than one world, opened without a world, lists them.
  The page shows the character's world.
- **Account management**: the character list shows each character's world. Edit,
  change name and delete pick the character by world, and a new name is checked in
  the character's own world.
- **Guilds**: a guild belongs to its leader's world. Guild names are unique per
  world, and invitations go to characters of the guild's world.
- **Server status**: each world is queried on its own status port. The site is
  online while any world is, and the player count adds up every world. Who is
  online lists every world's status.
- **Team** and **Last kills** show the world of each character.

## config.lua

MyAAC reads the database settings from the server's `config.lua` (the one of world 1
is enough). Values that refer to another key, such as `worldName = serverName`,
are resolved.

## Web server

Point `server_path` to a world's folder (its `config.lua` and `data/`).
