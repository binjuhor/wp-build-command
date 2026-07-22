#!/usr/bin/env bash
set -euo pipefail

project_dir="$(cd "$(dirname "$0")/.." && pwd)"
fixture_dir="$(mktemp -d)"
trap 'rm -rf "$fixture_dir"' EXIT

mkdir -p "$fixture_dir/twentytwenty/assets/scss" "$fixture_dir/twentytwenty/node_modules/example"
mkdir -p "$fixture_dir/twentytwenty/.codex" "$fixture_dir/twentytwenty/.agents" "$fixture_dir/twentytwenty/.phpunit.cache"
cat > "$fixture_dir/twentytwenty/style.css" <<'CSS'
/*
Theme Name: Twenty Twenty Test
Version: 1.2.3
*/
CSS
printf '%s\n' '<?php echo "theme";' > "$fixture_dir/twentytwenty/functions.php"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/assets/scss/source.scss"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/node_modules/example/index.js"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/.codex/settings.json"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/.agents/instructions.md"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/.phpunit.cache/results"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/CLAUDE.md"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/AGENTS.md"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/GEMINI.md"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/opencode.json"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/global.json"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/composer.lock"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/debug.log"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/style.css.bak"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/.phpunit.result.cache"
printf '%s\n' 'ignored' > "$fixture_dir/twentytwenty/.repomixignore"

mkdir -p "$fixture_dir/my-plugin/tests"
cat > "$fixture_dir/my-plugin/my-plugin.php" <<'PHP'
<?php
/**
 * Plugin Name: My Plugin Test
 * Version: 2.4.0-beta.1
 */
PHP
printf '%s\n' 'ignored' > "$fixture_dir/my-plugin/tests/test.php"

(
    cd "$fixture_dir"
    wp --require="$project_dir/vendor/autoload.php" build twentytwenty
    wp --require="$project_dir/vendor/autoload.php" build my-plugin

    if wp --require="$project_dir/vendor/autoload.php" build twentytwenty > /dev/null 2>&1; then
        echo 'Expected an existing archive to be rejected.' >&2
        exit 1
    fi

    wp --require="$project_dir/vendor/autoload.php" build twentytwenty --force > /dev/null
)

unzip -Z1 "$fixture_dir/twentytwenty-1.2.3.zip" > "$fixture_dir/theme-files.txt"
unzip -Z1 "$fixture_dir/my-plugin-2.4.0-beta.1.zip" > "$fixture_dir/plugin-files.txt"

grep -qx 'twentytwenty/style.css' "$fixture_dir/theme-files.txt"
grep -qx 'twentytwenty/functions.php' "$fixture_dir/theme-files.txt"
! grep -q 'node_modules\|\.scss$' "$fixture_dir/theme-files.txt"
! grep -Eq '\.(codex|agents|phpunit\.cache)/|CLAUDE\.md|AGENTS\.md|GEMINI\.md|opencode\.json|global\.json|\.lock$|\.log$|\.bak$|\.phpunit\.result\.cache|\.repomixignore' "$fixture_dir/theme-files.txt"
grep -qx 'my-plugin/my-plugin.php' "$fixture_dir/plugin-files.txt"
! grep -q '/tests/' "$fixture_dir/plugin-files.txt"

mkdir -p "$fixture_dir/wordpress/wp-content/themes/path-theme"
cat > "$fixture_dir/wordpress/wp-content/themes/path-theme/style.css" <<'CSS'
/*
Theme Name: Path Theme
Version: 3.0.0
*/
CSS
(
    cd "$fixture_dir"
    wp --require="$project_dir/vendor/autoload.php" --path="$fixture_dir/wordpress" build path-theme > /dev/null
)
test -f "$fixture_dir/path-theme-3.0.0.zip"

echo 'End-to-end tests passed.'
