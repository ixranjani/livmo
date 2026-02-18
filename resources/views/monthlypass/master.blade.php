@extends('layouts.app')

@section('pagetitle', $page_title)
@section('content')
<div class="container-fluid">
    <!-- BreadCrumbs -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div class="my-auto">
            <h5 class="page-title fs-21 mb-1">@yield('pagetitle')</h5>
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0);">{{$page_main_title}}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{$page_title}}</li>
                </ol>
            </nav>
        </div>
    </div>
    <!-- BreadCrumbs -->

    <div class="modal fade" id="detail_modal"></div>

    <!-- row -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header justify-content-between bg-primary">
                    <div class="card-title text-white">
                        Monthly Pass Master
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap w-100 dataTable">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Vehicle No</th>
                                    <th>Name</th>
                                    <th>Valid From</th>
                                    <th>Valid To</th>
                                    <th>Actions</th>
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
    <!-- row closed -->
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/additional-methods.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $(document).on('change', 'select[name="vehicle_id"]', function () {
        let vehicleId = $(this).val();
        $.ajax({
            url: "{{ route('get_vehicle_details') }}", // create this route
            type: "GET",
            data: { id: vehicleId },
            success: function (response) {
                $('#vehiclename').val(response.name);
            }
        });

    });

        var table = $(".dataTable").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('monthlypass_table') }}",
                type: 'GET',
                error: function(xhr, error, thrown) {
                    console.log('Ajax error:', error);
                }
            },
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'vehicle_id',
                    name: 'vehicle_no'
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'valid_from',
                    name: 'valid_from'
                },
                {
                    data: 'valid_to',
                    name: 'valid_to'
                },
                
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false
                }
            ],
            pageLength: 50,
            order: [
                [0, 'asc']
            ],
            responsive: true,
            stateSave: true
        });

            $(document).on('click', '.edit-monthlypass', function() {
                    var id = $(this).data('id');

                    Swal.fire({
                        title: 'Loading...',
                        html: 'Please wait while we fetch the details',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "{{route('monthlypass_details')}}",
                        method: 'POST',
                        data: {  
                            id: id,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {

                        Swal.close();

                        $("#detail_modal").html(response);
                        $("#detail_modal").modal('show');

                        // Initialize validation AFTER modal loads
                        $("#updateMonthlyPassForm").validate({

                        rules: {
                            rfid_uid: { required: true },
                            vehicle_id: { required: true },
                            vehiclename: { required: true },
                            valid_from: { required: true, date: true },
                            valid_to: { required: true, date: true },
                            status: { required: true }
                        },

                        messages: {
                            rfid_uid: { required: "Please enter RFID UID" },
                            vehicle_id: { required: "Please select vehicle number" },
                            vehiclename: { required: "Please enter vehicle name" },
                            valid_from: { required: "Please select valid from date" },
                            valid_to: { required: "Please select valid to date" },
                            status: { required: "Please select status" }
                        },

                        errorElement: 'span',
                        errorClass: 'text-danger',

                        highlight: function(element) {
                            $(element).addClass('is-invalid');
                        },

                        unhighlight: function(element) {
                            $(element).removeClass('is-invalid');
                        },

                        submitHandler: function(form) {

                            Swal.fire({
                                title: 'Are you sure?',
                                text: "Do you want to update this monthly pass?",
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, update it!'
                            }).then((result) => {

                        if (result.isConfirmed) {

                            var formData = new FormData(form);

                            Swal.fire({
                                title: 'Updating...',
                                allowOutsideClick: false,
                                didOpen: () => Swal.showLoading()
                            });

                            $.ajax({
                                url: "{{ route('monthlypass_update') }}",
                                type: "POST",
                                data: formData,
                                processData: false,
                                contentType: false,

                                success: function(response) {

                                    Swal.close();

                                    if (response.success) {

                                        $("#detail_modal").modal('hide');

                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Success',
                                            text: 'Monthly pass updated successfully',
                                            timer: 2000
                                        });

                                        table.ajax.reload(null, false);
                                    }
                                    else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: response.message || 'Could not update'
                                        });
                                    }
                                }
                            });

                        }
                    });

                    return false;
                }

                });

            },

            error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load details. Please try again.'
                    });
                    console.error(error);
                }
            });
        });
       

        $(document).on('click', '.delete-monthlypass', function() {
            var id = $(this).data('id');

           
            Swal.fire({
                title: 'Are you sure?',
                text: "This action will permanently delete the monthly pass!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                     Swal.fire({
                title: 'Loading...',
                html: 'Please wait while we delete the monthly pass',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

                    $.ajax({
                        url: "{{ route('monthlypass_delete') }}",
                        method: 'POST',
                        data: {
                            id: id,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    'Vehicle has been deleted.',
                                    'success'
                                );
                                table.ajax.reload(null, false);
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Something went wrong.',
                                    'error'
                                );
                            }
                        },
                        error: function() {
                            Swal.fire(
                                'Error!',
                                'Could not delete the monthly pass. Please try again later.',
                                'error'
                            );
                        }
                    });
                }
            });
        });

        $(document).on('change', '.status-switch', function() {
            var id = $(this).data('id');
            var status = $(this).is(':checked') ? 0 : 1;

            $.ajax({
                url: "{{ route('monthlypass_update_status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if (response.success) {
                        $.toast({
                            heading: 'Success',
                            text: 'Status updated successfully',
                            position: 'top-right',
                            bgColor: '#2ecc71',
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    } else {
                        $.toast({
                            heading: 'Error',
                            text: 'Error updating status',
                            position: 'top-right',
                            bgColor: '#e74c3c',
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    }
                },
                error: function() {
                    $.toast({
                        heading: 'Error',
                        text: 'Error updating status',
                        position: 'top-right',
                        bgColor: '#e74c3c',
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });
    });
</script>
@endpush