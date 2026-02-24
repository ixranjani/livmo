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
                        Vehicle Master
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap w-100 dataTable">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Provider Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Clinic Name</th>
                                    <th>Verification Status</th>
                                    <th>Availability Status</th>
                                    <th>Account Status</th>
                                    <th>Created Date</th>
                                    <th>Actions</th>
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

        var table = $(".dataTable").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('provider_table') }}",
                type: 'GET',
                error: function(xhr, error, thrown) {
                    console.log('Ajax error:', error);
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'name', name: 'provider_name' },
                { data: 'phone', name: 'phone_number' },
                { data: 'email', name: 'email' },
                { data: 'clinic_name', name: 'clinic_name' },
                { data: 'verification_status', name: 'verification_status' },
                { data: 'availability_status', name: 'availability_status' },
                { data: 'account_status', name: 'account_status' },
                { data: 'created_date', name: 'created_at' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false }
            ],
            pageLength: 50,
            order: [
                [0, 'asc']
            ],
            responsive: true,
            stateSave: true
        });

        /*$(document).on('click', '.edit-vehicle', function() {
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
                url: "{{route('vehicle_details')}}",
                method: 'POST',
                data: {
                    id: id,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    Swal.close();
                    $("#detail_modal").html(response);
                    $("#detail_modal").modal('show');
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
        });*/
        $(document).on('click', '.edit-vehicle', function () {

    var id = $(this).data('id');

    Swal.fire({
        title: 'Loading...',
        html: 'Please wait while we fetch the details',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    $.ajax({
        url: "{{ route('vehicle_details') }}",
        method: 'POST',
        data: {
            id: id,
            _token: '{{ csrf_token() }}'
        },

        success: function (response) {

            Swal.close();

            $("#detail_modal").html(response);
            $("#detail_modal").modal('show');

            // 🔥 Destroy old validator if exists
            if ($("#updateVehicleForm").data('validator')) {
                $("#updateVehicleForm").data('validator').destroy();
            }

            // 🔥 Initialize validation
            $("#updateVehicleForm").validate({

                rules: {
                    vehicle_no: {
                        required: true,
                        minlength: 3
                    },
                    driver_name: {
                        required: true,
                        minlength: 3
                    },
                    mobile_number: {
                        required: true,
                        digits: true,
                        minlength: 10,
                        maxlength: 10
                    }
                },

                messages: {
                    vehicle_no: {
                        required: "Vehicle number is required",
                        minlength: "Enter valid vehicle number"
                    },
                    driver_name: {
                        required: "Driver name is required",
                        minlength: "Enter valid driver name"
                    },
                    mobile_number: {
                        required: "Mobile number is required",
                        digits: "Only numbers allowed",
                        minlength: "Enter 10 digit mobile number",
                        maxlength: "Enter 10 digit mobile number"
                    }
                },

                errorElement: 'span',
                errorClass: 'text-danger',

                highlight: function (element) {
                    $(element).addClass('is-invalid');
                },

                unhighlight: function (element) {
                    $(element).removeClass('is-invalid');
                },

                submitHandler: function (form) {

                    Swal.fire({
                        title: 'Are you sure?',
                        text: "Do you want to update this Vehicle Details?",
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
                                url: "{{ route('vehicle_update') }}",
                                type: "POST",
                                data: formData,
                                processData: false,
                                contentType: false,

                                success: function (response) {

                                    Swal.close();

                                    if (response.success) {

                                        $("#detail_modal").modal('hide');

                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Success',
                                            text: 'Vehicle details updated successfully',
                                            timer: 2000
                                        });

                                        table.ajax.reload(null, false);
                                    }
                                },

                                error: function (xhr) {

                                    Swal.close();

                                    // 🔥 Handle Laravel validation errors
                                    if (xhr.status === 422) {

                                        var errors = xhr.responseJSON.errors;

                                        $.each(errors, function (key, value) {

                                            var input = $('[name="' + key + '"]');

                                            input.addClass('is-invalid');

                                            input.after('<span class="text-danger">' + value[0] + '</span>');
                                        });

                                    } else {

                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: 'Something went wrong!'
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

        error: function () {

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load details. Please try again.'
            });

        }

    });

});


        $(document).on('click', '.delete-vehicle', function () {

    var id = $(this).data('id');

    Swal.fire({
        title: 'Are you sure?',
        text: "This action will permanently delete the vehicle!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {

        if (result.isConfirmed) {

            // 🔥 Show loader AFTER confirmation
            Swal.fire({
                title: 'Deleting...',
                html: 'Please wait while we delete the vehicle',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: "{{ route('vehicle_delete') }}",
                method: 'POST',
                data: {
                    id: id,
                    _token: '{{ csrf_token() }}'
                },

                success: function (response) {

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
                            response.message || 'Something went wrong.',
                            'error'
                        );
                    }
                },

                error: function () {

                    Swal.fire(
                        'Error!',
                        'Could not delete the vehicle. Please try again later.',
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
                url: "{{ route('vehicle_update_status') }}",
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