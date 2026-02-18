@extends('layouts.app')

@section('pagetitle', $page_title)
@section('content')
@push('styles')
<style>
    .card .card-header {
        background-color: #fdb71473 !important;
    }

    .dataTable {
        font-size: 12px !important;
    }

    .dataTable td,
    .dataTable th {
        font-size: 12px !important;
        padding: 0.5rem !important;
    }

    .summary-card {
        border-left: 4px solid #4472C4;
        margin-bottom: 10px;
    }

    .summary-card .card-body {
        padding: 15px !important;
    }

    .summary-value {
        font-size: 20px;
        font-weight: bold;
        color: #2C5F2D;
        margin: 5px 0;
    }

    .summary-label {
        font-size: 11px;
        color: #666;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 3px;
    }
</style>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />

<div class="container-fluid">
    <div class="modal fade" id="detail_modal"></div>

    <div class="row mt-2">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body p-2">
                    <div class="accordion accordion-primary" id="accordionPrimaryExample">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingPrimaryOne">
                                <button class="accordion-button py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrimaryOne" aria-expanded="true" aria-controls="collapsePrimaryOne">
                                    Filters
                                </button>
                            </h2>
                            <div id="collapsePrimaryOne" class="accordion-collapse collapse show" aria-labelledby="headingPrimaryOne" data-bs-parent="#accordionPrimaryExample">
                                <div class="accordion-body p-2">
                                    <div class="row mb-2">
                                        
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label for="vehicle_type_id" class="form-label small">Vehicle Type</label>
                                                <select class="form-control select2" id="vehicle_type_id" name="vehicle_type_id">
                                                    <option value="">All Vehicle Types</option>
                                                    @foreach($vehicle_types as $vehicle_type)
                                                    <option value="{{ $vehicle_type->id }}">{{ $vehicle_type->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label for="vehicle_id" class="form-label small">Vehicle No</label>
                                                <select class="form-control select2-ajax-vehicle" id="vehicle_id" name="vehicle_id">
                                                    <option value="">All Vehicles</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label for="date_range" class="form-label small">Date Range</label>
                                                <input type="text" id="date_range" class="form-control form-control-sm" placeholder="Select date range">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-2 d-flex align-items-end">
                                            <button id="apply-filters" class="btn btn-primary btn-sm">Go</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards - Smaller Version -->
    <div class="row" id="summary-section" style="display: none;">
        <div class="col-xl-4 col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="summary-label">Registered Vehicles</div>
                            <div class="summary-value" id="registered-vehicles">0</div>
                        </div>
                        <div>
                            <i class="fas fa-truck fa-2x text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="summary-label">Vehicles Filled Today</div>
                            <div class="summary-value" id="vehicles-filled">0</div>
                        </div>
                        <div>
                            <i class="fas fa-gas-pump fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="summary-label">Total Amount Today</div>
                            <div class="summary-value" id="total-amount">₹ 0.00</div>
                        </div>
                        <div>
                            <i class="fas fa-rupee-sign fa-2x text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- row -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header bg-primary d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark mb-0">Collection Report</h5>
                    <button type="button" class="btn btn-sm btn-success export-report">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
                <div class="filter-summary px-3 py-2 border-bottom" style="display: none;">
                    <span class="text-muted">Active Filters:</span>
                    <div class="d-flex flex-wrap gap-2 mt-1" id="activeFilters"></div>
                </div>
                <div class="card-body">
                    <table class="table table-bordered text-nowrap w-100 dataTable">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Vehicle No</th>
                                <th>In DateTime</th>
                                <th>Out DateTime</th>
                                <th>Amount</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->
</div>
@endsection

@push('scripts')
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

      

        // Initialize Select2 for Vehicles with AJAX search
        $('#vehicle_id').select2({
            placeholder: 'Search vehicle by number',
            allowClear: true,
            ajax: {
                url: "{{ route('search_vehicles') }}",
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function(data) {
                    return {
                        results: $.map(data, function(item) {
                            return {
                                id: item.id,
                                text: item.vehicle_no
                            }
                        })
                    };
                },
                cache: true
            },
            minimumInputLength: 1
        });

        // Initialize Select2 for Vehicle Type
        $('#vehicle_type_id').select2({
            placeholder: 'Select vehicle type',
            allowClear: true
        });

        // Date Range Picker
        $('#date_range').daterangepicker({
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [
                    moment().subtract(1, 'month').startOf('month'),
                    moment().subtract(1, 'month').endOf('month')
                ]
            },
            alwaysShowCalendars: true,
            opens: 'left',
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear',
                format: 'YYYY-MM-DD'
            }
        });

        $('#date_range').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
        });

        $('#date_range').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        // DataTable
        var table = $(".dataTable").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('collection_report_table') }}",
                type: 'GET',
                data: function(d) {
                    d.vehicle_type_id = $('#vehicle_type_id').val();
                    d.vehicle_id = $('#vehicle_id').val();

                    var dateRange = $('#date_range').val();
                    if (dateRange) {
                        var dates = dateRange.split(' - ');
                        d.from_date = dates[0];
                        d.to_date = dates[1];
                    }
                },
                
                error: function(xhr, error, thrown) {
                    console.log('Ajax error:', error);
                }
            },
            
            columns: [{
            data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false }, // S.No
            { data: 'vehicle_no', name: 'vehicle_no' },                                         // Vehicle No
            { data: 'in_time', name: 'in_time' },                                               // In DateTime
            { data: 'out_time', name: 'out_time' },                                             // Out DateTime
            { data: 'amount', name: 'amount' },                                                 // Amount
            { data: 'vehicle_type', name: 'vehicle_type' }],
            pageLength: 50,
            order: [
                [0, 'asc']
            ],
            responsive: true,
            stateSave: true,
            drawCallback: function(settings) {
                updateFilterSummary();
            }
        });


        // Apply Filters
        $(document).on('click', '#apply-filters', function(e) {
            table.ajax.reload();
            updateFilterSummary();

            // var distributorId = $('#distributor_id').val();
            // loadDistributorSummary(distributorId);
        });

        // Update Filter Summary
        function updateFilterSummary() {
            const filters = {
              
                vehicle_type: {
                    element: $('#vehicle_type_id'),
                    text: 'Vehicle Type'
                },
                vehicle: {
                    element: $('#vehicle_id'),
                    text: 'Vehicle'
                }
            };

            let activeFilters = [];
            let hasActiveFilters = false;

            const dateRange = $('#date_range').val();
            if (dateRange) {
                hasActiveFilters = true;
                activeFilters.push(`
                <span class="badge bg-light text-dark border">
                    Date Range: ${dateRange}
                    <i class="fas fa-times ms-1 clear-filter" data-filter="date_range" 
                       style="cursor: pointer;"></i>
                </span>
            `);
            }

            Object.entries(filters).forEach(([key, filter]) => {
                const $element = filter.element;
                const value = $element.val();

                if (value) {
                    hasActiveFilters = true;
                    const selectedText = $element.find('option:selected').text() || $element.select2('data')[0]?.text || value;
                    activeFilters.push(`
                    <span class="badge bg-light text-dark border">
                        ${filter.text}: ${selectedText}
                        <i class="fas fa-times ms-1 clear-filter" data-filter="${key}" 
                           style="cursor: pointer;"></i>
                    </span>
                `);
                }
            });

            const $filterSummary = $('.filter-summary');
            const $activeFilters = $('#activeFilters');

            if (hasActiveFilters) {
                $activeFilters.html(activeFilters.join(''));
                $filterSummary.show();
            } else {
                $filterSummary.hide();
            }
        }

        // Clear individual filter
        $(document).on('click', '.clear-filter', function() {
            const filterType = $(this).data('filter');
            const filterMap = {
                'vehicle_type': '#vehicle_type_id',
                'vehicle': '#vehicle_id'
            };

            if (filterType === 'date_range') {
                $('#date_range').val('');
                $('#date_range').data('daterangepicker').setStartDate(moment());
                $('#date_range').data('daterangepicker').setEndDate(moment());
            } else {
                $(filterMap[filterType]).val(null).trigger('change');
            }

            table.ajax.reload();
            updateFilterSummary();

            if (filterType === 'distributor') {
                $('#summary-section').hide();
            }
        });

        
        // Export Report
        $(document).on('click', '.export-report', function() {
            var vehicleTypeId = $('#vehicle_type_id').val();
            var vehicleId = $('#vehicle_id').val();
            var dateRange = $('#date_range').val();
            var fromDate = '';
            var toDate = '';

            if (dateRange) {
                var dates = dateRange.split(' - ');
                fromDate = dates[0];
                toDate = dates[1];
            }

            Swal.fire({
                title: 'Exporting...',
                html: 'Please wait while we prepare your Excel file',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: "{{ route('export_collection_report') }}",
                method: 'POST',
                data: {
                    vehicle_type_id: vehicleTypeId,
                    vehicle_id: vehicleId,
                    from_date: fromDate,
                    to_date: toDate
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(blob, status, xhr) {
                    Swal.close();

                    var filename = 'collection_report_' + new Date().toISOString().slice(0, 19).replace(/:/g, '-') + '.xlsx';
                    var disposition = xhr.getResponseHeader('Content-Disposition');
                    if (disposition && disposition.indexOf('attachment') !== -1) {
                        var filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                        var matches = filenameRegex.exec(disposition);
                        if (matches != null && matches[1]) {
                            filename = matches[1].replace(/['"]/g, '');
                        }
                    }

                    var link = document.createElement('a');
                    var url = window.URL.createObjectURL(blob);
                    link.href = url;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(url);

                    $.toast({
                        heading: 'Success',
                        text: 'Report exported successfully!',
                        position: 'top-right',
                        bgColor: '#2ecc71',
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Export Failed',
                        text: 'Could not export report. Please try again.'
                    });
                    console.error(error);
                }
            });
        });

        updateFilterSummary();
    });
</script>
@endpush