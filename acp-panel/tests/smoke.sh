#!/usr/bin/env bash
# End-to-end smoke test against a RUNNING instance with a fresh database.
#
#   ACP_ADMIN_PASSWORD='your-admin-password' REGISTER_LIMIT_PER_HOUR=1000 php bin/install.php --username=admin --email=a@example.com
#   REGISTER_LIMIT_PER_HOUR=1000 php -d upload_max_filesize=30M -d post_max_size=32M -S 127.0.0.1:8080 -t public public/index.php &
#   ACP_ADMIN_PASSWORD='your-admin-password' tests/smoke.sh http://127.0.0.1:8080
#
# Needs: bash, curl, python3 (to build a tiny zip). Do NOT run against a production
# instance: it creates content and deliberately triggers the login lock-out for a
# throw-away user name.
set -u

BASE="${1:-http://127.0.0.1:8080}"
ADMIN_USER="${ACP_ADMIN_USER:-admin}"
ADMIN_PW="${ACP_ADMIN_PASSWORD:?set ACP_ADMIN_PASSWORD}"
EDITOR_PW='editor-password-123'
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

pass=0; fail=0
ok()   { pass=$((pass+1)); printf '  \033[32mPASS\033[0m %s\n' "$1"; }
bad()  { fail=$((fail+1)); printf '  \033[31mFAIL\033[0m %s\n' "$1"; }
check(){ if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (expected '$3', got '$2')"; fi; }
contains()    { if printf '%s' "$2" | grep -qF -- "$3"; then ok "$1"; else bad "$1 (missing '$3')"; fi; }
not_contains(){ if printf '%s' "$2" | grep -qF -- "$3"; then bad "$1 (found '$3')"; else ok "$1"; fi; }

csrf()  { curl -s -b "$1" -c "$1" "$BASE${2:-/login}" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
status(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
get()   { curl -s -b "$1" "$BASE$2"; }

login() { # jar user password -> http status
    local t; t="$(csrf "$1")"
    status -b "$1" -c "$1" --data-urlencode "_csrf=$t" --data-urlencode "username=$2" --data-urlencode "password=$3" "$BASE/login"
}
post() { # jar path [curl args...]  (token comes from the logged-in account page)
    local jar="$1" path="$2"; shift 2
    local t; t="$(csrf "$jar" /admin/account)"
    status -b "$jar" -c "$jar" --form-string "_csrf=$t" "$@" "$BASE$path"
}
first_id() { # html -> highest numeric id in /admin/posts/N/edit links
    printf '%s' "$1" | grep -o '/admin/posts/[0-9]*/edit' | sed 's#/admin/posts/##;s#/edit##' | sort -n | tail -1
}

printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' | base64 -d > "$TMP/ok.png"
python3 -c "import zipfile,sys; z=zipfile.ZipFile(sys.argv[1],'w'); z.writestr('hello.txt','hi'); z.close()" "$TMP/ok.zip"
printf '<?php echo "pwned"; ?>' > "$TMP/shell.php"
cp "$TMP/shell.php" "$TMP/fake.png"
cp "$TMP/shell.php" "$TMP/evil.php.zip"
printf 'MZ\x90\x00 fake exe' > "$TMP/tool.exe"
printf '<html><script>alert(1)</script></html>' > "$TMP/page.html"

ADMIN="$TMP/admin.jar"; EDITOR="$TMP/editor.jar"; ANON="$TMP/anon.jar"; NONE="$TMP/none.jar"

echo "Public site"
for p in / /news /tutorials /links /team /login; do
    check "GET $p is public (200)" "$(status "$BASE$p")" 200
done
check "unknown page is a 404" "$(status "$BASE/gibt-es-nicht")" 404
check "non-numeric id is a 404" "$(status "$BASE/news/abc")" 404
hdr="$(curl -s -D - -o /dev/null "$BASE/")"
not_contains "anonymous visitors get no session cookie" "$hdr" "Set-Cookie"
contains "CSP header is set" "$hdr" "Content-Security-Policy"
contains "nosniff header is set" "$hdr" "nosniff"

echo "Access control & CSRF"
check "anonymous /admin redirects to login" "$(status "$BASE/admin")" 303
check "anonymous /admin/users redirects to login" "$(status "$BASE/admin/users")" 303
check "POST /login without CSRF token is rejected" "$(status -d 'username=x&password=y' "$BASE/login")" 403
check "wrong password gives 401" "$(login "$ANON" "$ADMIN_USER" 'definitely-wrong')" 401
check "admin login works" "$(login "$ADMIN" "$ADMIN_USER" "$ADMIN_PW")" 303
contains "session cookie is HttpOnly" "$(curl -s -D - -o /dev/null "$BASE/login")" "HttpOnly"
bt="$(csrf "$TMP/br.jar")"
check "browser login (Origin: null, Sec-Fetch-Site: same-origin) works" "$(status -b "$TMP/br.jar" -c "$TMP/br.jar" -H 'Origin: null' -H 'Sec-Fetch-Site: same-origin' --data-urlencode "_csrf=$bt" --data-urlencode "username=$ADMIN_USER" --data-urlencode "password=$ADMIN_PW" "$BASE/login")" 303
ct2="$(csrf "$ADMIN" /admin/account)"
check "cross-site POST with a valid token is rejected" "$(status -b "$ADMIN" -H 'Sec-Fetch-Site: cross-site' --data-urlencode "_csrf=$ct2" --data-urlencode 'type=news' --data-urlencode 'name=CSRF' "$BASE/admin/categories")" 403
check "foreign Origin with a valid token is rejected" "$(status -b "$ADMIN" -H 'Origin: http://evil.example' --data-urlencode "_csrf=$ct2" --data-urlencode 'type=news' --data-urlencode 'name=CSRF2' "$BASE/admin/categories")" 403
check "GET on a delete route is not allowed (405)" "$(status -b "$ADMIN" "$BASE/admin/posts/1/delete")" 405
not_contains "anonymous error page shows no admin navigation" "$(get "$NONE" /admin/users/1/edit)" "Logout"

echo "Admin: categories, users, content"
check "create category" "$(post "$ADMIN" /admin/categories -b "$ADMIN" --form-string 'type=news' --form-string 'name=Releases')" 303
check "duplicate category is rejected" "$(post "$ADMIN" /admin/categories -b "$ADMIN" --form-string 'type=news' --form-string 'name=Releases')" 422
check "create editor user" "$(post "$ADMIN" /admin/users -b "$ADMIN" --form-string 'username=editor1' --form-string 'email=editor1@example.com' --form-string 'role=editor' --form-string "password=$EDITOR_PW")" 303
check "weak password is rejected" "$(post "$ADMIN" /admin/users -b "$ADMIN" --form-string 'username=weak' --form-string 'email=w@example.com' --form-string 'role=editor' --form-string 'password=short')" 422
BODY=$'First **bold** and *italic* and `code`.\n\nSee https://example.com/page for more.\n\n<script>alert(1)</script> <img src=x onerror=alert(2)>\n\n- one\n- two'
check "create published news with image" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=news' --form-string 'title=Release 1.0' --form-string 'summary=Short text' --form-string "body=$BODY" --form-string 'status=published' -F "image=@$TMP/ok.png")" 303
check "create draft news" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=news' --form-string 'title=Secret draft' --form-string 'status=draft')" 303
check "create tutorial" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=tutorial' --form-string 'title=Getting started' --form-string 'status=published')" 303
check "category of another type is rejected" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=tutorial' --form-string 'title=Wrong cat' --form-string 'category_id=1' --form-string 'status=draft')" 422
list="$(get "$ADMIN" '/admin/posts?type=news')"
NEWS_ID="$(printf '%s' "$list" | grep -B3 'Release 1.0' | grep -o '/news/[0-9]*' | head -1 | sed 's#/news/##')"
DRAFT_ID="$(printf '%s' "$list" | grep -B3 'Secret draft' | grep -o '/news/[0-9]*' | head -1 | sed 's#/news/##')"

echo "Public rendering & XSS"
page="$(get "$NONE" "/news/$NEWS_ID")"
contains "published news is visible" "$page" "Release 1.0"
contains "**bold** is rendered" "$page" "<strong>bold</strong>"
contains "URL becomes a nofollow link" "$page" 'rel="nofollow noopener noreferrer ugc"'
contains "script tag in the text is escaped" "$page" "&lt;script&gt;alert(1)&lt;/script&gt;"
not_contains "no raw <script>alert from user data" "$page" "<script>alert"
not_contains "no raw <img onerror> from user data" "$page" "<img src=x"
contains "list is rendered" "$page" "<li>one</li>"
check "draft is invisible to the public (404)" "$(status "$BASE/news/$DRAFT_ID")" 404
check "draft preview works for the admin" "$(status -b "$ADMIN" "$BASE/news/$DRAFT_ID")" 200
not_contains "draft is not on the news list" "$(get "$NONE" /news)" "Secret draft"
not_contains "author shows no login name" "$page" "$ADMIN_USER<"
check "teaser image is public for published posts" "$(status "$BASE/files/image/$NEWS_ID")" 200

echo "Upload hardening"
check "PHP file as image is rejected" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=news' --form-string 'title=evil1' --form-string 'status=draft' -F "image=@$TMP/shell.php;filename=shell.php")" 422
check "PHP code disguised as .png is rejected" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=news' --form-string 'title=evil2' --form-string 'status=draft' -F "image=@$TMP/fake.png;type=image/png")" 422
check "download content type no longer exists (422)" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=download' --form-string 'title=gone' --form-string 'status=published')" 422
check "/downloads is gone (404)" "$(status "$BASE/downloads")" 404
check "/files/download is gone (404)" "$(status "$BASE/files/download/1")" 404
check "HTML file as image is rejected" "$(post "$ADMIN" /admin/posts -b "$ADMIN" --form-string 'type=news' --form-string 'title=evil3' --form-string 'status=draft' -F "image=@$TMP/page.html;filename=x.png;type=image/png")" 422
check "rejected uploads leave no post behind" "$(get "$ADMIN" '/admin/posts?type=news' | grep -c 'evil')" 0

echo "Links"
check "javascript: link is rejected" "$(post "$ADMIN" /admin/links -b "$ADMIN" --form-string 'name=Bad' --form-string 'url=javascript:alert(1)' --form-string 'sort_order=1' --form-string 'active=1')" 422
check "data: link is rejected" "$(post "$ADMIN" /admin/links -b "$ADMIN" --form-string 'name=Bad2' --form-string 'url=data:text/html,x' --form-string 'sort_order=1' --form-string 'active=1')" 422
check "valid link is accepted" "$(post "$ADMIN" /admin/links -b "$ADMIN" --form-string 'name=Example' --form-string 'url=https://example.org/' --form-string 'description=A partner' --form-string 'sort_order=1' --form-string 'active=1')" 303
lp="$(get "$NONE" /links)"
contains "link shows on the public page" "$lp" 'href="https://example.org/"'
contains "external link has nofollow noopener" "$lp" 'rel="nofollow noopener noreferrer"'
not_contains "rejected link is not shown" "$lp" "javascript:"

echo "Editor permissions (least privilege / IDOR)"
check "editor login works" "$(login "$EDITOR" editor1 "$EDITOR_PW")" 303
for p in /admin/users /admin/audit /admin/categories /admin/links; do
    check "editor cannot open $p" "$(status -b "$EDITOR" "$BASE$p")" 403
done
check "editor can open the dashboard" "$(status -b "$EDITOR" "$BASE/admin")" 200
check "editor cannot edit admin's post" "$(status -b "$EDITOR" "$BASE/admin/posts/$NEWS_ID/edit")" 403
check "editor cannot update admin's post" "$(post "$EDITOR" "/admin/posts/$NEWS_ID" -b "$EDITOR" --form-string 'title=hacked' --form-string 'status=published')" 403
check "editor cannot delete admin's post" "$(post "$EDITOR" "/admin/posts/$NEWS_ID/delete" -b "$EDITOR")" 403
check "editor can create own post" "$(post "$EDITOR" /admin/posts -b "$EDITOR" --form-string 'type=news' --form-string 'title=Editor post' --form-string 'status=published')" 303
EDITOR_POST="$(first_id "$(get "$EDITOR" '/admin/posts?type=news')")"
check "editor can delete own post" "$(post "$EDITOR" "/admin/posts/$EDITOR_POST/delete" -b "$EDITOR")" 303
check "admin's post still exists" "$(status -b "$ADMIN" "$BASE/admin/posts/$NEWS_ID/edit")" 200

echo "Privacy: login names stay private"
check "editor posts again" "$(post "$EDITOR" /admin/posts -b "$EDITOR" --form-string 'type=news' --form-string 'title=Privacy post' --form-string 'status=published')" 303
PRIV="$(get "$ADMIN" '/admin/posts?type=news' | grep -B3 'Privacy post' | grep -o '/news/[0-9]*' | head -1 | sed 's#/news/##')"
not_contains "article shows no login name without display name" "$(get "$NONE" "/news/$PRIV")" "editor1"
contains "article falls back to 'Redaktion'" "$(get "$NONE" "/news/$PRIV")" "Redaktion"
check "team visibility needs a display name" "$(post "$EDITOR" /admin/account/profile -b "$EDITOR" --form-string 'display_name=' --form-string 'about=x' --form-string 'team_visible=1')" 422
check "editor sets a public profile" "$(post "$EDITOR" /admin/account/profile -b "$EDITOR" --form-string 'display_name=Maria Koch' --form-string 'about=Writes tutorials' --form-string 'team_visible=1')" 303
team="$(get "$NONE" /team)"
contains "team page shows the display name" "$team" "Maria Koch"
not_contains "team page never shows the login name" "$team" "editor1"
not_contains "team page never shows the e-mail" "$team" "editor1@example.com"
contains "article now shows the display name" "$(get "$NONE" "/news/$PRIV")" "Maria Koch"

echo "Community: registration, library, forum (members only)"
M1="$TMP/m1.jar"; M2="$TMP/m2.jar"
mpost() { # jar path [curl args...]  (CSRF token from the member's account page)
    local jar="$1" path="$2"; shift 2
    local t; t="$(csrf "$jar" /konto)"
    status -b "$jar" -c "$jar" --form-string "_csrf=$t" "$@" "$BASE$path"
}
mloc() { # like mpost, but prints the Location header
    local jar="$1" path="$2"; shift 2
    local t; t="$(csrf "$jar" /konto)"
    curl -s -o /dev/null -D - -b "$jar" -c "$jar" --form-string "_csrf=$t" "$@" "$BASE$path" | grep -i '^location:' | tr -d '\r' | sed 's/^[Ll]ocation: *//'
}
for p in /forum /mitglieder /spiele /bibliothek /konto /forum/board/1 /forum/thread/1; do
    check "anonymous $p redirects to login" "$(status "$BASE$p")" 303
done
check "registration page is public" "$(status "$BASE/registrieren")" 200
check "POST /registrieren without CSRF token is rejected" "$(status --data-urlencode 'username=nocsrf' --data-urlencode 'display_name=NoCsrf' --data-urlencode 'password=long-enough-pw-1' --data-urlencode 'repeat_password=long-enough-pw-1' "$BASE/registrieren")" 403

reg() { # jar username display password repeat -> status
    local t; t="$(csrf "$1" /registrieren)"
    status -b "$1" -c "$1" --form-string "_csrf=$t" --form-string "username=$2" --form-string "display_name=$3" --form-string "password=$4" --form-string "repeat_password=$5" "$BASE/registrieren"
}
check "weak password is rejected" "$(reg "$TMP/r1.jar" annaplays Anna short short)" 422
check "bad username is rejected" "$(reg "$TMP/r2.jar" 'Anna<b>' Anna 'long-enough-pw-1' 'long-enough-pw-1')" 422
check "password repeat must match" "$(reg "$TMP/r3.jar" annaplays Anna 'long-enough-pw-1' 'long-enough-pw-2')" 422
check "reserved player name is rejected" "$(reg "$TMP/r4.jar" annaplays Admin 'long-enough-pw-1' 'long-enough-pw-1')" 422
check "player name with HTML is rejected" "$(reg "$TMP/r5.jar" annaplays '<script>x' 'long-enough-pw-1' 'long-enough-pw-1')" 422
check "register member 1" "$(reg "$M1" annaplays AnnaPlays 'long-enough-pw-1' 'long-enough-pw-1')" 303
check "login name is unique" "$(reg "$TMP/r6.jar" annaplays Other 'long-enough-pw-1' 'long-enough-pw-1')" 422
check "player name is unique (case-insensitive)" "$(reg "$TMP/r7.jar" other1 ANNAPLAYS 'long-enough-pw-1' 'long-enough-pw-1')" 422
check "register member 2" "$(reg "$M2" bobzockt 'Bob Zockt' 'long-enough-pw-2' 'long-enough-pw-2')" 303
check "new member is logged in (library opens)" "$(status -b "$M1" "$BASE/bibliothek")" 200

check "member cannot open /admin" "$(status -b "$M1" "$BASE/admin")" 403
check "member cannot open /admin/posts" "$(status -b "$M1" "$BASE/admin/posts")" 403
check "member cannot open /admin/users" "$(status -b "$M1" "$BASE/admin/users")" 403
check "member cannot create posts" "$(mpost "$M1" /admin/posts --form-string 'type=news' --form-string 'title=hack' --form-string 'status=published')" 403
check "member cannot create boards" "$(mpost "$M1" /admin/boards --form-string 'name=Hacked')" 403
check "member cannot lock threads" "$(mpost "$M1" /forum/thread/1/sperren)" 403

echo "  -- library"
check "add game" "$(mpost "$M1" /bibliothek --form-string 'name=Elden Ring' --form-string 'platform_id=2' --form-string 'status=playing')" 303
check "same game twice is rejected" "$(mpost "$M1" /bibliothek --form-string 'name=  elden   RING ' --form-string 'status=backlog')" 422
check "HTML in a game name is rejected" "$(mpost "$M1" /bibliothek --form-string 'name=<img src=x onerror=alert(1)>' --form-string 'status=backlog')" 422
check "invalid status is rejected" "$(mpost "$M1" /bibliothek --form-string 'name=Hades' --form-string 'status=hacked')" 422
check "invalid platform is rejected" "$(mpost "$M1" /bibliothek --form-string 'name=Hades' --form-string 'platform_id=9999' --form-string 'status=backlog')" 422
check "add backlog game with a quote in the name" "$(mpost "$M1" /bibliothek --form-string "name=Baldur's Gate 3" --form-string 'status=backlog')" 303
lib="$(get "$M1" '/bibliothek?status=backlog')"
contains "quote is escaped in the library" "$lib" "Baldur&#039;s Gate 3"
not_contains "no raw script from game names" "$lib" "onerror="
ENTRY="$(get "$M1" '/bibliothek?status=playing' | grep -o '/bibliothek/[0-9]*"' | head -1 | tr -dc '0-9')"
check "member 2 cannot change member 1's entry (404)" "$(mpost "$M2" "/bibliothek/$ENTRY" --form-string 'status=completed')" 404
check "member 2 cannot remove member 1's entry (404)" "$(mpost "$M2" "/bibliothek/$ENTRY/entfernen")" 404
check "change status to completed" "$(mpost "$M1" "/bibliothek/$ENTRY" --form-string 'status=completed' --form-string 'platform_id=2')" 303
contains "game shows up as completed" "$(get "$M1" '/bibliothek?status=completed')" "Elden Ring"
check "GET on a library delete route is not allowed" "$(status -b "$M1" "$BASE/bibliothek/$ENTRY/entfernen")" 405

echo "  -- profile and member pages"
check "save profile with consoles" "$(mpost "$M1" /konto/profil --form-string 'display_name=AnnaPlays' --form-string 'about=Ich liebe <script>alert(1)</script> **Soulslikes**' --form-string 'platforms[]=1' --form-string 'platforms[]=2' --form-string 'platforms[]=9999')" 303
M1ID="$(get "$M2" '/mitglieder?q=Anna' | grep -o '/mitglieder/[0-9]*' | head -1 | sed 's#/mitglieder/##')"
prof="$(get "$M2" "/mitglieder/$M1ID")"
contains "member 2 sees profile of member 1" "$prof" "AnnaPlays"
contains "profile lists the consoles" "$prof" "PlayStation 5"
contains "profile lists completed games" "$prof" "Elden Ring"
contains "about text: script is escaped" "$prof" "&lt;script&gt;alert(1)&lt;/script&gt;"
contains "about text: bold is rendered" "$prof" "<strong>Soulslikes</strong>"
not_contains "profile never shows the login name" "$prof" "annaplays\""
members="$(get "$M2" /mitglieder)"
not_contains "member list shows no login names" "$members" "bobzockt"
contains "member list shows player names" "$members" "Bob Zockt"
check "unknown member is a 404" "$(status -b "$M2" "$BASE/mitglieder/99999")" 404
GID="$(get "$M2" '/spiele?q=elden' | grep -o '/spiele/[0-9]*' | head -1 | sed 's#/spiele/##')"
contains "game page lists who finished it" "$(get "$M2" "/spiele/$GID")" "AnnaPlays"
contains "game search escapes LIKE wildcards (no match)" "$(get "$M2" '/spiele?q=%25')" "Keine Spiele gefunden"

echo "  -- forum"
LOC="$(mloc "$M1" /forum/board/1 --form-string 'title=Erste <b>Runde</b>' --form-string $'body=Hallo zusammen!\n\n<script>alert(1)</script> und **fett**')"
THREAD="$(printf '%s' "$LOC" | grep -o '/forum/thread/[0-9]*' | sed 's#/forum/thread/##')"
check "thread was created" "$([ -n "$THREAD" ] && echo yes)" yes
th="$(get "$M2" "/forum/thread/$THREAD")"
contains "title is escaped" "$th" "Erste &lt;b&gt;Runde&lt;/b&gt;"
contains "body script is escaped" "$th" "&lt;script&gt;alert(1)&lt;/script&gt;"
contains "body bold is rendered" "$th" "<strong>fett</strong>"
contains "author is the player name" "$th" "AnnaPlays"
not_contains "author login name is not shown" "$th" ">annaplays<"
check "too short title is rejected" "$(mpost "$M2" /forum/board/1 --form-string 'title=ab' --form-string 'body=Text hier')" 422
check "too long body is rejected" "$(mpost "$M2" /forum/board/1 --form-string 'title=Langer Text' --form-string "body=$(head -c 5200 /dev/zero | tr '\0' 'a')")" 422
check "unknown board is a 404" "$(status -b "$M1" "$BASE/forum/board/9999")" 404
check "member 2 replies" "$(mpost "$M2" "/forum/thread/$THREAD/antwort" --form-string 'body=Willkommen im Forum!')" 303
check "flood protection: immediate 2nd post is limited (429)" "$(mpost "$M2" "/forum/thread/$THREAD/antwort" --form-string 'body=gleich nochmal')" 429
contains "reply is visible" "$(get "$M1" "/forum/thread/$THREAD")" "Willkommen im Forum!"
POST2="$(get "$M2" "/forum/thread/$THREAD" | grep -o '/forum/post/[0-9]*/loeschen' | tail -1 | tr -dc '0-9')"
check "member 1 sees no delete form for member 2's reply" "$(get "$M1" "/forum/thread/$THREAD" | grep -c "/forum/post/$POST2/loeschen")" 0
check "member 1 cannot delete member 2's reply (403)" "$(mpost "$M1" "/forum/post/$POST2/loeschen")" 403
check "member 1 cannot delete via thread route of others" "$(mpost "$M2" "/forum/thread/$THREAD/loeschen")" 403
check "GET on a forum delete route is not allowed" "$(status -b "$M1" "$BASE/forum/post/$POST2/loeschen")" 405
check "admin without player name must set one first" "$(mpost "$ADMIN" "/forum/thread/$THREAD/antwort" -b "$ADMIN" --form-string 'body=Admin hier')" 303
check "admin locks the thread" "$(post "$ADMIN" "/forum/thread/$THREAD/sperren" -b "$ADMIN")" 303
check "reply to a locked thread is refused (403)" "$(mpost "$M1" "/forum/thread/$THREAD/antwort" --form-string 'body=geht das noch?')" 403
check "admin deletes member 2's reply" "$(post "$ADMIN" "/forum/post/$POST2/loeschen" -b "$ADMIN")" 303
not_contains "deleted reply is gone" "$(get "$M1" "/forum/thread/$THREAD")" "Willkommen im Forum!"
check "audit log records the moderation" "$(get "$ADMIN" /admin/audit | grep -c 'forum.post_delete')" 1

echo "  -- admin: boards and platforms"
check "admin creates a board" "$(post "$ADMIN" /admin/boards -b "$ADMIN" --form-string 'name=Retro-Ecke' --form-string 'description=Alte Schätzchen' --form-string 'sort_order=9')" 303
contains "board shows up in the forum" "$(get "$M1" /forum)" "Retro-Ecke"
check "invalid board is rejected" "$(post "$ADMIN" /admin/boards -b "$ADMIN" --form-string 'name=x')" 422
check "admin creates a platform" "$(post "$ADMIN" /admin/platforms -b "$ADMIN" --form-string 'name=Atari 2600')" 303
check "duplicate platform is rejected" "$(post "$ADMIN" /admin/platforms -b "$ADMIN" --form-string 'name=Atari 2600')" 422
contains "new platform is selectable" "$(get "$M1" /konto)" "Atari 2600"

echo "  -- account deletion"
check "deleting needs the right password" "$(mpost "$M2" /konto/loeschen --form-string 'password=wrong-password-x')" 422
check "member deletes own account" "$(mpost "$M2" /konto/loeschen --form-string 'password=long-enough-pw-2')" 303
check "deleted member can no longer log in" "$(login "$TMP/m2b.jar" bobzockt 'long-enough-pw-2')" 401
check "staff cannot self-delete through the member route" "$(mpost "$EDITOR" /konto/loeschen -b "$EDITOR" --form-string 'password=editor-password-123')" 403

echo "Admin safeguards, audit log, lock-out"
ADMIN_ID="$(get "$ADMIN" /admin/users | grep -o '/admin/users/[0-9]*/edit' | sed 's#/admin/users/##;s#/edit##' | sort -n | head -1)"
check "admin cannot delete self (redirect + error)" "$(post "$ADMIN" "/admin/users/$ADMIN_ID/delete" -b "$ADMIN")" 303
check "admin still exists afterwards" "$(status -b "$ADMIN" "$BASE/admin/users/$ADMIN_ID/edit")" 200
check "admin cannot demote self" "$(post "$ADMIN" "/admin/users/$ADMIN_ID" -b "$ADMIN" --form-string 'email=a@example.com' --form-string 'role=editor' --form-string 'active=1')" 422
audit="$(get "$ADMIN" /admin/audit)"
contains "audit log records post creation" "$audit" "post.create"
contains "audit log records failed login" "$audit" "login.failed"
for i in 1 2 3 4 5; do login "$TMP/lock$i.jar" ghost 'nope-nope-nope' >/dev/null; done
check "6th attempt for the same user is locked (429)" "$(login "$TMP/lock6.jar" ghost 'nope-nope-nope')" 429
check "logout works" "$(post "$ADMIN" /logout -b "$ADMIN")" 303
check "after logout /admin needs login again" "$(status -b "$ADMIN" "$BASE/admin")" 303

echo
if [ "$fail" -eq 0 ]; then printf '\033[32mAll %d checks passed.\033[0m\n' "$pass"; else printf '\033[31m%d failed, %d passed.\033[0m\n' "$fail" "$pass"; exit 1; fi
