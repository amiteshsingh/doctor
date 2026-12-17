@extends('doctor.layouts.app')
@section('content')
<style>
.setup-wrap { max-width:860px; margin:30px auto; padding:24px 16px 16px; }
.setup-progress { display:flex; align-items:center; justify-content:center; margin-bottom:32px; margin-top:10px; gap:0; overflow:visible; padding-top:10px; }
.step-item { display:flex; flex-direction:column; align-items:center; position:relative; flex:1; min-width:0; }
.step-item:not(:last-child)::after {
    content:''; position:absolute; top:18px; left:60%; width:80%; height:3px;
    background:#e2e8f0; z-index:0; transition:background .4s;
}
.step-item.done:not(:last-child)::after { background:#00b074; }
.step-circle {
    width:36px; height:36px; border-radius:50%; border:3px solid #e2e8f0;
    background:#fff; display:flex; align-items:center; justify-content:center;
    font-size:13px; font-weight:700; color:#aaa; z-index:1;
    transition:all .3s;
}
.step-item.active .step-circle { border-color:#0a6ebd; background:#0a6ebd; color:#fff; }
.step-item.done .step-circle { border-color:#00b074; background:#00b074; color:#fff; }
.step-label { font-size:11px; color:#aaa; margin-top:6px; font-weight:600; text-align:center; }
.step-item.active .step-label { color:#0a6ebd; }
.step-item.done .step-label { color:#00b074; }

.setup-card { background:#fff; border-radius:18px; box-shadow:0 4px 24px rgba(0,0,0,.08); overflow:hidden; }
.setup-card-head {
    background:linear-gradient(135deg,#0a6ebd,#00b074);
    padding:20px 28px; color:#fff;
}
.setup-card-head h4 { margin:0; font-size:18px; font-weight:800; }
.setup-card-head p { margin:4px 0 0; font-size:13px; opacity:.85; }
.setup-body { padding:28px; }

.sec-head { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:700; color:#1a1a2e; border-bottom:2px solid #f0f4ff; padding-bottom:10px; margin-bottom:20px; }
.sec-icon { width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:14px; color:#fff; }
.si-blue { background:linear-gradient(135deg,#0a6ebd,#4da6ff); }
.si-green { background:linear-gradient(135deg,#00b074,#4cffb0); }
.si-purple { background:linear-gradient(135deg,#7c3aed,#a78bfa); }
.si-orange { background:linear-gradient(135deg,#f59e0b,#fcd34d); }

.f-label { font-size:12px; font-weight:700; color:#666; margin-bottom:5px; display:block; }
.f-control {
    width:100%; border:1.5px solid #e2e8f0; border-radius:8px;
    padding:9px 13px; font-size:13.5px; background:#fafbff;
    transition:border-color .25s, box-shadow .25s;
}
.f-control:focus { border-color:#0a6ebd; box-shadow:0 0 0 3px rgba(10,110,189,.1); outline:none; background:#fff; }
select.f-control { appearance:auto; }
textarea.f-control { resize:vertical; min-height:80px; }

.avatar-preview { width:80px; height:80px; border-radius:50%; object-fit:cover; border:3px solid #0a6ebd; box-shadow:0 4px 12px rgba(10,110,189,.2); }

.spec-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:10px; }
.spec-item { display:flex; align-items:center; gap:8px; background:#f8fbff; border:1.5px solid #e2e8f0; border-radius:8px; padding:9px 12px; cursor:pointer; transition:border-color .2s,background .2s; }
.spec-item:hover { border-color:#0a6ebd; background:#f0f7ff; }
.spec-item input[type=checkbox] { width:16px; height:16px; accent-color:#0a6ebd; cursor:pointer; }
.spec-item label { margin:0; font-size:13px; cursor:pointer; color:#333; }
.spec-item.checked { border-color:#0a6ebd; background:#e8f3ff; }

.day-card { background:#f8fbff; border:1.5px solid #e2e8f0; border-radius:10px; padding:14px 16px; margin-bottom:12px; }
.day-label { font-size:13px; font-weight:700; color:#0a6ebd; margin-bottom:10px; }
.slot-row { display:flex; align-items:center; gap:10px; margin-bottom:8px; flex-wrap:wrap; }
.slot-row .f-control { flex:1; min-width:120px; }
.btn-slot-add { background:#00b074; color:#fff; border:none; border-radius:6px; width:30px; height:30px; font-size:16px; cursor:pointer; }
.btn-slot-rem { background:#ef4444; color:#fff; border:none; border-radius:6px; width:30px; height:30px; font-size:16px; cursor:pointer; }

.btn-next { background:linear-gradient(135deg,#0a6ebd,#00b074); color:#fff; border:none; border-radius:10px; padding:11px 32px; font-size:14px; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(10,110,189,.3); transition:opacity .2s,transform .2s; }
.btn-next:hover { opacity:.9; transform:translateY(-1px); }
.btn-next:disabled { opacity:.6; cursor:not-allowed; }
.btn-skip { background:#f0f4ff; color:#0a6ebd; border:1.5px solid #d0e4ff; border-radius:10px; padding:11px 24px; font-size:14px; font-weight:600; cursor:pointer; transition:background .2s; }
.btn-skip:hover { background:#dbeafe; }

.step-pane { display:none; }
.step-pane.active { display:block; animation:fadeUp .4s ease both; }
@keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }

.toast-msg { position:fixed; top:20px; right:20px; z-index:9999; padding:12px 20px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 4px 16px rgba(0,0,0,.15); display:none; }
.toast-success { background:#00b074; color:#fff; }
.toast-error { background:#ef4444; color:#fff; }
</style>

<div class="setup-wrap">

    {{-- Progress Bar --}}
    <div class="setup-progress">
        <div class="step-item active" id="prog-1">
            <div class="step-circle">1</div>
            <div class="step-label">Basic Info</div>
        </div>
        <div class="step-item" id="prog-2">
            <div class="step-circle">2</div>
            <div class="step-label">Specialization</div>
        </div>
        <div class="step-item" id="prog-3">
            <div class="step-circle">3</div>
            <div class="step-label">Location</div>
        </div>
        <div class="step-item" id="prog-4">
            <div class="step-circle">4</div>
            <div class="step-label">Clinic</div>
        </div>
        <div class="step-item" id="prog-5">
            <div class="step-circle"><i class="fa fa-check"></i></div>
            <div class="step-label">Done</div>
        </div>
    </div>

    <div class="setup-card">

        {{-- ══ STEP 1: Basic Info ══ --}}
        <div class="step-pane active" id="step-1">
            <div class="setup-card-head">
                <h4>🩺 Step 1 — Basic Information</h4>
                <p>Apni basic details fill karein</p>
            </div>
            <div class="setup-body">
                <form id="form-basic" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="doctor_id" id="doctor_id" value="{{ $doctor->id ?? '' }}">

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="f-label">Profile Picture</label>
                            <div>
                                <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="display:none" onchange="previewAvatar(this)">
                                @php
                                    $pic = isset($doctor->profile_pic) && $doctor->profile_pic
                                        ? asset('storage/upload/doctor/'.$doctor->profile_pic)
                                        : asset('admin/assets/img/user.jpg');
                                @endphp
                                <img id="avatarPreview" src="{{ $pic }}" class="avatar-preview"><br>
                                <button type="button" onclick="document.getElementById('profile_pic').click()" class="btn-skip mt-2" style="font-size:12px;padding:7px 16px;">
                                    <i class="fa fa-upload"></i> Upload Photo
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="f-control" name="name" value="{{ $doctor->name ?? auth()->user()->name }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="f-control" name="phone_no" value="{{ $doctor->phone_no ?? auth()->user()->phone_no }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Email</label>
                            <input type="email" class="f-control" name="email" value="{{ $doctor->email ?? auth()->user()->email }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Gender</label>
                            <select class="f-control" name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male" {{ ($doctor->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ ($doctor->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Status <span class="text-danger">*</span></label>
                            <select class="f-control" name="status" required>
                                <option value="1" {{ ($doctor->status ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ isset($doctor->status) && $doctor->status == 0 ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="submit" class="btn-next" id="btn-basic">
                            Next <i class="fa fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ══ STEP 2: Specialization ══ --}}
        <div class="step-pane" id="step-2">
            <div class="setup-card-head">
                <h4>🔬 Step 2 — Specialization</h4>
                <p>Apni specializations select karein</p>
            </div>
            <div class="setup-body">
                <form id="form-spec">
                    @csrf
                    <input type="hidden" name="doctor_id" id="spec_doctor_id" value="{{ $doctor->id ?? '' }}">
                    <div class="spec-grid">
                        @foreach($specializations as $spec)
                            @php $checked = in_array($spec->id, $selectedSpecs); @endphp
                            <div class="spec-item {{ $checked ? 'checked' : '' }}" onclick="toggleSpec(this)">
                                <input type="checkbox" name="specialization_ids[]" value="{{ $spec->id }}" {{ $checked ? 'checked' : '' }}>
                                <label>{{ $spec->name }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn-skip" onclick="goStep(1)"><i class="fa fa-arrow-left mr-1"></i> Back</button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn-skip" onclick="goStep(3)">Skip</button>
                            <button type="submit" class="btn-next">Next <i class="fa fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ══ STEP 3: Location & Education ══ --}}
        <div class="step-pane" id="step-3">
            <div class="setup-card-head">
                <h4>📍 Step 3 — Location & Education</h4>
                <p>Practice location aur education details</p>
            </div>
            <div class="setup-body">
                <form id="form-location">
                    @csrf
                    <input type="hidden" name="doctor_id" id="loc_doctor_id" value="{{ $doctor->id ?? '' }}">

                    <div class="sec-head"><div class="sec-icon si-blue"><i class="fa fa-map-marker"></i></div> Location</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Practice Name</label>
                            <input type="text" class="f-control" name="practice_name" value="{{ $location->practice_name ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Phone</label>
                            <input type="text" class="f-control" name="location_phone" value="{{ $location->phone ?? '' }}">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="f-label">Address</label>
                            <input type="text" class="f-control" name="address" value="{{ $location->address ?? '' }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="f-label">City</label>
                            <input type="text" class="f-control" name="city" value="{{ $location->city ?? '' }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="f-label">State</label>
                            <select name="state" class="f-control">
                                <option value="">-- Select State --</option>
                                @foreach($states as $state)
                                    <option value="{{ $state->state_name }}" {{ ($location->state ?? '') == $state->state_name ? 'selected' : '' }}>{{ $state->state_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="f-label">Pin Code</label>
                            <input type="number" class="f-control" name="zip_code" value="{{ $location->zip_code ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Experience (from year)</label>
                            <select name="experience" class="f-control">
                                <option value="">-- Select Year --</option>
                                @for($year = date('Y'); $year >= 1980; $year--)
                                    <option value="{{ $year }}" {{ ($doctor->experience ?? '') == $year ? 'selected' : '' }}>{{ $year }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Registration Number</label>
                            <input type="text" class="f-control" name="registration_no" value="{{ $doctor->registration_no ?? '' }}">
                        </div>
                    </div>

                    <div class="sec-head mt-2"><div class="sec-icon si-purple"><i class="fa fa-graduation-cap"></i></div> Education</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Degree Type</label>
                            <input type="text" class="f-control" name="degree_type" value="{{ $education->degree_type ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Institution Name</label>
                            <input type="text" class="f-control" name="institution_name" value="{{ $education->institution_name ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Graduation Year</label>
                            <input type="text" class="f-control" name="graduation_year" value="{{ $education->graduation_year ?? '' }}">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="f-label">Details</label>
                            <textarea class="f-control" name="education_details">{{ $education->details ?? '' }}</textarea>
                        </div>
                    </div>

                    <div class="sec-head mt-2"><div class="sec-icon si-orange"><i class="fa fa-language"></i></div> Languages</div>
                    <div class="spec-grid mb-4">
                        @foreach($languages as $lang)
                            @php $lc = in_array($lang->id, $selectedLangs); @endphp
                            <div class="spec-item {{ $lc ? 'checked' : '' }}" onclick="toggleSpec(this)">
                                <input type="checkbox" name="language_ids[]" value="{{ $lang->id }}" {{ $lc ? 'checked' : '' }}>
                                <label>{{ $lang->name }}</label>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between mt-3">
                        <button type="button" class="btn-skip" onclick="goStep(2)"><i class="fa fa-arrow-left mr-1"></i> Back</button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn-skip" onclick="goStep(4)">Skip</button>
                            <button type="submit" class="btn-next">Next <i class="fa fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ══ STEP 4: Clinic Setup ══ --}}
        <div class="step-pane" id="step-4">
            <div class="setup-card-head">
                <h4>🏥 Step 4 — Clinic / Time Slot Setup</h4>
                <p>Apni clinic details aur consultation timing set karein</p>
            </div>
            <div class="setup-body">
                <form id="form-clinic">
                    @csrf
                    <input type="hidden" name="doctor_id" id="clinic_doctor_id" value="{{ $doctor->id ?? '' }}">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Clinic / Hospital Name</label>
                            <input type="text" class="f-control" name="hospital_clinic_name" value="{{ $clinicMaster->hospital_clinic_name ?? '' }}" placeholder="e.g. City Health Clinic">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Consultation Fee (₹) <span class="text-danger">*</span></label>
                            <input type="number" class="f-control" name="consultation_fee" value="{{ $clinicMaster->consultation_fee ?? '' }}" placeholder="e.g. 300" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Start Time</label>
                            <input type="time" class="f-control" name="start_time" value="{{ $clinicMaster->start_time ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">End Time</label>
                            <input type="time" class="f-control" name="end_time_slot" value="{{ $clinicMaster->end_time_slot ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Slot Duration (minutes)</label>
                            <select class="f-control" name="duration_time_slot">
                                @foreach([5,10,15,20,30,45,60] as $d)
                                    <option value="{{ $d }}" {{ ($clinicMaster->duration_time_slot ?? 15) == $d ? 'selected' : '' }}>{{ $d }} min</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Max Bookings Per Day</label>
                            <input type="number" class="f-control" name="max_bookings" value="{{ $clinicMaster->max_bookings ?? 20 }}" min="1">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Booking Mode</label>
                            <select class="f-control" name="booking_mode">
                                <option value="ONLINE" {{ ($clinicMaster->booking_mode ?? 'ONLINE') == 'ONLINE' ? 'selected' : '' }}>Online Only</option>
                                <option value="OFFLINE" {{ ($clinicMaster->booking_mode ?? '') == 'OFFLINE' ? 'selected' : '' }}>Offline Only</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="f-label">Token Mode</label>
                            <select class="f-control" name="token_mode">
                                <option value="AUTOMATIC" {{ ($clinicMaster->token_mode ?? 'AUTOMATIC') == 'AUTOMATIC' ? 'selected' : '' }}>Automatic</option>
                                <option value="MANUAL" {{ ($clinicMaster->token_mode ?? '') == 'MANUAL' ? 'selected' : '' }}>Manual</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="f-label">Working Days</label>
                            @php
                                $savedDays = [];
                                if (!empty($clinicMaster->working_days)) {
                                    $savedDays = json_decode($clinicMaster->working_days, true) ?? [];
                                }
                                $allDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
                            @endphp
                            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                @foreach($allDays as $day)
                                    <label style="display:flex;align-items:center;gap:6px;background:#f8fbff;border:1.5px solid #e2e8f0;border-radius:8px;padding:7px 12px;cursor:pointer;font-size:13px;">
                                        <input type="checkbox" name="working_days[]" value="{{ $day }}" {{ in_array($day, $savedDays) ? 'checked' : '' }} style="accent-color:#0a6ebd;width:15px;height:15px;">
                                        {{ $day }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-3">
                        <button type="button" class="btn-skip" onclick="goStep(3)"><i class="fa fa-arrow-left mr-1"></i> Back</button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn-skip" onclick="goStep(5)">Skip</button>
                            <button type="submit" class="btn-next">Finish <i class="fa fa-check ml-1"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ══ STEP 5: Done ══ --}}
        <div class="step-pane" id="step-5">
            <div class="setup-card-head" style="background:linear-gradient(135deg,#00b074,#38f9d7);">
                <h4>🎉 Setup Complete!</h4>
                <p>Aapka doctor profile ready hai</p>
            </div>
            <div class="setup-body text-center" style="padding:48px 28px;">
                <div style="font-size:64px;margin-bottom:16px;">🩺</div>
                <h4 style="font-size:22px;font-weight:800;color:#1a1a2e;margin-bottom:8px;">Profile Setup Ho Gaya!</h4>
                <p style="color:#888;font-size:14px;margin-bottom:28px;">Ab aap apna dashboard dekh sakte hain aur appointments manage kar sakte hain.</p>
                <a href="{{ route('doctor.dashboard') }}" class="btn-next" style="text-decoration:none;display:inline-block;">
                    <i class="fa fa-tachometer mr-1"></i> Go to Dashboard
                </a>
            </div>
        </div>

    </div>{{-- setup-card --}}
</div>

<div class="toast-msg" id="toastMsg"></div>

<script>
var currentStep = 1;
var doctorId = {{ $doctor->id ?? 'null' }};

function goStep(n) {
    document.getElementById('step-' + currentStep).classList.remove('active');
    document.getElementById('prog-' + currentStep).classList.remove('active');
    if (n > currentStep) document.getElementById('prog-' + currentStep).classList.add('done');
    currentStep = n;
    document.getElementById('step-' + n).classList.add('active');
    document.getElementById('prog-' + n).classList.add('active');
    window.scrollTo({top:0, behavior:'smooth'});
}

function showToast(msg, type) {
    var t = document.getElementById('toastMsg');
    t.textContent = msg;
    t.className = 'toast-msg toast-' + type;
    t.style.display = 'block';
    setTimeout(function(){ t.style.display = 'none'; }, 3000);
}

function syncDoctorId(id) {
    doctorId = id;
    document.getElementById('doctor_id').value = id;
    document.getElementById('spec_doctor_id').value = id;
    document.getElementById('loc_doctor_id').value = id;
    document.getElementById('clinic_doctor_id').value = id;
}

function previewAvatar(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById('avatarPreview').src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
    }
}

function toggleSpec(el) {
    var cb = el.querySelector('input[type=checkbox]');
    cb.checked = !cb.checked;
    el.classList.toggle('checked', cb.checked);
}

function ajaxSubmit(formId, url, onSuccess) {
    var form = document.getElementById(formId);
    var btn = form.querySelector('button[type=submit]');
    btn.disabled = true;
    btn.textContent = 'Saving...';
    var fd = new FormData(form);
    fetch(url, { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function(r){ return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            btn.innerHTML = btn.getAttribute('data-label') || 'Next <i class="fa fa-arrow-right ml-1"></i>';
            if (data.status === 200) {
                showToast('✅ ' + data.msg, 'success');
                onSuccess(data);
            } else {
                showToast('❌ ' + (data.msg || 'Error'), 'error');
            }
        })
        .catch(function(){ btn.disabled = false; showToast('❌ Network error', 'error'); });
}

// Step 1
document.getElementById('form-basic').addEventListener('submit', function(e) {
    e.preventDefault();
    ajaxSubmit('form-basic', '{{ route("doctor.setup.basic") }}', function(data) {
        syncDoctorId(data.doctor_id);
        goStep(2);
    });
});

// Step 2
document.getElementById('form-spec').addEventListener('submit', function(e) {
    e.preventDefault();
    ajaxSubmit('form-spec', '{{ route("doctor.setup.specializations") }}', function() { goStep(3); });
});

// Step 3
document.getElementById('form-location').addEventListener('submit', function(e) {
    e.preventDefault();
    ajaxSubmit('form-location', '{{ route("doctor.setup.location") }}', function() { goStep(4); });
});

// Step 4
document.getElementById('form-clinic').addEventListener('submit', function(e) {
    e.preventDefault();
    ajaxSubmit('form-clinic', '{{ route("doctor.setup.clinic") }}', function() { goStep(5); });
});

function initPicker() {
    if (typeof $ !== 'undefined' && $.fn.datetimepicker) {
        $('.datetimepicker3').datetimepicker({ format: 'hh:mm A' });
    }
}
var pi = setInterval(function(){ if(typeof $ !== 'undefined' && $.fn.datetimepicker){ clearInterval(pi); initPicker(); } }, 100);
</script>
@endsection
