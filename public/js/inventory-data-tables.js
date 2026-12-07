(function ($, window) {
  'use strict';

  function escapeHtml(value) {
    return $('<div>').text(value == null ? '' : String(value)).html();
  }

  function textColumn(name) {
    return {
      data: name,
      name: name,
      defaultContent: '-',
      render: function (value, type) {
        if (type === 'display') return escapeHtml(value == null || value === '' ? '-' : value);
        return value;
      }
    };
  }

  function rowNumberColumn() {
    return {
      data: null,
      name: 'serial',
      orderable: false,
      searchable: false,
      render: function (data, type, row, meta) {
        return meta.settings._iDisplayStart + meta.row + 1;
      }
    };
  }

  function initialize(options) {
    $(options.selector).DataTable({
      dom: 'Blfrtip',
      buttons: [
        { extend: 'copy', className: 'btn-sm' },
        { extend: 'csv', className: 'btn-sm' },
        { extend: 'excel', className: 'btn-sm' },
        { extend: 'pdfHtml5', className: 'btn-sm' },
        { extend: 'print', className: 'btn-sm' }
      ],
      pageLength: 10,
      lengthMenu: [[10, 20, 30, 50, 100], ['10 entries', '20 entries', '30 entries', '50 entries', '100 entries']],
      processing: true,
      serverSide: true,
      searching: true,
      autoWidth: false,
      scrollX: true,
      ajax: { url: options.url, type: 'GET', data: options.data },
      columns: options.columns,
      order: [],
      language: {
        emptyTable: options.emptyTable,
        zeroRecords: options.zeroRecords
      }
    });
  }

  function reloadTable(table) {
    var dataTable = table.DataTable();

    dataTable.ajax.reload(function () {
      var page = dataTable.page.info();
      if (page.pages > 0 && page.page >= page.pages) {
        dataTable.page('last').draw('page');
      }
    }, false);
  }

  function removeRow(selector, rowNode) {
    var table = $(selector);
    if (!table.length || !$.fn.DataTable.isDataTable(table)) return;

    var dataTable = table.DataTable();
    var settings = dataTable.settings()[0];
    var row = dataTable.row(rowNode);
    if (!row.node()) return;

    var page = dataTable.page.info();
    row.remove();
    $(rowNode).remove();

    if (!settings.oFeatures.bServerSide) {
      dataTable.draw(false);
      return;
    }

    settings._iRecordsTotal = Math.max(0, settings._iRecordsTotal - 1);
    settings._iRecordsDisplay = Math.max(0, settings._iRecordsDisplay - 1);

    if (settings._iRecordsDisplay > 0 && page.start >= settings._iRecordsDisplay) {
      dataTable.page('last').draw('page');
      return;
    }

    var internals = $.fn.dataTable.ext.internal;
    if (internals._fnUpdateInfo) internals._fnUpdateInfo(settings);
    $.each(settings.aoDrawCallback || [], function (_, callback) {
      if (callback.sName === 'pagination') callback.fn(settings);
    });
  }

  function renderFlasherNotification(response) {
    if (response.flasher && window.flasher) {
      window.flasher.render(response.flasher);
    }
  }

  function showDeleteError(xhr) {
    var response = xhr.responseJSON || {};
    if (response.flasher) {
      renderFlasherNotification(response);
      return;
    }

    window.Swal.fire({
      title: 'Could not delete record',
      text: response.message || 'Please try again.',
      icon: 'error'
    });
  }

  function submitDelete(form) {
    return $.ajax({
      url: form.attr('action'),
      type: 'POST',
      data: form.serialize(),
      dataType: 'json',
      headers: { Accept: 'application/json' }
    });
  }

  function bindBulkActions(options) {
    var table = $(options.tableSelector);
    var selectedIds = new Set();
    var bulkForm = $(options.bulkFormSelector);

    function syncSelection() {
      var visible = table.find('tbody ' + options.rowCheckboxSelector);
      visible.each(function () {
        var isSelected = selectedIds.has(String(this.value));
        $(this).prop('checked', isSelected);
        $(this).closest('tr').toggleClass('is-selected', isSelected);
      });

      var selectedCount = selectedIds.size;
      $(options.bulkButtonSelector)
        .toggle(selectedCount > 1)
        .prop('disabled', selectedCount < 2)
        .html('<i class="fa fa-trash"></i> Delete selected (' + selectedCount + ')');

      var checkedVisible = visible.filter(':checked').length;
      $(options.selectAllSelector)
        .prop('checked', visible.length > 0 && checkedVisible === visible.length)
        .prop('indeterminate', checkedVisible > 0 && checkedVisible < visible.length);
    }

    table.on('change', options.rowCheckboxSelector, function () {
      if (this.checked) selectedIds.add(String(this.value));
      else selectedIds.delete(String(this.value));
      syncSelection();
    });

    $(options.selectAllSelector).on('change', function () {
      table.find('tbody ' + options.rowCheckboxSelector).each(function () {
        if ($(options.selectAllSelector).prop('checked')) selectedIds.add(String(this.value));
        else selectedIds.delete(String(this.value));
      });
      syncSelection();
    });

    table.on('draw.dt', syncSelection);
    syncSelection();

    $(document).on('click', options.deleteButtonSelector, function () {
      var button = $(this);
      var form = $(button.data('form'));
      var itemName = button.data(options.itemDataKey) || options.defaultItemName;

      window.Swal.fire({
        title: options.singleDeleteTitle,
        text: options.singleDeleteMessage(itemName),
        icon: 'warning',
        showCancelButton: true,
        focusCancel: true,
        reverseButtons: true,
        confirmButtonText: 'Yes, delete it',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#d9534f',
        cancelButtonColor: '#73879C',
        buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-default' }
      }).then(function (result) {
        if (!result.isConfirmed) return;

        button.prop('disabled', true);
        submitDelete(form)
          .done(function (response) {
            selectedIds.delete(String(button.data('id')));
            reloadTable(table);
            renderFlasherNotification(response);
          })
          .fail(showDeleteError)
          .always(function () {
            button.prop('disabled', false);
          });
      });
    });

    bulkForm.on('submit', function (event) {
      event.preventDefault();
      if (selectedIds.size < 2) return;

      window.Swal.fire({
        title: options.bulkDeleteTitle,
        text: options.bulkDeleteMessage(selectedIds.size),
        icon: 'warning',
        showCancelButton: true,
        focusCancel: true,
        reverseButtons: true,
        confirmButtonText: 'Yes, delete them',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#d9534f',
        cancelButtonColor: '#73879C',
        buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-default' }
      }).then(function (result) {
        if (!result.isConfirmed) return;

        bulkForm.find('.bulk-selected-id').remove();
        selectedIds.forEach(function (id) {
          $('<input>', { type: 'hidden', name: 'ids[]', value: id, class: 'bulk-selected-id' }).appendTo(bulkForm);
        });

        $(options.bulkButtonSelector).prop('disabled', true);
        submitDelete(bulkForm)
          .done(function (response) {
            selectedIds.clear();
            bulkForm.find('.bulk-selected-id').remove();
            reloadTable(table);
            syncSelection();
            renderFlasherNotification(response);
          })
          .fail(showDeleteError)
          .always(syncSelection);
      });
    });
  }

  window.InventoryDataTable = {
    escapeHtml: escapeHtml,
    textColumn: textColumn,
    rowNumberColumn: rowNumberColumn,
    initialize: initialize,
    renderFlasherNotification: renderFlasherNotification,
    removeRow: removeRow,
    bindBulkActions: bindBulkActions
  };
})(jQuery, window);
