<?php

use PHPUnit\Framework\TestCase;

final class UploadFormTest extends TestCase {

	private $eePrevSFL;

	protected function setUp(): void {
		require_once dirname(__DIR__) . '/includes/ee-class-uploads.php';

		if (!function_exists('wp_nonce_field')) {
			function wp_nonce_field($eeAction = -1, $eeName = '_wpnonce', $eeReferer = true, $eeEcho = true) {
				$eeField = '<input type="hidden" name="' . esc_attr($eeName) . '" value="test-nonce" />';
				if ($eeEcho) { echo $eeField; }
				return $eeField;
			}
		}
		if (!function_exists('wp_get_current_user')) {
			function wp_get_current_user() {
				return (object) array('user_email' => '', 'first_name' => '', 'last_name' => '');
			}
		}
		if (!function_exists('esc_js')) {
			function esc_js($eeText) { return addslashes((string) $eeText); }
		}
		if (!function_exists('wp_create_nonce')) {
			function wp_create_nonce($eeAction = -1) { return 'test-nonce'; }
		}
		if (!function_exists('admin_url')) {
			function admin_url($eePath = '') { return 'https://example.org/wp-admin/' . ltrim($eePath, '/'); }
		}

		$this->eePrevSFL = $GLOBALS['eeSFL'] ?? null;
		$GLOBALS['eeSFL'] = new class {
			public $eeListID = 2;
			public $eeEnvironment = array('wpUserID' => 1);
			public $eeListSettings = array(
				'UploadMaxFileSize' => 2,
				'GetUploaderInfo' => 'NO',
				'GetUploaderDesc' => 'YES',
				'UploadLimit' => 10,
				'FileFormats' => 'pdf, docx',
				'ShowUploadLimits' => 'YES',
			);
			public function results_notification() { return '<div class="eeSFL_Notice">Uploaded</div>'; }
			public function get_this_url() { return 'https://example.org/leden/bestuur/'; }
		};
	}

	protected function tearDown(): void {
		$GLOBALS['eeSFL'] = $this->eePrevSFL;
	}

	// The form's hidden list of uploaded names must have the name the server reads (broken in 1.0.0-1.0.8)
	public function testFormSendsTheFileListUnderTheNameTheServerReads(): void {
		$eeHtml = (new Avpvh_Flst_Uploads())->upload_form(false);
		$this->assertStringContainsString('name="avpvh_flst_files"', $eeHtml);
		$this->assertStringContainsString('id="eeSFL_FileList"', $eeHtml); // ee-uploader.js fills it by id
	}

	public function testRequestFilesJsonReadsTheNewAndTheOldFieldName(): void {
		$eePost = $_POST;
		$_POST = array();
		$this->assertSame('[]', avpvh_flst_upload_request_files_json());
		$_POST = array('avpvh_flst_files' => '[\"a.pdf\"]');
		$this->assertSame('["a.pdf"]', avpvh_flst_upload_request_files_json());
		$_POST = array('eeSFL_FileList' => '["b.pdf"]'); // A page from before the fix
		$this->assertSame('["b.pdf"]', avpvh_flst_upload_request_files_json());
		$_POST = array('avpvh_flst_files' => array('x'));
		$this->assertSame('[]', avpvh_flst_upload_request_files_json());
		$_POST = $eePost;
	}

	public function testCollapsibleFrontEndWrapsFormInDetailsAndKeepsNoticeOutside(): void {
		$eeUploads = new Avpvh_Flst_Uploads();
		$eeHtml = $eeUploads->upload_form(true);

		$this->assertStringContainsString('<details class="eeSFL_UploadToggle">', $eeHtml);
		$this->assertStringContainsString('<summary class="eeSFL_UploadToggleSummary">Upload Files</summary>', $eeHtml);
		$this->assertStringContainsString('</form>' . "\n" . '</details>', $eeHtml);
		$this->assertStringNotContainsString('eeSFL_UploadFilesTitle', $eeHtml);

		$eeNoticePos = strpos($eeHtml, 'eeSFL_Notice');
		$eeDetailsPos = strpos($eeHtml, '<details class="eeSFL_UploadToggle">');
		$this->assertNotFalse($eeNoticePos);
		$this->assertNotFalse($eeDetailsPos);
		$this->assertLessThan($eeDetailsPos, $eeNoticePos);
	}

	public function testDefaultAdminFormIsNotCollapsedAndShowsHeading(): void {
		$eeUploads = new Avpvh_Flst_Uploads();
		$eeHtml = $eeUploads->upload_form();

		$this->assertStringNotContainsString('<details', $eeHtml);
		$this->assertStringContainsString('<h2 class="eeSFL_UploadFilesTitle">Upload Files</h2>', $eeHtml);
		$this->assertStringContainsString('id="eeSFL_UploadForm"', $eeHtml);
	}
}
