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
            <h2>Locations / Workshops</h2>
            <ul class="nav navbar-right panel_toolbox">
              @can('base-data.manage')
              <span class="input-group-btn">
                <a href="{{ url('add-location') }}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
              </span>
              @endcan
            </ul>
            <div class="clearfix"></div>
          </div>
          <div class="x_content">
            <table id="location-list-table" class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>Sr.</th>
                  <th>Location</th>
                  <th>Slug</th>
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
<link rel="stylesheet" href="{{ asset('vendor/flasher/flasher.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/flasher/toastr.min.css') }}">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('vendor/flasher/flasher.min.js') }}"></script>
<script src="{{ asset('vendor/flasher/toastr.min.js') }}"></script>
<script src="{{ asset('vendor/flasher/flasher-toastr.min.js') }}"></script>
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  var editUrl = @json(url('update-location'));
  var deleteUrl = @json(url('delete-location'));
  var csrfToken = @json(csrf_token());
  var escapeHtml = InventoryDataTable.escapeHtml;

  InventoryDataTable.initialize({
    selector: '#location-list-table',
    url: @json(route('locations.listing')),
    columns: [
      InventoryDataTable.rowNumberColumn(),
      InventoryDataTable.textColumn('name'),
      InventoryDataTable.textColumn('slug'),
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
          if (type !== 'display' || !row.can_manage) return '&mdash;';

          var id = encodeURIComponent(row.id);
          var formId = 'delete-location-form-' + escapeHtml(row.id);

          return '<a href="' + editUrl + '/' + id + '" class="btn btn-app"' +
            ' style="padding:5px 5px;min-width:39px;height:31px;" title="Edit">' +
            '<i class="fa fa-edit"></i></a> ' +
            '<form id="' + formId + '" action="' + deleteUrl + '/' + id + '" method="POST" style="display:inline;">' +
            '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">' +
            '<input type="hidden" name="_method" value="DELETE">' +
            '<button type="button" class="btn btn-app js-delete-location"' +
            ' style="padding:5px 5px;min-width:39px;height:31px;" title="Delete"' +
            ' data-form="#' + formId + '" data-name="' + escapeHtml(row.name) + '">' +
            '<i class="fa fa-trash"></i></button></form>';
        }
      }
    ],
    emptyTable: 'No locations found.',
    zeroRecords: 'No locations match your search.'
  });

  $(document).on('click', '.js-delete-location', function (event) {
    event.preventDefault();
    var button = $(this);
    if (button.data('deleting')) return;

    var form = $(button.data('form'));
    var rowNode = button.closest('tr')[0];

    Swal.fire({
      title: 'Delete this location?',
      text: 'You want to delete "' + (button.data('name') || 'this location') + '"?',
      icon: 'warning',
      showCancelButton: true,
      focusCancel: true,
      reverseButtons: true,
      confirmButtonText: 'Yes, delete it',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#d9534f',
      cancelButtonColor: '#73879C',
      customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-default' },
      buttonsStyling: false
    }).then(function (result) {
      if (!result.isConfirmed) return;

      button.data('deleting', true).attr('aria-disabled', 'true');
      $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .done(function (response) {
          InventoryDataTable.removeRow('#location-list-table', rowNode);
          showLocationSuccessToast(response.message);
        })
        .fail(function (xhr) {
          if (xhr.status >= 200 && xhr.status < 300) {
            InventoryDataTable.removeRow('#location-list-table', rowNode);
            showLocationSuccessToast();
            return;
          }

          var response = xhr.responseJSON || {};
          InventoryDataTable.renderFlasherNotification(response);

          if (!response.flasher || !window.flasher) {
            Swal.fire({
              title: 'Could not delete location',
              text: response.message || 'Please try again.',
              icon: 'error'
            });
          }
        })
        .always(function () {
          button.removeData('deleting').removeAttr('aria-disabled');
        });
    });
  });

  function showLocationSuccessToast(message) {
    if (window.toastr && typeof window.toastr.success === 'function') {
      window.toastr.success(message || 'Location has been deleted successfully', '', { closeButton: true });
      return;
    }

    Swal.fire({
      toast: true,
      position: 'top-end',
      title: message || 'Location has been deleted successfully',
      icon: 'success',
      showConfirmButton: false,
      timer: 3000
    });
  }
});
</script>
@endpush
