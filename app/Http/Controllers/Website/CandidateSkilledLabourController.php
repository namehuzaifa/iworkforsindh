<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\SkilledLabour;
use App\Services\Candidate\SkilledLabourListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A candidate lists themself as a skilled labourer from their dashboard.
 * Same details as the rider form; the listing stays hidden until an admin
 * approves it (status 1) on Admin > Skilled Labors. Any edit sends it back
 * for approval. The candidate can hide their listing from the website or
 * delete it (listings registered by riders are never deleted).
 *
 * The rules and saving are in SkilledLabourListingService, shared with the
 * app (Api\CandidateSkilledLabourController).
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

        if (SkilledLabourListingService::create(Auth::user(), $this->validated($request, null), $request)) {
            flashSuccess(__('Your skilled labour listing has been submitted. It will be shown on the website after admin approval.'));
        }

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

        SkilledLabourListingService::update($labor, $this->validated($request, $labor), $request);

        flashSuccess(__('Your listing has been updated and sent to admin for approval again.'));

        return redirect()->route('candidate.skilled-labour.show');
    }

    /**
     * Hide the listing from the website, or show it again.
     */
    public function visibility(Request $request)
    {
        $labor = $this->listing();

        if (! $labor) {
            return redirect()->route('candidate.skilled-labour.show');
        }

        $hidden = $request->validate(['hidden' => 'required|boolean'])['hidden'];
        flashSuccess(SkilledLabourListingService::setHidden($labor, (bool) $hidden));

        return redirect()->route('candidate.skilled-labour.show');
    }

    /**
     * The candidate removes their listing for good (with its photo and CNIC
     * pictures). They can list themself again later.
     */
    public function destroy()
    {
        $labor = $this->listing();

        if ($labor) {
            $labor->deleteWithFiles();
            flashSuccess(__('Your skilled labour listing has been deleted.'));
        }

        return redirect()->route('candidate.skilled-labour.show');
    }

    /**
     * The candidate's own listing (one per candidate).
     */
    private function listing(): ?SkilledLabour
    {
        return SkilledLabourListingService::find(Auth::user());
    }

    private function validated(Request $request, ?SkilledLabour $labor): array
    {
        SkilledLabourListingService::normalize($request);

        return $request->validate(...SkilledLabourListingService::rules(Auth::user(), $labor));
    }

    private function formData(?SkilledLabour $labor): array
    {
        $user = Auth::user();

        return [
            'labor' => $labor,
            'prefill' => SkilledLabourListingService::values($user, $labor),
            'professions' => SkilledLabour::professionOptions([$labor?->profession_id]),
            'profilePhoto' => $labor ? null : SkilledLabourListingService::profilePhotoPath($user),
            'profileProfession' => $labor ? null : SkilledLabourListingService::profileProfession($user),
        ];
    }
}
