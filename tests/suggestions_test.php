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

namespace mod_oksigeniajepyso;

use mod_oksigeniajepyso\external\proposal_send;
use mod_oksigeniajepyso\local\notes;
use mod_oksigeniajepyso\local\proposals;
use mod_oksigeniajepyso\output\player_page;
use mod_oksigeniajepyso\privacy\provider;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;

/**
 * «Sugerencias» and «No entiendo algo» of the common kit on the pages of the activity: the help of each named piece,
 * the button, the send service with nothing but Moodle on the site, and what is kept of a person. Names and texts are
 * made up.
 *
 * @package    mod_oksigeniajepyso
 * @category   test
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_oksigeniajepyso\external\proposal_send
 * @covers     \mod_oksigeniajepyso\privacy\suggestions
 * @covers     ::mod_oksigeniajepyso_oks_ayudas
 */
#[\PHPUnit\Framework\Attributes\CoversClass(proposal_send::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(privacy\suggestions::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('mod_oksigeniajepyso_oks_ayudas')]
final class suggestions_test extends \advanced_testcase {
    /** @var string The plugin. */
    private const C = 'mod_oksigeniajepyso';

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * A small JPEG, as the browser sends it.
     *
     * @return string Base64.
     */
    private function jpeg(): string {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, imagecolorallocate($image, 228, 230, 227));
        ob_start();
        imagejpeg($image, null, 80);
        return base64_encode((string) ob_get_clean());
    }

    /**
     * Every piece named in the templates of the plugin has its help, with a title and a text in English and in Spanish,
     * and every help is for a piece that is there. The Spanish says «enviar», never «mandar».
     */
    public function test_every_named_piece_has_its_help_in_both_languages(): void {
        $dir = \core_component::get_component_directory(self::C);
        $named = [];
        foreach (glob($dir . '/templates/*.mustache') as $file) {
            preg_match_all('/data-oks-anchor="([^"]+)"/', file_get_contents($file), $found);
            $named = array_merge($named, $found[1]);
        }
        $named = array_values(array_unique($named));
        $helps = component_callback(self::C, 'oks_ayudas', [''], []);
        $this->assertEqualsCanonicalizing($named, array_keys($helps));
        $strings = [];
        foreach (['en', 'es'] as $lang) {
            $string = [];
            include($dir . '/lang/' . $lang . '/oksigeniajepyso.php');
            $strings[$lang] = $string;
        }
        foreach ($helps as $piece => $help) {
            $this->assertMatchesRegularExpression('/^[a-z]+\.[a-z]+$/', $piece);
            $this->assertTrue(notes::named($piece), $piece);
            $this->assertSame('help:' . $piece, $help['cadena']);
            $this->assertNotSame('', $help['titulo'], $piece);
            foreach ($strings as $lang => $string) {
                $this->assertGreaterThan(60, \core_text::strlen($string['help:' . $piece] ?? ''), "$lang $piece");
            }
        }
        foreach ($strings['es'] as $key => $text) {
            $this->assertDoesNotMatchRegularExpression('/\bmand(a|as|an|ar|arle|arla|ada|ado|ó)\b/iu', $text, $key);
        }

        // What «No entiendo algo» shows first, for a piece of the page of the activity.
        $help = notes::help(self::C, 'activity.tempo');
        $this->assertSame(get_string('helptitle:activity.tempo', self::C), $help['title']);
        $this->assertSame(get_string('help:activity.tempo', self::C), $help['text']);
        $this->assertFalse($help['own']);
        $this->assertSame(get_string('factlimit', self::C), notes::help(self::C, 'student.limit')['title']);
        $this->assertNull(notes::help(self::C, 'activity.nothinghere'));
    }

    /**
     * The button is there for whoever may propose, a student too, and not for a guest; the builder carries it with what
     * its sheet needs, all from the site; and the tables of the kit are installed.
     */
    public function test_the_button_the_builder_and_the_tables(): void {
        global $DB, $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $html = proposals::button(self::C, get_string('screen:activity', self::C));
        $this->assertStringContainsString('data-marandu-proposal="mod_oksigeniajepyso"', $html);
        $this->assertStringContainsString('data-service="mod_oksigeniajepyso_proposal_send"', $html);
        $this->assertStringContainsString('data-notes-service="mod_oksigeniajepyso_notes"', $html);
        $this->assertStringContainsString('data-keeper="0"', $html);

        $this->setAdminUser();
        $this->assertTrue(has_capability('mod/oksigeniajepyso:proposals', \context_system::instance()));
        $builder = player_page::suggestions($PAGE->get_renderer('core'));
        $this->assertStringContainsString('<script type="application/json" id="marandu-proposal">', $builder);
        $this->assertStringContainsString('data-screen="' . get_string('builder', self::C) . '"', $builder);
        $this->assertStringContainsString('data-keeper="1"', $builder);
        preg_match_all('/(?:src|href)="([^"]+)"/', $builder, $found);
        $this->assertCount(3, $found[1]);
        foreach ($found[1] as $address) {
            $this->assertStringStartsWith((new \moodle_url('/mod/oksigeniajepyso/'))->out(false), $address);
        }

        $this->setGuestUser();
        $this->assertSame('', proposals::button(self::C, 'The routine page'));
        $this->assertSame('', player_page::suggestions($PAGE->get_renderer('core')));

        $dbman = $DB->get_manager();
        foreach (['proposal', 'note', 'help'] as $table) {
            $this->assertTrue($dbman->table_exists('mod_oksigeniajepyso_' . $table), $table);
            $this->assertTrue($dbman->field_exists('mod_oksigeniajepyso_' . $table, 'scope'), $table);
        }
    }

    /**
     * With nothing but Moodle on the site: a student sends what does not work, with the picture; it is kept, and the
     * administrator hears it in the bell at once. An idea waits for the summary of the day. A guest sends nothing.
     */
    public function test_send_without_marandu(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ana', 'lastname' => 'Ejemplo']);
        $this->setUser($student);
        $result = proposal_send::execute(
            self::C,
            get_string('screen:activity', self::C),
            'https://example.org/mod/oksigeniajepyso/view.php?id=7',
            'El botón de empezar no abre la rutina.',
            $this->jpeg(),
            'issue',
            'Chrome 131, Android, 390×844, claro',
            1,
            json_encode([['name' => 'activity.start', 'text' => 'Empezar', 'css' => 'a.mod-oksigeniajepyso-start', 'tag' => 'a']])
        );
        $result = \core_external\external_api::clean_returnvalue(proposal_send::execute_returns(), $result);
        $record = $DB->get_record(proposals::TABLE, ['id' => $result['id']], '*', MUST_EXIST);
        // The release it was proposed in: the one this copy of the plugin declares.
        $release = \core_plugin_manager::instance()->get_plugin_info(self::C)->release;
        $this->assertSame(
            [(int) $student->id, self::C, 'issue', 'new', $release],
            [(int) $record->userid, $record->component, $record->kind, $record->status, $record->toolrelease]
        );
        $this->assertSame('activity.start', json_decode($record->anchors, true)[0]['name']);
        $this->assertNotNull(proposals::image_file((int) $record->id));

        $sink = $this->redirectMessages();
        ob_start();
        $this->runAdhocTasks('\mod_oksigeniajepyso\task\proposal_received');
        ob_end_clean();
        $messages = array_values(array_filter($sink->get_messages(), fn($m) => $m->component === self::C));
        $this->assertCount(1, $messages);
        $this->assertSame(['proposal', (int) get_admin()->id], [$messages[0]->eventtype, (int) $messages[0]->useridto]);
        $this->assertStringContainsString('/mod/oksigeniajepyso/proposals.php', $messages[0]->contexturl);
        $this->assertNotEmpty($DB->get_field(proposals::TABLE, 'timenotified', ['id' => $record->id]));

        // An idea: kept, and nobody is told until the summary of the day.
        $sink->clear();
        proposal_send::execute(self::C, 'Seguimiento', '', 'Que se pueda ordenar por la última sesión.', '');
        ob_start();
        $this->runAdhocTasks('\mod_oksigeniajepyso\task\proposal_received');
        ob_end_clean();
        $this->assertSame([], array_values(array_filter($sink->get_messages(), fn($m) => $m->component === self::C)));
        $this->assertSame(2, $DB->count_records(proposals::TABLE));
        $sink->close();

        $this->setGuestUser();
        $this->expectException(\moodle_exception::class);
        proposal_send::execute(self::C, '', '', 'Otra cosa', '');
    }

    /**
     * What someone proposed is exported with their sessions and forgotten; their sessions in an activity are not touched
     * when the system context goes.
     */
    public function test_what_someone_proposed_is_exported_and_forgotten(): void {
        global $DB;
        $person = $this->getDataGenerator()->create_user();
        $now = time();
        $DB->insert_record(proposals::TABLE, (object) ['userid' => $person->id, 'component' => self::C,
            'screen' => 'The routine page', 'body' => 'That the tempo could be heard as well', 'status' => 'new',
            'kind' => 'idea', 'timecreated' => $now, 'timemodified' => $now]);
        $DB->insert_record(notes::TABLE, (object) ['component' => self::C, 'piece' => 'activity.tempo', 'label' => 'out 2 s',
            'pagepath' => '/mod/oksigeniajepyso/view.php', 'kind' => 'answer', 'body' => 'Count in your head.',
            'questions' => json_encode([['text' => 'What is out?', 'userid' => (int) $person->id]]), 'public' => 1,
            'adopted' => 0, 'timecreated' => $now, 'timemodified' => $now]);
        $system = \context_system::instance();
        $this->assertContains((int) $system->id, array_map('intval', provider::get_contexts_for_userid((int) $person->id)
            ->get_contextids()));
        $approved = new approved_contextlist($person, self::C, [$system->id]);
        provider::export_user_data($approved);
        $path = [get_string('pluginname', self::C), get_string('proposal:button', self::C)];
        $data = writer::with_context($system)->get_data($path);
        $this->assertSame('That the tempo could be heard as well', $data->proposals[0]['text']);
        $this->assertSame('What is out?', $data->doubts[0]['question']);

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists(proposals::TABLE, ['userid' => $person->id]));
        $this->assertSame('[]', $DB->get_field(notes::TABLE, 'questions', ['piece' => 'activity.tempo']));
        $this->assertSame([], provider::get_contexts_for_userid((int) $person->id)->get_contextids());
    }
}
