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

    <!-- row -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between bg-primary">
                    <div class="card-title text-white">
                        Vehicle Type Master
                    </div>
                    <div class="card-tools">
                        <button type="button" class="btn jb_btn_2" data-bs-toggle="modal" data-bs-target="#addVehicleTypeModal">
                            <i class="fas fa-plus"></i> Add Vehicle Type
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-xl-12">
                            <div class="table-responsive">
                                <table class="table table-bordered text-nowrap w-100 dataTable">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>Name</th>
                                            <th>Actions</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($vehicle_types as $key => $vehicle_type)
                                        <tr>
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $vehicle_type->name }}</td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                                                        Action
                                                    </button>
                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                                                        <li><a class="dropdown-item edit-vehicle-type" data-id="{{ $vehicle_type->id }}" data-name="{{ $vehicle_type->name }}" href="javascript:void(0);">Edit</a></li>
                                                        <li><a class="dropdown-item delete-vehicle-type" data-id="{{ $vehicle_type->id }}" href="javascript:void(0);">Delete</a></li>
                                                    </ul>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input status-switch" type="checkbox"
                                                        data-id="{{ $vehicle_type->id }}"
                                                        {{ $vehicle_type->status == 0 ? 'checked' : '' }}>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Vehicle Type Modal -->
<div class="modal fade" id="addVehicleTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Vehicle Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addVehicleTypeForm">
                    <div class="mb-3">
                        <label class="form-label">Vehicle Type Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveVehicleTypeBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Vehicle Type Modal -->
<div class="modal fade" id="editVehicleTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Vehicle Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editVehicleTypeForm">
                    <input type="hidden" name="vehicle_type_id">
                    <div class="mb-3">
                        <label class="form-label">Vehicle Type Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="updateVehicleTypeBtn">Update</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        // Initialize DataTable
        var table = $(".dataTable").DataTable({
            "order": [
                [0, "asc"]
            ]
        });

        // Status Toggle
        $(document).on('change', '.status-switch', function() {
            var id = $(this).data('id');
            var status = $(this).is(':checked') ? 0 : 1;

            $.ajax({
                url: "{{ route('vehicle_type_update_status') }}",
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
                            bgColor: '#2ecc71', // Success green color
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    } else {
                        $.toast({
                            heading: 'Error',
                            text: 'Error updating status',
                            position: 'top-right',
                            bgColor: '#e74c3c', // Error red color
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
                        bgColor: '#e74c3c', // Error red color
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });

        // Add Vehicle Type
        $('#saveVehicleTypeBtn').click(function() {
            var form = $('#addVehicleTypeForm')[0];

            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }

            var formData = $('#addVehicleTypeForm').serialize();

            $.ajax({
                url: "{{ route('vehicle_type_store') }}",
                type: 'POST',
                data: formData + "&_token={{ csrf_token() }}",
                success: function(response) {
                    if (response.success) {
                        $('#addVehicleTypeModal').modal('hide');
                        $.toast({
                            heading: 'Success',
                            text: 'Vehicle Type added successfully',
                            position: 'top-right',
                            bgColor: '#2ecc71', // Success green color
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                        location.reload();
                    } else {
                        $.toast({
                            heading: 'Error',
                            text: 'Error adding vehicle type',
                            position: 'top-right',
                            bgColor: '#e74c3c', // Error red color
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    }
                },
                error: function() {
                    $.toast({
                        heading: 'Error',
                        text: 'Error adding vehicle type',
                        position: 'top-right',
                        bgColor: '#e74c3c', // Error red color
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });

        // Edit Vehicle Type
        $('.edit-vehicle-type').click(function() {
            var id = $(this).data('id');
            var name = $(this).data('name');

            $('#editVehicleTypeForm input[name="vehicle_type_id"]').val(id);
            $('#editVehicleTypeForm input[name="name"]').val(name);
            $('#editVehicleTypeModal').modal('show');
        });

        // Update Vehicle Type
        $('#updateVehicleTypeBtn').click(function() {
            var form = $('#editVehicleTypeForm')[0];

            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }

            var formData = $('#editVehicleTypeForm').serialize();

            $.ajax({
                url: "{{ route('vehicle_type_update') }}",
                type: 'POST',
                data: formData + "&_token={{ csrf_token() }}",
                success: function(response) {
                    if (response.success) {
                        $('#editVehicleTypeModal').modal('hide');
                        $.toast({
                            heading: 'Success',
                            text: 'Vehicle Type updated successfully',
                            position: 'top-right',
                            bgColor: '#2ecc71', // Success green color
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                        location.reload();
                    } else {
                        $.toast({
                            heading: 'Error',
                            text: 'Error updating vehicle type',
                            position: 'top-right',
                            bgColor: '#e74c3c', // Error red color
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    }
                },
                error: function() {
                    $.toast({
                        heading: 'Error',
                        text: 'Error updating vehicle type',
                        position: 'top-right',
                        bgColor: '#e74c3c', // Error red color
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });

        // Delete Vehicle Type
        $('.delete-vehicle-type').click(function() {
            var id = $(this).data('id');

            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('vehicle_type_delete') }}",
                        type: 'POST',
                        data: {
                            id: id,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    'Vehicle Type has been deleted.',
                                    'success'
                                ).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Error deleting vehicle type.',
                                    'error'
                                );
                            }
                        },
                        error: function() {
                            Swal.fire(
                                'Error!',
                                'Error deleting vehicle type.',
                                'error'
                            );
                        }
                    });
                }
            });
        });
    });
</script>
@endpush