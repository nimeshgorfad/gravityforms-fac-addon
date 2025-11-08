# Gravity Forms FAC Addon

A small WordPress plugin that integrates Gravity Forms with the FAC (First Atlantic Commerce) functionality.

This repository contains the plugin source files used to add FAC-specific features to Gravity Forms.

## Contents

- `gravityforms-fac-addon.php` – Main plugin bootstrap file.
- `class-gf-fac.php` – Core class implementing the addon's functionality.

## Features

- Adds FAC-related hooks and helpers for Gravity Forms.
- Lightweight, intended to be used as a drop-in plugin in WordPress sites running Gravity Forms.

## Installation

1. Copy the `gravityforms-fac-addon` folder into your site's `wp-content/plugins/` directory.
2. Activate the plugin in the WordPress admin under Plugins → Installed Plugins.

Or, using WP-CLI (if available):

```powershell
# From the WordPress install root
wp plugin install gravityforms-fac-addon --activate
```

(If the plugin folder is local, upload or rsync it into `wp-content/plugins/` first.)

## Usage

Once activated, the addon hooks into Gravity Forms. There is no separate admin UI — behavior is controlled by the plugin code and any filters or actions the plugin exposes.

If you need to extend behavior, check `class-gf-fac.php` for available hooks and methods.

## Development

- PHP version: Compatible with PHP 7.4+ (verify based on your WordPress environment).
- WordPress: Compatible with current WordPress versions that support Gravity Forms.

Suggested dev steps:

```powershell
# Run a quick PHP lint on main files
php -l gravityforms-fac-addon.php
php -l class-gf-fac.php
```

Files to inspect/modify:

- `gravityforms-fac-addon.php` — plugin header and bootstrap.
- `class-gf-fac.php` — plugin logic and hooks.

## Testing

This repository does not include an automated test suite. To test manually:

1. Install and activate Gravity Forms in a local WordPress dev environment.
2. Place this plugin in `wp-content/plugins/` and activate it.
3. Create a form in Gravity Forms and verify FAC-related functionality that the plugin is meant to provide.

## Contributing

Contributions are welcome. Please open an issue to discuss changes before sending a pull request.

When contributing:

- Follow the project's PHP coding style.
- Include a short description and testing steps with your PR.

## License

Specify your project's license here (e.g., GPL-2.0-or-later). If unknown, add a LICENSE file or update this section.

---

If you'd like, I can also:

- Add a `LICENSE` file (pick a license or I can suggest one).
- Create a small CONTRIBUTING.md with PR and coding standards.
- Add a simple unit test harness using PHPUnit (if you'd like automated tests).

## Support
For any questions or issues, please contact nimeshgorfad@gmail.com, https://www.freelancer.in/u/nimeshgorfad, https://www.linkedin.com/in/gorfad-nimesh/

