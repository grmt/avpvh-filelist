<?php
// AV-PvH File List - File Sending, based on Simple File List - Copyright 2026 Mitchell Bennis (original author, https://simplefilelist.com) and grmt
// Maintained by grmt, not affiliated with the original author: https://github.com/grmt/avpvh-filelist
// License: GPLv2 or later | https://www.gnu.org/licenses/gpl-2.0.html

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Avpvh_Flst_Send {

	public $eeSettingsDefault = array(

		'AllowFrontSend' => 'YES',
		'BccFileSender' => 'NO'
	);


	// The send dialog: a native <dialog>, opened by eeSFLE_SendFile()
	public function email_send_form() {

		global $eeSFL;

		$eeUser = wp_get_current_user();
		$eeUserID = (int) ($eeUser->ID ?? 0);
		$eeTargets = avpvh_flst_send_targets($eeUserID, (int) $eeSFL->eeListID);

		$eeFiles = array();
		foreach( (array) $eeSFL->eeAllFiles as $eeKey => $eeFileArray ) {
			if( is_array($eeFileArray) && isset($eeFileArray['FilePath']) && ($eeFileArray['FileExt'] ?? '') !== 'folder' ) {
				$eeFiles[$eeKey] = (string) $eeFileArray['FilePath'];
			}
		}

		$eeOutput = '
		<script>
			var eeSFL_SendNonce = "' . esc_js(wp_create_nonce('eeSFL_SendNonce')) . '";
		</script>

		<dialog class="eeSFL_SendDialog" id="eeSFL_Modal_SendFiles" aria-labelledby="eeSFL_SendTitle">
		<form id="eeSFLE_SendFileForm" method="post" novalidate>

			<header class="eeSFL_SendHeader">
				<h2 id="eeSFL_SendTitle">' . esc_html__('Send Files by Email', 'avpvh-filelist') . '</h2>
				<button type="button" class="eeSFL_SendClose" aria-label="' . esc_attr__('Close', 'avpvh-filelist') . '">&times;</button>
			</header>

			<div class="eeSFL_SendFields" id="eeSFLE_MessageDetials">

				<div class="eeSFL_SendRow">
					<span class="eeSFL_SendLabel">' . esc_html__('Files', 'avpvh-filelist') . '</span>
					<div><span id="eeSFLE_SendTheseFilesList"></span>';

		if( count($eeFiles) > 1 ) {
			$eeOutput .= ' <button type="button" class="button-link eeSFL_SendPick">' . esc_html__('Add More Files', 'avpvh-filelist') . '</button>';
		}

		$eeOutput .= '</div>
				</div>

				<div class="eeSFL_SendRow">
					<label class="eeSFL_SendLabel" for="eeSFL_SendFrom">' . esc_html__('From', 'avpvh-filelist') . '</label>';

		if( $eeUserID > 0 && is_email($eeUser->user_email) ) {
			// Signed in: replies go to the account's own address
			$eeOutput .= '
					<div class="eeSFL_SendFixed">' . esc_html(trim($eeUser->display_name . ' <' . $eeUser->user_email . '>')) . '</div>';
		} else {
			$eeOutput .= '
					<input type="email" name="eeSFL_SendFrom" id="eeSFL_SendFrom" required autocomplete="email" placeholder="' . esc_attr__('Your E-mail Address', 'avpvh-filelist') . '" />';
		}

		$eeOutput .= '
				</div>

				<div class="eeSFL_SendRow">
					<label class="eeSFL_SendLabel" for="eeSFL_SendTarget">' . esc_html__('To', 'avpvh-filelist') . '</label>
					<div>';

		if( $eeTargets ) {
			$eeOutput .= '
						<select name="eeSFL_SendTarget" id="eeSFL_SendTarget">
							<option value="">' . esc_html__('An e-mail address', 'avpvh-filelist') . '</option>';
			foreach( array('group' => __('Groups', 'avpvh-filelist'), 'list' => __('Mailing Lists', 'avpvh-filelist')) as $eeKind => $eeKindLabel ) {
				$eeOfKind = array_filter($eeTargets, function($eeTarget) use ($eeKind) { return $eeTarget['kind'] === $eeKind; });
				if( !$eeOfKind ) { continue; }
				$eeOutput .= '
							<optgroup label="' . esc_attr($eeKindLabel) . '">';
				foreach( $eeOfKind as $eeTarget ) {
					$eeOutput .= '<option value="' . esc_attr($eeTarget['id']) . '">' . esc_html($eeTarget['label']) . '</option>';
				}
				$eeOutput .= '</optgroup>';
			}
			$eeOutput .= '
						</select>
						<p class="eeSFL_SendNote eeSFL_SendTargetNote" hidden>' . esc_html__('Everyone in the group or mailing list gets their own e-mail with the links.', 'avpvh-filelist') . '</p>';
		}

		$eeOutput .= '
						<div class="eeSFL_SendAddress">
							<input type="email" name="eeSFL_SendTo" id="eeSFL_SendTo" autocomplete="off" placeholder="' . esc_attr__('name@example.org', 'avpvh-filelist') . '" aria-label="' . esc_attr__('E-mail address', 'avpvh-filelist') . '" />
							<label class="eeSFL_SendCc"><span>' . esc_html__('CC', 'avpvh-filelist') . '</span>
							<input type="email" name="eeSFL_SendCc" id="eeSFL_SendCc" autocomplete="off" placeholder="' . esc_attr__('optional', 'avpvh-filelist') . '" /></label>
						</div>
					</div>
				</div>

				<div class="eeSFL_SendRow">
					<label class="eeSFL_SendLabel" for="eeSFL_SendSubject">' . esc_html__('Subject', 'avpvh-filelist') . '</label>
					<input type="text" name="eeSFL_SendSubject" id="eeSFL_SendSubject" maxlength="200" />
				</div>

				<div class="eeSFL_SendRow">
					<label class="eeSFL_SendLabel" for="eeSFL_SendMessage">' . esc_html__('Message', 'avpvh-filelist') . '</label>
					<textarea name="eeSFL_SendMessage" id="eeSFL_SendMessage" rows="6"></textarea>
				</div>

				<p class="eeSFL_SendNote">' . esc_html__('The e-mail contains a link to each file. On a protected list, a recipient only opens the files they may see.', 'avpvh-filelist') . '</p>
			</div>';

		if( count($eeFiles) > 1 ) {

			$eeOutput .= '
			<fieldset class="eeSFL_SendPicker" id="eeSFLE_SendMoreFiles" hidden>
				<legend>' . esc_html__('Add More Files', 'avpvh-filelist') . '</legend>
				<ul>';

			foreach( $eeFiles as $eeKey => $eeFilePath ) {
				$eeOutput .= '
					<li class="eeSFLE_AddFileID_' . esc_attr($eeKey) . '"><label><input type="checkbox" value="' . esc_attr($eeFilePath) . '" /> ' . esc_html($eeFilePath) . '</label></li>';
			}

			$eeOutput .= '
				</ul>
			</fieldset>';
		}

		$eeOutput .= '

			<p class="eeSFL_SendStatus" role="status" aria-live="polite"></p>

			<footer class="eeSFL_SendButtons">
				<button type="button" class="button eeSFL_SendCancel">' . esc_html__('Cancel', 'avpvh-filelist') . '</button>
				<button type="button" class="button eeSFL_SendPickDone" hidden>' . esc_html__('Use These Files', 'avpvh-filelist') . '</button>
				<button type="submit" class="button button-primary eeSFL_SendSubmit">' . esc_html__('Send', 'avpvh-filelist') . '</button>
			</footer>

		</form>
		</dialog>';

		return $eeOutput;
	}



	/**
	 * Send the chosen files (AJAX). Returns 'SUCCESS', 'SUCCESS:<number of recipients>', or a message.
	 *
	 * @return string
	 */
	public function send_files_email() {

		// Nonce Check
		if( !check_ajax_referer( 'eeSFL_SendNonce', 'eeSecurity', FALSE ) ) { return 'ERROR 98 - Send Files Ajax'; }

		global $eeSFL;

		$eeUserID = get_current_user_id();

		// Get List Settings
		if( !isset($_POST['id']) ) { return __('Missing List ID', 'avpvh-filelist'); }
		$eeSFL->eeListID = absint(wp_unslash($_POST['id']));
		$eeSFL->get_settings($eeSFL->eeListID);
		if( !isset($eeSFL->eeListSettings['FileListDir']) ) { return __('Bad List ID', 'avpvh-filelist'); }

		// Front-end sending must be on for this list, and only people who may see the list send its files
		if( ($eeSFL->eeListSettings['AllowFrontSend'] ?? 'NO') !== 'YES' || !avpvh_flst_user_can_see_list($eeSFL->eeListID, $eeSFL->eeListSettings, $eeUserID) ) {
			avpvh_flst_debug_log('ERROR: File sending is not enabled or not allowed', 'Send', $eeSFL->eeListID);
			return __('File sending is not enabled', 'avpvh-filelist');
		}

		// Rate limit email sending per IP / user (max 10 emails per 15 minutes)
		$eeCallerID = $eeUserID ? 'user_' . $eeUserID : 'ip_' . (isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown');
		$eeRateKey = 'avpvh_flst_send_rate_' . substr(hash('sha256', $eeCallerID), 0, 32);
		$eeSendCount = (int) get_transient($eeRateKey);
		if( $eeSendCount >= 10 ) {
			avpvh_flst_debug_log('ERROR: Email send rate limit exceeded for ' . $eeCallerID, 'Send', $eeSFL->eeListID);
			return __('Too many emails sent. Please try again later.', 'avpvh-filelist');
		}

		// The sender: a signed-in user's own address, otherwise the one typed in
		$eeUser = $eeUserID ? get_userdata($eeUserID) : FALSE;
		$eeFrom = $eeUser && is_email($eeUser->user_email) ? $eeUser->user_email : sanitize_email(wp_unslash($_POST['from'] ?? ''));
		if( !$eeFrom ) { return __('Please enter your e-mail address.', 'avpvh-filelist'); }

		// Who to: a group or mailing list, or an address
		$eeTargetID = sanitize_text_field(wp_unslash($_POST['target'] ?? ''));
		$eeTargets = $eeTargetID !== '' ? avpvh_flst_send_targets($eeUserID, $eeSFL->eeListID) : array();
		if( $eeTargetID !== '' && !isset($eeTargets[$eeTargetID]) ) {
			return __('You can\'t send to this group or mailing list.', 'avpvh-filelist');
		}
		$eeTo = $eeTargetID === '' ? sanitize_email(wp_unslash($_POST['to'] ?? '')) : '';
		if( $eeTargetID === '' && !$eeTo ) { return __('Please enter the address to send to.', 'avpvh-filelist'); }
		$eeCc = $eeTargetID === '' ? sanitize_email(wp_unslash($_POST['cc'] ?? '')) : '';

		$eeSubject = trim(wp_strip_all_tags(wp_unslash($_POST['subject'] ?? '')));
		if( $eeSubject === '' ) { $eeSubject = __('File Notification', 'avpvh-filelist'); }
		$eeMessage = trim(wp_strip_all_tags(wp_unslash($_POST['message'] ?? '')));

		// The files: only listed ones the sender may open. For a protected list the link goes to the
		// download handler, which checks the recipient's own access when they open it.
		$eeStoredFiles = get_option('avpvh_flst_files_' . $eeSFL->eeListID, array());
		$eeLinks = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- avpvh_flst_send_request_files() sanitizes each path
		foreach( avpvh_flst_send_request_files(wp_unslash($_POST['files'] ?? array())) as $eeFile ) {
			foreach( (array) $eeStoredFiles as $eeStoredItem ) {
				if( !is_array($eeStoredItem) || !isset($eeStoredItem['FilePath']) || ($eeStoredItem['FileExt'] ?? '') === 'folder' ) { continue; }
				if( $eeStoredItem['FilePath'] !== $eeFile && basename($eeStoredItem['FilePath']) !== $eeFile ) { continue; }
				if( avpvh_flst_user_can_read_file($eeSFL->eeListID, $eeSFL->eeListSettings, $eeStoredItem, $eeUserID) ) {
					$eeLinks[] = array('name' => basename($eeStoredItem['FilePath']), 'url' => avpvh_flst_file_url($eeSFL->eeListID, $eeSFL->eeListSettings, $eeStoredItem['FilePath']));
				}
				break;
			}
		}
		if( !$eeLinks ) { return __('No Files to Send', 'avpvh-filelist'); }

		set_transient($eeRateKey, $eeSendCount + 1, 15 * MINUTE_IN_SECONDS);

		// A group or mailing list: the plugin that offered it sends the mail
		if( $eeTargetID !== '' ) {
			$eeResult = apply_filters('avpvh_flst_send_to_target', null, $eeTargetID, array(
				'subject' => $eeSubject,
				'message' => $eeMessage,
				'links'   => $eeLinks,
				'list_id' => (int) $eeSFL->eeListID,
				'user_id' => $eeUserID,
			));
			if( is_wp_error($eeResult) ) { return $eeResult->get_error_message(); }
			if( !is_int($eeResult) ) { return __('Sending to this group or mailing list is not available.', 'avpvh-filelist'); }
			avpvh_flst_debug_log('Sent ' . count($eeLinks) . ' file link(s) to ' . $eeTargetID . ' (' . $eeResult . ' recipients)', 'Send', $eeSFL->eeListID);
			return 'SUCCESS:' . $eeResult;
		}

		// An address: one plain-text mail
		$eeBody = ($eeMessage !== '' ? $eeMessage . PHP_EOL . PHP_EOL : '');
		foreach( $eeLinks as $eeLink ) { $eeBody .= $eeLink['name'] . PHP_EOL . $eeLink['url'] . PHP_EOL . PHP_EOL; }

		$eeBcc = ($eeSFL->eeListSettings['BccFileSender'] ?? 'NO') === 'YES' ? $eeFrom : FALSE;
		$eeHeaders = avpvh_flst_return_header_string($eeFrom, $eeCc, $eeBcc);

		return wp_mail($eeTo, $eeSubject, $eeBody, $eeHeaders) ? 'SUCCESS' : __('The e-mail could not be sent.', 'avpvh-filelist');
	}



	// Settings Inputs
	public function settings_inputs_display() {

		global $eeSFL;

		 $eeOutput = '

		<div class="eeSettingsTile">

			<h2>' . __('Sending Files', 'avpvh-filelist') . '</h2>

			<fieldset>

				<legend>' . __('Allow File Sending', 'avpvh-filelist') . '</legend>

				<div><label for="eeAllowFrontSend">' . __('Allow', 'avpvh-filelist') . '</label>
				<input type="checkbox" name="eeAllowFrontSend" value="YES" id="eeAllowFrontSend"';

				if( $eeSFL->eeListSettings['AllowFrontSend'] == 'YES') {  $eeOutput .= ' checked="checked"'; }

				 $eeOutput .= ' /></div>

				<div class="eeNote">' . __('Allow front-side users to send email messages containing links to files.', 'avpvh-filelist') . '</div>

			</fieldset>

			<fieldset>

				<legend>' . __('Blind Copy Self', 'avpvh-filelist') . '</legend>

				<div><label for="eeBccFileSender">BCC ' . __('Self', 'avpvh-filelist') . '</label>
				<input type="checkbox" name="eeBccFileSender" value="YES" id="eeBccFileSender"';

				if( $eeSFL->eeListSettings['BccFileSender'] == 'YES') {  $eeOutput .= ' checked="checked"'; }

				 $eeOutput .= ' /></div>

				<div class="eeNote">' . __('Send a hidden copy of the message to the your reply address.', 'avpvh-filelist') . ' (BCC)</div>

			</fieldset>

		</div>';

		return  $eeOutput;

	}



}


?>