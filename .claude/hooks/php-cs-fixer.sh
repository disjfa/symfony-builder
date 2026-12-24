#!/usr/bin/env bash
# Formats the PHP file that Claude Code edited. The hook input is JSON on stdin.
file=$(jq -r '.tool_input.file_path // empty')

[[ $file == "$CLAUDE_PROJECT_DIR"/*.php && -f $file ]] || exit 0
cd "$CLAUDE_PROJECT_DIR" || exit 0
[[ -f vendor/bin/php-cs-fixer ]] || exit 0

# php-cs-fixer skips a file with a syntax error and still returns 0.
if ! output=$(php -l "$file" 2>&1); then
    echo "$output" >&2
    exit 2
fi

# "intersection" keeps the exclusions of the config file, such as config/reference.php.
if ! output=$(php vendor/bin/php-cs-fixer fix --quiet --config=.php-cs-fixer.dist.php --path-mode=intersection -- "$file" 2>&1); then
    echo "php-cs-fixer failed on $file. $output" >&2
    exit 2
fi
