/* global uptimeMonitor, jQuery */
(function ($) {
  'use strict';

  const ajax = (action, data, btn) => {
    if (btn) btn.addClass('is-loading').prop('disabled', true);
    return $.post(uptimeMonitor.ajaxUrl, {
      action,
      nonce: uptimeMonitor.nonce,
      ...data,
    }).always(() => {
      if (btn) btn.removeClass('is-loading').prop('disabled', false);
    });
  };

  // ── Check All ─────────────────────────────────────────────────────────────
  $(document).on('click', '#upmCheckAll', function () {
    const btn = $(this);
    ajax('uptime_check_all', {}, btn).done(() => location.reload());
  });

  // ── Check One ─────────────────────────────────────────────────────────────
  $(document).on('click', '.upm-check-one', function () {
    const btn = $(this);
    const id  = btn.data('id');
    ajax('uptime_check_now', { id }, btn).done((resp) => {
      if (!resp.success) return;
      const row   = $('#upmRow-' + id);
      const d     = resp.data;
      const ok    = d.ok;
      const cls   = ok ? 'up' : 'down';
      const label = ok ? '✅ Up' : '❌ Down';
      row.removeClass('upm-row--up upm-row--down upm-row--unknown').addClass('upm-row--' + cls);
      row.find('.upm-badge').removeClass('upm-badge--up upm-badge--down upm-badge--unknown')
         .addClass('upm-badge--' + cls).text(label);
      row.find('.upm-resp').text(d.response_ms ? d.response_ms + 'ms' : '—');
      row.find('.upm-error').html(d.error ? '<span class="upm-error-text">' + $('<div>').text(d.error).html() + '</span>' : '');
      row.find('td').eq(3).text('just now');
    });
  });

  // ── Toggle Enabled ────────────────────────────────────────────────────────
  $(document).on('change', '.upm-enabled-toggle', function () {
    const id      = $(this).data('id');
    const enabled = $(this).is(':checked') ? 1 : 0;
    const row     = $('#upmSiteRow-' + id);
    ajax('uptime_toggle_site', { id, enabled }).done(() => {
      row.toggleClass('upm-disabled', !enabled);
    });
  });

  // ── Add Site ──────────────────────────────────────────────────────────────
  $(document).on('click', '#upmAddSite', function () {
    const btn   = $(this);
    const url   = $('#upmNewUrl').val().trim();
    const label = $('#upmNewLabel').val().trim();
    const err   = $('#upmAddError');
    err.hide();
    if (!url) { err.text('Please enter a URL.').show(); return; }

    ajax('uptime_add_site', { url, label }, btn).done((resp) => {
      if (!resp.success) { err.text(resp.data || 'Could not add site.').show(); return; }
      location.reload();
    });
  });

  // Allow Enter key in add-site inputs
  $('#upmNewUrl, #upmNewLabel').on('keydown', function (e) {
    if (e.key === 'Enter') $('#upmAddSite').trigger('click');
  });

  // ── Edit Site ─────────────────────────────────────────────────────────────
  $(document).on('click', '.upm-edit-site', function () {
    const row = $('#upmSiteRow-' + $(this).data('id'));
    row.find('.upm-view-mode').hide();
    row.find('.upm-edit-mode').show();
  });

  $(document).on('click', '.upm-cancel-edit', function () {
    const row = $(this).closest('tr');
    row.find('.upm-view-mode').show();
    row.find('.upm-edit-mode').hide();
  });

  $(document).on('click', '.upm-save-edit', function () {
    const btn   = $(this);
    const id    = btn.data('id');
    const row   = $('#upmSiteRow-' + id);
    const url   = row.find('.upm-edit-url').val().trim();
    const label = row.find('.upm-edit-label').val().trim();

    ajax('uptime_edit_site', { id, url, label }, btn).done((resp) => {
      if (!resp.success) { alert('Error saving changes.'); return; }
      location.reload();
    });
  });

  // ── Delete Site ───────────────────────────────────────────────────────────
  $(document).on('click', '.upm-delete-site', function () {
    const id = $(this).data('id');
    if (!confirm('Delete this site? All check history will also be removed.')) return;
    ajax('uptime_delete_site', { id }).done(() => {
      $('#upmSiteRow-' + id).fadeOut(300, function () { $(this).remove(); });
    });
  });

  // ── Bulk Actions ──────────────────────────────────────────────────────────
  const getChecked = () => $('.upm-row-cb:checked').map(function () { return $(this).val(); }).get();

  $('#upmToggleAll, #upmCheckAllCb').on('change', function () {
    $('.upm-row-cb').prop('checked', $(this).is(':checked'));
  });

  $('#upmBulkEnable').on('click', function () {
    const ids = getChecked();
    if (!ids.length) return;
    $.when(...ids.map(id => ajax('uptime_toggle_site', { id, enabled: 1 }))).done(() => location.reload());
  });

  $('#upmBulkDisable').on('click', function () {
    const ids = getChecked();
    if (!ids.length) return;
    $.when(...ids.map(id => ajax('uptime_toggle_site', { id, enabled: 0 }))).done(() => location.reload());
  });

  $('#upmBulkDelete').on('click', function () {
    const ids = getChecked();
    if (!ids.length) return;
    if (!confirm('Delete ' + ids.length + ' site(s) and all their history?')) return;
    $.when(...ids.map(id => ajax('uptime_delete_site', { id }))).done(() => location.reload());
  });

  // ── Settings ──────────────────────────────────────────────────────────────
  $(document).on('click', '#upmSaveSettings', function () {
    const btn = $(this);
    ajax('uptime_save_settings', {
      alert_email:    $('#upmAlertEmail').val(),
      from_name:      $('#upmFromName').val(),
      from_email:     $('#upmFromEmail').val(),
      check_interval: $('#upmInterval').val(),
    }, btn).done((resp) => {
      if (resp.success) {
        $('#upmSettingsSaved').show();
        setTimeout(() => $('#upmSettingsSaved').fadeOut(), 3000);
      }
    });
  });

  // ── Table sort (basic: click heading) ────────────────────────────────────
  $(document).on('click', '.upm-table th', function () {
    const table = $(this).closest('table');
    const tbody = table.find('tbody');
    const idx   = $(this).index();
    const asc   = $(this).data('sort') !== 'asc';
    $(this).data('sort', asc ? 'asc' : 'desc');
    table.find('th').removeClass('upm-sort-asc upm-sort-desc');
    $(this).addClass(asc ? 'upm-sort-asc' : 'upm-sort-desc');
    const rows = tbody.find('tr').toArray();
    rows.sort((a, b) => {
      const av = $(a).find('td').eq(idx).text().trim();
      const bv = $(b).find('td').eq(idx).text().trim();
      return asc ? av.localeCompare(bv) : bv.localeCompare(av);
    });
    tbody.append(rows);
  });

})(jQuery);
