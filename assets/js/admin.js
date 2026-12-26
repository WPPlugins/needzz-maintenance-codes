(function($) {
	'use strict';

	// Namespace for this plugin
	window.BFCodesAdmin = window.BFCodesAdmin || {};

	// Debug function
	function bfLog(msg, data) {
		if (console && console.log) {
			//console.log('[BF Codes] ' + msg, data || '');
		}
	}

	// Check if we have everything we need
	$(document).ready(function() {
		bfLog('Admin JS loaded');
		bfLog('BFCodes object:', window.BFCodes);

		// Share button: copy link to clipboard
		$(document).on('click', '.bf-share-btn', function(e){
			e.preventDefault();
			var $btn = $(this);
			var link = $btn.data('link');

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(link).then(function(){
					$btn.text('Copied!');
					setTimeout(function(){ $btn.text('Share'); }, 2000);
				}).catch(function(){
					alert('Link: ' + link);
				});
			} else {
				alert('Link: ' + link);
			}
		});

	// Clipboard copy handler for .bf-share-code buttons
	$(document).on('click', '.bf-share-code', function(e){
		e.preventDefault();
		var $btn = $(this);
		var url = $btn.data('code'); // Now contains full URL
		bfLog('Copy URL button clicked, URL:', url);
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(url).then(function(){
				bfLog('URL copied successfully:', url);
				$btn.text('✓');
				setTimeout(function(){ $btn.text('📋'); }, 2000);
			}).catch(function(err){
				bfLog('Failed to copy:', err);
				alert('URL: ' + url);
			});
		} else {
			alert('URL: ' + url);
		}
	});
	// Notifications system
	function showNotification(message, type='info', duration=4000) {
		const icons = { success: '✓', error: '✗', warning: '⚠', info: 'ℹ' };
		const $notification = $(
			`<div class="bf-notification bf-notification-${type}">
				<span class="bf-notification-icon">${icons[type] || icons.info}</span>
				<span class="bf-notification-message">${message}</span>
				<button class="bf-notification-close">×</button>
			</div>`
		);
		let $container = $('.bf-notifications-container');
		if (!$container.length) {
			$container = $('<div class="bf-notifications-container"></div>');
			$('body').append($container);
		}
		$container.append($notification);
		setTimeout(() => $notification.addClass('show'), 10);
		if (duration > 0) {
			setTimeout(() => {
				$notification.removeClass('show');
				setTimeout(() => $notification.remove(), 300);
			}, duration);
		}
		$notification.find('.bf-notification-close').on('click', function() {
			$notification.removeClass('show');
			setTimeout(() => $notification.remove(), 300);
		});
	}

	// Tab switching
	$(document).on('click', '#bf-codes-tabs .nav-tab', function(e) {
		e.preventDefault();
		var tab = $(this).data('tab');
		$('#bf-codes-tabs .nav-tab').removeClass('nav-tab-active');
		$(this).addClass('nav-tab-active');
		$('#bf-codes-tab-content .bf-tab-panel').hide();
		$('#tab-' + tab).show();
	});

	// Buttons that ask before they submit
	$(document).on('click', 'button[data-confirm]', function(e) {
		if (!window.confirm($(this).data('confirm'))) {
			e.preventDefault();
		}
	});

	// AJAX: Generate Codes
	$(document).on('submit', 'form[data-ajax="generate-codes"]', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var btnText = $btn.html();

		var count = $form.find('input[name="bfcodes_count"]').val();
		var length = $form.find('input[name="bfcodes_length"]').val();
		var max_uses = $form.find('input[name="bfcodes_max_uses"]').val();

		$btn.prop('disabled', true).html('⏳ Generating...');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_generate_codes',
				nonce: BFCodes.nonce,
				count: count,
				length: length,
				max_uses: max_uses
			},
			success: function(response) {
				$btn.prop('disabled', false).html(btnText);
				if (response.success) {
					showNotification(response.data.message + ' - ' + response.data.codes.length + ' codes generated', 'success', 5000);

					// Add codes to table without refresh
					var $tbody = $('#tab-codes .bf-table tbody');
					bfLog('Table tbody found:', $tbody.length);
					bfLog('Codes data:', response.data.codes_data);
					if ($tbody.length && response.data.codes_data) {
						response.data.codes_data.forEach(function(codeData) {
							// Format date
							var createdDate = new Date(codeData.created);
							var formattedDate = createdDate.toLocaleString('en-GB', {
								year: 'numeric',
								month: '2-digit',
								day: '2-digit',
								hour: '2-digit',
								minute: '2-digit',
								hour12: false
							}).replace(',', '');

							var $row = $(`
								<tr class="bf-code-new">
									<td>${codeData.id}</td>
									<td><code class="bf-code">${codeData.code}</code></td>
									<td>${codeData.used}</td>
									<td>${codeData.max_uses}</td>
									<td><span class="bf-badge bf-badge-success">Active</span></td>
									<td><span style="color:#999;">—</span></td>
									<td>${formattedDate}</td>
									<td>
										<button class="bf-btn bf-btn-small bf-share-code" data-code="${window.location.origin}/?access_code=${encodeURIComponent(codeData.code)}" title="Copy full URL to clipboard">📋</button>
										<button class="bf-btn bf-btn-small bf-toggle-code" data-id="${codeData.id}" title="Toggle used">✗</button>
										<button class="bf-btn bf-btn-danger bf-btn-small bf-delete-code" data-id="${codeData.id}" title="Delete">🗑️</button>
									</td>
								</tr>
							`);
							$tbody.prepend($row);
							setTimeout(() => $row.removeClass('bf-code-new'), 100);
						});
					} else {
						// Fallback: show codes in notification
						setTimeout(() => {
							showNotification('Codes: ' + response.data.codes.join(', '), 'info', 8000);
						}, 1000);
					}
				} else {
					showNotification('Error: ' + (response.data.message || 'Unknown error'), 'error');
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(btnText);
				showNotification('Network error. Please try again.', 'error');
			}
		});
	});

	// AJAX: Add Manual Code
	$(document).on('submit', 'form[data-ajax="add-manual-code"]', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var btnText = $btn.html();

		var code = $form.find('input[name="bfcodes_manual_code"]').val();
		var max_uses = $form.find('input[name="bfcodes_manual_max_uses"]').val();

		if (!code || code.trim() === '') {
			showNotification('Please enter a code', 'warning');
			return;
		}

		$btn.prop('disabled', true).html('⏳ Adding...');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_add_manual_code',
				nonce: BFCodes.nonce,
				code: code,
				max_uses: max_uses
			},
			success: function(response) {
				$btn.prop('disabled', false).html(btnText);
				if (response.success) {
					showNotification(response.data.message, 'success');
					$form.find('input[name="bfcodes_manual_code"]').val('');

					// Add code to table without refresh
					var $tbody = $('#tab-codes .bf-table tbody');
					if ($tbody.length && response.data.code_data) {
						var codeData = response.data.code_data;

						// Format date
						var createdDate = new Date(codeData.created);
						var formattedDate = createdDate.toLocaleString('en-GB', {
							year: 'numeric',
							month: '2-digit',
							day: '2-digit',
							hour: '2-digit',
							minute: '2-digit',
							hour12: false
						}).replace(',', '');

						var $row = $(`
							<tr class="bf-code-new">
								<td>${codeData.id}</td>
								<td><code class="bf-code">${codeData.code}</code></td>
								<td>${codeData.used}</td>
								<td>${codeData.max_uses}</td>
								<td><span class="bf-badge bf-badge-success">Active</span></td>
								<td><span style="color:#999;">—</span></td>
								<td>${formattedDate}</td>
								<td>
									<button class="bf-btn bf-btn-small bf-share-code" data-code="${window.location.origin}/?access_code=${encodeURIComponent(codeData.code)}" title="Copy full URL to clipboard">📋</button>
									<button class="bf-btn bf-btn-small bf-toggle-code" data-id="${codeData.id}" title="Toggle used">✗</button>
									<button class="bf-btn bf-btn-danger bf-btn-small bf-delete-code" data-id="${codeData.id}" title="Delete">🗑️</button>
								</td>
							</tr>
						`);
						$tbody.prepend($row);
						setTimeout(() => $row.removeClass('bf-code-new'), 100);
					}
				} else {
					showNotification('Error: ' + (response.data.message || 'Unknown error'), 'error');
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(btnText);
				showNotification('Network error. Please try again.', 'error');
			}
		});
	});

	// AJAX: Delete Code
	$(document).on('click', '.bf-delete-code', function(e) {
		e.preventDefault();
		if (!confirm('Delete this code?')) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var $row = $btn.closest('tr');

		$btn.prop('disabled', true).text('⏳');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_delete_code',
				nonce: BFCodes.nonce,
				id: id
			},
			success: function(response) {
				if (response.success) {
					$row.fadeOut(300, function() { $(this).remove(); });
				} else {
					alert('Error: ' + (response.data.message || 'Unknown error'));
					$btn.prop('disabled', false).text('🗑️');
				}
			},
			error: function() {
				alert('Network error. Please try again.');
				$btn.prop('disabled', false).text('🗑️');
			}
		});
	});

	// AJAX: Toggle Code Status
	$(document).on('click', '.bf-toggle-code', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var id = $btn.data('id');
		var currentText = $btn.text();

		$btn.prop('disabled', true).text('⏳');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_toggle_code',
				nonce: BFCodes.nonce,
				id: id
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert('Error: ' + (response.data.message || 'Unknown error'));
					$btn.prop('disabled', false).text(currentText);
				}
			},
			error: function() {
				alert('Network error. Please try again.');
				$btn.prop('disabled', false).text(currentText);
			}
		});
	});

	// AJAX: Save Settings
	$(document).on('submit', 'form[data-ajax="save-settings"]', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var btnText = $btn.html();

		var cookie_hours = $form.find('input[name="bfcodes_cookie_hours"]').val();
		var whitelist_ips = $form.find('textarea[name="bfcodes_whitelist_ips"]').val();
		var allowed_paths = $form.find('textarea[name="bfcodes_allowed_paths"]').val();

		$btn.prop('disabled', true).html('⏳ Saving...');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_save_settings',
				nonce: BFCodes.nonce,
				cookie_hours: cookie_hours,
				whitelist_ips: whitelist_ips,
				allowed_paths: allowed_paths
			},
			success: function(response) {
				$btn.prop('disabled', false).html(btnText);
				if (response.success) {
					alert(response.data.message);
				} else {
					alert('Error: ' + (response.data.message || 'Unknown error'));
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(btnText);
				alert('Network error. Please try again.');
			}
		});
	});

	// AJAX: Save Maintenance Mode
	$(document).on('submit', 'form[data-ajax="save-maintenance-mode"]', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var btnText = $btn.html();

		var mode = $form.find('select[name="bfcodes_toggle_maintenance"]').val();

		$btn.prop('disabled', true).html('⏳ Saving...');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_save_maintenance_mode',
				nonce: BFCodes.nonce,
				mode: mode
			},
			success: function(response) {
				$btn.prop('disabled', false).html(btnText);
				if (response.success) {
					alert(response.data.message);
				} else {
					alert('Error: ' + (response.data.message || 'Unknown error'));
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(btnText);
				alert('Network error. Please try again.');
			}
		});
	});

	// AJAX: Save Maintenance HTML
	$(document).on('submit', 'form[data-ajax="save-maintenance-html"]', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var btnText = $btn.html();

		// Get content from WordPress editor
		if (typeof tinyMCE !== 'undefined') {
			tinyMCE.triggerSave();
		}
		var content = '';
		var editor = (typeof tinyMCE !== 'undefined') ? tinyMCE.get('bfcodes_maintenance_html') : null;
		if (editor && !editor.isHidden()) {
			content = editor.getContent();
		} else {
			content = $('#bfcodes_maintenance_html').val() || '';
		}

		$btn.prop('disabled', true).html('⏳ Saving...');

		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_save_maintenance_html',
				nonce: BFCodes.nonce,
				content: content
			},
			success: function(response) {
				$btn.prop('disabled', false).html(btnText);
				if (response.success) {
					var iframe = document.getElementById('bf-preview-iframe');
					if (iframe) {
						iframe.src = iframe.src;
					}
					alert(response.data.message);
				} else {
					alert('Error: ' + (response.data.message || 'Unknown error'));
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(btnText);
				alert('Network error. Please try again.');
			}
		});
	});

	function bfInsertShortcode(tag) {
		var editor = (typeof tinyMCE !== 'undefined') ? tinyMCE.get('bfcodes_maintenance_html') : null;
		if (editor && !editor.isHidden()) {
			editor.execCommand('mceInsertContent', false, tag);
			return;
		}
		var $area = $('#bfcodes_maintenance_html');
		if (!$area.length) {
			return;
		}
		var el = $area.get(0);
		var start = el.selectionStart || 0;
		var end = el.selectionEnd || 0;
		var val = $area.val() || '';
		$area.val(val.slice(0, start) + tag + val.slice(end));
	}

	$(document).on('click', '#bf-insert-form', function(e) {
		e.preventDefault();
		bfInsertShortcode('[bfcodes_form]');
	});

	$(document).on('click', '#bf-edit-elementor', function(e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.prop('disabled', true);
		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_elementor_editor',
				nonce: BFCodes.nonce,
				op: 'open'
			},
			success: function(response) {
				if (response.success && response.data.url) {
					window.location.href = response.data.url;
					return;
				}
				$btn.prop('disabled', false);
				if (response.data && response.data.install_url) {
					window.location.href = response.data.install_url;
					return;
				}
				alert('Error: ' + ((response.data && response.data.message) || 'Unknown error'));
			},
			error: function() {
				$btn.prop('disabled', false);
				alert('Network error. Please try again.');
			}
		});
	});

	$(document).on('click', '#bf-use-wp-editor', function(e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.prop('disabled', true);
		$.ajax({
			url: BFCodes.ajax_url,
			type: 'POST',
			data: {
				action: 'bfcodes_elementor_editor',
				nonce: BFCodes.nonce,
				op: 'disconnect'
			},
			success: function(response) {
				if (response.success) {
					window.location.reload();
					return;
				}
				$btn.prop('disabled', false);
				alert('Error: ' + ((response.data && response.data.message) || 'Unknown error'));
			},
			error: function() {
				$btn.prop('disabled', false);
				alert('Network error. Please try again.');
			}
		});
	});
	});

})(jQuery);
