<?php

use App\Http\Controllers\Api\AttributeController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\CandidateJobsController;
use App\Http\Controllers\Api\CandidateProfileCompletionController;
use App\Http\Controllers\Api\CandidateSkilledLabourController;
use App\Http\Controllers\Api\CloudMessageController;
use App\Http\Controllers\Api\FollowCompanyController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\PushTopicController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\SkilledLabourController;
use App\Http\Controllers\CoursesController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CounselingController;
use App\Http\Controllers\Api\CompanyJobsController;
use App\Http\Controllers\Api\LocalizationController;
use App\Http\Controllers\Api\ScraperJobController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\WebsiteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::fallback(function(){
    return response()->json([
        'status' => false,
        'message' => 'API route not found.',
    ], 404);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user()->makeVisible('nic'); // the own CNIC
});

Route::controller(WebsiteController::class)->group(function () {
    Route::get('/home', 'home');
    Route::get('/about', 'about');
    Route::get('/jobs', 'jobs');
    Route::get('/jobs/{job:slug}', 'jobDetails');
    Route::get('/candidates', 'candidates');
    // name, phone, email, CNIC: only with a login
    Route::get('/candidates/{username}', 'candidateDetails')->middleware('auth:sanctum');
    Route::get('/companies', 'companies');
    Route::get('/companies/{username}', 'companyDetails');
    Route::get('/posts', 'posts')->name('posts');
    Route::get('/post/{post:slug}', 'postDetails');
    Route::post('/comment/{post:slug}/store', 'comment')->middleware('auth:sanctum');
    Route::get('/pricing', 'pricing');
    Route::get('/faq', 'faq');
    Route::get('/terms-condition', 'termsCondition');
    Route::get('/privacy-policy', 'privacyPolicy');
    Route::get('/refund-policy', 'refundPolicy');
    // Contact form; it emails every admin, so it is rate limited (see RouteServiceProvider)
    Route::post('/contact', 'contact')->middleware('throttle:contact');
    Route::get('/page-list', 'pageList');

   
});

    Route::get('/courses', [CoursesController::class, 'apiIndex']);

    Route::get('/skill-labors', [SkilledLabourController::class, 'index']);
    Route::get('/skill-labors/{labor}', [SkilledLabourController::class, 'show']); // fetching single labor details
    
    
// ─────────────────────────────────────────────────────────────────────────────
// Career Counseling — Public Routes (no auth required)
// ─────────────────────────────────────────────────────────────────────────────
Route::controller(CounselingController::class)->prefix('counseling')->group(function () {
    Route::get('/categories', 'categories');                           // All categories
    Route::get('/sessions', 'sessions');                               // Active sessions list (search, filter)
    Route::get('/sessions/{session}', 'sessionDetail');                // Single session detail
    Route::get('/sessions/{session}/slots', 'sessionSlots');           // Available time slots for a date
});

// ─────────────────────────────────────────────────────────────────────────────
// Job Scraper — authenticated by the X-API-KEY header, not a user login
// ─────────────────────────────────────────────────────────────────────────────
Route::post('/scraper/jobs', [ScraperJobController::class, 'store'])->middleware('api_scraper');

Route::post('/social-media-authentication', [SocialAuthController::class, 'socialAuthentication']);

Route::get('/localizations/{locale}/strings', [LocalizationController::class, 'getStrings']);
Route::controller(AttributeController::class)->group(function () {
    Route::get('/languages', 'languageList');
    Route::get('/change-language/{code}', 'changeLanguage');
    Route::get('/language/translations', 'fetchTranslations');
    // Route::get('/default/attributes', 'defaultAttributes');
    Route::get('/countries', 'countries');
    Route::get('/change-country/{countryId}', 'changeCountry');
    Route::get('/currencies', 'currencies');
    Route::get('/change-currency/{code}', 'changeCurrency');
    Route::get('/categories', 'categories');
    Route::get('/job-roles', 'job_roles');
    Route::get('/experiences', 'experiences');
    Route::get('/educations', 'educations');
    Route::get('/job-types', 'job_types');
    // options for the industry_type / organization_type filters of /api/companies
    Route::get('/industry-types', 'industry_types');
    Route::get('/organization-types', 'organization_types');
    Route::get('/popular-tags', 'popular_tags');
    Route::get('/professions', 'professions');
    Route::get('/current-session', 'currentSession');
});

// Authentication Apis
Route::controller(AuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::post('/register', 'register');
    Route::get('/profile', 'profile')->middleware('auth:sanctum');
    Route::post('/logout', 'logout')->middleware('auth:sanctum');
    // Password Reset Emails
    Route::post('/password/email', 'sendResetCodeEmail');
    Route::post('/password/reset', 'reset');
    Route::get('/user-info', 'getUserInfo');
});

// Sign-up with an emailed 6-digit code, as on the website: the account is
// created only after the code is verified (see Api\RegistrationController)
Route::controller(RegistrationController::class)->prefix('register')->middleware('throttle:app-signup')->group(function () {
    Route::post('/start', 'start');
    Route::post('/verify', 'verify');
    Route::post('/resend', 'resend');
});

// "Continue with Google" in the app: the app sends the Google ID token, no
// email code (see Api\GoogleAuthController)
Route::controller(GoogleAuthController::class)->prefix('auth/google')->middleware('throttle:app-signup')->group(function () {
    Route::post('/', 'login');
    Route::post('/register', 'register');
});

// Cadidate and Company common apis
Route::middleware('auth:sanctum')->group(function () {
    Route::controller(WebsiteController::class)->group(function () {
        Route::get('/notifications', 'getAllNotification');
        Route::post('/notifications/read-all', 'markAllNotificationsRead');
        Route::post('/notifications/{id}/read', 'markNotificationRead');
    });

    //store device token for auth user
    Route::post('/store-token', [CloudMessageController::class, 'storeToken'])->name('store.token');

    //send notification to auth user
    Route::post('/send-notification', [CloudMessageController::class, 'sendNotification']);

    // "send-notification-all-users" was removed: it let any signed-in user push
    // to every stored device. Broadcasts go through Admin > Push Notifications.
});

//store device token for anonymous user
Route::post('/store-token-anonymous-user', [CloudMessageController::class, 'storeTokenAnonymous'])->name('store.token.anonymous.user');

// FCM topics the app subscribes to while Job alerts is on (guest or signed in)
Route::get('/push/topics', [PushTopicController::class, 'index']);

// "Complete your profile" in the app (same form as the website)
Route::middleware('auth:sanctum')->prefix('candidate')->controller(CandidateProfileCompletionController::class)->group(function () {
    Route::get('/complete-profile', 'show');
    Route::post('/complete-profile', 'store');
});

// Candidates following companies (followers get a push when it posts a job)
Route::middleware(['auth:sanctum', 'api_candidate_profile'])->prefix('candidate')->group(function () {
    Route::get('/followed-companies', [FollowCompanyController::class, 'index']);
    Route::post('/companies/{company}/follow', [FollowCompanyController::class, 'toggle']);
});

//  Candidate Apis (api_candidate_profile: complete profile first, see config/mobileapp.php)
Route::middleware(['auth:sanctum', 'api_candidate_profile'])->prefix('candidate')->group(function () {
    Route::controller(WebsiteController::class)->group(function () {
        Route::get('/jobs', 'ifLoggedinCadidateJobs');
        Route::get('/jobs/{job:slug}', 'jobDetails');
    });
    //  Candidate Dashboard Apis
    Route::controller(CandidateController::class)->group(function () {
        Route::get('/', 'candidate');
        Route::get('/dashboard', 'dashboard');
        Route::get('/settings', 'fetchSettings');
        Route::post('/settings', 'updateSettings');
        // Route::delete('/settings', 'deleteSettings');
        Route::get('/resumes', 'getResumes');
        Route::get('/resumes/{id}', 'getResumeById');
        Route::post('/upload-resume', 'uploadResume');
        Route::post('/update-resume/{id}', 'updateResume');
        Route::delete('/delete-resume/{id}', 'deleteResume');
    });
    //  Candidate Jobs Apis
    Route::controller(CandidateJobsController::class)->group(function () {
        Route::get('/applied-jobs', 'appliedjobs');
        Route::get('/favorite-jobs', 'favoritejobs');
        Route::post('/jobs/{job}/bookmark', 'bookmarkedJob');
        Route::post('/jobs/apply', 'jobApply');
        Route::get('/job-alert', 'jobAlerts');
    });
    // List yourself as a skilled labourer, as on the website (admin approves)
    Route::controller(CandidateSkilledLabourController::class)->prefix('skilled-labour')->group(function () {
        Route::get('/', 'show');
        Route::post('/', 'store');
        Route::post('/update', 'update');
        Route::post('/visibility', 'visibility');
        Route::delete('/', 'destroy');
    });
    
    // ─────────────────────────────────────────────────────────────────────────
    // Career Counseling — Candidate Authenticated Routes
    // ─────────────────────────────────────────────────────────────────────────
    Route::controller(CounselingController::class)->prefix('counseling')->group(function () {
        Route::post('/book', 'book');                                           // Book a session slot
        Route::get('/bookings', 'myBookings');                                  // My bookings (upcoming + past)
        Route::post('/bookings/{booking}/reschedule', 'reschedule');            // Reschedule a booking
        Route::post('/bookings/{booking}/cancel', 'cancelBooking');             // Cancel a booking
        Route::post('/bookings/{booking}/counselor-absent', 'counselorAbsent'); // The counselor did not come
        Route::post('/bookings/{booking}/was-there', 'wasThere');               // "I was there" (counselor said absent)
        Route::post('/bookings/{booking}/review', 'storeReview');               // Submit review (completed, or counselor absent)
    });
});

//  company Apis
Route::middleware(['auth:sanctum', 'api_company', 'api_has_plan'])->prefix('company')->group(function () {
    //  company Dashboard Apis
    Route::controller(CompanyController::class)->group(function () {
        Route::get('/', 'company')->withoutMiddleware('api_has_plan');
        Route::get('/dashboard', 'dashboard')->withoutMiddleware('api_has_plan');
        Route::get('/plan', 'plan')->withoutMiddleware('api_has_plan');
        Route::get('/plan-limit', 'planLimit')->withoutMiddleware('api_has_plan');
        Route::post('/bookmark/candidate', 'bookmarkCandidate');
        Route::get('/bookmark/candidates', 'fetchBookmarkCandidates');
        Route::get('/bookmark/categories', 'fetchBookmarkCategories');
        Route::post('/bookmark/categories', 'storeBookmarkCategories');
        Route::get('/bookmark/categories/{category}/edit', 'editBookmarkCategories');
        Route::put('/bookmark/categories/{category}', 'updateBookmarkCategories');
        Route::delete('/bookmark/categories/{category}', 'deleteBookmarkCategories');
        Route::get('/create/job', 'createJob');
        Route::post('/store/job', 'storeJob');
        Route::get('/edit/{job:slug}/job', 'editJob');
        Route::post('/update/job/{job:id}', 'updateJob');
        Route::post('/promote/job', 'promoteJob');
        Route::post('/clone/job', 'cloneJob');
        Route::post('/change-status/job', 'changeJobStatus');
        Route::get('/application/group', 'fetchApplicationGroup');
        Route::post('/application/group', 'storeApplicationGroup');
        Route::put('/application/group/{group}', 'updateApplicationGroup');
        Route::delete('/application/group/{group}', 'deleteApplicationGroup');
        Route::get('/account-progress', 'fetchAccountProgress')->withoutMiddleware('api_has_plan');
        Route::post('/account-progress', 'submitAccountProgress')->withoutMiddleware('api_has_plan');
        Route::get('/download-invoice/{id}', 'downloadInvoice');
        Route::get('/social-links', 'getSocialLinks')->withoutMiddleware('api_has_plan');
    });

    Route::controller(CompanyJobsController::class)->prefix('job')->group(function () {
        Route::get('/', 'getJobs');
        Route::get('/{id}/applications', 'applications');
        Route::post('/applications/{id}/group-update', 'applicationGroupUpdate');
        Route::get('/download-cv/{id}', 'downloadCv');
    });

});
