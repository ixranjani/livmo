@extends('layouts.app')

@section('content')
<style>
    .error-border {
        border: 1px solid #dc3545 !important;
    }

    .error {
        color: #dc3545;
        font-size: 80%;
        margin-top: 0.25rem;
        display: block;
    }

    .checkbox-group {
        position: relative;
        padding-bottom: 20px;
    }

    .checkbox-group .error {
        position: absolute;
        bottom: 0;
        left: 0;
    }

    .form-check {
        transition: none;
        transform: none !important;
    }

    .d-flex.flex-column.gap-2 {
        position: relative;
    }
</style>
<div class="container-fluid">
     <!-- BreadCrumbs -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div class="my-auto">
            <h5 class="page-title fs-21 mb-1">{{$page_title}}</h5>
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="javascript:void(0);">{{$page_main_title}}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{$page_title}}</li>
                </ol>
            </nav>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Edit Visibility Program</h5>
        </div>

        <div class="card-body">
            
            <form method="POST" id="visibilityeditForm" action="{{ route('visibility_update', $visibility->id) }}"  enctype="multipart/form-data">

                @csrf
                 @method('PUT')
                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Program Name</label>
                       <input type="text" name="program_name" value="{{ $visibility->program_name }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Provider Name</label>
                        <select name="provider_id" id="provider_id" class="form-control select2">
                            <option value="">Select Provider</option>
                            @foreach($provider as $row)
                            <option value="{{ $row->id }}"
                                {{ $visibility->provider_id == $row->id ? 'selected' : '' }}>
                                {{ $row->provider_name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Type</label>
                        <select name="type" id="type" class="form-select select2">
                            <option value="">Select Type</option>
                            <option value="Image" {{ $visibility->upload_type == 'Image' ? 'selected' : '' }}>Image</option>
                            <option value="Video" {{ $visibility->upload_type == 'Video' ? 'selected' : '' }}>Video</option>
                        </select>
                    </div>
                     <!-- <div class="col-md-6">
                        <label class="form-label">Image/Video</label>
                        <input type="file" name="uploadfile" class="form-control">
                    </div> -->
                    <div class="col-md-6">
    <label class="form-label">Upload New Image/Video</label>
    <input type="file" name="uploadfile" class="form-control">
</div>

@if($visibility->uploadfile)
<div class="col-md-6 mt-3">
    <label class="form-label">Current File</label>
    <div>

        @php
            $ext = pathinfo($visibility->uploadfile, PATHINFO_EXTENSION);
              $fileUrl = url('public/' . $visibility->uploadfile);
        @endphp

        {{-- If Video --}}
        @if(in_array(strtolower($ext), ['mp4','mov','avi']))
            <!-- <video width="250" controls class="rounded border">
                <source src="{{ url('public/'.$visibility->uploadfile) }}">
                Your browser does not support video.
            </video> -->

            <div class="mt-2">
                <button type="button" class="btn btn-sm btn-primary preview-file"
                                    data-file="{{ $fileUrl }}">
                                    View File
                                </button>
            </div>

        {{-- If Image --}}
        @else
         $fileUrl = url('public/' . $visibility->uploadfile);
            <!-- <img src="{{ url('public/'.$visibility->uploadfile) }}"
                 width="200"
                 class="img-thumbnail rounded"> -->

            <div class="mt-2">
                
                <button type="button" class="btn btn-sm btn-primary preview-file"
                                    data-file="{{ $fileUrl }}">
                                    View File
                                </button>
                <!-- <a href="{{ url('public/'.$visibility->uploadfile) }}"
                   target="_blank"
                   class="btn btn-sm btn-primary">
                   View Full Image
                </a> -->
            </div>
        @endif

    </div>
</div>
@endif


                    <div class="col-md-6">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date"
                                value="{{ $visibility->from_date }}"
                                class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">From Time</label>
                           
                        <input type="time" name="from_time"
                            value="{{ $visibility->from_time }}"
                            class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date"
                                value="{{ $visibility->to_date }}"
                                class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">To Time</label>
                                                
                        <input type="time" name="to_time"
                            value="{{ $visibility->to_time }}"
                            class="form-control">
                        </div>

                    <div class="col-md-6">
                        <label class="form-label">Cost</label>
                       <input type="number" name="cost" value="{{ $visibility->cost }}" step="0.01" class="form-control">
                    </div>

                </div>

                <div class="text-end mt-4">
                    <button type="reset" class="btn btn-secondary">Clear</button>
                    <button type="submit" class="btn btn-success">Submit</button>
                </div>

            </form>
        </div>
    </div>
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
$('#provider_id,#type').select2();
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
 $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
});
$.validator.addMethod("fileSizeCheck", function(value, element) {

    if (element.files.length === 0) {
        return true;
    }

    var file = element.files[0];
    var extension = file.name.split('.').pop().toLowerCase();
    var size = file.size; // in bytes

    var imageExtensions = ['jpg', 'jpeg', 'png'];
    var videoExtensions = ['mp4', 'mov', 'avi'];

    if (imageExtensions.includes(extension)) {
        return size <= 1 * 1024 * 1024; // 1MB
    }

    if (videoExtensions.includes(extension)) {
        return size <= 10 * 1024 * 1024; // 10MB
    }

    return false;

}, "Invalid file size");
$("#visibilityeditForm").validate({
    rules: {
        provider_id: {
            required: true
        },
        program_name: {
            required: true,
            minlength: 3
        },
        type:{
            required:true
        },
        cost: {
            required: true,
            number: true,
            min: 1
        },
        from_date: {
            required: true,
            date: true
        },
        to_date: {
            required: true,
            date: true
        },
         from_time: {
            required: true
        },
        to_time: {
            required: true
        },
        uploadfile: {
            required: false,
            extension: "jpg|jpeg|png|mp4|mov|avi"
        }
    },
    messages: {
        provider_id: {
            required: "Please select provider"
        },

        program_name: {
            required: "Please enter program name",
            minlength: "Program name must be at least 3 characters"
        },
        type: {
            required: "Please select type"
        },
        cost: {
            required: "Please enter cost",
            number: "Cost must be a number",
            min: "Cost must be greater than 0"
        },
        from_date: {
            required: "Please select from date"
        },
        to_date: {
            required: "Please select to date"
        },
        from_time: {
            required: "Please select from time"
        },
        to_time: {
            required: "Please select to time"
        },
        uploadfile: {
           // required: "Please upload image or video",
            extension: "Only jpg, jpeg, png, mp4, mov, avi allowed",
            fileSizeCheck: "Image must be below 1MB and Video must be below 10MB"
        }
    },
    errorElement: 'span',
    errorClass: 'error',
    errorPlacement: function(error, element) {

    if (element.hasClass("select2-hidden-accessible")) {
        error.insertAfter(element.next('.select2'));
    } else {
        error.insertAfter(element);
    }

    },
    highlight: function(element) {
        $(element).addClass('error-border');
    },
    unhighlight: function(element) {
        $(element).removeClass('error-border');
    },

    submitHandler: function(form) {

        var formData = new FormData(form);

        $.ajax({
            url: $(form).attr('action'),   // ✅ gets correct URL with ID
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {

                if (response.success) {
                    $("#add_modal").modal('hide');

                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        timer: 3000
                    }).then(() => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong'
                });
            }
        });

        return false;
    }
});

</script>
@endpush