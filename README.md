# Free PHP SQLite Vault

A self-hosted PHP vault for organizing commands, passwords, API tokens, and snippets. Create categories and tags, search English and Persian titles, and copy or edit entries. It uses SQLite and PHP's Sodium extension without external libraries or services.

## Purpose

Free PHP SQLite Vault is a personal tool, especially useful when you run it on your own local server. It keeps your commands, code snippets, and notes organized in one place, so you can find them later without scattering them across a collection of text files. Bringing the things you use together can make day-to-day work feel more organized and help reduce mental clutter.

## Requirements

- PHP 8.0 or newer
- `sodium`, `pdo_sqlite`, `mbstring`, and `zlib` extensions
- Apache or another PHP web server

## Installation

1. Place the project in a directory served by your PHP web server, or configure a virtual host for it.
2. Enable the required PHP extensions in the `php.ini` used by the web server, then restart or reload the server.
3. Open the URL configured for the project in your browser.

The app stores its data in a separate directory outside the web root. Set `VAULT_DATA_DIR` in the PHP server environment to choose a different location; it must also be outside the web root. The data directory contains `vault.sqlite` and `key.txt`. Keep both private and back them up together. Encrypted content cannot be recovered if the key is lost.

## Using the app

Create categories from the sidebar, then use a category's plus button to add an entry. Titles are optional. Add tags to organize entries; search matches English and Persian titles. Use the copy button to copy an entry's content, or open its edit panel to update it.

A category can be deleted only after all of its entries have been deleted. The delete button appears only when the category is empty, and the app rejects deletion if it still contains entries.

Entry content and explanations are encrypted with Sodium. Titles, categories, and tags are stored as plain text for searching and filtering. Decrypted content is sent to the browser for search and copying. The app has no built-in login or access control; configure access in your web server for your deployment.

## Demo entries

To add sample entries, run `php tools/seed_demo.php` from the project directory using a PHP CLI installation with the required extensions enabled. The examples are fictional and contain no real credentials. Running the seeder again does not duplicate entries.

## License

BSD Zero Clause License (0BSD). See [LICENSE](LICENSE).
