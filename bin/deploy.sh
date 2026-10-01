#!/bin/sh
# Deploy the site to the live server over SSH.
#
#   sh bin/deploy.sh              # dry run — shows exactly what WOULD change
#   sh bin/deploy.sh --go         # actually sync
#   sh bin/deploy.sh --go --strict  # ...but refuse if the tree is dirty
#
# Replaces uploading files by hand, and does the three steps that are easy to
# forget on the way: validate the data, regenerate the files derived from it,
# and check the site still answers afterwards.
#
# Dry run is the default deliberately. rsync --delete is the right tool here
# and also the one that removes a live web root if pointed somewhere wrong, so
# the destructive form has to be asked for.
#
# WHAT IS NEVER TOUCHED ON THE SERVER
#   config/   the Hospitable PAT lives only there and is gitignored, so a sync
#             from a clean checkout would delete it and take availability down
#             in a way that looks like an API outage.
#   cache/    runtime state the site rebuilds itself. Deleting it forces a cold
#             refetch of every Hospitable calendar on the next request.
#   .well-known/  the host's SSL/AutoSSL machinery. ACME writes its validation
#             challenges here, so deleting it can break certificate RENEWAL —
#             which fails silently now and takes HTTPS down in ninety days.
# All are excluded, and rsync's --delete does not remove excluded paths.
#
# WHAT MUST NEVER BE SENT
#   admin.php and its lib/assets. It is the only thing in this project that
#   writes data from a web request, and it has no authentication because its
#   security model is that it is unreachable. Publishing it would put an
#   unauthenticated write endpoint on a public host. bin/ is otherwise deployed
#   in full, so this exclusion is the difference — tests/deploy-test.php fails
#   if it is removed.
#
# Settings live in config/deploy.conf (gitignored) — see the .example file.

set -eu
cd "$(dirname "$0")/.."

CONF="config/deploy.conf"
GO=0
STRICT=0
for arg in "$@"; do
  case "$arg" in
    --go)     GO=1 ;;
    --strict) STRICT=1 ;;
  esac
done

red()   { printf '\033[31m%s\033[0m' "$1"; }
green() { printf '\033[32m%s\033[0m' "$1"; }
grey()  { printf '\033[90m%s\033[0m' "$1"; }

# ── Settings ─────────────────────────────────────────────────────────────────

if [ ! -f "$CONF" ]; then
  printf '%s no %s\n' "$(red 'FAILED')" "$CONF"
  echo "  cp config/deploy.conf.example $CONF   and fill it in"
  exit 1
fi
# shellcheck disable=SC1090
. "./$CONF"

for var in DEPLOY_HOST DEPLOY_USER DEPLOY_PORT DEPLOY_KEY DEPLOY_PATH; do
  eval "value=\${$var:-}"
  if [ -z "$value" ]; then
    printf '%s %s is not set in %s\n' "$(red 'FAILED')" "$var" "$CONF"
    exit 1
  fi
done

if [ ! -f "$DEPLOY_KEY" ]; then
  printf '%s no SSH key at %s\n' "$(red 'FAILED')" "$DEPLOY_KEY"
  echo "  ssh-keygen -t ed25519 -C micasa-deploy -f $DEPLOY_KEY"
  exit 1
fi

SSH="ssh -i $DEPLOY_KEY -p $DEPLOY_PORT -o StrictHostKeyChecking=accept-new"
TARGET="$DEPLOY_USER@$DEPLOY_HOST:$DEPLOY_PATH/"

# ── Gate 0: what am I actually shipping? ─────────────────────────────────────
#
# rsync syncs the WORKING DIRECTORY, not a commit — so without this you can ship
# uncommitted work and have no record of what is live. That is not theoretical:
# it is how production ended up ahead of git, at which point a later deploy from
# a clean checkout would have silently reverted the live site.
#
# A dirty tree is a warning, not a failure. Fixing a typo and pushing it live
# before committing is a legitimate thing to do at 11pm; not knowing you did is
# not. --strict turns it into a hard stop.
echo
echo "Source"
SHA="$(git rev-parse --short HEAD 2>/dev/null || echo 'unknown')"
BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo 'unknown')"
DIRTY="$(git status --porcelain 2>/dev/null | wc -l | tr -d ' ')"

printf '  commit  %s on %s\n' "$SHA" "$BRANCH"

if [ "$DIRTY" != "0" ]; then
  printf '  %s %s uncommitted change(s) — these WILL be deployed\n' "$(red 'warn')" "$DIRTY"
  git status --porcelain 2>/dev/null | head -8 | sed 's/^/          /'
  [ "$DIRTY" -gt 8 ] && printf '          %s\n' "$(grey "... and $((DIRTY - 8)) more")"
  if [ "${STRICT:-0}" -eq 1 ]; then
    printf '  %s --strict: commit or stash first\n' "$(red 'FAIL')"
    exit 1
  fi
else
  printf '  %s working tree clean\n' "$(green ' ok ')"
fi

# Deploying an older commit than the one already live silently reverts it.
# Only checkable when the server carries a stamp from a previous deploy.
LIVE_SHA=""
if [ "$GO" -eq 1 ] && [ -n "${DEPLOY_URL:-}" ]; then
  LIVE_SHA="$(curl -s --max-time 10 "$DEPLOY_URL/.deployed" 2>/dev/null | head -1 | cut -d' ' -f1 || true)"
  case "$LIVE_SHA" in
    ''|*[!0-9a-f]*) LIVE_SHA="" ;;
  esac
  if [ -n "$LIVE_SHA" ] && [ "$LIVE_SHA" != "$SHA" ]; then
    if git merge-base --is-ancestor "$SHA" "$LIVE_SHA" 2>/dev/null; then
      printf '  %s live is %s, which is NEWER than %s — this deploy would roll it back\n' \
        "$(red 'FAIL')" "$LIVE_SHA" "$SHA"
      echo "         git pull, then deploy again"
      exit 1
    fi
    printf '  %s replacing live %s\n' "$(grey 'note')" "$LIVE_SHA"
  fi
fi

# ── Gate 0.5: am I pointed at the right site? ────────────────────────────────
#
# This cPanel account hosts several domains — izotx.com, djmobilesoftware.com
# and others live beside this one, and public_html is izotx.com, NOT us. A typo
# in DEPLOY_PATH combined with --delete would empty somebody else's live site.
#
# So: before syncing anything, confirm the remote directory already looks like
# THIS project. An empty directory is allowed (a genuine first deploy); a
# directory with content that is not ours is refused outright.
echo
echo "Target"
printf '  %s:%s\n' "$DEPLOY_HOST" "$DEPLOY_PATH"

REMOTE_CHECK="$($SSH -o BatchMode=yes "$DEPLOY_USER@$DEPLOY_HOST" "
  d='$DEPLOY_PATH'
  [ -d \"\$d\" ] || { echo 'NODIR'; exit 0; }
  n=\$(ls -A \"\$d\" 2>/dev/null | wc -l)
  [ \"\$n\" -eq 0 ] && { echo 'EMPTY'; exit 0; }
  hits=0
  for f in index.php lib/rental-model.php assets/data/property-data.json components/header.php; do
    [ -e \"\$d/\$f\" ] && hits=\$((hits+1))
  done
  echo \"MATCH \$hits\"
" 2>/dev/null || echo 'UNREACHABLE')"

case "$REMOTE_CHECK" in
  UNREACHABLE)
    printf '  %s cannot reach the server over SSH\n' "$(red 'FAIL')"
    echo "         check DEPLOY_HOST / DEPLOY_PORT / DEPLOY_KEY in $CONF"
    exit 1 ;;
  NODIR)
    printf '  %s %s does not exist on the server\n' "$(red 'FAIL')" "$DEPLOY_PATH"
    exit 1 ;;
  EMPTY)
    printf '  %s directory is empty — treating as a first deploy\n' "$(grey 'note')" ;;
  "MATCH 4")
    printf '  %s confirmed: this is the Mi Casa web root\n' "$(green ' ok ')" ;;
  *)
    printf '  %s %s has content that is NOT this project (%s of 4 markers)\n' \
      "$(red 'FAIL')" "$DEPLOY_PATH" "${REMOTE_CHECK#MATCH }"
    echo "         refusing to sync — --delete would destroy whatever lives there."
    echo "         This account hosts several sites; check DEPLOY_PATH in $CONF."
    exit 1 ;;
esac

# ── Gate 1: the data contract ────────────────────────────────────────────────
# --source is the offline half — schemas and cross-record rules, no Hospitable
# calls — and is the half that catches what a human edit breaks.
echo
echo "Checking data"
if php bin/validate-data.php --source >/dev/null 2>&1; then
  printf '  %s data validates\n' "$(green ' ok ')"
else
  printf '  %s data is invalid — deploy aborted\n' "$(red 'FAIL')"
  php bin/validate-data.php --source
  exit 1
fi

# ── Gate 2: regenerate what is derived ───────────────────────────────────────
# llms.txt, llms-full.txt and sitemap.xml are built FROM the property data but
# served as static files. Editing prices and forgetting this is silent: the site
# looks right while every AI crawler reads last month's numbers.
echo
echo "Regenerating derived files"
php bin/generate-static.php | sed 's/^/  /'

# ── Gate 3: tests ────────────────────────────────────────────────────────────
echo
echo "Running tests"
if sh bin/test.sh --fast >/dev/null 2>&1; then
  printf '  %s suite passes\n' "$(green ' ok ')"
else
  printf '  %s tests failed — deploy aborted\n' "$(red 'FAIL')"
  echo "  run: sh bin/test.sh --fast"
  exit 1
fi

# ── Sync ─────────────────────────────────────────────────────────────────────

# -c compares by CHECKSUM rather than size+mtime. Without it a git merge or a
# fresh clone rewrites every mtime and rsync re-uploads 90MB of unchanged
# images — and, worse, a dry run reports the whole tree as "changed", which
# makes the one file that genuinely differs impossible to spot.
RSYNC_ARGS="-acz --delete --human-readable
  --exclude=.git/
  --exclude=.github/
  --exclude=.gitignore
  --exclude=.env
  --exclude=.env.*
  --exclude=config/
  --exclude=cache/
  --exclude=.well-known/
  --exclude=.claude/
  --exclude=.deployed
  --exclude=admin.php
  --exclude=lib/admin.php
  --exclude=lib/admin-photos.php
  --exclude=assets/styles/admin.css
  --exclude=assets/scripts/pages/admin.js
  --exclude=tests/
  --exclude=node_modules/
  --exclude=playwright-report/
  --exclude=test-results/
  --exclude=playwright.config.js
  --exclude=package.json
  --exclude=package-lock.json
  --exclude=docs/
  --exclude=specs/
  --exclude=.specify/
  --exclude=*.md
  --exclude=Archive.zip
  --exclude=.DS_Store"

echo
if [ "$GO" -eq 0 ]; then
  echo "Dry run — nothing will change on the server"
  # shellcheck disable=SC2086
  rsync $RSYNC_ARGS --dry-run -v -e "$SSH" ./ "$TARGET" | sed 's/^/  /'
  echo
  printf '  %s\n' "$(grey 're-run with --go to apply')"
  exit 0
fi

echo "Deploying to $DEPLOY_HOST"
# shellcheck disable=SC2086
# No pipe: in POSIX sh a pipeline's status is the LAST command's, so
# `rsync … | sed` let a dropped connection report "files synced" and stamp the
# server with a commit it never received (2026-10-01). set -e stops here instead.
rsync $RSYNC_ARGS -e "$SSH" ./ "$TARGET"
printf '  %s files synced\n' "$(green ' ok ')"

# Record what was deployed. A dotfile: Apache does not serve dotfiles by
# default, and the deploy check above reads it over HTTP only opportunistically.
STAMP="$SHA $BRANCH $(date -u '+%Y-%m-%dT%H:%M:%SZ')${DIRTY:+ dirty:$DIRTY}"
printf '%s\n' "$STAMP" | $SSH "$DEPLOY_USER@$DEPLOY_HOST" "cat > '$DEPLOY_PATH/.deployed'" 2>/dev/null \
  && printf '  %s stamped %s\n' "$(green ' ok ')" "$STAMP" \
  || printf '  %s could not write the deploy stamp\n' "$(grey 'warn')"

# ── Smoke test ───────────────────────────────────────────────────────────────
# A clean rsync only proves files moved. This proves the site still answers —
# including the API, which is the part most likely to break on a host whose PHP
# or rewrite config differs from the dev server.
if [ -n "${DEPLOY_URL:-}" ]; then
  echo
  echo "Checking the live site"
  fail=0
  for path in "/" "/monthly-rentals-pensacola.php" "/corporate-housing.php" "/api.php" "/api/units.php" "/llms.txt"; do
    code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$DEPLOY_URL$path" || echo 000)
    if [ "$code" = "200" ]; then
      printf '  %s %-40s %s\n' "$(green ' ok ')" "$path" "$code"
    else
      printf '  %s %-40s %s\n' "$(red 'FAIL')" "$path" "$code"
      fail=1
    fi
  done

  # Rewrite-dependent, so reported rather than enforced: a host without
  # mod_rewrite still serves every page, just not the pretty paths.
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$DEPLOY_URL/api/v1/pricing" || echo 000)
  if [ "$code" = "200" ]; then
    printf '  %s %-40s %s\n' "$(green ' ok ')" "/api/v1/pricing" "$code"
  else
    printf '  %s %-40s %s %s\n' "$(grey 'warn')" "/api/v1/pricing" "$code" \
      "$(grey '— mod_rewrite off? .php paths still work')"
  fi

  [ "$fail" -eq 0 ] || { echo; printf '%s site did not answer cleanly after deploy\n' "$(red 'FAILED')"; exit 1; }
fi

echo
printf '%s\n' "$(green 'Deployed.')"
