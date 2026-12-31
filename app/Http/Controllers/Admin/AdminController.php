<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CounselingBooking;
use App\Models\Earning;
use App\Models\Job;
use App\Models\User;
use App\Services\Admin\AdminCounts;
use App\Services\Admin\DashboardFigures;
use App\Services\Admin\DashboardStats;
use PDF;

class AdminController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        return view('backend.home');
    }

    /** The dashboard: the figures, what is waiting for an admin, and the latest records. */
    public function dashboard()
    {
        return view('backend.index', [
            'stats' => DashboardStats::all(),
            'figures' => DashboardFigures::all(),
            'waiting' => $this->waiting(),
            'email_verification' => setting('email_verification'),
            'latest_jobs' => Job::withoutEdited()->with(['company.user:id,name', 'job_type', 'experience'])->latest()->take(10)->get(),
            'users' => User::with('company:id,user_id', 'candidate:id,user_id')
                ->select(['id', 'name', 'email', 'role', 'status', 'email_verified_at', 'created_at', 'image', 'username'])
                ->latest()->take(10)->get(),
            'bookings' => CounselingBooking::query()->yetToHappen()
                ->with('candidate.user:id,name', 'counselingSession.counselor.user:id,name')
                ->orderBy('booking_date')->orderBy('start_time')->take(5)->get(),
        ]);
    }

    /** Count the live numbers again now, without waiting for the five minutes. */
    public function refreshDashboard()
    {
        DashboardStats::forget();

        return redirect()->route('admin.dashboard');
    }

    /** Things an admin has to look at, with the page that shows them. */
    private function waiting(): array
    {
        $counts = AdminCounts::all();
        $rows = [
            ['pending_jobs', __('Jobs waiting for approval'), 'briefcase', 'job.index', ['filter_by' => 'pending'], 'job.view'],
            ['edited_jobs', __('Edited jobs waiting for approval'), 'pencil-square', 'admin.job.edited.index', [], 'job.view'],
            ['duplicate_jobs', __('Jobs held as duplicates'), 'files', 'duplicate-job.index', [], 'job.view'],
            ['company_documents', __('Company documents to check'), 'building-check', 'company.index', ['documents' => 'waiting'], 'company.view'],
            ['workers', __('Skilled workers waiting for approval'), 'tools', 'admin-skilled-labour.index', ['status' => 0], 'candidate.view'],
            ['counselors', __('Counselors not active yet'), 'person-heart', 'admin.counselors.index', ['status' => 0], 'candidate.view'],
            ['disputed_bookings', __('Absences in dispute'), 'calendar-x', 'admin.counseling-bookings.index', ['status' => 'disputed'], 'candidate.view'],
            ['messages', __('Contact messages not read'), 'envelope', 'admin.contact-messages.index', ['status' => 'unread'], 'contact.view'],
            ['unpaid_orders', __('Orders not paid'), 'receipt', 'order.index', [], 'order.view'],
        ];

        return collect($rows)
            ->filter(fn ($row) => userCan($row[5]))
            ->map(fn ($row) => ['label' => $row[1], 'icon' => $row[2], 'url' => route($row[3], $row[4]), 'count' => $counts[$row[0]]])
            ->sortByDesc('count')->values()->all();
    }

    /*
    * Mark all notifications as read
    *
    * @return Response
    */
    public function notificationRead()
    {
        foreach (auth()->user()->unreadNotifications as $notification) {
            $notification->markAsRead();
        }

        return response()->json(true);
    }

    /*
    * Get all notifications
    *
    * @return Response
    */
    public function allNotifications()
    {

        $notifications = auth()->user()->notifications()->paginate(20);

        return view('backend.notifications', compact('notifications'));
    }

    /*
    * Download transaction invoice
    *
    * @param Earning $transaction
    * @return Response
    */
    public function downloadTransactionInvoice(Earning $transaction)
    {
        $transaction = $transaction->load('plan', 'company.user.contactInfo');
        $pdf = PDF::loadView('frontend.pages.invoice.download-invoice', compact('transaction'))->setOptions(['defaultFont' => 'sans-serif']);

        return $pdf->stream();

        return $pdf->download('invoice_'.$transaction->order_id.'.pdf');
    }

    /*
    * View transaction invoice
    *
    * @param Earning $transaction
    * @return Response
    */
    public function viewTransactionInvoice(Earning $transaction)
    {
        $transaction = $transaction->load('plan', 'company.user.contactInfo');

        return view('frontend.pages.invoice.preview-invoice', compact('transaction'));
    }
}
