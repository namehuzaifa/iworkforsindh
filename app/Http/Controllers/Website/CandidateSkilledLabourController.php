<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Profession;
use App\Models\Skill;
use App\Models\SkilledLabour;
use App\Notifications\Admin\NewSkilledLabourListingNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * A candidate lists themself as a skilled labourer from their dashboard.
 * Same details as the rider form; the listing stays hidden until an admin
 * approves it (status 1) on Admin > Skilled Labors. Any edit sends it back
 * for approval. A listing is never deleted (skilled labour data is kept).
 */
class CandidateSkilledLabourController extends Controller
{
    /**
     * The listing with its status, or the form when there is none yet.
     */
    public function show()
    {
        $labor = $this->listing();

        if (! $labor) {
            return view('frontend.pages.candidate.skilled-labour.form', $this->formData(null));
        }

        $labor->load(['profession', 'skill']);

        return view('frontend.pages.candidate.skilled-labour.show', compact('labor'));
    }

    public function store(Request $request)
    {
        if ($this->listing()) {
            return redirect()->route('candidate.skilled-labour.show');
        }

        $data = $request->validate($this->rules(null), $this->messages());

        $labor = SkilledLabour::create($this->fields($data) + [
            'user_id' => Auth::id(),
            'image' => uploadFileToPublic($request->image, 'labour/images/'),
            'cnic_front_image' => uploadFileToPublic($request->cnic_front_image, 'labour/cnic/'),
            'cnic_back_image' => uploadFileToPublic($request->cnic_back_image, 'labour/cnic/'),
            'role' => 'skilledlabor',
            'status' => false,
        ]);

        $this->notifyAdmins($labor);

        flashSuccess(__('Your skilled labour listing has been submitted. It will be shown on the website after admin approval.'));

        return redirect()->route('candidate.skilled-labour.show');
    }

    public function edit()
    {
        $labor = $this->listing();

        if (! $labor) {
            return redirect()->route('candidate.skilled-labour.show');
        }

        return view('frontend.pages.candidate.skilled-labour.form', $this->formData($labor));
    }

    public function update(Request $request)
    {
        $labor = $this->listing();

        if (! $labor) {
            return redirect()->route('candidate.skilled-labour.show');
        }

        $data = $request->validate($this->rules($labor), $this->messages());

        $update = $this->fields($data) + ['status' => false];

        // a new file replaces the old one in the listing; old files are kept
        foreach (['image' => 'labour/images/', 'cnic_front_image' => 'labour/cnic/', 'cnic_back_image' => 'labour/cnic/'] as $field => $path) {
            if ($request->hasFile($field)) {
                $update[$field] = uploadFileToPublic($request->file($field), $path);
            }
        }

        $labor->update($update);

        $this->notifyAdmins($labor);

        flashSuccess(__('Your listing has been updated and sent to admin for approval again.'));

        return redirect()->route('candidate.skilled-labour.show');
    }

    /**
     * The candidate's own listing (one per candidate).
     */
    private function listing(): ?SkilledLabour
    {
        return SkilledLabour::where('user_id', Auth::id())->oldest()->first();
    }

    private function rules(?SkilledLabour $labor): array
    {
        $image = $labor ? 'nullable' : 'required';

        return [
            'name' => 'required|string|max:255',
            'cnic' => ['required', 'string', 'max:20', Rule::unique('skilled_labours', 'cnic')->ignore($labor?->id)],
            'phone' => 'required|string|max:20',
            'gender' => 'required|in:male,female,other',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'birth_date' => 'required|date|before:today',
            'profession_id' => 'required|exists:professions,id',
            'skill_id' => 'required|exists:skills,id',
            'vage_per_day' => 'required|string|max:255',
            'work_location' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'image' => $image.'|image|max:2048',
            'cnic_front_image' => $image.'|image|max:2048',
            'cnic_back_image' => $image.'|image|max:2048',
        ];
    }

    private function messages(): array
    {
        return [
            'cnic.unique' => __('This CNIC is already listed as a skilled labourer.'),
            'birth_date.before' => __('Please enter a valid date of birth.'),
        ];
    }

    private function fields(array $data): array
    {
        return collect($data)->only([
            'name', 'cnic', 'phone', 'gender', 'marital_status', 'birth_date',
            'profession_id', 'skill_id', 'vage_per_day', 'work_location', 'description',
        ])->all();
    }

    /**
     * Form values: the listing when editing, else the candidate's profile.
     */
    private function formData(?SkilledLabour $labor): array
    {
        $user = Auth::user();
        $candidate = $user->candidate;

        $prefill = $labor ? [
            'name' => $labor->name,
            'cnic' => $labor->cnic,
            'phone' => $labor->phone,
            'gender' => $labor->gender,
            'marital_status' => $labor->marital_status,
            'birth_date' => $labor->birth_date ? \Carbon\Carbon::parse($labor->birth_date)->toDateString() : '',
            'profession_id' => $labor->profession_id,
            'skill_id' => $labor->skill_id,
            'vage_per_day' => $labor->vage_per_day,
            'work_location' => $labor->work_location,
            'description' => $labor->description,
        ] : [
            'name' => $user->name,
            'cnic' => $user->nic,
            'phone' => $user->phone,
            'gender' => $candidate?->gender,
            'marital_status' => $candidate?->marital_status,
            'birth_date' => $candidate?->birth_date ? \Carbon\Carbon::parse($candidate->birth_date)->toDateString() : '',
            'profession_id' => $candidate?->profession_id,
        ];

        return [
            'labor' => $labor,
            'prefill' => $prefill,
            'professions' => Profession::all()->sortBy('name'),
            'skills' => Skill::all()->sortBy('name'),
        ];
    }

    private function notifyAdmins(SkilledLabour $labor): void
    {
        try {
            foreach (Admin::all() as $admin) {
                $admin->notify(new NewSkilledLabourListingNotification($labor));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
