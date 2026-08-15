<?php
// Tests for the deploy script's exclusion list.
//
//   php tests/deploy-test.php
//
// Narrow on purpose. Almost nothing in bin/deploy.sh is worth testing — but the
// exclude list is, because rsync --delete removes anything on the server that
// is not in the source, and two directories on the server exist ONLY there:
//
//   config/  holds the Hospitable PAT, gitignored, so a clean checkout does not
//            have it. Sync without excluding it and availability dies sitewide
//            in a way that looks like an API outage rather than a deploy bug.
//   cache/   runtime state. Deleting it forces a cold refetch of every calendar.
//
// Getting this wrong is a production incident, and it is one character of edit
// away at all times.

require_once __DIR__ . '/harness.php';

$root   = dirname(__DIR__);
$script = (string) file_get_contents("$root/bin/deploy.sh");

checkTrue('the deploy script exists', $script !== '');

// ─── the excludes that prevent an outage ─────────────────────────────────────

// .well-known/ is the host's, not ours: AutoSSL writes ACME challenges there,
// so deleting it breaks certificate RENEWAL — silent today, no HTTPS in ninety
// days. A dry run caught this before the first real deploy.
foreach (['config/', 'cache/', '.well-known/'] as $path) {
    checkContains("server-only \"$path\" is excluded", $script, "--exclude=$path");
}

// Local tooling has no business in a public web root.
checkContains('local tooling is excluded', $script, '--exclude=.claude/');

// The admin writes data from a web request and has NO authentication — its
// security model is that it is unreachable. bin/ is otherwise deployed in full,
// so these exclusions are the only thing standing between it and being an
// unauthenticated write endpoint on a public host.
foreach ([
    'admin.php',
    'lib/admin.php',
    'lib/admin-photos.php',
    'assets/styles/admin.css',
    'assets/scripts/pages/admin.js',
] as $adminPath) {
    checkContains("the admin's \"$adminPath\" is excluded", $script, "--exclude=$adminPath");
}

// Specifications are documentation, not web content.
checkContains('spec documents are excluded', $script, '--exclude=specs/');

// The deploy stamp is written BY this script and lives only on the server, so
// --delete would remove it on every run before rewriting it.
checkContains('the deploy stamp is excluded', $script, '--exclude=.deployed');

// Compare by content, not timestamp: a merge or fresh clone rewrites every
// mtime, which re-uploads 90MB of unchanged images and buries the one file
// that actually differs in a dry run listing the whole tree.
checkContains('rsync compares by checksum', $script, '-acz');

// Everything else is merely noise on the server, but shipping tests and the
// git history to a public web root is its own small disclosure problem.
foreach (['.git/', 'tests/', 'node_modules/', 'Archive.zip', 'docs/'] as $path) {
    checkContains("\"$path\" is excluded", $script, "--exclude=$path");
}

// ─── the excludes must not swallow what the site needs ───────────────────────

// Guards against someone "tidying" the list into a broad pattern. These are the
// paths the site cannot serve without.
$needed = ['.htaccess', 'index.php', 'api/units.php', 'lib/api.php',
           'schema/rental-catalog.schema.json', 'llms.txt', 'robots.txt',
           'favicon.ico', 'components/favicon.php'];
foreach ($needed as $file) {
    checkTrue("\"$file\" exists to be deployed", is_file("$root/$file"));
    checkFalse("...and is not excluded", str_contains($script, "--exclude=$file"));
}

// ─── it refuses to sync to the wrong site ────────────────────────────────────
//
// This cPanel account hosts several domains side by side, and public_html is a
// DIFFERENT site. A typo in DEPLOY_PATH plus --delete would empty it. So the
// script fingerprints the remote directory before syncing and refuses anything
// that is not recognisably this project.

checkContains('it fingerprints the remote directory', $script, 'REMOTE_CHECK');
checkContains('...refusing content that is not ours', $script, 'is NOT this project');
checkContains('...but allowing a genuinely empty one', $script, 'EMPTY');
checkContains('...and reporting an unreachable server', $script, 'UNREACHABLE');

// ─── it must be hard to fire by accident ─────────────────────────────────────

// rsync --delete pointed at a wrong path empties a live web root, so the
// destructive form has to be asked for explicitly.
checkContains('a dry run is the default', $script, '--dry-run');
checkContains('...and syncing requires --go', $script, '--go');
checkContains('the destructive flag is present', $script, '--delete');

// ─── it does the ritual it exists to replace ─────────────────────────────────

checkContains('it validates the data first', $script, 'validate-data.php');
checkContains('...regenerates the derived files', $script, 'generate-static.php');
checkContains('...runs the tests', $script, 'test.sh');
checkContains('...and checks the live site afterwards', $script, 'http_code');

// ─── it knows what it is shipping ────────────────────────────────────────────
//
// rsync syncs the working directory, not a commit. Without these the script
// happily ships uncommitted work and leaves no record of what is live — which
// is precisely how production drifted ahead of git.

checkContains('it reports the commit being deployed', $script, 'rev-parse');
checkContains('...and warns about uncommitted changes', $script, 'git status --porcelain');
checkContains('...and can refuse them outright', $script, '--strict');
checkContains('it stamps the deployed commit on the server', $script, '.deployed');

// The stamp is what makes "what is live?" answerable, and what lets the script
// refuse to roll production back to an older commit.
checkContains('...and reads that stamp back before deploying', $script, 'LIVE_SHA');
checkContains('...to detect a rollback', $script, 'merge-base --is-ancestor');

// ─── credentials never enter the repo ────────────────────────────────────────

checkTrue('the settings template is committed', is_file("$root/config/deploy.conf.example"));

$ignore = (string) file_get_contents("$root/.gitignore");
checkContains('real settings are gitignored', $ignore, 'config/deploy.conf');

// A password in a config file would end up in a backup, a screen share, or a
// paste. The script authenticates with a key instead.
checkFalse('the script asks for no password', stripos($script, 'sshpass') !== false);
checkContains('it authenticates with a key', $script, 'DEPLOY_KEY');

testReport('deploy');
