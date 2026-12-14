<?php

// AV-PvH File List, based on Simple File List - Copyright 2026 Mitchell Bennis (original author, https://simplefilelist.com) and grmt
// Maintained by grmt, not affiliated with the original author: https://github.com/grmt/avpvh-filelist
// License: GPLv2 or later | https://www.gnu.org/licenses/gpl-2.0.html



class Avpvh_Flst_Uploads {

	public $eeUploadedFiles = array(); // Save the original file names for an upload job


	public function upload_form($eeCollapsible = FALSE) {

		global $eeSFL;
		 $eeOutput = '';

		$eeObject = $eeSFL;
		$eeListID = $eeObject->eeListID;

		// User Messaging (stays outside the disclosure so upload results are always visible)
		 $eeOutput .= $eeObject->results_notification();

		if($eeCollapsible) {
			 $eeOutput .= '<details class="eeSFL_UploadToggle">' . "\n"
				. '<summary class="eeSFL_UploadToggleSummary">' . esc_html__('Upload Files', 'avpvh-filelist') . '</summary>';
		}

		 $eeOutput .= '

		<!-- Simple File List Upload Form -->

		<form action="' . $eeObject->get_this_url() . '" method="POST" enctype="multipart/form-data" name="eeSFL_UploadForm" id="eeSFL_UploadForm">
		<input type="hidden" name="MAX_FILE_SIZE" value="' . (($eeObject->eeListSettings['UploadMaxFileSize']*1024)*1024) . '" />
		<input type="hidden" name="ee" value="1" />
		<input type="hidden" name="eeSFL_Upload" value="TRUE" />
		<input type="hidden" name="eeListID" value="' . $eeListID . '" />
		<input type="hidden" name="eeSFL_FileCount" value="" id="eeSFL_FileCount" />
		<input type="hidden" name="avpvh_flst_files" value="" id="eeSFL_FileList" />';
		if($eeObject->eeEnvironment['wpUserID'] > 0) {  $eeOutput .= '
		<input type="hidden" name="eeSFL_FileOwner" value="' . $eeObject->eeEnvironment['wpUserID'] . '" id="eeSFL_FileOwner" />
		'; }

		 $eeOutput .= wp_nonce_field( 'avpvh-filelist-upload-form', 'avpvh-filelist-upload-form-nonce', TRUE, FALSE);

		if(!$eeCollapsible) {
			 $eeOutput .= '

		<h2 class="eeSFL_UploadFilesTitle">' . esc_html__('Upload Files', 'avpvh-filelist') . '</h2>';
		}

		 $eeOutput .= '
		<div class="eeClearFix" id="eeSFL_FileDropZone" ondrop="eeSFL_DropHandler(event);" ondragover="eeSFL_DragOverHandler(event);">';

		$eeName = ''; $eeEmail = '';

		$wpUserObj = wp_get_current_user();

		if(!empty($wpUserObj->user_email)) {
			$eeName = $wpUserObj->first_name . ' ' . $wpUserObj->last_name;
			$eeEmail = $wpUserObj->user_email;
		}

		 $eeOutput .= '
		<div id="eeUploadInfoForm" class="eeClearFix">';

		if($eeObject->eeListSettings['GetUploaderInfo'] == 'YES') {

			// If user is logged in, use hidden fields with their data
			if($eeEmail) {

				 $eeOutput .= '
				<input type="hidden" name="eeSFL_Name" value="' . esc_attr($eeName) . '" id="eeSFL_Name" />
				<input type="hidden" name="eeSFL_Email" value="' . esc_attr($eeEmail) . '" id="eeSFL_Email" />';

			} else {

				// User not logged in, show visible input fields
				 $eeOutput .= '

				<label for="eeSFL_Name">' . __('Name', 'avpvh-filelist') . ':</label>
				<input type="text" name="eeSFL_Name" value="" id="eeSFL_Name" size="64" maxlength="64" />

				<label for="eeSFL_Email">' . __('Email', 'avpvh-filelist') . ':</label>
				<input type="text" name="eeSFL_Email" value="" id="eeSFL_Email" size="64" maxlength="128" />';

			}

		}

		if($eeObject->eeListSettings['GetUploaderDesc'] == 'YES') {

			 $eeOutput .= '<label for="eeSFL_FileDesc">' . __('Description', 'avpvh-filelist') . '</label>

			<textarea placeholder="' . __('Add a description (optional)', 'avpvh-filelist') . '" name="eeSFL_FileDesc" id="eeSFL_FileDesc" rows="5" cols="64" maxlength="5012"></textarea>';

		}

		 $eeOutput .= '</div>

		<input type="file" name="eeSFL_FileInput" id="eeSFL_FileInput" onchange="eeSFL_FileInputHandler(event)" multiple />
		<p id="eeSFL_FilesDrug"></p>

		<script>
		var eeSFL_ListID = "' . intval($eeListID) . '";
		var eeSFL_FileLimit = ' . intval($eeObject->eeListSettings['UploadLimit']) . ';
		var eeSFL_UploadMaxFileSize = ' . intval(($eeObject->eeListSettings['UploadMaxFileSize']*1024)*1024) . ';
		var eeSFL_FileFormats = "' . esc_js(str_replace(' ' , '', $eeObject->eeListSettings['FileFormats'])) . '";
		var eeSFL_Nonce = "' . esc_js(wp_create_nonce('avpvh-filelist-upload')) . '";
		var eeSFL_UploadEngineURL = "' . esc_url(admin_url( 'admin-ajax.php')) . '";
		</script>

		<span id="eeSFL_UploadProgress"><em class="eeHide">' . __('Processing the Upload', 'avpvh-filelist') . '</em></span>
		<div id="eeSFL_FileUploadQueue"></div>
		<button type="button" class="button" name="eeSFL_UploadGo" id="eeSFL_UploadGo" onclick="eeSFL_UploadProcessor(eeSFL_FileObjects);">' . __('Upload', 'avpvh-filelist') . '</button>';

		if($eeObject->eeListSettings['ShowUploadLimits'] == 'YES') {

			 $eeOutput .= '<p class="sfl_instuctions">' . __('File Limit', 'avpvh-filelist') . ': ' . intval($eeObject->eeListSettings['UploadLimit']) . ' ' . __('files', 'avpvh-filelist') . '<br />

			' . __('Size Limit', 'avpvh-filelist') . ': ' . intval($eeObject->eeListSettings['UploadMaxFileSize']) . ' MB

			' . __('per file', 'avpvh-filelist') . '.<br />

			' . __('Types Allowed', 'avpvh-filelist') . ': ' . esc_html(str_replace(',', ', ', $eeObject->eeListSettings['FileFormats']))  . '<br />

			' . __('Drag-and-drop files here or use the Browse button.', 'avpvh-filelist') . '</p>';

		}

		 $eeOutput .= '
		</div>
		</form>';

		if($eeCollapsible) {
			 $eeOutput .= "\n</details>";
		}

		 $eeOutput .= '

		<!-- END Upload Form -->';

		return  $eeOutput;
	}





	// Check for an Upload Job
	public function upload_check($eeListRun) {

		if($eeListRun > 1 ) { return; }

		global $eeSFL_BASE;
		$eeListID = 1;
		$eeMessages = array('Upload Job Complete');

		$eeUploaded = FALSE; // Show Confirmation

		// Check for an upload job, then run notification routine.
		if(isset($_POST['eeSFL_Upload'])) {

			// Verify nonce for security
			if (!wp_verify_nonce(isset($_POST['avpvh-filelist-upload-form-nonce']) ? sanitize_text_field(wp_unslash($_POST['avpvh-filelist-upload-form-nonce'])) : '', 'avpvh-filelist-upload-form')) {
				return; // Exit silently if nonce verification fails
			}

			global $eeSFL;
			$eeObject = $eeSFL;

			// Only the list shown here: its settings are the ones checked below
			$eeListID = isset($_POST['eeListID']) ? absint(wp_unslash($_POST['eeListID'])) : 1;
			if( $eeListID !== (int) $eeObject->eeListID ) {
				return FALSE;
			}

			// Enforce AllowUploads policy for callers who don't manage the list
			if( !avpvh_flst_user_manages_files($eeListID, get_current_user_id()) ) {
				$eeAllowUploads = $eeObject->eeListSettings['AllowUploads'] ?? 'NO';
				if( $eeAllowUploads === 'USER' && !get_current_user_id() ) {
					return FALSE;
				} elseif( $eeAllowUploads !== 'YES' && $eeAllowUploads !== 'USER' ) {
					return FALSE;
				}
			}

			$eeJobDone = FALSE;
			if( $eeListID >=1 ) { $eeJobDone = $this->process_upload_job($eeListID); $eeObject->eeListID = $eeListID; }

			// Nothing processed: show the form again with the reason, not a confirmation
			if( $eeJobDone !== TRUE ) { return FALSE; }

			$eeMessages[] = 'List ID: ' . $eeListID;
			$eeMessages[] = avpvh_flst_upload_request_files_json(); // json string

			// Add Custom Hook
			if( is_admin() ) {
				$eeMessages[] = 'Back-End Upload Complete';
				do_action('avpvh_flst_admin_uploaded', $eeMessages);
			} else {
				$eeMessages[] = 'Front-End Upload Complete';
				do_action('avpvh_flst_uploaded', $eeMessages);
			}

			// Legacy hooks
			if( is_admin() ) {
				do_action('avpvh_flst_upload_completed_admin');
			} else {
				do_action('avpvh_flst_upload_completed');
			}

			if($eeObject->eeListSettings['UploadConfirm'] == 'YES' OR is_admin() ) { $eeUploaded = TRUE; }

		}

		return $eeUploaded;
	}






	// Process an Upload Job, Update the DB as Needed and Return the Results in a Nice Message
	public function process_upload_job($eeListID) {

		global $eeSFL, $eeSFL_Tasks;
		$eeObject = $eeSFL;

		$eeObject->eeUserMessages['notice'][] = 'Processing the Upload Job...';

		// Get a list of the original file names that were uploaded. JSON STRING
		$eeFileListString = avpvh_flst_upload_request_files_json(); // ["Sunset2.jpg","Sunset.jpg","Boats.jpg"]
		$eeFileListArray = json_decode($eeFileListString);

		if(!is_array($eeFileListArray)) {

			$eeObject->eeUserMessages['error'][] = 'Upload String Not a JSON Array.';
			return FALSE;
		}


		// Get the File Count
		$eeFileCount = count($eeFileListArray);

		$eeObject->eeUserMessages['notice'][] = '' . $eeFileCount . ' Files Uploaded';

		// Check for Form Nonce
		if(check_admin_referer( 'avpvh-filelist-upload-form', 'avpvh-filelist-upload-form-nonce')) {

			$eeUploadJob = ''; // This will be the well-formed message we return

			// Semantics
			if($eeFileCount > 1) {
				$eeUploadJob .= $eeFileCount . ' ' . __('Files Uploaded', 'avpvh-filelist');
			} else {
				$eeUploadJob .= __('File Uploaded', 'avpvh-filelist');
			}
			$eeUploadJob .= ":" . PHP_EOL . PHP_EOL;

			// Get the existing array
			if(empty($eeObject->eeAllFiles)) {
				$eeObject->eeAllFiles = get_option('avpvh_flst_files_' . $eeListID);
			}

			// Ensure eeAllFiles is always a valid array (e.g. new install or first upload to a new list)
			if(!is_array($eeObject->eeAllFiles)) {
				avpvh_flst_debug_log("eeAllFiles was not an array for List " . $eeListID . " — initializing to empty array. This is expected on new installs or new lists.", 'Upload', $eeListID);
				$eeObject->eeAllFiles = array();
			}

			// Loop through the uploaded files, original names.
			if(count($eeFileListArray)) {

			foreach($eeFileListArray as $eeKey => $eeFile) {

				$eeFile = sanitize_text_field($eeFile);

				// Security: Check for directory traversal attempts before any processing
				if (strpos($eeFile, '..') !== false || strpos($eeFile, './') !== false) {
					$eeObject->eeUserMessages['error'][] = 'Invalid filename detected: ' . $eeFile;
					continue; // Skip this file
				}

				$eeFile = urlencode($eeFile);

				// Check if Name was Sanitized using hashed transient key
				$eeFileOriginal = FALSE; // Transient is named using hash of original file name

				// Create the same hash key used during upload
				// FIX: Use sanitized filename for hash key to match upload phase
				avpvh_flst_debug_log("Processing phase filename extraction:", 'Upload', $eeObject->eeListID);
				avpvh_flst_debug_log("Raw eeFile: " . $eeFile, 'Upload', $eeObject->eeListID);

				// Extract just the filename part
				$eeOriginalFileName = urldecode($eeFile);

				// If there's still a folder path in the filename, extract just the basename
				if (strpos($eeOriginalFileName, '/') !== false) {
					$eeOriginalFileName = basename($eeOriginalFileName);
				}

				avpvh_flst_debug_log("Extracted original filename: '" . $eeOriginalFileName . "'", 'Upload', $eeObject->eeListID);

				// FIX: Sanitize the extracted filename to match what upload phase would have used
				global $eeSFL;
				$eeSanitizedFileName = $eeSFL->sanitize_file_name($eeOriginalFileName);
				avpvh_flst_debug_log("Re-sanitized for hash: '" . $eeSanitizedFileName . "'", 'Upload', $eeObject->eeListID);

				// Use the extracted filename (which is actually the sanitized filename) for hash consistency
				$eeHashKey = 'avpvh_flst_renamed_' . hash('sha256', $eeSanitizedFileName . $eeListID);					// Debug logging for processing phase
				avpvh_flst_debug_log("PROCESSING PHASE - Original: " . $eeOriginalFileName . " | Hash: " . $eeHashKey, 'UPLOAD_HASH');

				$eeFileSanitized = get_transient($eeHashKey);

				// Debug transient result
				avpvh_flst_debug_log("Transient result: " . ($eeFileSanitized ? $eeFileSanitized : 'NOT FOUND'), 'UPLOAD_HASH');

				if($eeFileSanitized) {

					$eeFileOriginal = $eeFile;
					$eeFileSanitized = urldecode($eeFileSanitized); // The sanitized name
					delete_transient($eeHashKey); // Clean up the transient
					$eeFile = $eeFileSanitized;

				} else {
					$eeFile = urldecode($eeFile);
				}

				// Security: Additional directory traversal check after all filename processing
				$eeObject->detect_upward_traversal($eeObject->eeListSettings['FileListDir'] . $eeFile);

				// Check to be sure the file is there
				if( is_file($eeObject->get_root_path() . $eeObject->eeListSettings['FileListDir'] . $eeFile) ) {

					$eeObject->eeUserMessages['notice'][] = 'Creating File Array: ' . $eeFile;

					$eeFound = FALSE;

					// Only look for existing file arrays if we're allowing overwrites
					// If overwrites are disabled, files are renamed and we should always create new entries
					if($eeObject->eeListSettings['AllowOverwrite'] == 'YES') { // Look for existing file array

						foreach( $eeObject->eeAllFiles as $eeKey => $eeThisFileArray ) {
							$eeFound = FALSE;
							if($eeThisFileArray['FilePath'] == $eeFile) { $eeFound = TRUE; break; }
						}

						if($eeFound) {
							$eeNewFileArray = $eeObject->build_file_array($eeFile, $eeThisFileArray);
						} else {
							$eeNewFileArray = $eeObject->build_file_array($eeFile); // Path relative to FileListDir
						}
					} else {

						$eeNewFileArray = $eeObject->build_file_array($eeFile); // Path relative to FileListDir

					}

					// Use Original as the Nice Name (applies regardless of AllowOverwrite setting)
					if($eeFileOriginal AND $eeObject->eeListSettings['PreserveName'] == 'YES') {
						$eeNewFileArray['FileNiceName'] = basename(urldecode($eeFileOriginal)); // The original name
					}



						// Save Owner Info
						$eeID = get_current_user_id();

						if( !is_admin() ) { // Front-end only

							if($eeID === 0) {

								$eeNewFileArray['FileOwner'] = '0'; // Public

								if( isset($_POST['eeSFL_Name'])) {

									$eeString = esc_textarea(sanitize_text_field(wp_unslash($_POST['eeSFL_Name'])));

									if($eeString) {

										$eeNewFileArray['SubmitterName'] = $eeString; // Who uploaded the file
									}
								}

								if( isset($_POST['eeSFL_Email'])) {

									$eeString = filter_var( sanitize_email(wp_unslash($_POST['eeSFL_Email'])), FILTER_VALIDATE_EMAIL);

									if($eeString) {

										$eeNewFileArray['SubmitterEmail'] = $eeString; // Their email
									}
								}

							} else {
								$eeNewFileArray['FileOwner'] = $eeID;
							}
						} else {
							$eeNewFileArray['FileOwner'] = $eeID;
						}



						if( isset($_POST['eeSFL_FileDesc'])) {

							$eeString = esc_textarea(sanitize_text_field(wp_unslash($_POST['eeSFL_FileDesc'])));

					if($eeString) {

						$eeNewFileArray['FileDescription'] = $eeString; // A short description of the file
						$eeNewFileArray['SubmitterComments'] = $eeString; // What they said
					}
				}

				$eeTime = current_time('H:i:s');
				$eeObject->eeUserMessages['notice'][] = $eeTime . ' ——> Done';						$eeNewFileArray = array_filter($eeNewFileArray); // Remove empty elements

						// Use safeguard function to prevent duplicate FilePath entries
						$eeArrayResult = $eeObject->update_main_file_array($eeNewFileArray);
						if ($eeArrayResult === false) {
							$eeObject->eeUserMessages['errors'][] = 'Failed to add file to array: ' . $eeFile;
						}

					// Create thumbnail if needed
						// Create thumbnail if needed
						if(isset($eeSFL_Tasks) AND $eeObject->eeListSettings['ShowFileThumb'] == 'YES') {

							if(( $eeObject->eeListSettings['GeneratePDFThumbs'] == 'YES' AND $eeNewFileArray['FileExt'] == 'pdf' )

							OR ( $eeObject->eeListSettings['GenerateVideoThumbs'] == 'YES' AND in_array($eeNewFileArray['FileExt'], $eeObject->eeDynamicVideoThumbFormats) )

							) {

								// Start the background function: eeSFL_Background_GenerateThumbs()
								if(is_array($eeSFL_Tasks)) {
									$eeSFL_Tasks[$eeObject->eeListID]['GenerateThumbs'] = 'YES';
									update_option('avpvh_flst_tasks', $eeSFL_Tasks);
								}
							}
						}


						// Notification Info
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Email notifications use direct links to avoid email client censoring
						$eeFileURL = avpvh_flst_file_url($eeObject->eeListID, $eeObject->eeListSettings, $eeFile);

						$eeUploadJob .=  $eeFile . " (" . $eeObject->format_file_size($eeNewFileArray['FileSize']) . ")" . PHP_EOL;
						$eeUploadJob .=  $eeFileURL . PHP_EOL . PHP_EOL;
					}

					// Add to our Upload Results Array
					$this->eeUploadedFiles[] = $eeFile;
				}

				// Add the Description
				if(!empty($eeNewFileArray['FileDescription'])) {
					$eeUploadJob .= $eeNewFileArray['FileDescription'] . PHP_EOL . PHP_EOL;
				}

			$eeObject->sort_files($eeObject->eeListSettings['SortBy'], $eeObject->eeListSettings['SortOrder']);

			// Save the sorted array (safeguard method saved individual files, but sorting changed the order)
			$eeObject->update_main_file_array(false);				$eeObject->eeUserMessages['messages'][] = __('File Upload Complete', 'avpvh-filelist');

				if( is_admin() ) {

					return TRUE;

				} else  {

				// Upload Email Notice — only send if at least one file was actually saved
				if($eeObject->eeListSettings['Notify'] == 'YES' && count($this->eeUploadedFiles) > 0) {

					// Send the Email Notification
					$eeObject->notification_email($eeUploadJob);
						$_POST = array();
						return TRUE;

					} else {
						$_POST = array();
						return TRUE; // No notice wanted
					}
				}


			} else {
				// The files never reached the server (failed, too large, refused, or none chosen)
				$_POST = array();
				$eeObject->eeUserMessages['errors'][] = esc_html__('No files were uploaded. Choose one or more files and try again. If it keeps failing, the file may be too large or of a type this list does not accept.', 'avpvh-filelist');
				return FALSE;
			}

		} else {
			$eeObject->eeUserMessages['errors'][] = 'No Files to Process';
			return FALSE;
		}
	}


	// --------------------------------------------------------------------------



	// File Upload Engine
	public function file_uploader() {

		global $eeSFL, $eeSFL_Tasks;

		// return print_r($_POST, FALSE);

		$eeObject = $eeSFL;

		// Verify upload nonce before reading any POST data
		$eeUploadNonce = isset($_POST['avpvh-filelist-upload']) ? sanitize_text_field(wp_unslash($_POST['avpvh-filelist-upload'])) : '';
		if(!wp_verify_nonce($eeUploadNonce, 'avpvh-filelist-upload')) {
			avpvh_flst_debug_log("Upload nonce verification failed", 'Upload');
			return __('Security check failed.', 'avpvh-filelist');
		}

		if(isset($_POST['eeSFL_ID'])) { $eeListID = absint(wp_unslash($_POST['eeSFL_ID'])); } else { $eeListID = 1; };

		// Debug: Upload method entry
		avpvh_flst_debug_log("eeSFL_FileUploader() method started", 'Upload', $eeObject->eeListID);

		// The FILE object
		avpvh_flst_debug_log("Checking _FILES object. Count: " . count($_FILES), 'Upload', $eeObject->eeListID);
		if(empty($_FILES)) {
			avpvh_flst_debug_log("_FILES object is empty", 'ERROR', $eeObject->eeListID);
			return 'The File Object is Empty';
		}

		// Get this List's Settings before enforcing AllowUploads policy
		$eeObject->get_settings($eeListID);
		if( empty($eeObject->eeListSettings['FileListDir']) ) {
			avpvh_flst_debug_log("Upload denied: unknown list ID " . $eeListID, 'ERROR', $eeListID);
			return 'ERROR 97';
		}

		// Enforce AllowUploads policy on every request.
		// SECURITY: is_admin() returns TRUE on admin-ajax.php and cannot guard frontend AJAX uploads.
		// The list's managers are always permitted; all other callers go through the policy check.
		if( !avpvh_flst_user_manages_files($eeListID, get_current_user_id()) ) {

			avpvh_flst_debug_log("Checking upload permissions for non-admin caller...", 'Upload', $eeObject->eeListID);
			// Who should be uploading?
			switch ($eeObject->eeListSettings['AllowUploads'] ?? 'NO') {
				case 'YES':
					avpvh_flst_debug_log("Upload allowed: YES (all users)", 'Upload', $eeObject->eeListID);
					break;
				case 'USER':
					// Allow logged-in users only
					if( get_current_user_id() ) {
						avpvh_flst_debug_log("Upload allowed: USER (logged in user: " . get_current_user_id() . ")", 'Upload', $eeObject->eeListID);
						break;
					} else {
						avpvh_flst_debug_log("Upload denied: USER setting but not logged in", 'ERROR', $eeObject->eeListID);
						return 'ERROR 97';
					}
				default: // 'ADMIN', 'NO', or any unrecognised value — deny non-admins
					avpvh_flst_debug_log("Upload denied: setting '" . $eeObject->eeListSettings['AllowUploads'] . "' not permitted for this user", 'ERROR', $eeObject->eeListID);
					return 'ERROR 97';
			}
		} else {
			avpvh_flst_debug_log("Upload allowed: user manages the list", 'Upload', $eeObject->eeListID);
		}

		$eeFileUploadDir = $eeObject->eeListSettings['FileListDir'];



		// Check size
		$eeFileSize = isset($_FILES['file']['size']) ? filter_var($_FILES['file']['size'], FILTER_VALIDATE_INT) : 0;
		$eeUploadMaxFileSize = $eeObject->eeListSettings['UploadMaxFileSize']*1024*1024; // Convert MB to B

		if($eeFileSize > $eeUploadMaxFileSize) {
			return __('File size is too large.', 'avpvh-filelist');
		}

		// Go...
		$eeSiteRoot = $eeObject->get_root_path(); // Resolves correctly on managed hosts (e.g. Pressable) where ABSPATH != site root
		if(is_dir($eeSiteRoot . $eeFileUploadDir)) {

			if(wp_verify_nonce($eeUploadNonce, 'avpvh-filelist-upload')) {

				// Temp file
				$eeTempFile = isset($_FILES['file']['tmp_name']) ? sanitize_text_field($_FILES['file']['tmp_name']) : '';

				// Clean up messy names — sanitize_file_name() strips dangerous characters first,
				// then sanitize_file_name() applies plugin-specific rules (encoding, length, etc.)
				$eeRawFileName = isset($_FILES['file']['name']) ? wp_unslash( $_FILES['file']['name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_file_name() in the expression below
				$eeFileName = FALSE;
				if(!empty($eeRawFileName)) {
					$eeFileName = $eeObject->sanitize_file_name(sanitize_file_name($eeRawFileName));
				}

				// WordPress file type and extension validation
				if($eeTempFile && $eeFileName) {
					$eeFileCheck = wp_check_filetype_and_ext($eeTempFile, $eeFileName);

					// Check if the file type is valid
					if(!$eeFileCheck['ext'] || !$eeFileCheck['type']) {
						return __('File type validation failed. The file may be unsafe or not allowed.', 'avpvh-filelist');
					}

					// Use the validated extension from WordPress
					$eeValidatedExt = $eeFileCheck['ext'];
				}

				// Store the original sanitized filename for hash key consistency
				$eeOriginalSanitizedFileName = $eeFileName;

				// Overwrite only files this user may read: never replace a file restricted to others
				$eeMayOverwrite = $eeObject->eeListSettings['AllowOverwrite'] == 'YES';
				if( $eeMayOverwrite ) {
					$eeExisting = avpvh_flst_listed_item(get_option('avpvh_flst_files_' . $eeListID), $eeFileName);
					if( $eeExisting && !avpvh_flst_user_can_read_file($eeListID, $eeObject->eeListSettings, $eeExisting, get_current_user_id()) ) {
						$eeMayOverwrite = FALSE;
					}
				}

				// Check if it already exists and get the renamed filename
				if( !$eeMayOverwrite ) {
					$eeRenamedFilePath = $eeObject->check_for_duplicate_file($eeFileUploadDir . $eeFileName);
					$eeRenamedFileName = basename($eeRenamedFilePath);
					if($eeRenamedFileName != $eeFileName) {
						$eeFileName = $eeRenamedFileName; // Use the renamed filename
					}
				}

				$eeObject->detect_upward_traversal($eeFileUploadDir . $eeFileName); // Die if foolishness

				$eePathParts = pathinfo($eeFileName);
				$eeFileNameAlone = $eePathParts['filename'];
				$eeExtension = strtolower($eePathParts['extension']); // We need to do this here and in eeSFL_ProcessUpload()

				// Double-check extension matches WordPress validation
				if(isset($eeValidatedExt) && $eeValidatedExt !== $eeExtension) {
					// Use the WordPress validated extension for additional security
					avpvh_flst_debug_log("Extension mismatch detected. Original: " . $eeExtension . " | Validated: " . $eeValidatedExt, 'Upload', $eeObject->eeListID);
					$eeExtension = $eeValidatedExt;
				}

				// Format Check
				$eeFileFormatsArray = array_map('trim', explode(',', $eeObject->eeListSettings['FileFormats']));

				if(!in_array($eeExtension, $eeFileFormatsArray) OR in_array($eeExtension, $eeObject->eeForbiddenTypes)) {
					return __('File type not allowed', 'avpvh-filelist') . ': (' . $eeExtension . ')';
				}

				// Assemble FilePath - use the already processed $eeFileName which includes duplicate numbering
				$eeTargetFile = $eeFileUploadDir . $eeFileName;

				// Check if the name has changed
				avpvh_flst_debug_log("Checking filename changes. Original: '" . ($eeRawFileName ?: 'MISSING') . "' | Sanitized: '" . $eeFileName . "'", 'Upload', $eeObject->eeListID);
				if(!empty($eeRawFileName) && $eeRawFileName != $eeFileName) {

					avpvh_flst_debug_log("Filename was changed, creating transient", 'Upload', $eeObject->eeListID);
					// Create a consistent hash key for the transient using original sanitized file name and list ID
					// IMPORTANT: Use the original sanitized filename, NOT the final renamed filename
					// This ensures the processing phase can find the transient with the same hash key

					$eeHashKey = 'avpvh_flst_renamed_' . hash('sha256', $eeOriginalSanitizedFileName . $eeListID);
					$eeNewFilePath = str_replace($eeObject->eeListSettings['FileListDir'], '', $eeTargetFile); // Strip the FileListDir

					avpvh_flst_debug_log("Uploading -> Original: " . $eeRawFileName . " | Sanitized: " . $eeOriginalSanitizedFileName . " | Final: " . $eeFileName . " | Hash: " . $eeHashKey, 'UPLOAD_HASH');

					// Set transient with hashed key
					avpvh_flst_debug_log("About to set transient. Key length: " . strlen($eeHashKey) . " | Value length: " . strlen($eeNewFilePath), 'Upload', $eeObject->eeListID);
					avpvh_flst_debug_log("Key: " . $eeHashKey, 'Upload', $eeObject->eeListID);
					avpvh_flst_debug_log("Value: " . $eeNewFilePath, 'Upload', $eeObject->eeListID);

					$transient_result = set_transient($eeHashKey, $eeNewFilePath, 900); // Expires in 15 minutes

					// Test if we can immediately retrieve it
					$test_retrieve = get_transient($eeHashKey);
					avpvh_flst_debug_log("Transient set result: " . ($transient_result ? 'SUCCESS' : 'FAILED') . " | Immediate test retrieve: " . ($test_retrieve ? $test_retrieve : 'FAILED'), 'Upload', $eeObject->eeListID);
				} else {
					avpvh_flst_debug_log("Filename unchanged, no transient needed", 'Upload', $eeObject->eeListID);
				}

				$eeTarget = $eeSiteRoot . $eeTargetFile;

				// return $eeTarget;

				// Save the file
				$eeFileSystemResult = avpvh_flst_file_system('copy', array('from' => $eeTempFile, 'to' => $eeTarget, 'overwrite' => true));
				if( $eeFileSystemResult['success'] ) {

					if(!is_file($eeTarget)) {
						return 'Error - File System Error.'; // No good.
					} else {

						// Check for corrupt images
						if( in_array($eeExtension, $eeObject->eeDynamicImageThumbFormats) ) {

							$eeString = implode('...', getimagesize($eeTarget) );

							if(!strpos($eeString, 'width=') OR !strpos($eeString, 'height=')) { // Make sure it's really an image

								avpvh_flst_file_system('delete', array('file' => $eeTarget));

								return 'Corrupt Image Not Accepted';
							}
						}

						// Update the File Date
						$eeDate = isset($_POST['eeSFL_FileDate']) ? esc_textarea(sanitize_text_field(wp_unslash($_POST['eeSFL_FileDate']))) : '';
						$eeDate = strtotime($eeDate);
						if($eeDate) {
							avpvh_flst_file_system('touch', array('file' => $eeTarget, 'time' => $eeDate));  // Do nothing if bad date
						}

						// Build Image thumbs right away right away. We'll set other types to use the background job within eeSFL_ProcessUpload()
						if($eeObject->eeListSettings['ShowFileThumb'] == 'YES') {
							if( in_array($eeExtension, $eeObject->eeDynamicImageThumbFormats) ) {

								$eeTargetFile = str_replace($eeObject->eeListSettings['FileListDir'], '', $eeTargetFile); // Strip the FileListDir
								$eeObject->check_thumbnail($eeTargetFile, $eeObject->eeListSettings);
							}
						}

						return 'SUCCESS';
					}

				} else {
					return 'Cannot save the uploaded file: ' . $eeTargetFile;
				}

			} else {

				return 'ERROR 98 - FileUploader';
			}

		} else {
			return 'Upload Path Not Found: ' . $eeFileUploadDir;
		}
	}




	// Clean up orphaned rename transients (called during plugin maintenance)
	public function cleanup_rename_transients() {

		global $wpdb;

		// Clean up any orphaned eeSFL rename transients (they expire in 15 minutes anyway)
		// Using prepared statements for WordPress compliance
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance cleanup operation, no caching needed
		$wpdb->query( $wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '_transient_eeSFL-Renamed-%') );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Maintenance cleanup operation, no caching needed
		$wpdb->query( $wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '_transient_timeout_eeSFL-Renamed-%') );

		return true;
	}




	// Get Actual Max Upload Size
	public function actual_upload_max() {

		$eeEnv = array();

		$eeEnv['upload_max_filesize'] = substr(ini_get('upload_max_filesize'), 0, -1); // PHP Limit (Strip off the "M")
		$eeEnv['post_max_size'] = substr(ini_get('post_max_size'), 0, -1); // PHP Limit (Strip off the "M")

		// Check which is smaller, upload size or post size.
		if ($eeEnv['upload_max_filesize'] <= $eeEnv['post_max_size']) {
			return $eeEnv['upload_max_filesize'];
		} else {
			return $eeEnv['post_max_size'];
		}
	}

}
?>