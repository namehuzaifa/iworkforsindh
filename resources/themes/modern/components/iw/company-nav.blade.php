@php $on = fn (...$names) => request()->routeIs(...$names); @endphp
<x-iw.dash-nav :role="__('employer')" :photo="auth('user')->user()->company?->logo ? auth('user')->user()->company->logo_url : null" :items="array_values(array_filter([
    [route('company.dashboard'), 'bi-columns-gap', __('overview'), $on('company.dashboard')],
    [route('website.employe.details', auth('user')->user()->username), 'bi-building', __('my_profile'), false],
    [route('company.myjob'), 'bi-briefcase', __('my_jobs'), $on('company.myjob', 'company.job.application')],
    ! $setting->edited_job_auto_approved ? [route('company.pending.edited.jobs'), 'bi-hourglass-split', __('pending_edited_jobs'), $on('company.pending.edited.jobs')] : false,
    [route('company.job.create'), 'bi-plus-circle', __('post_a_job'), $on('company.job.create')],
    [route('company.bookmark'), 'bi-bookmark-star', __('saved_candidate'), $on('company.bookmark', 'company.bookmark.category.*')],
    [route('company.questions.manage'), 'bi-question-circle', __('custom_questions'), $on('company.questions.manage')],
    null,
    [route('company.plan'), 'bi-receipt', __('plans_billing'), $on('company.plan')],
    [route('company.messages'), 'bi-chat-dots', __('Message'), $on('company.messages')],
    [route('company.verify.documents.index'), 'bi-patch-check', __('verify_account'), $on('company.verify.documents.index')],
    [route('company.setting'), 'bi-gear', __('settings'), $on('company.setting')],
], fn ($item) => $item !== false))" />
