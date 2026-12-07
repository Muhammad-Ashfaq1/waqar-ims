
@extends('common.master')
@section('content')
<div class="right_col bgimg" role="main">
    <div class="">
      <div class="page-title">
        <div class="title_left">
          <h3>Lahore Waste Management Company</h3>
        </div>

        <div class="title_right">
          <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
            <div class="input-group">


            </div>
          </div>
        </div>
      </div>

      <div class="clearfix"></div>

      <div class="row">


        <div class="col-md-12 col-sm-12 col-xs-12">
          <div class="x_panel">
            <div class="x_title">
              <h2>Issued Stock</h2>
              <ul class="nav navbar-right panel_toolbox">
                @if(auth()->user()?->isSuperAdmin())
                <li>
                  <form id="bulk-delete-issuance-form" action="{{ route('issuances.bulk-destroy') }}" method="POST" style="display:inline;">
                    @csrf
                    <button id="bulk-delete-issuance-button" type="submit" class="btn btn-danger" style="display:none;" disabled>
                      <i class="fa fa-trash"></i> Delete selected (0)
                    </button>
                  </form>
                </li>
                @endif
                @can('inventory.manage')
                <span class="input-group-btn">
                    <a href="{{url('addIssuance')}}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
                  </span>
                @endcan
              </ul>
              <div class="clearfix"></div>
            </div>
            <div class="x_content">
              <table id="issuance-list-table" class="table table-striped table-bordered">
                <thead>
                  <tr>
                    @if(auth()->user()?->isSuperAdmin())
                    <th class="selection-column"><input type="checkbox" id="select-all-issuances" aria-label="Select issuances on this page"></th>
                    @endif
                    <th>Sr.</th>
                    <th>Assigned Type</th>
                    <th>Assign To</th>
                    <th>Department</th>
                    <th>Asset Type</th>
                    <th>Model</th>
                    <th>Serial No.</th>
                    <th>Issue Date</th>
                    <th>Status</th>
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

@push('styles')
@if(auth()->user()?->isSuperAdmin())
<style>
  #issuance-list-table .selection-column { width: 42px; min-width: 42px; text-align: center; vertical-align: middle; }
  #issuance-list-table .selection-column input[type="checkbox"] { width: 16px; height: 16px; margin: 0; accent-color: #26B99A; cursor: pointer; vertical-align: middle; }
  #issuance-list-table tbody tr.is-selected td { background-color: #effaf7 !important; }
</style>
@endif
@endpush

@push('scripts')
@if(auth()->user()?->isSuperAdmin())
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endif
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  var isSuperAdmin = @json(auth()->user()?->isSuperAdmin() ?? false);
  var editUrl = @json(url('updateIssuance'));
  var deleteUrl = @json(url('issuance'));
  var csrfToken = @json(csrf_token());
  var escapeHtml = InventoryDataTable.escapeHtml;
  var columns = [];

  if (isSuperAdmin) {
    columns.push({
      data: 'id',
      name: 'selection',
      orderable: false,
      searchable: false,
      className: 'selection-column',
      render: function (id, type, row) {
        if (type !== 'display') return id;
        return '<input type="checkbox" class="js-select-issuance" value="' + escapeHtml(id) + '" aria-label="Select issuance ' + escapeHtml(row.serial_no) + '">';
      }
    });
  }

  columns.push(
    InventoryDataTable.rowNumberColumn(),
    InventoryDataTable.textColumn('assignment_type_label'),
    InventoryDataTable.textColumn('assigned_to'),
    InventoryDataTable.textColumn('department_display'),
    InventoryDataTable.textColumn('asset_type'),
    InventoryDataTable.textColumn('model'),
    InventoryDataTable.textColumn('serial_no'),
    InventoryDataTable.textColumn('issuance_date'),
    InventoryDataTable.textColumn('status'),
    InventoryDataTable.textColumn('location_display'),
    {
      data: null,
      name: 'actions',
      orderable: false,
      searchable: false,
      render: function (data, type, row) {
        if (type !== 'display') return '';

        var id = encodeURIComponent(row.id);
        var actions = '';

        if (row.can_edit) {
          actions += '<a href="' + editUrl + '/' + id + '" class="btn btn-app" style="padding:5px 5px;min-width:39px;height:31px;" title="Edit issuance"><i class="fa fa-edit"></i></a> ';
        }

        if (row.can_delete) {
          var formId = 'delete-issuance-form-' + escapeHtml(row.id);
          actions += '<form id="' + formId + '" action="' + deleteUrl + '/' + id + '" method="POST" style="display:inline;">' +
            '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">' +
            '<input type="hidden" name="_method" value="DELETE">' +
            '<button type="button" class="btn btn-app js-delete-issuance" style="padding:5px 5px;min-width:39px;height:31px;" title="Delete issuance" data-form="#' + formId + '" data-id="' + escapeHtml(row.id) + '" data-serial="' + escapeHtml(row.serial_no) + '"><i class="fa fa-trash"></i></button>' +
            '</form>';
        }

        return actions || '&mdash;';
      }
    }
  );

  InventoryDataTable.initialize({
    selector: '#issuance-list-table',
    url: @json(route('issuance.listing')),
    columns: columns,
    emptyTable: 'No active stock issuances found.',
    zeroRecords: 'No stock issuances match your search.'
  });
});
</script>
@if(auth()->user()?->isSuperAdmin())
<script>
$(function () {
  InventoryDataTable.bindBulkActions({
    tableSelector: '#issuance-list-table',
    rowCheckboxSelector: '.js-select-issuance',
    selectAllSelector: '#select-all-issuances',
    bulkButtonSelector: '#bulk-delete-issuance-button',
    bulkFormSelector: '#bulk-delete-issuance-form',
    deleteButtonSelector: '.js-delete-issuance',
    itemDataKey: 'serial',
    defaultItemName: 'this stock',
    singleDeleteTitle: 'Delete this issuance?',
    singleDeleteMessage: function (serial) {
      return 'The active issuance for ' + serial + ' will be permanently deleted.';
    },
    bulkDeleteTitle: 'Delete selected issuances?',
    bulkDeleteMessage: function (count) {
      return count + ' active issuance record(s) will be permanently deleted.';
    }
  });
});
</script>
@endif
@endpush
