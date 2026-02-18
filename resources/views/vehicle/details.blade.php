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
<div class="modal-dialog modal-xl">
    <div class="modal-content">

        <form id="updateVehicleForm">
            @csrf
            <input type="hidden" name="id" value="{{ $vehicle->id }}">

            <div class="modal-header">
                <h5 class="modal-title">Edit Vehicle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    {{-- Vehicle No --}}
                    <div class="col-md-6">
                        <label class="form-label">Vehicle No</label>
                        <input type="text"
                               name="vehicle_no"
                               class="form-control"
                               value="{{ $vehicle->vehicle_no }}">
                    </div>

                    {{-- Vehicle Type --}}
                    <div class="col-md-6">
                        <label class="form-label">Vehicle Type</label>
                        <select name="vehicle_type_id" class="form-select">
                            @foreach($vehicleTypes as $type)
                                <option value="{{ $type->id }}"
                                    {{ $vehicle->vehicle_type_id == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Driver Name --}}
                    <div class="col-md-6">
                        <label class="form-label">Driver Name</label>
                        <input type="text"
                               name="driver_name"
                               class="form-control"
                               value="{{  $vehicle->name ?? '' }}">
                    </div>

                    {{-- Mobile Number --}}
                    <div class="col-md-6">
                        <label class="form-label">Mobile Number</label>
                        <input type="text"
                               name="mobile_number"
                               class="form-control"
                               value="{{ $vehicle->mobileno ?? '' }}">
                    </div>

                </div>
            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="submit"
                        class="btn btn-primary">
                    Update
                </button>
            </div>

        </form>

    </div>
</div>
