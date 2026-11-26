/* AxiomSMT Connect settings screen: tabs and profile order. (Colors and layout are on the Design page.) */
jQuery(function ($) {
	'use strict';

	var data = window.AXCFS_ADMIN || {};

	/* ---------- Tabs ---------- */
	var $tabs = $('.axcfs-tabs .nav-tab');
	function showTab(key) {
		if (!$('[data-panel="' + key + '"]').length) { key = $tabs.first().data('tab'); }
		$tabs.removeClass('nav-tab-active').attr('aria-selected', 'false');
		$tabs.filter('[data-tab="' + key + '"]').addClass('nav-tab-active').attr('aria-selected', 'true');
		$('.axcfs-panel').removeClass('is-active');
		$('[data-panel="' + key + '"]').addClass('is-active');
		$('.axcfs-submit').toggleClass('is-hidden', key === 'pro' || $('[data-panel="' + key + '"] .axcfs-nosave').length > 0);
		try { window.localStorage.setItem('axcfs_tab', key); } catch (e) { /* storage blocked */ }
		// Keep the tab after saving.
		var $ref = $('input[name="_wp_http_referer"]');
		if ($ref.length) { $ref.val($ref.val().split('#')[0] + '#' + key); }
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		var key = $(this).data('tab');
		showTab(key);
		if (window.history.replaceState) { window.history.replaceState(null, '', '#' + key); }
	});
	var start = window.location.hash.slice(1);
	if (!start) { try { start = window.localStorage.getItem('axcfs_tab') || ''; } catch (e) { start = ''; } }
	showTab(start || 'profiles');

	/* ---------- Profile order (drag rows) ---------- */
	var $rows = $('#axcfs-profile-rows');
	if ($rows.length && $.fn.sortable) {
		$rows.sortable({
			handle: '.axcfs-handle',
			axis: 'y',
			update: function () {
				$('#axcfs-profile-order').val($rows.children('tr').map(function () { return $(this).data('key'); }).get().join(','));
			}
		});
	}

});
