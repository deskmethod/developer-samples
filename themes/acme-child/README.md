# Acme Child

Sample DeskMethod client theme `acme/child`, a child of Forma with no PHP. It replaces the maintenance page and adds two settings, the page title and a link to a status page, that the merchant edits in **Themes → Acme Child → Configure**.

1. Copy this folder to `themes/acme/child` in your installation.
2. Build the front end in the theme folder: `npx deskmethod-extension build`.
3. In **Themes** (`/admin/themes`), install **Acme Child**, then activate it.

Declaring `settings` replaces Forma's settings: Forma's own Appearance screen is not offered for this theme, and its layouts use their built-in values.

See the [main README](../../README.md) and [Create a child theme](https://developers.deskmethod.com/themes/child-themes).
