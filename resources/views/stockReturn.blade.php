@extends('common.master')
@section('content')
<div class="right_col bgimg" role="main">
  <div>
    <div class="page-title">
      <div class="title_left">
        <h3>Lahore Waste Management Company</h3>
      </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
      <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
          <div class="x_title">
            <h2>Stock Return</h2>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <table id="stock-return-table" class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>Sr.</th>
                  <th>Assigned Type</th>
                  <th>Assign To</th>
                  <th>Department</th>
                  <th>Asset Type</th>
                  <th>Model</th>
                  <th>Serial No.</th>
                  <th>Issue Date</th>
                  <th>Location</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/inventory-data-tables.js') }}?v={{ filemtime(public_path('js/inventory-data-tables.js')) }}"></script>
<script src="{{ asset('js/stock-return-confirm.js') }}?v={{ filemtime(public_path('js/stock-return-confirm.js')) }}"></script>
<style>
  .return-confirm-popup { font-size: 15px; }
  .return-confirm-details { text-align: left; }
  .return-confirm-details p { margin: 0 0 8px; }
  .return-confirm-details label { display: block; margin-top: 12px; font-weight: 600; }
  .return-confirm-popup .swal2-input { margin: 8px 0 0; width: 100%; height: 38px; }
  .return-confirm-popup .swal2-actions { gap: 8px; }
  .return-confirm-popup .btn { margin: 0 4px; min-width: 120px; }
</style>
<script>
$(function () {
  var escapeHtml = InventoryDataTable.escapeHtml;
  var returnUrl = @json(url('returnIssuance'));
  var columns = [
    InventoryDataTable.rowNumberColumn(),
    InventoryDataTable.textColumn('assignment_type_label'),
    InventoryDataTable.textColumn('assigned_to'),
    InventoryDataTable.textColumn('department_display'),
    InventoryDataTable.textColumn('asset_type'),
    InventoryDataTable.textColumn('model'),
    InventoryDataTable.textColumn('serial_no'),
    InventoryDataTable.textColumn('issuance_date'),
    InventoryDataTable.textColumn('location_display'),
    {
      data: null,
      name: 'actions',
      orderable: false,
      searchable: false,
      render: function (data, type, row) {
        if (type !== 'display' || !row.can_return) return '&mdash;';

        var id = encodeURIComponent(row.id);
        var asset = ((row.asset_type || '') + ' ' + (row.model || '')).trim() || '-';

        return '<a href="' + returnUrl + '/' + id + '"' +
          ' class="btn btn-app js-return-asset"' +
          ' style="padding:5px 5px;min-width:39px;height:31px;"' +
          ' title="Return to stock"' +
          ' data-url="' + returnUrl + '/' + id + '"' +
          ' data-employee="' + escapeHtml(row.employee_name || '-') + '"' +
          ' data-asset="' + escapeHtml(asset) + '"' +
          ' data-serial="' + escapeHtml(row.serial_no || '-') + '"' +
          ' data-issue-date="' + escapeHtml(row.issuance_date_iso || '') + '">' +
          '<i class="fa fa-undo"></i></a>';
      }
    }
  ];

  InventoryDataTable.initialize({
    selector: '#stock-return-table',
    url: @json(route('stock-return.listing')),
    columns: columns,
    emptyTable: 'No active stock issuances found.',
    zeroRecords: 'No stock issuances match your search.'
  });
});
</script>
@endpush
