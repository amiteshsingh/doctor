<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;

class DoctorSetupController extends Controller
{
    private function userId()
    {
        return session('user_id') ?? Auth::id();
    }

    public function index()
    {
        $userId = $this->userId();
        $doctor = Doctor::where('added_by', $userId)->first();

        $specializations = DB::table('specializations')->orderBy('name')->get();
        $languages       = DB::table('languages')->orderBy('name')->get();
        $states          = DB::table('states')->orderBy('state_name')->get();

        $selectedSpecs = $doctor
            ? DB::table('doctor_specializations')->where('doctor_id', $doctor->id)->pluck('specialization_id')->toArray()
            : [];

        $selectedLangs = $doctor
            ? DB::table('doctor_languages')->where('doctor_id', $doctor->id)->pluck('language_id')->toArray()
            : [];

        $location     = $doctor ? DB::table('doctor_locations')->where('doctor_id', $doctor->id)->first() : null;
        $education    = $doctor ? DB::table('doctor_educations')->where('doctor_id', $doctor->id)->first() : null;
        $clinicMaster = $doctor ? DB::table('invoice_master')->where('added_by', $userId)->first() : null;

        $availability = [];
        if ($doctor) {
            $rows = DB::table('doctor_availability')->where('doctor_id', $doctor->id)->get();
            foreach ($rows as $row) {
                $availability[$row->day][] = ['start_time' => $row->start_time, 'end_time' => $row->end_time];
            }
        }

        return view('doctor.setup', compact(
            'doctor', 'specializations', 'languages', 'states',
            'selectedSpecs', 'selectedLangs', 'location', 'education', 'availability', 'clinicMaster'
        ));
    }

    // Step 1 — Basic Info
    public function saveBasic(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'phone_no' => 'required|string|max:15',
            'status'   => 'required',
        ]);

        $userId = $this->userId();

        $data = [
            'name'         => $request->name,
            'phone_no'     => $request->phone_no,
            'email'        => $request->email ?? '',
            'gender'       => $request->gender ?? '',
            'experience'   => $request->experience ?? null,
            'status'       => $request->status,
            'is_emergency' => $request->has('is_emergency') ? 1 : 0,
            'updated_on'   => now(),
            'updated_by'   => $userId,
        ];

        if ($request->hasFile('profile_pic')) {
            $image    = $request->file('profile_pic');
            $filename = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $dest = public_path('storage/upload/doctor');
            if (!is_dir($dest)) mkdir($dest, 0755, true);
            $image->move($dest, $filename);
            $data['profile_pic'] = $filename;
        }

        $doctor = Doctor::where('added_by', $userId)->first();
        if ($doctor) {
            DB::table('doctors')->where('id', $doctor->id)->update($data);
            $doctorId = $doctor->id;
        } else {
            $data['added_by']        = $userId;
            $data['added_on']        = now();
            $data['approval_status'] = 0;
            $doctorId = DB::table('doctors')->insertGetId($data);
        }

        // Sync users table
        DB::table('users')->where('id', $userId)->update([
            'name'       => $request->name,
            'phone_no'   => $request->phone_no,
            'gender'     => $request->gender ?? null,
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 200, 'msg' => 'Basic info saved.', 'doctor_id' => $doctorId]);
    }

    // Step 2 — Specializations
    public function saveSpecializations(Request $request)
    {
        $request->validate(['doctor_id' => 'required|integer', 'specialization_ids' => 'required|array']);

        $userId = $this->userId();
        $doctor = DB::table('doctors')->where('id', $request->doctor_id)->where('added_by', $userId)->first();
        if (!$doctor) return response()->json(['status' => 403, 'msg' => 'Unauthorized.'], 403);

        DB::table('doctor_specializations')->where('doctor_id', $request->doctor_id)->delete();
        foreach ($request->specialization_ids as $specId) {
            DB::table('doctor_specializations')->insert([
                'doctor_id'         => $request->doctor_id,
                'specialization_id' => $specId,
                'created_at'        => now(),
            ]);
        }

        return response()->json(['status' => 200, 'msg' => 'Specializations saved.']);
    }

    // Step 3 — Location, Education, Languages
    public function saveLocation(Request $request)
    {
        $request->validate(['doctor_id' => 'required|integer']);

        $userId = $this->userId();
        $doctor = DB::table('doctors')->where('id', $request->doctor_id)->where('added_by', $userId)->first();
        if (!$doctor) return response()->json(['status' => 403, 'msg' => 'Unauthorized.'], 403);

        $id = $request->doctor_id;

        // Location
        $locData = [
            'practice_name' => $request->practice_name ?? '',
            'address'       => $request->address ?? '',
            'city'          => $request->city ?? '',
            'state'         => $request->state ?? '',
            'zip_code'      => $request->zip_code ?? '',
            'phone'         => $request->location_phone ?? '',
            'updated_at'    => now(),
        ];
        $existing = DB::table('doctor_locations')->where('doctor_id', $id)->first();
        if ($existing) {
            DB::table('doctor_locations')->where('doctor_id', $id)->update($locData);
        } else {
            $locData['doctor_id']  = $id;
            $locData['created_at'] = now();
            DB::table('doctor_locations')->insert($locData);
        }

        // Education
        DB::table('doctor_educations')->where('doctor_id', $id)->delete();
        DB::table('doctor_educations')->insert([
            'doctor_id'        => $id,
            'degree_type'      => $request->degree_type ?? '',
            'institution_name' => $request->institution_name ?? '',
            'graduation_year'  => $request->graduation_year ? (int)$request->graduation_year : null,
            'details'          => $request->education_details ?? '',
        ]);

        // Experience + Registration No
        DB::table('doctors')->where('id', $id)->update(array_filter([
            'experience'      => $request->experience      ?: null,
            'registration_no' => $request->registration_no ?: null,
        ], fn($v) => $v !== null));

        // Languages
        if ($request->filled('language_ids')) {
            DB::table('doctor_languages')->where('doctor_id', $id)->delete();
            foreach ((array)$request->language_ids as $langId) {
                DB::table('doctor_languages')->insert(['doctor_id' => $id, 'language_id' => $langId]);
            }
        }

        return response()->json(['status' => 200, 'msg' => 'Location & education saved.']);
    }

    // Step 4 — Availability
    public function saveAvailability(Request $request)
    {
        $request->validate(['doctor_id' => 'required|integer', 'availability' => 'required|array']);

        $userId = $this->userId();
        $doctor = DB::table('doctors')->where('id', $request->doctor_id)->where('added_by', $userId)->first();
        if (!$doctor) return response()->json(['status' => 403, 'msg' => 'Unauthorized.'], 403);

        $id = $request->doctor_id;
        DB::table('doctor_availability')->where('doctor_id', $id)->delete();

        foreach ($request->availability as $day => $slots) {
            if (empty($slots)) {
                DB::table('doctor_availability')->insert(['doctor_id' => $id, 'day' => $day, 'start_time' => 'Closed', 'end_time' => 'Closed', 'created_at' => now(), 'updated_at' => now()]);
            } else {
                foreach ((array)$slots as $slot) {
                    if (!empty($slot['start_time']) && !empty($slot['end_time'])) {
                        DB::table('doctor_availability')->insert(['doctor_id' => $id, 'day' => $day, 'start_time' => $slot['start_time'], 'end_time' => $slot['end_time'], 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }
        }

        return response()->json(['status' => 200, 'msg' => 'Availability saved.']);
    }

    // Step 5 — Clinic / Invoice Master
    public function saveClinic(Request $request)
    {
        $request->validate(['consultation_fee' => 'required|numeric']);

        $userId = $this->userId();
        $doctor = Doctor::where('added_by', $userId)->first();
        if (!$doctor) return response()->json(['status' => 404, 'msg' => 'Doctor profile not found.'], 404);

        $bookingMode = in_array($request->booking_mode, ['ONLINE','OFFLINE']) ? $request->booking_mode : 'ONLINE';
        $tokenMode   = in_array($request->token_mode,   ['AUTOMATIC','MANUAL'])      ? $request->token_mode   : 'AUTOMATIC';

        $data = [
            'hospital_clinic_name' => $request->hospital_clinic_name ?? '',
            'consultation_fee'     => $request->consultation_fee,
            'start_time'           => $request->start_time    ?: null,
            'end_time_slot'        => $request->end_time_slot ?: null,
            'duration_time_slot'   => $request->duration_time_slot ?: 15,
            'max_bookings'         => $request->max_bookings ? (int)$request->max_bookings : 20,
            'booking_mode'         => $bookingMode,
            'token_mode'           => $tokenMode,
            'working_days'         => $request->working_days ? json_encode($request->working_days) : null,
            'address'              => '',
            'phone_no'             => '',
            'email'                => '',
            'updated_by'           => $userId,
            'updated_at'           => now(),
        ];

        $existing = DB::table('invoice_master')->where('added_by', $userId)->first();
        if ($existing) {
            DB::table('invoice_master')->where('id', $existing->id)->update($data);
        } else {
            $data['doctor_id']  = $doctor->id;
            $data['added_by']   = $userId;
            $data['updated_by'] = $userId;
            $data['created_at'] = now();
            DB::table('invoice_master')->insert($data);
        }

        return response()->json(['status' => 200, 'msg' => 'Clinic setup saved.']);
    }
}
