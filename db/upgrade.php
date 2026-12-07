<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps of mod_oksigeniajepyso, from one version to the next.
 *
 * @package    mod_oksigeniajepyso
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Runs the steps from the version installed before.
 *
 * @param int $oldversion The version installed before.
 * @return bool
 */
function xmldb_oksigeniajepyso_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026120700) {
        // The tables of «Sugerencias» and «No entiendo algo», from the common kit: suggestions, notes and helps.
        $tables = ['mod_oksigeniajepyso_proposal', 'mod_oksigeniajepyso_note', 'mod_oksigeniajepyso_help'];
        foreach ($tables as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_mod_savepoint(true, 2026120700, 'oksigeniajepyso');
    }

    return true;
}
