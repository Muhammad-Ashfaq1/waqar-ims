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
      ajax: { url: options.url, type: 'GET' },
      columns: options.columns,
      order: [],
      language: {
        emptyTable: options.emptyTable,
        zeroRecords: options.zeroRecords
      }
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
      var formSelector = $(this).data('form');
      var itemName = $(this).data(options.itemDataKey) || options.defaultItemName;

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
        if (result.isConfirmed) $(formSelector).get(0).submit();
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
        bulkForm.get(0).submit();
      });
    });
  }

  window.InventoryDataTable = {
    escapeHtml: escapeHtml,
    textColumn: textColumn,
    rowNumberColumn: rowNumberColumn,
    initialize: initialize,
    bindBulkActions: bindBulkActions
  };
})(jQuery, window);
