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
            <h2>Users</h2>
            <ul class="nav navbar-right panel_toolbox">
              @can('users.manage')
              <span class="input-group-btn">
                <a href="{{ url('add-user') }}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
              </span>
              @endcan
            </ul>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <table id="user-list-table" class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>Sr.</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Status</th>
                  <th>Created Date</th>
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
  var editUrl = @json(url('updateUser'));
  var escapeHtml = InventoryDataTable.escapeHtml;

  InventoryDataTable.initialize({
    selector: '#user-list-table',
    url: @json(route('users.listing')),
    columns: [
      InventoryDataTable.rowNumberColumn(),
      InventoryDataTable.textColumn('name'),
      InventoryDataTable.textColumn('email'),
      {
        data: 'role_label',
        name: 'role',
        orderable: false,
        defaultContent: '-',
        render: function (value, type) {
          return type === 'display' ? escapeHtml(value || '-') : value;
        }
      },
      {
        data: 'is_active',
        name: 'status',
        defaultContent: false,
        render: function (value, type) {
          if (type !== 'display') return value ? 1 : 0;
          return value
            ? '<span class="label label-success">Active</span>'
            : '<span class="label label-default">Inactive</span>';
        }
      },
      InventoryDataTable.textColumn('created_at'),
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
            ' title="Edit user"><i class="fa fa-edit"></i></a>';
        }
      }
    ],
    emptyTable: 'No users found.',
    zeroRecords: 'No users match your search.'
  });
});
</script>
@endpush
