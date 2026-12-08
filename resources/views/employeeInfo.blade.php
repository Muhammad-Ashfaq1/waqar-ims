@extends('common.master')
@section('content')
<div class="right_col bgimg" role="main">
  <div>
    <div class="page-title">
      <div class="title_left">
        <h3>Lahore Waste Management Company</h3>
      </div>
      <div class="title_right">
        <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
          <div class="input-group"></div>
        </div>
      </div>
    </div>

    <div class="clearfix"></div>

    <div class="row">
      <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
          <div class="x_title">
            <h2>Employee Information</h2>
            <ul class="nav navbar-right panel_toolbox">
              @can('base-data.manage')
              <span class="input-group-btn">
                <a href="{{ url('addEmployee') }}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
              </span>
              @endcan
            </ul>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <table id="employee-list-table" class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>Sr.</th>
                  <th>Name</th>
                  <th>Designation</th>
                  <th>Department</th>
                  <th>Status</th>
                  <th>Type</th>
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
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  var editUrl = @json(url('updateEmployee'));
  var escapeHtml = InventoryDataTable.escapeHtml;

  InventoryDataTable.initialize({
    selector: '#employee-list-table',
    url: @json(route('employees.listing')),
    columns: [
      InventoryDataTable.rowNumberColumn(),
      InventoryDataTable.textColumn('emp_name'),
      InventoryDataTable.textColumn('designation'),
      InventoryDataTable.textColumn('department_name'),
      InventoryDataTable.textColumn('status'),
      InventoryDataTable.textColumn('type'),
      {
        data: null,
        name: 'actions',
        orderable: false,
        searchable: false,
        render: function (data, type, row) {
          if (type !== 'display' || !row.can_edit) return '&mdash;';

          return '<a href="' + editUrl + '/' + encodeURIComponent(row.id) + '"' +
            ' class="btn btn-app"' +
            ' style="padding:5px 5px;min-width:39px;height:31px;"' +
            ' title="Edit employee"><i class="fa fa-edit"></i></a>';
        }
      }
    ],
    emptyTable: 'No employees found.',
    zeroRecords: 'No employees match your search.'
  });
});
</script>
@endpush
