#!/usr/bin/env bash
set -euo pipefail

checkout=${1:?Pass the path to a wordpress-develop checkout}
revision=$(git -C "$checkout" rev-parse --verify HEAD)
output=$(dirname "$0")/../css-api-debugger/snapshot/api.php
temporary=$(mktemp "$output.XXXXXX")
trap 'rm -f "$temporary"' EXIT

{
	cat <<PHP
<?php
/**
 * WordPress CSS API from wordpress-develop $revision.
 * Generated from Git by scripts/snapshot.sh. GPL-2.0-or-later.
 */
namespace CSS_API_Debugger\\Snapshot;

use Generator;
use TypeError;
use WP_HTML_Decoder;

const REVISION = '$revision';
PHP

	for file in css-api/class-wp-css-{token,token-processor,token-serializer,builder}.php html-api/class-wp-html-style-attribute-processor.php; do
		printf '\n'
		git -C "$checkout" show "$revision:src/wp-includes/$file" | sed '1d'
	done
} > "$temporary"

php -l "$temporary"
chmod 644 "$temporary"
mv "$temporary" "$output"
