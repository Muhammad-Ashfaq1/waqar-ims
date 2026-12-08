@extends('common.master')
@section('content')
        <!-- page content -->
        <div class="right_col bgimg" role="main">
          <div class="">
            <div class="page-title">
              <div class="title_left">
                <h3>Asset Types</h3>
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
                    <h2>Asset Types</h2>
                    <ul class="nav navbar-right panel_toolbox">
                        <span class="input-group-btn">
                            @can('base-data.manage')
                            <a href="{{url('addAsset')}}" class="btn btn-primary"><span style="color: white;">Add New</span></a>
                            @endcan
                          </span>

                      </ul>
                    <div class="clearfix"></div>
                  </div>
                  <div class="x_content">

                    <table id="asset-type-list-table" class="table table-striped table-bordered">
                      <thead>
                        <tr>
                          <th>Sr.</th>
                          <th>Asset Type</th>
                          <th>Created Date</th>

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
        <!-- /page content -->
@endsection

@push('scripts')
<script src="{{ asset('js/inventory-data-tables.js') }}"></script>
<script>
$(function () {
  InventoryDataTable.initialize({
    selector: '#asset-type-list-table',
    url: @json(route('asset-types.listing')),
    columns: [
      InventoryDataTable.rowNumberColumn(),
      InventoryDataTable.textColumn('type'),
      InventoryDataTable.textColumn('created_at')
    ],
    emptyTable: 'No asset types found.',
    zeroRecords: 'No asset types match your search.'
  });
});
</script>
@endpush
