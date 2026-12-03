<?php
// Runs inside the webserver container once the demo database is loaded (setup.sh pipes it to php).
// The exported database carries no passwords, keys or salts, so this:
//  - sets the password chosen during setup on every manual-login account (guest gets 'guest', as on a fresh install);
//  - gives this install its own salts and LTI keys. The OAuth2 key is created on first use.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/mod/lti/upgradelib.php');
require_once($CFG->dirroot . '/enrol/lti/upgradelib.php');

$password = getenv('DEMO_PASSWORD');
if ($password === false || $password === '') {
    cli_error('DEMO_PASSWORD is not set.');
}

set_config('badges_badgesalt', 'badges' . random_string(40));
set_config('calendar_exportsalt', random_string(60));
mod_lti_verify_private_key();
enrol_lti_verify_private_key();

$count = 0;
foreach ($DB->get_records('user', ['auth' => 'manual', 'deleted' => 0]) as $user) {
    if ($user->username === 'guest') {
        update_internal_user_password($user, 'guest');
        continue;
    }
    update_internal_user_password($user, $password);
    $count++;
}
cli_writeln("Demo password set on {$count} accounts.");
