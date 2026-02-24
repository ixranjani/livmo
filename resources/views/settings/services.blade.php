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
                        Service Master
                    </div>
                    <div class="card-tools">
                        <button type="button" class="btn jb_btn_2" data-bs-toggle="modal" data-bs-target="#addserviceTypeModal">
                            <i class="fas fa-plus"></i> Add Service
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
                                            <th>Description</th>
                                            <th>Actions</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($services as $key => $service)
                                        <tr>
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $service->service_name }}</td>
                                            <td>{{ $service->description }}</td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-primary dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                                                        Action
                                                    </button>
                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                                                        <li><a class="dropdown-item edit-service" data-id="{{ $service->id }}" data-name="{{ $service->service_name }}" data-description="{{ $service->description }}"href="javascript:void(0);">Edit</a></li>
                                                        <li><a class="dropdown-item delete-service" data-id="{{ $service->id }}" href="javascript:void(0);">Delete</a></li>
                                                    </ul>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input status-switch" type="checkbox"
                                                        data-id="{{ $service->id }}"
                                                        {{ $service->status == 0 ? 'checked' : '' }}>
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

<!-- Add service Type Modal -->
<div class="modal fade" id="addserviceTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addserviceTypeForm">
                    <div class="mb-3">
                        <label class="form-label">Service Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                    <label>Description</label>
                                           <input type="text" class="form-control" name="description" required>

                </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveserviceTypeBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit service Type Modal -->
<div class="modal fade" id="editserviceTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editserviceTypeForm">
                    <input type="hidden" name="service_id">
                    <div class="mb-3">
                        <label class="form-label">Service Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                     <div class="mb-3">
                    <label class="form-label">Service description</label>
                <input type="text" class="form-control" name="description">

                </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="updateServiceTypeBtn">Update</button>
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
                url: "{{ route('services_update_status') }}",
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

        // Add service Type
        $('#saveserviceTypeBtn').click(function() {
            var form = $('#addserviceTypeForm')[0];

            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }

            var formData = $('#addserviceTypeForm').serialize();

            $.ajax({
                url: "{{ route('services_store') }}",
                type: 'POST',
                data: formData + "&_token={{ csrf_token() }}",
                success: function(response) {
                    if (response.success) {
                        $('#addserviceTypeModal').modal('hide');
                        $.toast({
                            heading: 'Success',
                            text: 'service Type added successfully',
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
                            text: 'Error adding service type',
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
                        text: 'Error adding service type',
                        position: 'top-right',
                        bgColor: '#e74c3c', // Error red color
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });

        // Edit service Type
        $('.edit-service').click(function() {
            var id = $(this).data('id');
            var name = $(this).data('name');
            var description = $(this).data('description');

            $('#editserviceTypeForm input[name="service_id"]').val(id);
            $('#editserviceTypeForm input[name="name"]').val(name);
            $('#editserviceTypeForm input[name="description"]').val(description);
           // $('#editserviceTypeForm select[name="mode"]').val(mode);
            $('#editserviceTypeModal').modal('show');
        });

        // Update service Type
        $('#updateServiceTypeBtn').click(function() {
            var form = $('#editserviceTypeForm')[0];

            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }

            var formData = $('#editserviceTypeForm').serialize();

            $.ajax({
                url: "{{ route('services_update') }}",
                type: 'POST',
                data: formData + "&_token={{ csrf_token() }}",
                success: function(response) {
                    if (response.success) {

                        $('#editserviceTypeModal').modal('hide');

                        $.toast({
                            heading: 'Success',
                            text: response.message ?? 'Service Type updated successfully',
                            position: 'top-right',
                            bgColor: '#2ecc71',
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });

                        location.reload();

                    } else {

                        $.toast({
                            heading: 'Warning',
                            text: response.message ?? 'Something went wrong',
                            position: 'top-right',
                            bgColor: '#f39c12', // orange for duplicate
                            textColor: 'white',
                            hideAfter: 3000,
                            stack: 6
                        });
                    }
                },
                error: function() {
                    $.toast({
                        heading: 'Error',
                        text: 'Error updating service type',
                        position: 'top-right',
                        bgColor: '#e74c3c', // Error red color
                        textColor: 'white',
                        hideAfter: 3000,
                        stack: 6
                    });
                }
            });
        });

        // Delete service Type
        $('.delete-service').click(function() {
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
                        url: "{{ route('services_delete') }}",
                        type: 'POST',
                        data: {
                            id: id,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    'Service Type has been deleted.',
                                    'success'
                                ).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Error deleting service type.',
                                    'error'
                                );
                            }
                        },
                        error: function() {
                            Swal.fire(
                                'Error!',
                                'Error deleting service type.',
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