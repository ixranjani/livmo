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


    <!-- row -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header justify-content-between bg-primary">
                    <div class="card-title text-white">
                        Admin Visibility Master
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap w-100 dataTable">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Program Name</th>
                                    <th>Provider</th>
                                    <th>From Date & Time</th>
                                    <th>To Date & Time</th>
                                    <th>Cost</th>
                                    <th>Upload File</th>
                                    <th>Status</th>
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
<div class="modal fade" id="filePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">File Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body text-center" id="filePreviewBody">
                <!-- File will load here -->
            </div>

        </div>
    </div>
</div>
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
   $(document).on('click', '.preview-file', function () {

    let fileUrl = $(this).data('file');
    let extension = fileUrl.split('.').pop().toLowerCase();
    let previewHtml = '';

    // Images
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension)) {

        previewHtml = `
            <img src="${fileUrl}" class="img-fluid rounded">
        `;
    }

    // PDF + Video in iframe
    else if (['pdf', 'mp4', 'webm', 'ogg'].includes(extension)) {

        previewHtml = `
            <iframe src="${fileUrl}" width="100%" height="600px" frameborder="0" allowfullscreen>
            </iframe>
        `;
    }

    else {
        previewHtml = `
            <div class="text-danger text-center">
                Preview not supported.
            </div>
        `;
    }

    $('#filePreviewBody').html(previewHtml);
    $('#filePreviewModal').modal('show');
});

        var table = $(".dataTable").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('visibility_table') }}",
                type: 'GET',
                error: function(xhr, error, thrown) {
                    console.log('Ajax error:', error);
                }
            },
            columns: [
               { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'program_name', name: 'program_name' },
                { data: 'provider_name', name: 'provider_name' },
                { data: 'from_datetime', name: 'from_datetime' },
                { data: 'to_datetime', name: 'to_datetime' },
                { data: 'cost', name: 'cost' },
                { data: 'uploadfile', name: 'uploadfile', orderable: false, searchable: false },
                { data: 'status', name: 'status' },
                { data: 'created_date', name: 'created_at' },
                { data: 'actions', orderable: false, searchable: false }
            ],
            pageLength: 50,
            order: [
                [0, 'asc']
            ],
            responsive: true,
            stateSave: true
        });
    

    $(document).on('click', '.delete-visibility', function () {

    var id = $(this).data('id');

    Swal.fire({
        title: 'Are you sure?',
        text: "This action will permanently delete the visibility!",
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
                html: 'Please wait while we delete the visibility',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: "{{ route('visibility_delete') }}",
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
                            'Visibility has been deleted.',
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
                        'Could not delete the visibility. Please try again later.',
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
                url: "{{ route('visibility_update_status') }}",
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