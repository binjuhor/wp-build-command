# WP Build Command

A native WP-CLI command that creates distributable ZIP archives for WordPress themes and plugins. It detects the package type and version from standard WordPress file headers.

## Installation

Install dependencies in this directory:

```bash
composer install
```

Load the command directly during development:

```bash
wp --require=/Users/binjuhor/Development/wp-build/vendor/autoload.php build twentytwenty
```

To load it for every WP-CLI invocation, add this to `~/.wp-cli/config.yml`:

```yaml
require:
  - /Users/binjuhor/Development/wp-build/vendor/autoload.php
```

After the project is stored in a Git repository, it can also be installed as a WP-CLI package:

```bash
wp package install <repository-url>
```

## Usage

```bash
wp build <name> [--type=<auto|theme|plugin>] [--source=<path>] \
  [--destination=<path>] [--version=<version>] [--force]
```

For example:

```bash
wp build twentytwenty
```

The command looks for `./twentytwenty`, followed by the theme and plugin directories under the WP-CLI `--path`. A theme version comes from `style.css`; a plugin version comes from its root main PHP file. The resulting archive is named `<name>-<version>.zip` and contains `<name>/` as its single top-level directory.

Use `--version` only when a build intentionally needs to override the source header. Existing archives are preserved unless `--force` is supplied.

## Default exclusions

The build omits common development directories (`.git`, `.github`, IDE settings, `node_modules`, `tests`, `docs`, and plans), metadata files such as `.DS_Store`, and `.scss`/`.map` source artifacts. It does not remove general JSON, Markdown, text, lock, or `vendor` files because these can be runtime dependencies.

## Testing

```bash
composer test
```
