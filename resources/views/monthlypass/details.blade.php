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

        <form id="updateMonthlyPassForm" >
            @csrf
            <input type="hidden" name="id" value="{{ $monthlyPass->id }}">

            <div class="modal-header">
                <h5 class="modal-title">Edit Monthly Pass</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    {{-- RFID --}}
                    <div class="col-md-6">
                        <label class="form-label">RFID UID</label>
                        <input type="text"
                               name="rfid_uid"
                               id="rfid_uid"
                               class="form-control"
                               value="{{ $monthlyPass->rfid_uid }}">
                        <span class="invalid-feedback" id="error-rfid_uid">
                        <strong></strong>
                    </span>
                    </div>
                   

                    {{-- Vehicle --}}
                    <div class="col-md-6">
                        <label class="form-label">Vehicle number</label>
                        <select name="vehicle_id" class="form-select">
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}"
                                    {{ $vehicle->id == $monthlyPass->vehicle_id ? 'selected' : '' }}>
                                    {{ $vehicle->vehicle_no }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Vehicle Name --}}
                    <div class="col-md-6">
                        <label class="form-label">Vehicle Name</label>
                        <input type="text"
                               name="vehiclename"
                                id="vehiclename"
                               class="form-control"
                               value="{{ $monthlyPass->vehicle->name ?? 'N/A' }}" readonly>
                    </div>
                    {{-- Valid From --}}
                    <div class="col-md-6">
                        <label class="form-label">Valid From</label>
                        <input type="date"
                               name="valid_from"
                               class="form-control"
                               value="{{ $monthlyPass->valid_from }}" >
                    </div>

                    {{-- Valid To --}}
                    <div class="col-md-6">
                        <label class="form-label">Valid To</label>
                        <input type="date"
                               name="valid_to"
                               class="form-control"
                               value="{{ $monthlyPass->valid_to }}">
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="0" {{ $monthlyPass->status == 0 ? 'selected' : '' }}>Inactive</option>
                            <option value="1" {{ $monthlyPass->status == 1 ? 'selected' : '' }}>Active</option>
                        </select>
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
