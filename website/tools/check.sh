#!/usr/bin/env bash
# Checks of the MyTel Remote website package that need no WordPress: the
# syntax of every PHP file, and everything tools/check.php reads (the plugin,
# the translations, the preview, the stylesheet).
#
#   website/tools/check.sh
#
# It runs inside the PHP development image of the repository, or in any image
# with PHP 8.0 or newer:
#
#   docker run --rm -v "$PWD:/work" -w /work mytel-remote-php-dev:local bash website/tools/check.sh
#   docker run --rm -v "$PWD:/work" -w /work php:8.3-cli bash website/tools/check.sh
#
# CHECK_ONLINE=1 also asks every external address of the preview once.
#
# The syntax check under PHP 8.0 itself is a command of its own (the token
# check of check.php only guards the file):
#
#   docker run --rm -v "$PWD:/work" -w /work php:8.0-cli-alpine sh -c \
#       'for f in $(find website -name "*.php"); do php -d error_reporting=-1 -l "$f" >/dev/null || exit 1; done'
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
website="$(cd "$here/.." && pwd)"
package="$website/wordpress/mytel-remote-pages"

# Every PHP file, with every notice and warning on.
count=0
while IFS= read -r file; do
    php -d error_reporting=-1 -d display_errors=1 -l "$file" >/dev/null
    count=$((count + 1))
done < <(find "$package" "$here" -type f -name '*.php' | LC_ALL=C sort)
echo "PHP $(php -r 'echo PHP_VERSION;'): the syntax of $count files is right"

options=()
[ "${CHECK_ONLINE:-0}" = 1 ] && options+=(--online)
php -d error_reporting=-1 -d display_errors=1 "$here/check.php" "${options[@]}"
