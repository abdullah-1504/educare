<?php
// Runs inside the webserver container after the demo database is loaded (setup.sh pipes it to php),
// once admin/cli/upgrade.php has installed the EduCare theme plugin (moodle/public/theme/educare).
//  - makes EduCare the site theme;
//  - clears the old course-scoped SCSS stored in Boost's settings by the original prototype, which the
//    EduCare theme replaces (it would otherwise come back if anyone switched to Boost);
//  - gives the demo course's category a real name instead of Moodle's default "Category 1", which the
//    EduCare course header and course cards display (only while it still has the default name);
//  - purges caches so the new theme compiles on the next page load.
// Safe to run again.

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');

if (!file_exists($CFG->dirroot . '/theme/educare/config.php')) {
    cli_error('The EduCare theme is missing from theme/educare.');
}
if (!core_component::get_component_directory('theme_educare') || !get_config('theme_educare', 'version')) {
    cli_error('The EduCare theme is not installed yet. Run admin/cli/upgrade.php first.');
}

set_config('theme', 'educare');
set_config('scss', '', 'theme_boost');

$categoryid = $DB->get_field('course', 'category', ['shortname' => 'EDUCARE-DEMO']);
if ($categoryid) {
    $category = core_course_category::get($categoryid, IGNORE_MISSING, true);
    if ($category && $category->name === get_string('defaultcategoryname')) {
        $category->update(['name' => 'Leadership & governance / Leadership et gouvernance']);
        cli_writeln('Demo course category renamed.');
    }
}

theme_reset_all_caches();
purge_all_caches();
cli_writeln('EduCare theme applied.');
