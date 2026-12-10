#!/usr/bin/env bash
# Translation files of the MyTel Remote Pages plugin, built with GNU gettext.
#
#   website/tools/i18n.sh extract   languages/mytel-remote-pages.pot from the PHP sources
#   website/tools/i18n.sh english   languages/mytel-remote-pages-en_US.po from the template
#   website/tools/i18n.sh sort      both .po files in the order of the template
#   website/tools/i18n.sh compile   both .mo files from the .po files (and checks them)
#   website/tools/i18n.sh all       the four steps in order
#
# Needs xgettext, msgen and msgfmt (the gettext package; on Linux or in WSL).
# The Persian catalog, languages/mytel-remote-pages-fa_IR.po, is written by hand:
# "extract" never touches it. tools/check.sh verifies that every catalog holds
# every string of the template, without gettext.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
plugin="$here/../wordpress/mytel-remote-pages"
domain='mytel-remote-pages'
languages="$plugin/languages"

cd "$plugin"

extract() {
    mkdir -p "$languages"
    xgettext \
        --language=PHP --from-code=UTF-8 --no-wrap --no-location \
        --add-comments=translators \
        --keyword=__ --keyword=_e \
        --keyword=esc_html__ --keyword=esc_html_e \
        --keyword=esc_attr__ --keyword=esc_attr_e \
        --package-name='MyTel Remote Pages' --package-version='1.0.0' \
        --copyright-holder='MyTel.one' \
        --msgid-bugs-address='https://github.com/mytel-one/MytelRemot' \
        --output="$languages/$domain.pot" \
        mytel-remote-pages.php uninstall.php includes/*.php
    printf '%s: %s strings\n' "$domain.pot" "$(grep -c '^msgid ' "$languages/$domain.pot")"
}

header() {
    # $1: locale, $2: name of the language team. The header entry of a catalog.
    cat <<EOF
msgid ""
msgstr ""
"Project-Id-Version: MyTel Remote Pages 1.0.0\n"
"Report-Msgid-Bugs-To: https://github.com/mytel-one/MytelRemot\n"
"PO-Revision-Date: 2026-12-10 20:30+0000\n"
"Last-Translator: MyTel.one\n"
"Language-Team: $2\n"
"Language: $1\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=UTF-8\n"
"Content-Transfer-Encoding: 8bit\n"
"Plural-Forms: nplurals=2; plural=(n > 1);\n"
"X-Generator: website/tools/i18n.sh\n"

EOF
}

english() {
    # English is the source language, so its catalog repeats every string:
    # it has to exist for the language switch, which loads a catalog per language.
    local pot="$languages/$domain.pot" body
    body="$(msgen --no-wrap --no-location "$pot" | sed '1,/^$/d')"
    { header 'en_US' 'English'; printf '%s\n' "$body"; } >"$languages/$domain-en_US.po"
    printf '%s: %s strings\n' "$domain-en_US.po" "$(grep -c '^msgid ' "$languages/$domain-en_US.po")"
}

compile() {
    local locale
    for locale in fa_IR en_US; do
        msgfmt --check --check-format -o "$languages/$domain-$locale.mo" "$languages/$domain-$locale.po"
        printf '%s: compiled\n' "$domain-$locale.mo"
    done
}

sort() {
    # The same order as the template (by msgid), for whoever reads the diff.
    local locale sorted
    for locale in fa_IR en_US; do
        sorted="$languages/$domain-$locale.po"
        msgcat --no-wrap --no-location --sort-output -o "$sorted.tmp" "$sorted"
        mv "$sorted.tmp" "$sorted"
    done
}

case "${1:-all}" in
extract) extract ;;
english) english ;;
sort) sort ;;
compile) compile ;;
all) extract; english; sort; compile ;;
*)
    echo "usage: $0 [extract|english|sort|compile|all]" >&2
    exit 2
    ;;
esac
