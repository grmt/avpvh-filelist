<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// AV-PvH File List - Who files can be sent to
// Copyright 2026 grmt, part of AV-PvH File List: https://github.com/grmt/avpvh-filelist
// License: GPLv2 or later | https://www.gnu.org/licenses/gpl-2.0.html

// Besides an e-mail address, the send dialog can offer groups and mailing lists. They come from
// another plugin (avpvh-members), which also sends the mail:
//
//   avpvh_flst_send_targets (array $targets, int $user_id, int $list_id)
//     What this user may send to: a list of array('id' => 'group:bestuur', 'label' => 'Bestuur',
//     'kind' => 'group' | 'list'). Ids are the plugin's own; this plugin only passes them back.
//
//   avpvh_flst_send_to_target (null $result, string $target_id, array $mail)
//     Send $mail (subject, message, links: list of array(name, url), list_id, user_id) to a
//     target. Return the number of people it goes to, or a WP_Error. null: nobody handled it.
//
// A target is only used when the filter offers it to the sending user for that list, so a
// plugin decides who may send to what.


/**
 * The groups and mailing lists a user may send files to, by id.
 *
 * @param int $eeUserID
 * @param int $eeListID
 * @return array<string, array{id: string, label: string, kind: string}>
 */
function avpvh_flst_send_targets($eeUserID, $eeListID) {

	$eeUserID = (int) $eeUserID;
	if( $eeUserID <= 0 ) { return array(); } // Only signed-in people send to groups

	$eeOffered = apply_filters('avpvh_flst_send_targets', array(), $eeUserID, (int) $eeListID);

	$eeTargets = array();
	foreach( (array) $eeOffered as $eeTarget ) {
		if( !is_array($eeTarget) ) { continue; }
		$eeID = trim((string) ($eeTarget['id'] ?? ''));
		$eeLabel = trim((string) ($eeTarget['label'] ?? ''));
		if( $eeID === '' || $eeLabel === '' || isset($eeTargets[$eeID]) ) { continue; }
		$eeKind = (string) ($eeTarget['kind'] ?? '');
		$eeTargets[$eeID] = array(
			'id'    => $eeID,
			'label' => $eeLabel,
			'kind'  => in_array($eeKind, array('group', 'list'), TRUE) ? $eeKind : 'list',
		);
	}

	return $eeTargets;
}


/**
 * The files of a send request: an array of file paths, or (older clients) one comma-separated string.
 *
 * @param mixed $eeRaw The unslashed request value
 * @return string[]
 */
function avpvh_flst_send_request_files($eeRaw) {

	$eeFiles = is_array($eeRaw) ? $eeRaw : explode(',', (string) $eeRaw);

	$eeOut = array();
	foreach( $eeFiles as $eeFile ) {
		if( !is_scalar($eeFile) ) { continue; }
		$eeFile = ltrim(trim(sanitize_text_field((string) $eeFile)), '/');
		if( $eeFile !== '' && !in_array($eeFile, $eeOut, TRUE) ) { $eeOut[] = $eeFile; }
	}

	return $eeOut;
}
