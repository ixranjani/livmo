@extends('layouts.app')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.step-section {
    display: none;
}

.step-section.active {
    display: block;
}

.wizard-steps {
    display: flex;
    justify-content: space-between;
    margin-bottom: 30px;
}

.wizard-steps .step {
    flex: 1;
    text-align: center;
    position: relative;
}

.wizard-steps .step::before {
    content: "";
    position: absolute;
    top: 12px;
    left: -50%;
    width: 100%;
    height: 2px;
    background: #dee2e6;
    z-index: -1;
}

.wizard-steps .step:first-child::before {
    display: none;
}

.wizard-steps .circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #dee2e6;
    margin: auto;
    line-height: 30px;
    color: white;
    font-weight: bold;
}

.wizard-steps .active .circle {
    background: #0d6efd;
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
<h5 class="mb-0">Add Provider</h5>
</div>

<div class="card-body">

<form method="POST" id="ProviderForm" action="{{ route('provider_store') }}" enctype="multipart/form-data">
@csrf

<!-- Step Indicators -->
<div class="wizard-steps">
    <div class="step active" id="indicator1">
        <div class="circle">1</div>
        <small>Basic Details</small>
    </div>
    <div class="step" id="indicator2">
        <div class="circle">2</div>
        <small>Clinic</small>
    </div>
    <div class="step" id="indicator3">
        <div class="circle">3</div>
        <small>Branches</small>
    </div>
    <div class="step" id="indicator4">
        <div class="circle">4</div>
        <small>Services</small>
    </div>
    <div class="step" id="indicator5">
        <div class="circle">5</div>
        <small>Verify</small>
    </div>
</div>
<!-- STEP 1 -->
<div class="step-section active" id="step1">
<h6>Step 1 – Basic Details</h6>

<div class="row g-3">

    <div class="col-md-6">
        <label>Provider Name</label>
        <input type="text" name="provider_name" id="provider_name" class="form-control">
    </div>

    <div class="col-md-6">
        <label>Phone Number</label>
        <input type="text" name="phone_number" class="form-control">
    </div>

    <div class="col-md-6">
        <label>Email</label>
        <input type="email" name="email" class="form-control" >
    </div>
<!-- 
    <div class="col-md-6">
        <label>Password</label>
        <div class="input-group">
            <input type="text" name="password" id="passwordField" class="form-control">
            <button type="button" class="btn btn-outline-secondary" onclick="generatePassword()">
                Auto Generate
            </button>
        </div>
    </div> -->

    <div class="col-md-6">
        <label>Gender</label>
        <select name="gender" class="form-select select2">
            <option value="">Select</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
        </select>
    </div>

    <div class="col-md-6">
        <label>Qualification</label>
        <input type="text" name="qualification" class="form-control">
    </div>

    <div class="col-md-6">
        <label>Experience (Years)</label>
        <input type="number" name="experience_years" class="form-control" min="0">
    </div>

    <div class="col-md-6">
        <label>Profile Image</label>
        <input type="file" name="profile_image" class="form-control">
    </div>

    <div class="col-md-6">
        <label>Account Status</label>
        <select name="account_status" class="form-select select2">
            <option value="1" selected>Active</option>
            <option value="0">Inactive</option>
        </select>
    </div>

</div>

<div class="text-end mt-4">
    <button type="button" class="btn btn-primary" onclick="nextStep(2)">

        Next
    </button>

</div>
</div>
<!-- STEP 2 -->
<div class="step-section" id="step2">
<h6>Step 2 – Clinic Details</h6>
<div class="row g-3">

<div class="col-md-6">
<label>Clinic Name</label>
<input type="text" id="clinic_name" name="clinic_name" class="form-control" required>
</div>

<div class="col-md-6">
<label>Clinic Contact Number</label>
<input type="text" id="clinic_contact_number" name="clinic_contact_number" class="form-control" required>
</div>

<div class="col-md-6">
<label>Clinic Email</label>
<input type="email" id="clinic_email" name="clinic_email" class="form-control" >
</div>

<div class="col-md-12">
<label>Address</label>
<textarea name="address" id="address" class="form-control" ></textarea>
</div>

<div class="col-md-4">
    <label>City</label>
    <select class="form-select select2" id="clinic_city_id" name="city_id">
        <option value="">Choose City</option>
        @foreach($cities as $city)
        <option value="{{ $city->city_code }}">{{ $city->city_name }}</option>
        @endforeach
    </select>
</div>

<div class="col-md-4">
<label>State</label>
<!-- <input type="text" name="state" class="form-control" required> -->
    <select class="form-select select2" id="state_id" name="state_id">
        <option value="">Choose State</option>
        @foreach($states as $state)
        <option value="{{ $state->state_code }}">{{ $state->state_name }}</option>
        @endforeach
    </select>
</div>

<div class="col-md-4">
<label>Pincode</label>
<input type="text" name="pincode" class="form-control" required>
</div>

<!-- Google Map Picker -->
<div class="col-md-6">
<label>Latitude</label>
<input type="text" name="latitude" id="latitude" class="form-control" readonly>
</div>

<div class="col-md-6">
<label>Longitude</label>
<input type="text" name="longitude" id="longitude" class="form-control" readonly>
</div>

<div class="col-md-12">
<label>Google Map Location</label>
<div id="map" style="height:300px;"></div>
</div>

<!-- Working Days -->
<div class="col-md-12">
<label>Working Days</label>
<select name="working_days[]" class="form-select workingdays-multi select2" multiple required>
<option value="Mon">Monday</option>
<option value="Tue">Tuesday</option>
<option value="Wed">Wednesday</option>
<option value="Thu">Thursday</option>
<option value="Fri">Friday</option>
<option value="Sat">Saturday</option>
<option value="Sun">Sunday</option>
</select>
</div>

<div class="col-md-6">
<label>Opening Time</label>
<input type="time" name="opening_time" class="form-control">
</div>

<div class="col-md-6">
<label>Closing Time</label>
<input type="time" name="closing_time" class="form-control">
</div>

</div>

<div class="text-end mt-4">
<button type="button" class="btn btn-secondary" onclick="nextStep(1)">Back</button>
<button type="button" class="btn btn-primary" onclick="nextStep(3)">Next</button>
</div>
</div>
<!-- STEP 3 -->
<div class="step-section" id="step3">
<h6>Step 3 – Branch Details</h6>

<div id="branchContainer"></div>

<button type="button" class="btn btn-outline-secondary btn-sm mb-3" onclick="addBranch()">+ Add Branch</button>

<div class="text-end">
<button type="button" class="btn btn-secondary" onclick="nextStep(2)">Back</button>
<button type="button" class="btn btn-primary" onclick="nextStep(4)">Next</button>
</div>
</div>

<!-- STEP 4 -->
<div class="step-section" id="step4">
    <h6>Step 4 – Services Offered</h6>

    <div class="row g-3">

        <!-- Multi Select Services -->
        <div class="col-md-6">
            <label class="form-label">Services</label>
            <select name="services[]" class="form-select service-multi-select" multiple required>
                @foreach($services as $service)
                    <option value="{{ $service->id }}">
                        {{ $service->service_name }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple</small>
        </div>

        <!-- Service Mode Radio -->
        <div class="col-md-6">
            <label class="form-label d-block">Service Mode</label>

            @foreach($serviceModes as $mode)
                <div class="form-check">
                    <input class="form-check-input"
                           type="radio"
                           name="service_mode"
                           value="{{ $mode->id }}"
                           id="mode_{{ $mode->id }}"
                           required>
                    <label class="form-check-label" for="mode_{{ $mode->id }}">
                        {{ $mode->name }}
                    </label>
                </div>
            @endforeach

        </div>

    </div>

    <div class="text-end mt-4">
        <button type="button" class="btn btn-secondary" onclick="nextStep(3)">Back</button>
        <button type="button" class="btn btn-primary" onclick="nextStep(5)">Next</button>
    </div>
</div>

<!-- STEP 5 -->
<div class="step-section" id="step5">
<h6>Step 5 – Verification</h6>

<div class="row g-3">

<div class="col-md-6">
<label>Verification Status</label>
<select name="verification_status" class="form-select select2">
<option value="Pending">Pending</option>
<option value="Approved">Approved</option>
<option value="Rejected">Rejected</option>
</select>
</div>
<!-- 
<div class="col-md-6">
<label>Account Status</label>
<select name="account_status" class="form-select">
<option value="Active">Active</option>
<option value="Blocked">Blocked</option>
</select>
</div> -->

<div class="col-md-12">
<label>Admin Notes</label>
<textarea name="admin_notes" class="form-control"></textarea>
</div>

</div>

<div class="text-end mt-4">
<button type="button" class="btn btn-secondary" onclick="nextStep(4)">Back</button>
<button type="submit" class="btn btn-success">Submit Provider</button>
</div>
</div>

</form>

</div>
</div>
</div>
@endsection
@push('scripts')

<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAP_KEY"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- 2️⃣ Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/additional-methods.min.js"></script>

<script>
let currentStep = 1;
const totalSteps = 5;


function showStep(step) {

    document.querySelectorAll('.step-section').forEach(s => {
        s.classList.remove('active');
    });

    document.querySelectorAll('.wizard-steps .step').forEach(s => {
        s.classList.remove('active');
    });

    document.getElementById('step' + step).classList.add('active');
    document.getElementById('indicator' + step).classList.add('active');

    currentStep = step;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function nextStep(step) {

    let currentSection = $('#step' + currentStep);

    let valid = true;

    currentSection.find('input, select, textarea').each(function() {
        if (!$('#ProviderForm').validate().element(this)) {
            valid = false;
        }
    });

    if (!valid) {
        return false;
    }

    if(step >= 1 && step <= totalSteps) {
        showStep(step);
    }
}
$(document).ready(function() {

    $('.select2').select2({
        width: '100%'
    });

    $('.service-multi-select').select2({
        placeholder: "Select Services",
        width: '100%'
    }); 
    $('.workingdays-multi').select2({
        placeholder: "Select Working days",
        width: '100%'
    });
   $('#ProviderForm').validate({
    ignore: [],
    rules: {
        provider_name: {
            required: true,
            minlength: 3
        },
        phone_number: {
            required: true,
            digits: true,
            minlength: 10,
            maxlength: 15
        },
        email: {
            required: true,
            email: true
        },
        gender: {
            required: true
        },
        qualification: {
            required: true
        },
        experience_years: {
            required: true,
            digits: true,
            min: 0
        },
        profile_image: {
        required: true,          // remove if optional
        extension: "jpg|jpeg|png|webp",
        filesize: 2048           // 2MB (in KB)
        },
     // Step 2 – Clinic
        clinic_name: {
            required: true,
            minlength: 3
        },
        clinic_contact_number: {
            required: true,
            digits: true,
            minlength: 10,
            maxlength: 15
        },
        clinic_email: {
            required: true,
            email: true
        },
        address: {
            required: true
        },
        city_id: {
            required: true
        },
        state_id: {
            required: true
        },
        pincode: {
            required: true,
            digits: true,
            minlength: 6,
            maxlength: 6
        },
        opening_time:{
            required: true
        },
        closing_time:{
            required:true
        },
         // Branch fields using pattern matching
        "branches[][branch_name]": {
            required: true,
            minlength: 2
        },
        "branches[][contact_number]": {
            required: true,
            digits: true,
            minlength: 7,
            maxlength: 15
        },
        "branches[][address]": {
            required: true
        },
        "branches[][latitude]": {
            required: true,
            number: true
        },
        "branches[][longitude]": {
            required: true,
            number: true
        },
          // Step 4 – Services
        "services[]": {
            required: true
        },
        service_mode: {
            required: true
        },

        // Step 5 – Verification
        verification_status: {
            required: true
        }

    },
    messages: {
        provider_name: {
            required: "Please enter Provider name",
            minlength: "Name must be at least 3 characters long",
            validName: "Please enter valid name (only letters and single spaces between words)"
        },
         phone_number: {
            required: "Please enter phone number",
            digits: "Only numbers allowed",
            minlength: "Minimum 10 digits required"
        },
        email: {
            required: "Please enter email",
            email: "Enter valid email"
        },
        gender: {
            required: "Please enter gender"
        },
        qualification: {
            required: "Please enter qualification"
        },
        experience_years: {
            required: "Please enter experience_years"
        },
        profile_image: {
            required: "Please upload profile image",
            extension: "Only JPG, JPEG, PNG, WEBP files allowed",
            filesize: "File size must be less than 2MB"
        },
         clinic_name: "Please enter clinic name",
        clinic_contact_number: "Please enter clinic contact number",
        clinic_email: "Please enter valid clinic email",
        address: "Please enter address",
        city_id: "Please select city",
        state_id: "Please select state",
        pincode: "Enter valid 6-digit pincode",
        opening_time: "Select valid opening time",
        closing_time: "Select valid closing time",
        "branches[][branch_name]": {
            required: "Please enter branch name",
            minlength: "Branch name must be at least 2 characters"
        },
        "branches[][contact_number]": {
            required: "Please enter contact number",
            digits: "Only numbers allowed",
            minlength: "Minimum 7 digits",
            maxlength: "Maximum 15 digits"
        },
        "branches[][address]": {
            required: "Please enter address"
        },
        "branches[][latitude]": {
            required: "Please enter latitude",
            number: "Invalid latitude"
        },
        "branches[][longitude]": {
            required: "Please enter longitude",
            number: "Invalid longitude"
        },
        "services[]": "Please select at least one service",
        service_mode: "Please select service mode",
        verification_status: "Please select verification status"

    },
  errorClass: "is-invalid",
    validClass: "is-valid",
    errorElement: "div",
    errorPlacement: function(error, element) {
        error.addClass("invalid-feedback");
        if (element.hasClass('select2')) {
            element.next('.select2-container').after(error);
        } else {
            element.closest('.col-md-6, .col-md-12, .col-md-4').append(error);
        }
    }
});
$.validator.addMethod("validName", function(value, element) {
    return this.optional(element) || /^[A-Za-z]+(?:\s[A-Za-z]+)*$/.test(value);
}, "Please enter a valid name");
$.validator.addMethod('filesize', function (value, element, param) {
    if (element.files.length === 0) {
        return true;
    }
    return element.files[0].size <= param * 1024;
}, 'File size must be less than {0} KB');
$('.select2').on('change', function() {
    $(this).valid();
});
});

function addBranch() {

    let branchContainer = document.getElementById('branchContainer');
    let branchCount = document.querySelectorAll('.branch-card').length + 1;

    let branchHTML = `
    <div class="card mb-3 branch-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Branch ${branchCount}</strong>
            <button type="button" class="btn btn-sm btn-danger" onclick="removeBranch(this)">
                Remove
            </button>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-6">
                    <label>Branch Name</label>
                    <input type="text" name="branches[${branchCount}][branch_name]" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>Contact Number</label>
                    <input type="text" name="branches[${branchCount}][contact_number]" class="form-control">
                </div>

                <div class="col-md-12">
                    <label>Address</label>
                    <textarea name="branches[${branchCount}][address]" class="form-control"></textarea>
                </div>

                <div class="col-md-6">
                    <label>Opening Time</label>
                    <input type="time" name="branches[${branchCount}][opening_time]" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>Closing Time</label>
                    <input type="time" name="branches[${branchCount}][closing_time]" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>Latitude</label>
                    <input type="text" name="branches[${branchCount}][latitude]" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>Longitude</label>
                    <input type="text" name="branches[${branchCount}][longitude]" class="form-control">
                </div>

            </div>
        </div>
    </div>
    `;

    branchContainer.insertAdjacentHTML('beforeend', branchHTML);
}

function removeBranch(button) {

    let branchCards = document.querySelectorAll('.branch-card');

    if (branchCards.length === 1) {
        alert("At least one branch is required.");
        return;
    }

    button.closest('.branch-card').remove();

    reNumberBranches();
}

function reNumberBranches() {

    let branches = document.querySelectorAll('.branch-card');

    branches.forEach((branch, index) => {

        let number = index + 1;

        branch.querySelector('.card-header strong').innerText = "Branch " + number;

        branch.querySelectorAll('input, textarea').forEach(input => {
            input.name = input.name.replace(/branches\[\d+\]/, `branches[${number}]`);
        });
    });
}

// 👇 THIS MAKES ONE BRANCH OPEN BY DEFAULT
document.addEventListener("DOMContentLoaded", function () {
    addBranch();
});

function initMap() {
    var defaultLocation = { lat: 9.9252, lng: 78.1198 }; // Madurai default

    var map = new google.maps.Map(document.getElementById("map"), {
        zoom: 12,
        center: defaultLocation,
    });

    var marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        draggable: true
    });

    document.getElementById("latitude").value = defaultLocation.lat;
    document.getElementById("longitude").value = defaultLocation.lng;

    marker.addListener("dragend", function(event) {
        document.getElementById("latitude").value = event.latLng.lat();
        document.getElementById("longitude").value = event.latLng.lng();
    });
}

window.onload = initMap;

</script>
@endpush

