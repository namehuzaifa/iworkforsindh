<?php

namespace App;

use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Api\CompanyController as ApiCompanyController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Payment\PayPalController;
use App\Http\Controllers\SkilledLabourController;
use App\Http\Controllers\CoursesController;
use App\Http\Controllers\Website\CandidateController;
use App\Http\Controllers\Website\CandidateSkilledLabourController;
use App\Http\Controllers\Website\CompanyController;
use App\Http\Controllers\Website\CompanyVerifyDocuments;
use App\Http\Controllers\Website\CounselingController;
use App\Http\Controllers\Website\CounselingBookingController;
use App\Http\Controllers\Website\CounselorInvitationController;
use App\Http\Controllers\Website\ThemePreviewController;
use App\Http\Controllers\Website\GlobalController;
use App\Http\Controllers\Website\MessengerController;
use App\Http\Controllers\Website\WebsiteController;
use App\Http\Controllers\Website\CertificateVerifyController;
use App\Http\Requests\EmailVerificationUpdateRequest;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// =====================================================================
// =============================Authentication Routes===================
// ======================================================================
if (!app()->runningInConsole()) {
    Auth::routes(['verify' => setting('email_verification')]);
} else {
    Auth::routes(['verify' => false]);
}

// Sign-up: the account is created only after the code emailed to the
// address is typed in
Route::controller(\App\Http\Controllers\Auth\RegisterController::class)->prefix('register/verify')->name('register.verify')->group(function () {
    Route::get('/', 'showVerifyForm');
    Route::post('/', 'verifyCode')->middleware('throttle:20,1')->name('.submit');
    Route::post('/resend', 'resendCode')->middleware('throttle:6,1')->name('.resend');
    Route::post('/cancel', 'cancelPending')->name('.cancel');
});

// Email Verification
Route::get('/mobile', function () {
    return view('frontend.pages.mobile');
});

// Email Verification
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    if (authUser()->role == 'company') {
        return redirect()->route('company.dashboard', ['verified' => true]);
    } else {
        return redirect()->route('candidate.dashboard', ['verified' => true]);
    }
})->middleware(['auth', 'signed'])->name('verification.verify');

// Email Verification Update
Route::get('/email/verify/update/{id}/{newEmail}', function (EmailVerificationUpdateRequest $request, $id, $newEmail) {
    if (!$request->hasValidSignature()) {
        abort(401);
    }
    $request->fulfill($newEmail);

    if (authUser()->role == 'company') {
        return redirect()->route('company.dashboard', ['verified' => true]);
    } else {
        return redirect()->route('candidate.dashboard', ['verified' => true]);
    }
})->middleware(['auth', 'signed'])->name('email.verification.update.verify');

// Social Authentication
Route::controller(SocialLoginController::class)->group(function () {
    // someone new from Google gives the details every account needs
    Route::get('/auth/social/register', 'showRegisterForm')->name('social.register.form');
    Route::post('/auth/social/register', 'register')->name('social.register');
    Route::get('/auth/social/cancel', 'cancel')->name('social.register.cancel');
    Route::get('/auth/{provider}/redirect', 'redirect')->name('social.login');
    Route::get('/auth/{provider}/callback', 'callback');
});

// =====================================================================
// =============================Guest Routes=============================
// ======================================================================
Route::controller(WebsiteController::class)->name('website.')->group(function () {
    Route::get('/', 'index')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/plans', 'pricing')->name('plan');
    Route::get('/plans/{label}', 'planDetails')->name('plan.details');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/terms-condition', 'termsCondition')->name('termsCondition');
    Route::get('/privacy-policy', 'privacyPolicy')->name('privacyPolicy');
    // public, no login: how to delete an account (linked from Google Play)
    Route::view('/delete-account', 'frontend.pages.delete-account')->name('deleteAccount');
    Route::get('/refund-policy', 'refundPolicy')->name('refundPolicy');
    Route::get('/coming-soon', 'comingSoon')->name('comingsoon');
    Route::get('/careerjet/jobs', 'careerjetJobs')->name('careerjet.job');
    Route::get('/indeed/jobs', 'indeedJobs')->name('indeed.job');
    Route::get('/jobs', 'jobs')->name('job');
    Route::get('/loadmore', 'loadmore');
    Route::get('/jobs/category/{category}', 'jobsCategory')->name('job.category.slug');
    // before /job/{slug}, or "autocomplete" is looked up as a job
    Route::get('job/autocomplete', 'jobAutocomplete')->name('job.autocomplete');
    Route::get('/job/{job:slug}', 'jobDetails')->name('job.details');
    Route::get('/jobs/{job:slug}/bookmark', 'toggleBookmarkJob')->name('job.bookmark')->middleware('user_active');
    Route::post('/jobs/apply', 'toggleApplyJob')->name('job.apply')->middleware('user_active');
    Route::get('/candidates', 'candidates')->name('candidate');
    Route::get('/candidates/{candidate:username}', 'candidateDetails')->name('candidate.details');
    Route::get('/candidate/profile/details', 'candidateProfileDetails')->name('candidate.profile.details');
    Route::get('/candidate/application/profile/details', 'candidateApplicationProfileDetails')->name('candidate.application.profile.details');
    Route::get('/candidates/download/cv/{resume}', 'candidateDownloadCv')->name('candidate.download.cv');
    Route::get('/employers', 'employees')->name('company');
    Route::get('/employer/{user:username}', 'employersDetails')->name('employe.details');
    Route::get('/posts', 'posts')->name('posts');
    Route::get('/post/{post:slug}', 'post')->name('post');
    Route::post('/comment/{post:slug}/add', 'comment')->name('comment');
    Route::post('/markasread/single/notification', 'markReadSingleNotification')->name('markread.notification');
    Route::post('/set/session', 'setSession')->name('set.session');
    Route::get('/selected/country', 'setSelectedCountry')->name('set.country');
    Route::get('/selected/country/remove', 'removeSelectedCountry')->name('remove.country');
    Route::post('/job/benefits/create', 'jobBenefitCreate')->name('job.benefit.create');
    Route::get('success-transaction', 'successTransaction')->name('paypal.successTransaction');
    Route::get('mollie-success-web', 'paymentSuccess')->name('mollie.success');
});

Route::middleware(['auth', 'user_active', 'restrict.rider'])->group(function () {
    Route::get('/skilled-labour/create', [SkilledLabourController::class, 'create'])->name('skilled-labour.create');
    Route::post('/skilled-labour', [SkilledLabourController::class, 'store'])->name('skilled-labour.store');
    Route::get('skilled-labour/{labor}/edit', [SkilledLabourController::class, 'edit'])->name('skilled-labour.edit');
    Route::put('skilled-labour/{labor}', [SkilledLabourController::class, 'update'])->name('skilled-labour.update');
    Route::delete('skilled-labour/{labor}', [SkilledLabourController::class, 'destroy'])->name('skilled-labour.destroy');

    Route::get('rider/{rider}/edit', [SkilledLabourController::class, 'editRider'])->name('rider.edit');
    Route::put('rider/{rider}', [SkilledLabourController::class, 'updateRider'])->name('rider.update');
});
Route::get('/skilled-helper', [SkilledLabourController::class, 'index'])->name('skilled-labour.index');
Route::get('/skilled-helper/{labor}', [SkilledLabourController::class, 'show'])->name('skilled-labour.show'); // fetching single labor details

// courses
Route::middleware(['auth', 'user_active', 'restrict.course_manager'])->group(function () {
    // Route::get('/', [CoursesController::class, 'index'])->name('courses.index');
    Route::get('/courses/create', [CoursesController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CoursesController::class, 'store'])->name('courses.store');
    Route::get('/courses/{course}/edit', [CoursesController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [CoursesController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CoursesController::class, 'destroy'])->name('courses.destroy');
    Route::patch('/courses/{course}/toggle', [CoursesController::class, 'toggleStatus'])->name('courses.toggle');

});

Route::get('/all-courses', [CoursesController::class, 'index'])->name('courses.index');

// Look at a website theme before it is switched on (signed link from Admin > Settings > Theme)
Route::get('/theme-preview/stop', [ThemePreviewController::class, 'stop'])->name('theme.preview.stop');
Route::get('/theme-preview/{theme}', [ThemePreviewController::class, 'start'])->name('theme.preview')->middleware('signed:relative');

// Public Counseling Sessions
Route::get('/counseling-sessions', [CounselingBookingController::class, 'index'])->name('counseling.sessions');
Route::get('/counseling-sessions/{session}', [CounselingBookingController::class, 'show'])->name('counseling.session.show');
Route::post('/counseling/slots', [CounselingBookingController::class, 'getSlots'])->name('counseling.slots');
Route::post('/counseling/book', [CounselingBookingController::class, 'book'])->name('counseling.book')->middleware(['auth:user', 'verified']);

// A counselor invited by the admin sets up the account from the emailed link (no login needed)
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/counselor-invitation/{token}', [CounselorInvitationController::class, 'show'])->name('counselor.invitation.show');
    Route::post('/counselor-invitation/{token}', [CounselorInvitationController::class, 'accept'])->name('counselor.invitation.accept');
});


Route::get('/resume-maker', function () {
    return view('cv.index');
})->name('resume-maker');

// ======================================================================
// =============================Authenticated Routes=====================
// ======================================================================
Route::middleware(['auth:user', 'verified'])->group(function () {
    // Dashboard Route
    Route::get('/user/dashboard', [WebsiteController::class, 'dashboard'])->name('user.dashboard');

    Route::post('/user/notification/read', [WebsiteController::class, 'notificationRead'])->name('user.notification.read');

    // Candidate Routes
    Route::controller(CandidateController::class)->prefix('candidate')->middleware(['candidate', 'candidate.profile'])->name('candidate.')->group(function () {
        // the one page open before the profile is complete
        Route::get('complete-profile', [\App\Http\Controllers\Website\CandidateProfileCompletionController::class, 'show'])->name('complete-profile');
        Route::post('complete-profile', [\App\Http\Controllers\Website\CandidateProfileCompletionController::class, 'store'])->name('complete-profile.store');

        Route::get('dashboard', 'dashboard')->name('dashboard');
        Route::get('applied-jobs', 'appliedjobs')->name('appliedjob');
        Route::get('bookmarks', 'bookmarks')->name('bookmark');
        Route::post('companies/{company}/follow', 'bookmarkCompany')->name('company.follow')->middleware('user_active');
        Route::get('settings', 'setting')->name('setting');
        Route::put('settings/update', 'settingUpdate')->name('settingUpdate');
        Route::get('/all/notifications', 'allNotification')->name('allNotification');
        Route::get('/job/alerts', 'jobAlerts')->name('job.alerts');
        Route::post('/resume/store', 'resumeStore')->name('resume.store');
        Route::post('/resume/store/ajax', 'resumeStoreAjax')->name('resume.store.ajax');
        Route::post('/get/resume/ajax', 'getResumeAjax')->name('get.resume.ajax');
        Route::post('/resume/update', 'resumeUpdate')->name('resume.update');
        Route::delete('/resume/delete/{resume}', 'resumeDelete')->name('resume.delete');
        Route::post('/experiences/store', 'experienceStore')->name('experiences.store');
        Route::put('/experiences/update', 'experienceUpdate')->name('experiences.update');
        Route::delete('/experiences/{experience}', 'experienceDelete')->name('experiences.destroy');
        Route::post('/educations/store', 'educationStore')->name('educations.store');
        Route::put('/educations/update', 'educationUpdate')->name('educations.update');
        Route::delete('/educations/{education}', 'educationDelete')->name('educations.destroy');
        Route::post('/cv/show', 'cvShow')->name('cv.show');

        // Candidate Counseling Bookings
        Route::get('counseling-bookings', [CounselingBookingController::class, 'myBookings'])->name('counseling.bookings');
        Route::post('counseling-bookings/{booking}/cancel', [CounselingBookingController::class, 'cancelBooking'])->name('counseling.booking.cancel');

        // Reschedule
        Route::get('counseling-bookings/{booking}/reschedule', [CounselingBookingController::class, 'editBooking'])->name('counseling.booking.edit');
        Route::put('counseling-bookings/{booking}/reschedule', [CounselingBookingController::class, 'updateBooking'])->name('counseling.booking.update');

        // The counselor did not come / "I was there"
        Route::post('counseling-bookings/{booking}/counselor-absent', [CounselingBookingController::class, 'counselorAbsent'])->name('counseling.booking.absent');
        Route::post('counseling-bookings/{booking}/was-there', [CounselingBookingController::class, 'wasThere'])->name('counseling.booking.was-there');

        // Reviews
        Route::post('counseling-bookings/{booking}/review', [CounselingBookingController::class, 'storeReview'])->name('counseling.booking.review');

        // List yourself as a skilled labourer (admin approves)
        Route::get('skilled-labour', [CandidateSkilledLabourController::class, 'show'])->name('skilled-labour.show');
        Route::post('skilled-labour', [CandidateSkilledLabourController::class, 'store'])->name('skilled-labour.store');
        Route::get('skilled-labour/edit', [CandidateSkilledLabourController::class, 'edit'])->name('skilled-labour.edit');
        Route::put('skilled-labour', [CandidateSkilledLabourController::class, 'update'])->name('skilled-labour.update');
        Route::post('skilled-labour/visibility', [CandidateSkilledLabourController::class, 'visibility'])->name('skilled-labour.visibility');
        Route::delete('skilled-labour', [CandidateSkilledLabourController::class, 'destroy'])->name('skilled-labour.destroy');
    });

    // Company Routes
    Route::controller(CompanyController::class)->prefix('company')->middleware(['company', 'has_plan'])->name('company.')->group(function () {
        Route::middleware('company.profile')->group(function () {
            Route::get('dashboard', 'dashboard')->name('dashboard');
            Route::get('plans', 'plan')->name('plan')->middleware('user_active');
            Route::post('download/transaction/invoice/{transaction}', 'downloadTransactionInvoice')->name('transaction.invoice.download');
            Route::get('view/transaction/invoice/{transaction:order_id}', 'viewTransactionInvoice')->name('transaction.invoice.view');
            Route::get('my-jobs', 'myjobs')->name('myjob')->withoutMiddleware('has_plan');
            Route::get('pending-edited-jobs', 'pendingEditedJobs')->name('pending.edited.jobs');
            Route::get('create/pay-per-job', 'payPerJob')->name('job.payPerJobCreate')->withoutMiddleware('has_plan');
            Route::post('/store/payper/job', 'storePayPerJob')->name('payperjob.store')->withoutMiddleware('has_plan');
            Route::get('create/job', 'createJob')->name('job.create')->middleware('user_active');
            Route::post('/store/job', 'storeJob')->name('job.store');
            Route::get('/job/payment', 'payPerJobPayment')->name('payperjob.payment')->withoutMiddleware('has_plan');
            Route::get('/promote/job/{job:slug}', 'showPromoteJob')->name('job.promote.show');
            Route::get('/promote/{job:slug}', 'jobPromote')->name('promote');
            Route::get('/clone/{job:slug}', 'jobClone')->name('clone');
            Route::post('/promote/job/{jobCreated}', 'promoteJob')->name('job.promote');
            Route::get('edit/{job:slug}/job', 'editJob')->name('job.edit')->withoutMiddleware('has_plan');
            Route::post('make/job/expire/{job}', 'makeJobExpire')->name('job.make.expire');
            Route::post('make/job/active/{job}', 'makeJobActive')->name('job.make.active');
            Route::put('/update/{job:slug}/job', 'updateJob')->name('job.update')->withoutMiddleware('has_plan');
            Route::get('job/applications', 'jobApplications')->name('job.application');
            Route::put('applications/sync', 'applicationsSync')->name('application.sync');
            Route::post('applications/column/store', 'applicationColumnStore')->name('applications.column.store');
            Route::delete('applications/group/delete/{group}', 'applicationColumnDelete')->name('applications.column.delete');
            Route::put('applications/group/update', 'applicationColumnUpdate')->name('applications.column.update');
            Route::delete('delete/{job:id}/application', 'destroyApplication')->name('application.delete');
            Route::get('bookmarks', 'bookmarks')->name('bookmark');
            Route::get('settings', 'setting')->name('setting')->withoutMiddleware('has_plan');
            Route::put('settings/update', 'settingUpdateInformation')->name('settingUpdateInformation')->withoutMiddleware('has_plan');
            Route::get('/all/notifications', 'allNotification')->name('allNotification');
            Route::post('applications/group/store', 'applicationsGroupStore')->name('applications.group.store');
            Route::put('applications/group/update/{group}', 'applicationsGroupUpdate')->name('applications.group.update');
            Route::delete('applications/group/destroy/{group}', 'applicationsGroupDestroy')->name('applications.group.destroy');
            Route::post('/questions', 'storeQuestion')->name('questions.store');
            Route::get('/questions', 'manageQuestion')->name('questions.manage');
            Route::post('/questions/featureToggle', 'featureToggle')->name('questions.featureToggle');
            Route::delete('/questions/{question}', 'deleteQuestion')->name('questions.delete');
        });

        Route::post('/company/bookmark/{candidate}', 'companyBookmarkCandidate')->name('companybookmarkcandidate')->middleware('user_active');
        Route::get('account-progress', 'accountProgress')->name('account-progress')->withoutMiddleware('has_plan');
        Route::put('/profile/complete/{id}', 'profileCompleteProgress')->name('profile.complete')->withoutMiddleware('has_plan');
        Route::get('/bookmark/categories', 'bookmarkCategories')->name('bookmark.category.index');
        Route::post('/bookmark/categories/store', 'bookmarkCategoriesStore')->name('bookmark.category.store');
        Route::get('/bookmark/categories/edit/{category}', 'bookmarkCategoriesEdit')->name('bookmark.category.edit');
        Route::put('/bookmark/categories/update/{category}', 'bookmarkCategoriesUpdate')->name('bookmark.category.update');
        Route::delete('/bookmark/categories/destroy/{category}', 'bookmarkCategoriesDestroy')->name('bookmark.category.destroy');
        Route::post('username/change', 'usernameUpdate')->name('username.change');
    });

    Route::prefix('company')->middleware(['company', 'has_plan'])->group(function () {
        Route::get('verify-documents', [CompanyVerifyDocuments::class, 'index'])->name('company.verify.documents.index');
        Route::post('verify-documents', [CompanyVerifyDocuments::class, 'store'])->name('company.verify.documents.store');
    });

    // Counselor Routes
    Route::prefix('counselor')->middleware(['counselor'])->name('counselor.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\Website\CounselorController::class, 'dashboard'])->name('dashboard');
        Route::post('photo', [\App\Http\Controllers\Website\CounselorController::class, 'updatePhoto'])->name('photo.update');
        
        // Counseling Routes
        Route::get('counseling', [CounselingController::class, 'index'])->name('counseling.index');
        Route::get('counseling/create', [CounselingController::class, 'create'])->name('counseling.create');
        Route::post('counseling', [CounselingController::class, 'store'])->name('counseling.store');
        Route::get('counseling/all-bookings', [CounselingController::class, 'allBookings'])->name('counseling.all-bookings');
        Route::get('counseling/{session}/edit', [CounselingController::class, 'edit'])->name('counseling.edit');
        Route::put('counseling/{session}', [CounselingController::class, 'update'])->name('counseling.update');
        Route::delete('counseling/{session}', [CounselingController::class, 'destroy'])->name('counseling.destroy');
        Route::patch('counseling/{session}/toggle', [CounselingController::class, 'toggleStatus'])->name('counseling.toggle');
        Route::get('counseling/{session}/bookings', [CounselingController::class, 'bookings'])->name('counseling.bookings');
        Route::post('counseling/booking/{booking}/complete', [CounselingController::class, 'markComplete'])->name('counseling.booking.complete');
        Route::post('counseling/booking/{booking}/cancel', [CounselingController::class, 'cancelBooking'])->name('counseling.booking.cancel');
        Route::post('counseling/booking/{booking}/candidate-absent', [CounselingController::class, 'candidateAbsent'])->name('counseling.booking.absent');
        Route::post('counseling/booking/{booking}/was-there', [CounselingController::class, 'wasThere'])->name('counseling.booking.was-there');
    });
});

Route::controller(MessengerController::class)->middleware(['auth:user', 'verified'])->group(function () {
    Route::get('/company/messages', 'companyMessages')->name('company.messages')->middleware('company');
    Route::get('/candidate/messages', 'candidateMessages')->name('candidate.messages')->middleware('candidate');
    Route::post('/company/message/candidate', 'messageSendCandidate')->name('company.message.candidate');
    Route::get('/get/messages/{username}', 'fetchMessages');
    Route::post('/send/message', 'sendMessage');
    Route::post('message/markas/read/{username}', 'messageMarkasRead')->name('message.markas.read');
    Route::get('/get/users', 'filterUsers');
    Route::get('/sync/user-list', 'syncUserList');
    Route::get('/load-unread-count', 'loadUnreadMessageCount')->name('load.unread.count');
});

// ======================================================================
// ===================Global & Artisan Command Routes====================
// ======================================================================
Route::controller(GlobalController::class)->group(function () {
    Route::get('/check/username/{name}', 'checkUsername');
    Route::get('/translated/texts', 'fetchCurrentTranslatedText');
    Route::get('/lang/{lang}', 'changeLanguage');
    Route::get('/migrate/data', 'migrateData')->middleware('auth:admin');
    Route::get('/optimize-clear', 'optimizeClear')->middleware('auth:admin')->name('app.optimize-clear');
    Route::post('/ckeditor/upload', 'ckeditorImageUpload')->name('ckeditor.upload');
});

Route::get('/payment-from-app/{label}', [ApiCompanyController::class, 'payment']);
Route::get('/certificate/verify/{uuid}', [CertificateVerifyController::class, 'verify'])->name('certificate.verify');
Route::get('/{slug}', [PageController::class, 'showCustomPage'])->name('showCustomPage');
Route::controller(PayPalController::class)->group(function () {
    Route::post('paypal/payment', 'processTransaction')->name('paypal.post');
    Route::get('success-transaction', 'successTransaction')->name('paypal.successTransaction');
    Route::get('cancel-transaction', 'cancelTransaction')->name('paypal.cancelTransaction');
});