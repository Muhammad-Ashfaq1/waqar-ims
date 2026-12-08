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
            <h2>Location Departments List</h2>
            <ul class="nav navbar-right panel_toolbox">
              @can('base-data.manage')
              <span class="input-group-btn">
                <a href="{{ route('addLocationDepartment') }}" class="btn btn-primary">
                  <span style="color: white;">Add New</span>
                </a>
              </span>
              @endcan
            </ul>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <div class="well well-sm" style="background:#fbfbfb;border:1px solid #e5e5e5;margin-bottom:20px;padding:12px 15px;">
              <div class="row">
                <div class="col-md-4 col-sm-6 col-xs-12">
                  <label for="filter-location-select" style="font-weight:600;margin-bottom:5px;color:#444;">
                    <i class="fa fa-filter"></i> Filter by Location:
                  </label>
                  <select id="filter-location-select" class="form-control select2" style="width:100%;">
                    <option value="">-- All Locations (Show All) --</option>
                    @foreach ($locations as $loc)
                      <option value="{{ $loc->id }}" {{ (string) $selectedLocationId === (string) $loc->id ? 'selected' : '' }}>
                        {{ $loc->name }} ({{ $loc->departments_count }} depts)
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-8 col-sm-6 col-xs-12 text-right" style="padding-top:25px;">
                  <button type="button" id="btn-clear-filter" class="btn btn-sm btn-default">
                    <i class="fa fa-times"></i> Clear Filter
                  </button>
                </div>
              </div>
            </div>

            <table id="location-departments-table" class="table table-striped table-bordered" cellspacing="0" width="100%">
              <thead>
                <tr>
                  <th style="width:50px;">Sr.</th>
                  <th style="width:200px;">Location</th>
                  <th style="min-width:300px;">Assigned Departments</th>
                  <th style="width:100px;" class="text-center">Total Depts</th>
                  <th style="width:80px;" class="text-center">Action</th>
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
<style>
  #location-departments-table td, #location-departments-table th { vertical-align: middle !important; }
  .dept-badges-wrapper { display:flex; flex-wrap:wrap; gap:4px; align-items:center; white-space:normal !important; }
  .dept-pill { display:inline-block; background-color:#26b99a; color:#fff; font-size:11px; font-weight:normal; padding:3px 8px; border-radius:3px; white-space:nowrap; }
  .toggle-depts-btn { padding:2px 6px; font-size:10px; border-radius:3px; font-weight:600; color:#555; background:#eee; border:1px solid #ccc; cursor:pointer; }
  .toggle-depts-btn:hover { background:#ddd; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  var table = $('#location-departments-table');
  var escapeHtml = InventoryDataTable.escapeHtml;
  var editUrl = @json(url('edit-location-department'));

  if ($.fn.select2) {
    $('.select2').select2({ width: '100%' });
  }

  function renderDepartments(departments, row) {
    if (!departments || !departments.length) {
      return '<span class="text-muted" style="font-style:italic;">No departments linked</span>';
    }

    var visible = departments.slice(0, 10);
    var badges = visible.map(function (name) {
      return '<span class="dept-pill">' + escapeHtml(name) + '</span>';
    }).join('');

    if (departments.length > 10) {
      var extra = departments.slice(10);
      var extraId = 'extra-depts-' + escapeHtml(row.id);
      badges += '<span id="' + extraId + '" style="display:none;">' + extra.map(function (name) {
        return '<span class="dept-pill" style="margin-top:2px;">' + escapeHtml(name) + '</span>';
      }).join('') + '</span>' +
        '<button type="button" class="btn btn-default btn-xs toggle-depts-btn" data-target="#' + extraId + '" data-count="' + extra.length + '">+' + extra.length + ' more</button>';
    }

    return '<div class="dept-badges-wrapper">' + badges + '</div>';
  }

  InventoryDataTable.initialize({
    selector: '#location-departments-table',
    url: @json(route('locationDepartments.listing')),
    data: function (request) {
      var locationId = $('#filter-location-select').val();
      if (locationId) request.location_id = locationId;
    },
    columns: [
      InventoryDataTable.rowNumberColumn(),
      {
        data: 'name',
        name: 'location',
        render: function (value, type) {
          if (type !== 'display') return value;
          return '<strong>' + escapeHtml(value || '-') + '</strong>';
        }
      },
      {
        data: 'departments',
        name: 'assigned_departments',
        orderable: false,
        render: function (departments, type, row) {
          if (type !== 'display') return (departments || []).join(', ');
          return renderDepartments(departments || [], row);
        }
      },
      {
        data: 'department_count',
        name: 'department_count',
        className: 'text-center',
        render: function (count, type) {
          if (type !== 'display') return count;
          var badgeClass = Number(count) > 0 ? 'bg-green' : 'bg-grey';
          return '<span class="badge ' + badgeClass + '" style="font-size:12px;padding:4px 8px;">' + escapeHtml(count) + '</span>';
        }
      },
      {
        data: null,
        name: 'actions',
        orderable: false,
        searchable: false,
        className: 'text-center',
        render: function (data, type, row) {
          if (type !== 'display' || !row.can_manage) return '&mdash;';
          return '<a href="' + editUrl + '/' + encodeURIComponent(row.id) + '" class="btn btn-app"' +
            ' style="padding:5px 5px;min-width:39px;height:31px;" title="Edit / Manage Departments">' +
            '<i class="fa fa-edit"></i></a>';
        }
      }
    ],
    emptyTable: 'No active locations found.',
    zeroRecords: 'No active locations match your search or filter.'
  });

  $('#filter-location-select').on('change', function () {
    table.DataTable().ajax.reload(null, true);
  });

  $('#btn-clear-filter').on('click', function () {
    $('#filter-location-select').val('').trigger('change');
  });

  $(document).on('click', '.toggle-depts-btn', function () {
    var button = $(this);
    var target = $(button.data('target'));
    var count = button.data('count');
    if (target.is(':visible')) {
      target.hide();
      button.text('+' + count + ' more');
    } else {
      target.show();
      button.text('Show less');
    }
  });
});
</script>
@endpush
