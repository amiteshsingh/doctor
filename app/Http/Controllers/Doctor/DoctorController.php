<?php

namespace App\Http\Controllers\Doctor;

use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Hash;
use Session;
use DB;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Models\Doctor;

class DoctorController extends Controller
{
    public function dashboard(){
		
		$user = Auth::user();
		$userRole = UserRole::where('user_id', $user->id)->first();
		if (!$user || !$userRole || $userRole->role !== 'doctor') {
			return redirect('/');
		}

		$membership = \App\Models\UserDoctorRoleMembership::where('user_id', $user->id)->first();
		$attendancePermission = $membership ? (bool)$membership->attendance_permission : false;
		$invoicePermission    = $membership ? (bool)$membership->invoice_permission    : false;

		$myDoctor = Doctor::where('added_by', $user->id)->first();
		$profileComplete = $myDoctor && DB::table('doctor_locations')->where('doctor_id', $myDoctor->id)->exists();
		$myDoctorId = $myDoctor ? $myDoctor->id : null;
		
		return view('doctor.dashboard', compact('membership', 'attendancePermission', 'invoicePermission', 'profileComplete', 'myDoctorId'));
	}

    public function index(Request $request){
        
        try{
            $page = 1;
            $page_size = 10;
            $filter = [];
            $result = [];
            if($request->isMethod('post') && $request->ajax() && $request->session()->has('user_id')){
                $filter = $request->all();
                $page =  isset($filter['page'])?$filter['page']:$page;
                $records = Doctor::getResult($page, $page_size, $filter);
                $total = Doctor::getTotalResult($filter);
                $content_html =  view('doctor.mydoctor.list-content')->with(['res'=> $records,'page'=>$page, 'page_size' => $page_size])->render();
                $pagination_html = view('pagination.pagination')->with(['url'=> 'mydoctor', 'recTotal' => $total, 'pageSize' => $page_size, 'curPage' => $page,  'filterAjax' => 'ajaxSearching', 'filterType' => 'doctor'])->render();
                $result['pagination_html'] = $pagination_html;
                $result['content_html'] = $content_html;
                $result['error'] = 0;
                $result['msg'] = 'Fetch data successfully';
                return response()->json($result);

            }else{
                $records = Doctor::getResult($page,$page_size, $filter);
                $result['total_count'] = Doctor::getTotalResult($filter);
                $result['page'] = $page;
                $result['page_size'] = $page_size;
                $pagination_html = view('pagination.pagination')->with(['url'=> 'mydoctor', 'recTotal' => $result['total_count'], 'pageSize' => $page_size, 'curPage' => $page,  'filterAjax' => 'ajaxSearching', 'filterType' => 'doctor'])->render();
                $result['pagination_html'] = $pagination_html;
                $content_html =  view('doctor.mydoctor.list-content')->with(['res'=> $records,'page'=>$page, 'page_size' => $page_size])->render();
                $result['content_html'] = $content_html;
            }
        }catch(\Exception $e){
            var_dump($e->getMessage()); die;
            return redirect()->back()->withError('Something went wrong');
        }
        $title = "Doctors";
        return view('doctor.mydoctor.index', compact('result', 'title')); 

    }

    public function add(Request $request){
        // echo "Doctor add";
        $data = $request->all();
        if($request->isMethod('post') && $request->ajax()){
            try{
                $request->validate([
                    'name' => 'required',
                    'phone_no' => 'required',
                    'status' => 'required',
                ]);
                
                if(isset($data['id']) && $data['id'] !=""){
                    //Update doctor

                    if ($request->hasFile('profile_pic')) {
                        $image = $request->file('profile_pic');
                        $imageName = time().'_'.uniqid().'.'.$image->getClientOriginalExtension();
                        // $image->move(public_path('uploads/doctor'), $imageName);
                        $image->storeAs('upload/doctor', $imageName, 'public');
                        $update['profile_pic'] = $imageName;
                    }

                    $update['name'] = $data['name'];
                    $update['phone_no'] = $data['phone_no'];
                    $update['email'] = $data['email'];
                    $update['status'] = $data['status'];
                    // $update['approval_status'] = $data['approval_status'];
                    // $update['latitude'] = $data['latitude'];
                    // $update['longitude'] = $data['longitude'];
                    $update['updated_on'] = date('Y-m-d H:i:s');  
                    $update['updated_by'] = Session::get('user_id');                  
                    $update['hospital_id'] = $data['hospital_id'];                  
                    $update['gender'] = $data['gender'];                  
                   
                    if(DB::table('doctors')->where('id', $data['id'])->update($update)){
                        return response()->json([
                            "status" => 200,
                            "msg" => "Doctor updated successfully.",
                            "redirect_url" => url("doctor/mydoctor/add?id=" . $data['id']) // redirect URL for updated doctor
                        ]);
                    }

                }else{
                    //Save doctor 
                    $doctor = new Doctor;

                    if ($request->hasFile('profile_pic')) {
                        $image = $request->file('profile_pic');
                        $imageName = time().'_'.uniqid().'.'.$image->getClientOriginalExtension();
                        // $image->move(public_path('uploads/doctor'), $imageName);
                        $image->storeAs('upload/doctor', $imageName, 'public');
                        $doctor->profile_pic = $imageName;
                    }
                    $doctor->name = isset($data['name'])?$data['name']:'';
                    $doctor->phone_no = isset($data['phone_no'])?$data['phone_no']:'';
                    $doctor->email = isset($data['email'])?$data['email']:'';
                    $doctor->status = isset($data['status'])?$data['status']:'';
                    $doctor->gender = isset($data['gender'])?$data['gender']:'';
                    // $doctor->approval_status = isset($data['approval_status'])?$data['approval_status']:'';
                    $doctor->added_on = date('Y-m-d H:i:s');
                    $doctor->added_by = Session::get('user_id');
                    $doctor->updated_by = Session::get('user_id');
                    
                    if($doctor->save()){
                        return response()->json([
                            "status" => 200,
                            "msg" => "Doctor saved successfully.",
                            "redirect_url" => url("doctor/mydoctor/add?id=" . $doctor->id) // redirect URL with ID
                        ]);
                    }else{
                        return response()->json(["status"=>403,"msg"=>'Invalid request']);
                    }
                }
            }catch(\Exception $e){
                return response()->json(["status"=>402,"msg"=>$e->getMessage()]); 
            }
            
        }else{
            $doctor = (object)[];
            $selected_specializations = [];
            if(isset($data['id']) && !empty($data['id'])){
                $id = $data['id'];
                $doctor = Doctor::find($id);

                $selected_specializations = DB::table('doctor_specializations')
                ->where('doctor_id', $data['id'])
                ->pluck('specialization_id')
                ->toArray();
                $doctor->specialization_data = $selected_specializations;

                $selected_languages = DB::table('doctor_languages')
                ->where('doctor_id', $doctor->id ?? 0)
                ->pluck('language_id')
                ->toArray();
                $doctor->language_data = $selected_languages;

                // 🔹 Get location data
                $location = DB::table('doctor_locations')->where('doctor_id', $data['id'])->first();
                if ($location) {
                    $doctor->practice_name = $location->practice_name;
                    $doctor->address = $location->address;
                    $doctor->city = $location->city;
                    $doctor->state = $location->state;
                    $doctor->zip_code = $location->zip_code;
                    $doctor->location_phone = $location->phone;
                    $doctor->website = $location->website ?? '';
                }

                // 🔹 Get education data
                $education = DB::table('doctor_educations')->where('doctor_id', $data['id'])->first();
                if ($education) {
                    $doctor->degree_type = $education->degree_type;
                    $doctor->institution_name = $education->institution_name;
                    $doctor->graduation_year = $education->graduation_year;
                    $doctor->education_details = $education->details;
                }
                
                $doctor_availability = DB::table('doctor_availability')->where('doctor_id', $data['id'])->get();
                $availability = [];
                foreach ($doctor_availability as $entry) {
                    $availability[$entry->day][] = [
                        'start_time' => $entry->start_time,
                        'end_time' => $entry->end_time,
                    ];
                }

                // Attach to doctor object (or array)
                $doctor->availability = $availability;
            }
            $specializations = DB::table('specializations')->where('status', 1)->get()->toArray();
            $languages = DB::table('languages')->get()->toArray();
            $hospitals = DB::table('hospitals')->where('updated_by', Session::get('user_id'))->get()->toArray();
            $states = DB::table('states')->get()->toArray();
            $clinicMaster = isset($data['id']) && !empty($data['id'])
                ? DB::table('invoice_master')->where('added_by', Session::get('user_id'))->first()
                : null;

            return view('doctor.mydoctor.add', compact('doctor', 'specializations', 'languages', 'states', 'hospitals', 'clinicMaster'));
        }
    }

    public function doctorSpecializations(Request $request){

        if(empty(Session::get('user_id'))){ 
            return redirect('/');
        }
        $data = $request->all();
        if($request->isMethod('post') && $request->ajax()){
            try{
                $request->validate([
                    'specialization_ids' => 'required|array',
                ]);
                if(!isset($data['id']) || empty($data['id'])){
                    return response()->json(["status"=>403,"msg"=>"Invalid doctor id."]);
                }
                $doctor_specialization = DB::table('doctor_specializations')->where('doctor_id', $data['id'])->delete();
                if(isset($data['specialization_ids']) && !empty($data['specialization_ids'])){
                    foreach($data['specialization_ids'] as $spec){
                        $insert = [
                            'doctor_id' => $data['id'],
                            'specialization_id' => $spec,
                            'created_at' => date('Y-m-d H:i:s'),
                        ];
                        DB::table('doctor_specializations')->insert($insert);
                    }
                }
                return response()->json(["status"=>200,"msg"=>"Doctor specializations updated successfully.", "doctor_id" => $data['id']]);
            }catch(\Exception $e){
                return response()->json(["status"=>402,"msg"=>$e->getMessage()]); 
            }  
        }
    }

    public function doctorLocation(Request $request)
    {
        try {
            if (empty(Session::get('user_id'))) {
                return redirect('/');
            }

            $data = $request->all();

            if ($request->isMethod('post') && $request->ajax()) {
                $request->validate([
                    'practice_name'      => 'required',
                    'address'            => 'required',
                    'city'               => 'required',
                    'state'              => 'required',
                    'pin_code'           => 'required|numeric',
                    'location_phone'     => 'required',
                    'degree_type'        => 'required',
                    'languages'          => 'required|array|min:1',
                ]);

                if (empty($data['id'])) {
                    return response()->json(["status" => 403, "msg" => "Invalid doctor ID."]);
                }

                $doctor_id = $data['id'];

                // Insert or update doctor location
                $location_data = [
                    'practice_name' => $data['practice_name'],
                    'address'       => $data['address'],
                    'city'          => $data['city'],
                    'state'         => $data['state'],
                    'zip_code'      => $data['pin_code'],
                    'phone'         => $data['location_phone'],
                    'updated_at'    => now(),
                ];

                $existing = DB::table('doctor_locations')->where('doctor_id', $doctor_id)->first();
                if ($existing) {
                    DB::table('doctor_locations')->where('doctor_id', $doctor_id)->update($location_data);
                } else {
                    $location_data['doctor_id']  = $doctor_id;
                    $location_data['created_at'] = now();
                    DB::table('doctor_locations')->insert($location_data);
                }

                // Insert doctor education (one record)
                DB::table('doctor_educations')->where('doctor_id', $doctor_id)->delete();
                DB::table('doctor_educations')->insert([
                    'doctor_id'         => $doctor_id,
                    'degree_type'       => $data['degree_type'],
                    'institution_name'  => $data['institution_name'],
                    'graduation_year'   => $data['graduation_year'],
                    'details'           => $data['education_details'],
                ]);
                $doctorUpdate = [];
                if (!empty($data['experience'])) {
                    $doctorUpdate['experience'] = $data['experience'];
                }
                if (!empty($data['registration_no'])) {
                    $doctorUpdate['registration_no'] = $data['registration_no'];
                }
                if (!empty($doctorUpdate)) {
                    DB::table('doctors')->where('id', $doctor_id)->update($doctorUpdate);
                }
                

                // Insert doctor languages (multiple)
                DB::table('doctor_languages')->where('doctor_id', $doctor_id)->delete();
                foreach ($data['languages'] as $lang_id) {
                    DB::table('doctor_languages')->insert([
                        'doctor_id'   => $doctor_id,
                        'language_id' => $lang_id,
                    ]);
                }

                return response()->json([
                    "status"     => 200,
                    "msg"        => "Doctor location, education, and languages updated successfully.",
                    "doctor_id"  => $doctor_id
                ]);
            }

            return response()->json(["status" => 405, "msg" => "Invalid request."]);

        } catch (\Exception $e) {
            // Optional: Log the error to Laravel log
            \Log::error('Doctor Location Update Error: ' . $e->getMessage());

            return response()->json([
                "status" => 500,
                "msg"    => "Server Error: " . $e->getMessage()
            ]);
        }
    }


    // public function doctorAvailability(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'id'           => 'required|integer|exists:doctors,id',
    //             'availability' => 'required|array',
    //         ]);

    //         $doctorId    = $request->input('id');
    //         $availability = $request->input('availability');
    //         // Delete existing availability
    //         DB::table('doctor_availability')->where('doctor_id', $doctorId)->delete();

    //         $inserts = [];
    //         foreach ($availability as $day => $time) {
    //             if (!empty($time['start_time']) && !empty($time['end_time'])) {
    //                 $inserts[] = [
    //                     'doctor_id'  => $doctorId,
    //                     'day'        => $day,
    //                     'start_time' => $time['start_time'],
    //                     'end_time'   => $time['end_time'],
    //                     'created_at' => now(),
    //                     'updated_at' => now(),
    //                 ];
    //             }else{
    //                 $inserts[] = [
    //                     'doctor_id'  => $doctorId,
    //                     'day'        => $day,
    //                     'start_time' => 'Closed',
    //                     'end_time'   => 'Closed',
    //                     'created_at' => now(),
    //                     'updated_at' => now(),
    //                 ];
    //             }
    //         }

    //         if (!empty($inserts)) {
    //             DB::table('doctor_availability')->insert($inserts);
    //         }

    //         return response()->json([
    //             'status'     => 200,
    //             'msg'    => 'Availability saved successfully!',
    //             'doctor_id'  => $doctorId,
    //         ]);

    //     } catch (\Illuminate\Validation\ValidationException $ve) {
    //         return response()->json([
    //             'status'  => 422,
    //             'msg' => 'Validation failed.',
    //             'errors'  => $ve->errors()
    //         ]);
    //     } catch (\Exception $e) {
    //         \Log::error('Doctor Availability Error: ' . $e->getMessage());
    //         return response()->json([
    //             'status'  => 500,
    //             'msg' => 'Server Error: ' . $e->getMessage()
    //         ]);
    //     }
    // }

    public function doctorAvailability(Request $request)
    {
        try {
            $request->validate([
                'id'           => 'required|integer|exists:doctors,id',
                'availability' => 'required|array',
            ]);

            $doctorId     = $request->input('id');
            $availability = $request->input('availability');

            // पुराने slots delete करो
            DB::table('doctor_availability')->where('doctor_id', $doctorId)->delete();

            $inserts = [];

            foreach ($availability as $day => $slots) {
                if (!empty($slots) && is_array($slots)) {
                    foreach ($slots as $slot) {
                        if (!empty($slot['start_time']) && !empty($slot['end_time'])) {
                            $inserts[] = [
                                'doctor_id'  => $doctorId,
                                'day'        => $day,
                                'start_time' => $slot['start_time'],
                                'end_time'   => $slot['end_time'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                } else {
                    // अगर कोई slot नहीं भरा तो Closed save करो
                    $inserts[] = [
                        'doctor_id'  => $doctorId,
                        'day'        => $day,
                        'start_time' => 'Closed',
                        'end_time'   => 'Closed',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (!empty($inserts)) {
                DB::table('doctor_availability')->insert($inserts);
            }

            return response()->json([
                'status'    => 200,
                'msg'       => 'Availability saved successfully!',
                'doctor_id' => $doctorId,
            ]);

        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'status' => 422,
                'msg'    => 'Validation failed.',
                'errors' => $ve->errors()
            ]);
        } catch (\Exception $e) {
            \Log::error('Doctor Availability Error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'msg'    => 'Server Error: ' . $e->getMessage()
            ]);
        }
    }



    public function saveClinicMaster(Request $request)
    {
        try {
            $request->validate(['consultation_fee' => 'required|numeric']);

            $userId   = Session::get('user_id');
            $doctorId = $request->doctor_id;
            $doctor   = DB::table('doctors')->where('id', $doctorId)->where('added_by', $userId)->first();
            if (!$doctor) return response()->json(['status' => 403, 'msg' => 'Unauthorized.']);

            $bookingMode = in_array($request->booking_mode, ['ONLINE','OFFLINE']) ? $request->booking_mode : 'ONLINE';
            $tokenMode   = in_array($request->token_mode, ['AUTOMATIC','MANUAL'])  ? $request->token_mode  : 'AUTOMATIC';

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
                $data['doctor_id']  = $doctorId;
                $data['added_by']   = $userId;
                $data['updated_by'] = $userId;
                $data['created_at'] = now();
                DB::table('invoice_master')->insert($data);
            }

            return response()->json(['status' => 200, 'msg' => 'Clinic setup saved successfully.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 500, 'msg' => $e->getMessage()]);
        }
    }

    public function delete(Request $request, $id){
        if(empty(Session::get('user_id'))){
			return redirect('/');
		}
        $data = DB::table('doctors')->where('id','=',$id)->delete();
        $request->session()->flash('msg','doctor delete successfully.');
        return redirect('doctor/mydoctor');  
    }


    public function profile(Request $request, $id)
    {
        if (empty(Session::get('user_id'))) {
            return redirect('/');
        }

        // Get doctor basic info
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return redirect()->back()->withError('Doctor not found');
        }

        // Fetch related data
        $availability = DB::table('doctor_availability')
            ->where('doctor_id', $id)
            ->get();

        $educations = DB::table('doctor_educations')
            ->where('doctor_id', $id)
            ->get();

        $languages = DB::table('doctor_languages')
            ->join('languages', 'doctor_languages.language_id', '=', 'languages.id')
            ->where('doctor_languages.doctor_id', $id)
            ->select('languages.name as language_name')
            ->get();

        $locations = DB::table('doctor_locations')
            ->where('doctor_id', $id)
            ->get();

        $specializations = DB::table('doctor_specializations')
            ->join('specializations', 'doctor_specializations.specialization_id', '=', 'specializations.id')
            ->where('doctor_specializations.doctor_id', $id)
            ->select('specializations.name as specialization_name')
            ->get();
        $experiences = [];
       
        return view('doctor.mydoctor.profile', compact(
            'doctor',
            'availability',
            'educations',
            'languages',
            'locations',
            'specializations', 'experiences'
        ));
    }


    public function editProfile(Request $request)
    {
        if (empty(Session::get('user_id'))) {
            return redirect('/');
        }
        $user = Auth::user();

        return view('doctor.edit-profile', compact('user'));
    }


    // Profile update
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'nullable|date',
            'gender' => 'nullable|string',
            'address' => 'nullable|string',
            'state' => 'nullable|string',
            'country' => 'nullable|string',
            'pin_code' => 'nullable|string|max:10',
            'phone_no' => 'nullable|string|max:15',
            'password' => 'nullable|min:6|confirmed',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $user->name = $request->name;
        $user->dob = $request->dob;
        $user->gender = $request->gender;
        $user->address = $request->address;
        $user->state = $request->state;
        $user->country = $request->country;
        $user->pin_code = $request->pin_code;
        $user->phone_no = $request->phone_no;

        // Password Update
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        // Profile Image Upload
        if ($request->hasFile('profile_image')) {
            $image = $request->file('profile_image');
            $filename = time() . '.' . $image->getClientOriginalExtension();
            // $image->move(public_path('uploads/profile_images'), $filename);
            $image->storeAs('upload/profile_images', $filename, 'public');

            // पुरानी image delete कर सकते हैं अगर stored है
            if ($user->profile_image && file_exists(public_path('uploads/profile_images/' . $user->profile_image))) {
                // unlink(public_path('uploads/profile_images/' . $user->profile_image));
                // unlink(public_path('upload/profile_images/' . $user->profile_image));
            }

            $user->profile_image = $filename;
        }

        $user->save();

        return redirect()->route('doctor.edit-profile')->with('success', 'Profile updated successfully.');
    }


}
