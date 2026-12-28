<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SkilledLabour;
use App\Services\Candidate\SkilledLabourListingService;
use App\Support\PakistanId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * "List as Skilled Labour" in the app: the same details, rules and saving as
 * the website's dashboard page (SkilledLabourListingService).
 *
 *   GET    /api/candidate/skilled-labour             own listing (or null) + form values and lists
 *   POST   /api/candidate/skilled-labour             list yourself (multipart, for the pictures)
 *   POST   /api/candidate/skilled-labour/update      change it; goes back for approval
 *   POST   /api/candidate/skilled-labour/visibility  hidden: 1 hide, 0 show again
 *   DELETE /api/candidate/skilled-labour             delete it with its pictures
 *
 * Update is a POST because PHP does not read files from a multipart PUT.
 */
class CandidateSkilledLabourController extends Controller
{
    public function __construct()
    {
        // riders sign in with the same API and own the listings they
        // registered for other people: never open those here
        $this->middleware(function (Request $request, $next) {
            $user = $request->user();

            return $user->role === 'candidate' && $user->candidate
                ? $next($request)
                : $this->error('not_candidate', __('Only candidates can list themselves as skilled labour.'), 403);
        });
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $labor = SkilledLabourListingService::find($user);

        $values = SkilledLabourListingService::values($user, $labor)
            + ['vage_per_day' => null, 'work_location' => null, 'description' => null];
        $values['cnic'] = PakistanId::formatCnic($values['cnic']);
        $photo = $labor ? $labor->image : SkilledLabourListingService::profilePhotoPath($user);
        $named = fn (array $list) => collect($list)->map(fn ($name, $id) => ['id' => $id, 'name' => __($name)])->values();

        return response()->json([
            'status' => true,
            'message' => $labor ? $this->stateText($labor) : __('You are not listed as skilled labour yet.'),
            'data' => [
                'listing' => $labor ? $this->listing($labor) : null,
                // what to fill the form with: the listing, or the profile for a new one
                'values' => array_map(fn ($value) => $value === '' ? null : $value, $values),
                // the picture used when no new "image" is sent
                'photo_url' => $this->url($photo),
                // the pictures that must be sent with the form
                'required_files' => SkilledLabourListingService::requiredFiles($user, $labor),
                'options' => [
                    'professions' => SkilledLabour::professionOptions([$labor?->profession_id])
                        ->map(fn ($profession) => ['id' => $profession->id, 'name' => $profession->name])->values(),
                    // work_location is the city name itself; an older listing's own value stays allowed
                    'work_locations' => collect(SkilledLabour::cities())->push($labor?->work_location)->filter()->unique()->values(),
                    'genders' => $named(SkilledLabourListingService::GENDERS),
                    'marital_statuses' => $named(SkilledLabourListingService::MARITAL_STATUSES),
                ],
                'limits' => [
                    'image_max_kb' => SkilledLabourListingService::IMAGE_MAX_KB,
                    'description_max' => 5000,
                    'birth_date_format' => 'YYYY-MM-DD',
                ],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (SkilledLabourListingService::find($user)) {
            return $this->alreadyListed();
        }

        $data = $this->validated($request, null);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $labor = SkilledLabourListingService::create($user, $data, $request);

        return $labor
            ? $this->saved($labor, __('Your skilled labour listing has been submitted. It will be shown on the website after admin approval.'), 201)
            : $this->alreadyListed();
    }

    public function update(Request $request)
    {
        if (! $labor = SkilledLabourListingService::find($request->user())) {
            return $this->notListed();
        }

        $data = $this->validated($request, $labor);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        SkilledLabourListingService::update($labor, $data, $request);

        return $this->saved($labor, __('Your listing has been updated and sent to admin for approval again.'));
    }

    public function visibility(Request $request)
    {
        if (! $labor = SkilledLabourListingService::find($request->user())) {
            return $this->notListed();
        }

        $validator = Validator::make($request->only('hidden'), ['hidden' => 'required|boolean']);
        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        return $this->saved($labor, SkilledLabourListingService::setHidden($labor, (bool) $validator->validated()['hidden']));
    }

    public function destroy(Request $request)
    {
        if (! $labor = SkilledLabourListingService::find($request->user())) {
            return $this->notListed();
        }

        $labor->deleteWithFiles();

        return response()->json([
            'status' => true,
            'message' => __('Your skilled labour listing has been deleted.'),
            'data' => ['listing' => null],
        ]);
    }

    private function validated(Request $request, ?SkilledLabour $labor): array|JsonResponse
    {
        SkilledLabourListingService::normalize($request);
        $validator = Validator::make($request->all(), ...SkilledLabourListingService::rules($request->user(), $labor));

        return $validator->fails() ? $this->invalid($validator) : $validator->validated();
    }

    private function saved(SkilledLabour $labor, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => ['listing' => $this->listing($labor->fresh())],
        ], $status);
    }

    /** The owner's view of their listing, with the CNIC pictures only they and the admin see. */
    private function listing(SkilledLabour $labor): array
    {
        $values = SkilledLabourListingService::values($labor->user, $labor);

        return [
            'id' => $labor->id,
            // hidden (by the candidate), approved (on the website and in the app) or pending
            'state' => $this->state($labor),
            'state_text' => $this->stateText($labor),
            'approved' => (bool) $labor->status,
            'hidden' => (bool) $labor->hidden_by_owner,
        ] + $values + [
            'profession' => $labor->profession?->name,
            'image_url' => $this->url($labor->image),
            'cnic_front_image_url' => $this->url($labor->cnic_front_image),
            'cnic_back_image_url' => $this->url($labor->cnic_back_image),
            'created_at' => $labor->created_at,
            'updated_at' => $labor->updated_at,
        ];
    }

    private function state(SkilledLabour $labor): string
    {
        return match (true) {
            $labor->hidden_by_owner => 'hidden',
            (bool) $labor->status => 'approved',
            default => 'pending',
        };
    }

    /** The same words as the website's status box. */
    private function stateText(SkilledLabour $labor): string
    {
        return match ($this->state($labor)) {
            'hidden' => trim(__('You have hidden your listing, so people cannot see it now.').' '
                .($labor->status ? '' : __('It is also still waiting for admin approval.'))),
            'approved' => __('Your listing is live on the Skilled Helper page.'),
            'pending' => __('Your listing will be shown on the website after an admin approves it.'),
        };
    }

    private function url(?string $path): ?string
    {
        return $path ? asset(str_replace(chr(92), '/', $path)) : null;
    }

    private function alreadyListed(): JsonResponse
    {
        return $this->error('already_listed', __('You are already listed as skilled labour.'), 409);
    }

    private function notListed(): JsonResponse
    {
        return $this->error('not_listed', __('You are not listed as skilled labour yet.'), 404);
    }

    private function invalid($validator): JsonResponse
    {
        return response()->json(['status' => false, 'errors' => $validator->messages()], 422);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['status' => false, 'code' => $code, 'message' => $message], $status);
    }
}
