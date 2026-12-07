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
            <h2>Issuance History</h2>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <form id="issuance-history-filters" class="history-filters">
              <div class="row">
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-employee">Employee</label>
                    <select class="form-control history-select" name="employee_id" id="history-employee">
                      <option value="">All Employees</option>
                      @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" {{ (string) request('employee_id') === (string) $employee->id ? 'selected' : '' }}>
                          {{ $employee->emp_name }} | {{ $employee->designation }} | {{ optional($employee->GetDepartment)->dep_name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-asset-type">Asset Type</label>
                    <select class="form-control history-select" name="asset_id" id="history-asset-type">
                      <option value="">All Types</option>
                      @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" {{ (string) request('asset_id') === (string) $asset->id ? 'selected' : '' }}>
                          {{ $asset->type }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-stock">Specific Asset (Serial)</label>
                    <select class="form-control history-select" name="stock_id" id="history-stock">
                      <option value="">All Serials</option>
                      @foreach ($stocks as $stock)
                        <option value="{{ $stock->id }}"
                                data-asset-id="{{ $stock->asset_id }}"
                                data-asset-type="{{ optional($stock->getAsset)->type ?? 'Asset' }}"
                                data-serial-no="{{ $stock->serial_no }}"
                                {{ (string) request('stock_id') === (string) $stock->id ? 'selected' : '' }}>
                          {{ optional($stock->getAsset)->type ?? 'Asset' }} | {{ $stock->model ?: '-' }} | {{ $stock->serial_no }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-status">Status</label>
                    <select class="form-control history-select" name="status" id="history-status">
                      <option value="">All</option>
                      <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>Currently Issued</option>
                      <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Returned to Stock</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-from-date">Issue From</label>
                    <input type="date" class="form-control" name="from_date" id="history-from-date" value="{{ request('from_date') }}">
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group">
                    <label for="history-to-date">Issue To</label>
                    <input type="date" class="form-control" name="to_date" id="history-to-date" value="{{ request('to_date') }}">
                  </div>
                </div>
                <div class="col-md-4 col-sm-4 col-xs-12">
                  <div class="form-group filter-actions">
                    <label>&nbsp;</label>
                    <div>
                      <button type="submit" class="btn btn-success">Filter</button>
                      <button type="button" id="reset-history-filters" class="btn btn-primary">Reset</button>
                    </div>
                  </div>
                </div>
              </div>
            </form>

            <p style="margin-top: 15px;">
              Total: <strong id="history-total-count">0</strong>
              &nbsp;|&nbsp; Currently Issued: <strong id="history-issued-count">0</strong>
              &nbsp;|&nbsp; Returned: <strong id="history-returned-count">0</strong>
              <span id="history-stock-trail" style="display:none;">
                <br>
                Assignment trail for <strong id="history-stock-trail-label"></strong> (oldest to newest)
              </span>
            </p>

            <table id="issuance-history-table" class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>Sr.</th>
                  <th>Assigned Type</th>
                  <th>Assign To</th>
                  <th>Designation</th>
                  <th>Department</th>
                  <th>Asset Type</th>
                  <th>Model</th>
                  <th>Serial No.</th>
                  <th>Issue Date</th>
                  <th>Return Date</th>
                  <th>Days Held</th>
                  <th>Location</th>
                  <th>Status</th>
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
  .history-filters .form-group { margin-bottom: 12px; }
  .history-filters label { display: block; }
  .history-filters .select2-container { width: 100% !important; }
  .history-filters .select2-container .select2-selection--single { height: 34px; border: 1px solid #ccc; }
  .history-filters .filter-actions .btn { margin-right: 6px; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  var form = $('#issuance-history-filters');
  var table = $('#issuance-history-table');

  function stockMatchesType(optionEl) {
    var assetId = $('#history-asset-type').val();
    if (!assetId || !optionEl || !optionEl.value) return true;
    return String($(optionEl).data('asset-id')) === String(assetId);
  }

  function updateStockTrail() {
    var option = $('#history-stock option:selected');
    if (!option.val()) {
      $('#history-stock-trail').hide();
      return;
    }

    $('#history-stock-trail-label').text(
      (option.data('asset-type') || 'Asset') + ' | ' + (option.data('serial-no') || '')
    );
    $('#history-stock-trail').show();
  }

  $('.history-select').not('#history-stock').select2({ width: '100%' });
  $('#history-stock').select2({
    width: '100%',
    matcher: function (params, data) {
      if (!stockMatchesType(data.element)) return null;
      if ($.trim(params.term) === '') return data;
      return (data.text || '').toLowerCase().indexOf(params.term.toLowerCase()) > -1 ? data : null;
    }
  });

  $('#history-asset-type').on('change', function () {
    var stock = $('#history-stock');
    var selected = stock.find('option:selected').get(0);
    if (selected && !stockMatchesType(selected)) {
      stock.val('').trigger('change');
    } else {
      stock.trigger('change.select2');
    }
  });

  table.on('xhr.dt', function (event, settings, response) {
    if (!response || !response.summary) return;
    $('#history-total-count').text(response.summary.total);
    $('#history-issued-count').text(response.summary.issued);
    $('#history-returned-count').text(response.summary.returned);
  });

  var columns = [
    InventoryDataTable.rowNumberColumn(),
    InventoryDataTable.textColumn('assignment_type_label'),
    InventoryDataTable.textColumn('assigned_to'),
    InventoryDataTable.textColumn('designation'),
    InventoryDataTable.textColumn('department_display'),
    InventoryDataTable.textColumn('asset_type'),
    InventoryDataTable.textColumn('model'),
    InventoryDataTable.textColumn('serial_no'),
    InventoryDataTable.textColumn('issuance_date'),
    InventoryDataTable.textColumn('return_date'),
    {
      data: 'held_for',
      name: 'held_for',
      orderable: false,
      defaultContent: '-',
      render: function (value, type) {
        return type === 'display' ? InventoryDataTable.escapeHtml(value || '-') : value;
      }
    },
    InventoryDataTable.textColumn('location_display'),
    InventoryDataTable.textColumn('history_status')
  ];

  form.on('submit', function (event) {
    event.preventDefault();
    updateStockTrail();
    table.DataTable().ajax.reload(null, true);
  });

  $('#reset-history-filters').on('click', function () {
    form.find('select').val('').trigger('change');
    form.find('input[type="date"]').val('');
    updateStockTrail();
    table.DataTable().ajax.reload(null, true);
  });

  updateStockTrail();

  InventoryDataTable.initialize({
    selector: '#issuance-history-table',
    url: @json(route('issuance-history.listing')),
    data: function (request) {
      $.each(form.serializeArray(), function (_, filter) {
        request[filter.name] = filter.value;
      });
    },
    columns: columns,
    emptyTable: 'No issuance history found.',
    zeroRecords: 'No history records match your search or filters.'
  });
});
</script>
@endpush
