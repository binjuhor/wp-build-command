# WP Build Command

`wp build` is a WP-CLI command for creating distributable WordPress theme and plugin ZIP archives. It automatically detects the package type and reads the version from standard WordPress headers, so a separate version argument is normally unnecessary.

```bash
wp build my-theme
```

If `my-theme/style.css` contains `Version: 1.0.0`, the command creates:

```text
my-theme-1.0.0.zip
└── my-theme/
    ├── style.css
    └── ...
```

The source directory is never modified.

## Requirements

- PHP 7.4 or newer
- WP-CLI 2.8 or newer
- PHP ZIP extension (`ext-zip`)

Check your environment with:

```bash
wp --info
php -m | grep -i zip
```

## Installation

### Install as a WP-CLI package

After this project has been published to a Git repository, install it using its repository URL:

```bash
wp package install https://github.com/binjuhor/wp-build-command.git
```

For a private repository, use an SSH URL and make sure the current user has access:

```bash
wp package install git@github.com:binjuhor/wp-build-command.git
```

Confirm that WP-CLI loaded the command:

```bash
wp package list
wp help build
```

WP-CLI installs packages for the current operating-system user under `~/.wp-cli/packages/` by default. Run the installation as the same user that will run `wp build`.

### Install from a local checkout

Clone or copy the project, then install it from its directory:

```bash
git clone https://github.com/binjuhor/wp-build-command.git
wp package install /path/to/wp-build-command
```

### Development setup

Install the project dependencies:

```bash
git clone https://github.com/binjuhor/wp-build-command.git
cd wp-build-command
composer install
```

Load the development checkout for one invocation:

```bash
wp --require="$PWD/vendor/autoload.php" help build
```

To load that checkout automatically, add its absolute autoloader path to `~/.wp-cli/config.yml`:

```yaml
require:
  - /absolute/path/to/wp-build-command/vendor/autoload.php
```

Do not use both the global `require` entry and `wp package install` for the same checkout. Choose one loading method.

## Usage

```text
wp build <name> [--type=<type>] [--source=<path>]
                [--destination=<path>] [--version=<version>] [--force]
```

The simplest usage is to run the command from a directory containing the theme or plugin:

```text
projects/
└── my-theme/
    └── style.css
```

```bash
cd projects
wp build my-theme
```

The archive is written to the current directory:

```text
projects/my-theme-1.0.0.zip
```

### Build from a WordPress installation

When run in a WordPress installation, the command looks in both the themes and plugins directories:

```bash
cd /path/to/wordpress
wp build my-theme
wp build my-plugin
```

You can specify a WordPress installation from another directory with WP-CLI's global `--path` option:

```bash
wp --path=/path/to/wordpress build my-theme
```

### Build from an explicit source

```bash
wp build my-theme --source=/path/to/my-theme
```

The package name still comes from the required `<name>` argument. The source directory does not have to be named exactly the same as the package.

### Write the archive elsewhere

```bash
wp build my-plugin --destination=./dist
```

The destination directory is created when it does not exist.

### Replace an existing archive

The command will not overwrite an existing ZIP by default:

```bash
wp build my-plugin --force
```

### Override automatic detection

Type detection defaults to `auto`. Specify the type when a project has unusual headers or resembles both a theme and a plugin:

```bash
wp build my-theme --type=theme
wp build my-plugin --type=plugin
```

Supported type values are `auto`, `theme`, and `plugin`.

You can override the header version for a special build:

```bash
wp build my-plugin --version=2.0.0-beta.1
```

The override changes the archive filename only; it does not edit the source header.

## Automatic detection

### Themes

Themes are detected through the root `style.css` file:

```css
/*
Theme Name: Example Theme
Version: 1.2.0
*/
```

This produces `example-theme-1.2.0.zip` when the command is `wp build example-theme`.

### Plugins

Plugins are detected through a `Plugin Name` header in a root PHP file:

```php
<?php
/**
 * Plugin Name: Example Plugin
 * Version: 2.4.0
 */
```

The command first checks `<name>.php`, then scans other PHP files in the plugin root. Only the main plugin file should contain a `Plugin Name` header. Detection fails if multiple root PHP files contain that header.

If no version is present, add a `Version` header or use `--version=<version>`.

## Source lookup order

Without `--source`, the command searches in this order:

1. `./<name>`
2. `<wordpress-path>/wp-content/themes/<name>`
3. `<wordpress-path>/wp-content/plugins/<name>`

`<wordpress-path>` comes from WP-CLI's global `--path` option and otherwise defaults to the current directory.

## Default exclusions

The following development directories are excluded wherever they appear in the source tree:

```text
.git
.github
.idea
.vscode
.claude
.opencode
.codex
.agents
.gemini
.kiro
.cursor
.qodo
.gitlab-ci-local
.phpunit.cache
.tmb
node_modules
tests
docs
plans
```

The following files are also excluded:

```text
.DS_Store
.gitkeep
.gitignore
.stylelintrc.json
.lock
.phpunit.result.cache
.repomixignore
.gitlab-ci-local
.qodo
CLAUDE.md
AGENTS.md
GEMINI.md
opencode.json
global.json (project root)
*.scss
*.map
*.lock
*.log
*.bak
```

Other JSON, Markdown, text, and `vendor` files are retained because a theme or plugin may need them at runtime.

## Updating and uninstalling

Update installed WP-CLI packages:

```bash
wp package update
```

List installed packages to find the exact package name:

```bash
wp package list
```

Then uninstall this package with:

```bash
wp package uninstall binjuhor/wp-build-command
```

## Troubleshooting

### `Error: The PHP ZIP extension is required.`

Install or enable the ZIP extension for the PHP binary used by WP-CLI. Use `wp --info` to identify that PHP binary.

### `Could not find '<name>'`

Run the command from the source's parent directory, provide the correct WordPress `--path`, or pass an explicit source:

```bash
wp build my-plugin --source=/absolute/path/to/my-plugin
```

### `No version was found`

Add `Version:` to the theme's `style.css` or main plugin PHP header. For a one-off package, use `--version`.

### `Archive already exists`

Remove or rename the previous archive, choose another destination, or intentionally replace it with `--force`.

## Development and testing

Run the end-to-end test suite with:

```bash
composer test
```

The tests build theme and plugin fixtures, verify automatic version detection, inspect ZIP contents, check exclusions, exercise `--force`, and test WordPress-path discovery.

## License

MIT
