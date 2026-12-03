<?php

use PHPUnit\Framework\TestCase;

/**
 * Groups and mailing lists to send files to, and the files of a send request.
 */
class SendTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['eeTestFilters'] = array();
	}

	public function test_no_targets_without_a_plugin_offering_them() {
		$this->assertSame(array(), avpvh_flst_send_targets(2, 1));
	}

	public function test_no_targets_for_a_visitor_who_is_not_signed_in() {
		$GLOBALS['eeTestFilters']['avpvh_flst_send_targets'] = function() {
			return array(array('id' => 'group:bestuur', 'label' => 'Bestuur', 'kind' => 'group'));
		};
		$this->assertSame(array(), avpvh_flst_send_targets(0, 1));
	}

	public function test_targets_are_keyed_by_id_and_cleaned() {
		$GLOBALS['eeTestFilters']['avpvh_flst_send_targets'] = function($eeTargets, $eeUserID, $eeListID) {
			return array(
				array('id' => 'group:bestuur', 'label' => 'Bestuur', 'kind' => 'group'),
				array('id' => 'list:4', 'label' => 'Nieuwsbrief', 'kind' => 'list'),
				array('id' => 'list:4', 'label' => 'Twice', 'kind' => 'list'),   // duplicate id
				array('id' => '', 'label' => 'No id'),
				array('id' => 'x', 'label' => ''),
				'not an array',
				array('id' => 'other:1', 'label' => 'Other', 'kind' => 'odd'),     // unknown kind
				array('id' => 'user:' . $eeUserID . ':' . $eeListID, 'label' => 'Arguments'),
			);
		};

		$eeTargets = avpvh_flst_send_targets(3, 7);

		$this->assertSame(array('group:bestuur', 'list:4', 'other:1', 'user:3:7'), array_keys($eeTargets));
		$this->assertSame(array('id' => 'group:bestuur', 'label' => 'Bestuur', 'kind' => 'group'), $eeTargets['group:bestuur']);
		$this->assertSame('Nieuwsbrief', $eeTargets['list:4']['label']);
		$this->assertSame('list', $eeTargets['other:1']['kind']);
	}

	public function test_request_files_from_an_array() {
		$this->assertSame(array('a.pdf', 'b c.pdf'), avpvh_flst_send_request_files(array('/a.pdf', ' b c.pdf ', '', 'a.pdf', array('nested'))));
	}

	public function test_request_files_from_a_comma_separated_string() {
		$this->assertSame(array('a.pdf', 'b.pdf'), avpvh_flst_send_request_files('a.pdf, b.pdf'));
	}

	public function test_a_file_name_with_a_comma_survives_as_an_array() {
		$this->assertSame(array('Notulen 3, concept.pdf'), avpvh_flst_send_request_files(array('Notulen 3, concept.pdf')));
	}
}
