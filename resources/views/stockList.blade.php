
@extends('common.master')
@section('content')
<div class="right_col bgimg" role="main" >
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
              <h2>Stock List</h2>
              <ul class="nav navbar-right panel_toolbox">
                @if(auth()->user()?->isSuperAdmin())
                <li>
                  <form id="bulk-delete-stock-form" action="{{ route('stocks.bulk-destroy') }}" method="POST" style="display:inline;">
                    @csrf
                    <button id="bulk-delete-stock-button" type="submit" class="btn btn-danger" style="display:none;" disabled>
                      <i class="fa fa-trash"></i> Delete selected (0)
                    </button>
                  </form>
                </li>
                @endif
                @can('inventory.manage')
                <span class="input-group-btn">
                    <a href="{{url('addStock')}}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
                  </span>
                @endcan
              </ul>
              <div class="clearfix"></div>
            </div>
            <div class="x_content">

              <table id="stock-list-table" class="table table-striped table-bordered">
                <thead>
                  <tr>
                    @if(auth()->user()?->isSuperAdmin())
                    <th class="selection-column"><input type="checkbox" id="select-all-stock" aria-label="Select stock on this page"></th>
                    @endif
                    <th>Sr.</th>
                    <th>Asset Type</th>
                    <th>Model</th>
                    <th>Serial No</th>
                    <th>Purchase Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Created</th>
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
  #stock-list-table .selection-column { width: 42px; min-width: 42px; text-align: center; vertical-align: middle; }
  #stock-list-table .selection-column input[type="checkbox"] { width: 16px; height: 16px; margin: 0; accent-color: #26B99A; cursor: pointer; vertical-align: middle; }
  #stock-list-table tbody tr.is-selected td { background-color: #effaf7 !important; }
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
  var editUrl = @json(url('updateStock'));
  var deleteUrl = @json(url('stock'));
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
        return '<input type="checkbox" class="js-select-stock" value="' + escapeHtml(id) + '" aria-label="Select stock ' + escapeHtml(row.serial_no) + '">';
      }
    });
  }

  columns.push(
    InventoryDataTable.rowNumberColumn(),
    InventoryDataTable.textColumn('asset_type'),
    InventoryDataTable.textColumn('model'),
    InventoryDataTable.textColumn('serial_no'),
    InventoryDataTable.textColumn('purchase_date'),
    InventoryDataTable.textColumn('expiry_date'),
    InventoryDataTable.textColumn('status'),
    InventoryDataTable.textColumn('created_at'),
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
          actions += '<a href="' + editUrl + '/' + id + '" class="btn btn-app" style="padding:5px 5px;min-width:39px;height:31px;" title="Edit stock"><i class="fa fa-edit"></i></a> ';
        }

        if (row.can_delete) {
          var formId = 'delete-stock-form-' + escapeHtml(row.id);
          actions += '<form id="' + formId + '" action="' + deleteUrl + '/' + id + '" method="POST" style="display:inline;">' +
            '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">' +
            '<input type="hidden" name="_method" value="DELETE">' +
            '<button type="button" class="btn btn-app js-delete-stock" style="padding:5px 5px;min-width:39px;height:31px;" title="Delete stock" data-form="#' + formId + '" data-id="' + escapeHtml(row.id) + '" data-name="' + escapeHtml(row.serial_no) + '"><i class="fa fa-trash"></i></button>' +
            '</form>';
        }

        return actions || '&mdash;';
      }
    }
  );

  InventoryDataTable.initialize({
    selector: '#stock-list-table',
    url: @json(route('stocklist.listing')),
    columns: columns,
    emptyTable: 'No stock records found.',
    zeroRecords: 'No stock records match your search.'
  });
});
</script>
@if(auth()->user()?->isSuperAdmin())
<script>
$(function () {
  InventoryDataTable.bindBulkActions({
    tableSelector: '#stock-list-table',
    rowCheckboxSelector: '.js-select-stock',
    selectAllSelector: '#select-all-stock',
    bulkButtonSelector: '#bulk-delete-stock-button',
    bulkFormSelector: '#bulk-delete-stock-form',
    deleteButtonSelector: '.js-delete-stock',
    itemDataKey: 'name',
    defaultItemName: 'this stock record',
    singleDeleteTitle: 'Delete this stock?',
    singleDeleteMessage: function (name) {
      return 'Stock ' + name + ' and its issuance history will be permanently deleted.';
    },
    bulkDeleteTitle: 'Delete selected stock?',
    bulkDeleteMessage: function (count) {
      return count + ' stock record(s) and their issuance history will be permanently deleted.';
    }
  });
});
</script>
@endif
@endpush
