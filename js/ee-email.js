// AV-PvH File List - Sending files by e-mail
// Copyright 2026 grmt, part of AV-PvH File List: https://github.com/grmt/avpvh-filelist
// License: GPLv2 or later | https://www.gnu.org/licenses/gpl-2.0.html

// The dialog (#eeSFL_Modal_SendFiles) is a native <dialog>: showModal() puts it above the
// page and the site header, Escape closes it.

var eeSFLE_Files = []; // File paths being sent

function eeSFLE_Dialog() {
	return document.getElementById('eeSFL_Modal_SendFiles');
}

function eeSFLE_ShowFiles() {
	var eeDialog = eeSFLE_Dialog();
	eeDialog.querySelector('#eeSFLE_SendTheseFilesList').textContent = eeSFLE_Files.map(function(eePath) {
		return eePath.split('/').pop();
	}).join(', ');
}

function eeSFLE_Status(eeText, eeKind) {
	var eeStatus = eeSFLE_Dialog().querySelector('.eeSFL_SendStatus');
	eeStatus.textContent = eeText || '';
	eeStatus.className = 'eeSFL_SendStatus' + (eeKind ? ' eeSFL_SendStatus_' + eeKind : '');
}

// Open the dialog for one file (the Send link of a file row)
function eeSFLE_SendFile(eeSFL_FileID) {

	if( window.event ) { window.event.preventDefault(); } // Don't follow the link

	var eeDialog = eeSFLE_Dialog();
	if( !eeDialog ) { return; }

	var eeRow = document.getElementById('eeSFL_FileID-' + eeSFL_FileID);
	var eeName = eeRow ? eeRow.querySelector('.eeSFL_RealFileName') : null;
	var eePath = eeName ? eeName.textContent.trim() : '';
	var eeBox = eeDialog.querySelector('.eeSFLE_AddFileID_' + eeSFL_FileID + ' input');
	if( eeBox ) { eePath = eeBox.value; }

	eeSFLE_Files = eePath ? [eePath] : [];
	eeDialog.querySelectorAll('#eeSFLE_SendMoreFiles input').forEach(function(eeInput) {
		eeInput.checked = eeSFLE_Files.indexOf(eeInput.value) !== -1;
	});

	eeSFLE_ShowFiles();
	eeSFLE_ShowPicker(false);
	eeSFLE_Status('');

	if( typeof eeDialog.showModal === 'function' ) {
		eeDialog.showModal();
	} else {
		eeDialog.setAttribute('open', 'open');
	}
	var eeFirst = eeDialog.querySelector('#eeSFL_SendFrom, #eeSFL_SendTarget, #eeSFL_SendTo');
	if( eeFirst ) { eeFirst.focus(); }
}

// Switch between the message and the file picker
function eeSFLE_ShowPicker(eeShow) {
	var eeDialog = eeSFLE_Dialog();
	var eePicker = eeDialog.querySelector('#eeSFLE_SendMoreFiles');
	if( !eePicker ) { return; }
	eePicker.hidden = !eeShow;
	eeDialog.querySelector('#eeSFLE_MessageDetials').hidden = eeShow;
	eeDialog.querySelector('.eeSFL_SendSubmit').hidden = eeShow;
	eeDialog.querySelector('.eeSFL_SendPickDone').hidden = !eeShow;
}

// An address, or a group or mailing list
function eeSFLE_TargetChanged() {
	var eeDialog = eeSFLE_Dialog();
	var eeTarget = eeDialog.querySelector('#eeSFL_SendTarget');
	var eeToGroup = !!(eeTarget && eeTarget.value);
	eeDialog.querySelector('.eeSFL_SendAddress').hidden = eeToGroup;
	var eeNote = eeDialog.querySelector('.eeSFL_SendTargetNote');
	if( eeNote ) { eeNote.hidden = !eeToGroup; }
}

function eeSFLE_DoFileSend(eeEvent) {

	if( eeEvent ) { eeEvent.preventDefault(); } // Don't submit

	var eeDialog = eeSFLE_Dialog();
	var eeForm = eeDialog.querySelector('form');
	var eeValue = function(eeSelector) {
		var eeField = eeDialog.querySelector(eeSelector);
		return eeField ? eeField.value.trim() : '';
	};

	var eeTarget = eeValue('#eeSFL_SendTarget');
	var eeFrom = eeDialog.querySelector('#eeSFL_SendFrom');
	var eeTo = eeDialog.querySelector('#eeSFL_SendTo');
	if( eeFrom && !eeFrom.reportValidity() ) { return; }
	if( !eeTarget && (!eeTo.value.trim() || !eeTo.reportValidity()) ) {
		eeTo.required = true;
		eeTo.reportValidity();
		return;
	}
	if( !eeSFLE_Files.length ) { eeSFLE_Status(eeSFLE_Text('noFiles'), 'error'); return; }

	var eeData = {
		'action': 'avpvh_flst_sendfile_job',
		'eeSecurity': eeSFL_SendNonce,
		'id': eeSFL_ListID,
		'from': eeValue('#eeSFL_SendFrom'),
		'target': eeTarget,
		'to': eeTarget ? '' : eeValue('#eeSFL_SendTo'),
		'cc': eeTarget ? '' : eeValue('#eeSFL_SendCc'),
		'subject': eeValue('#eeSFL_SendSubject'),
		'message': eeValue('#eeSFL_SendMessage'),
		'files': eeSFLE_Files
	};

	var eeButton = eeForm.querySelector('.eeSFL_SendSubmit');
	eeButton.disabled = true;
	eeSFLE_Status(eeSFLE_Text('sending'));

	jQuery.post(eesfl_vars.ajaxurl, eeData).done(function(eeResponse) {
		eeResponse = String(eeResponse).trim();
		if( eeResponse.indexOf('SUCCESS') === 0 ) {
			var eeCount = eeResponse.split(':')[1];
			eeSFLE_Status(eeCount !== undefined ? eeSFLE_Text('queued').replace('%d', eeCount) : eeSFLE_Text('sent'), 'success');
			eeForm.querySelector('#eeSFL_SendSubject').value = '';
			eeForm.querySelector('#eeSFL_SendMessage').value = '';
			setTimeout(function() { eeDialog.close ? eeDialog.close() : eeDialog.removeAttribute('open'); }, 2500);
		} else {
			eeSFLE_Status(eeResponse, 'error');
		}
	}).fail(function() {
		eeSFLE_Status(eeSFLE_Text('failed'), 'error');
	}).always(function() {
		eeButton.disabled = false;
	});
}

function eeSFLE_Text(eeKey) {
	var eeTexts = (typeof eesfl_vars !== 'undefined' && eesfl_vars.sendTexts) || {};
	var eeDefaults = {
		'sending': 'Sending…',
		'sent': 'Sent.',
		'queued': 'Sent to %d people.',
		'failed': 'The e-mail could not be sent.',
		'noFiles': 'Choose at least one file.'
	};
	return eeTexts[eeKey] || eeDefaults[eeKey];
}

document.addEventListener('DOMContentLoaded', function() {

	var eeDialog = eeSFLE_Dialog();
	if( !eeDialog ) { return; }

	var eeClose = function() { eeDialog.close ? eeDialog.close() : eeDialog.removeAttribute('open'); };
	eeDialog.querySelector('.eeSFL_SendClose').addEventListener('click', eeClose);
	eeDialog.querySelector('.eeSFL_SendCancel').addEventListener('click', function() {
		if( !eeDialog.querySelector('#eeSFLE_SendMoreFiles') || eeDialog.querySelector('#eeSFLE_SendMoreFiles').hidden ) {
			eeClose();
		} else {
			eeSFLE_ShowPicker(false); // Back to the message, files unchanged
		}
	});

	// A click on the backdrop closes the dialog
	eeDialog.addEventListener('click', function(eeEvent) {
		if( eeEvent.target === eeDialog ) { eeClose(); }
	});

	eeDialog.querySelector('form').addEventListener('submit', eeSFLE_DoFileSend);

	var eeTarget = eeDialog.querySelector('#eeSFL_SendTarget');
	if( eeTarget ) { eeTarget.addEventListener('change', eeSFLE_TargetChanged); }

	var eePick = eeDialog.querySelector('.eeSFL_SendPick');
	if( eePick ) { eePick.addEventListener('click', function() { eeSFLE_ShowPicker(true); }); }

	eeDialog.querySelector('.eeSFL_SendPickDone').addEventListener('click', function() {
		eeSFLE_Files = [];
		eeDialog.querySelectorAll('#eeSFLE_SendMoreFiles input:checked').forEach(function(eeInput) {
			eeSFLE_Files.push(eeInput.value);
		});
		eeSFLE_ShowFiles();
		eeSFLE_ShowPicker(false);
	});
});
