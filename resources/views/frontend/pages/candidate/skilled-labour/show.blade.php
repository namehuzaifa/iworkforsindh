@extends('frontend.layouts.app')

@section('title', __('My Skilled Labour Listing'))

@section('css')
    <style>
        .sl-status { border-radius: 10px; padding: 16px 18px; margin-bottom: 20px; display: flex; gap: 14px; align-items: flex-start; }
        .sl-status i { font-size: 28px; line-height: 1; }
        .sl-status.pending { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .sl-status.approved { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .sl-status.hidden { background: #f3f4f6; border: 1px solid #d1d5db; color: #374151; }
        .sl-manage { border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; padding: 18px; margin-top: 20px; }
        .sl-manage-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .sl-manage-row + .sl-manage-row { border-top: 1px solid #f1f5f9; margin-top: 14px; padding-top: 14px; }
        .sl-detail { border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; padding: 18px; }
        .sl-detail dt { color: #6b7280; font-weight: 500; font-size: 13px; }
        .sl-detail dd { margin-bottom: 12px; }
        .sl-photo { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid #e5e7eb; }
        .sl-doc { width: 100%; height: 120px; object-fit: contain; border: 1px solid #e5e7eb; border-radius: 8px; background: #f8fafc; }
    </style>
@endsection

@section('main')
    <div class="dashboard-wrapper">
        <div class="container">
            <div class="row">
                <x-website.candidate.sidebar />
                <div class="col-lg-9">
                    <div class="dashboard-right tw-ps-0 lg:tw-ps-5">
                        <div class="dashboard-right-header">
                            <div class="left-text">
                                <h5>{{ __('My Skilled Labour Listing') }}</h5>
                                <p class="m-0">{{ __('People looking for skilled workers can find you and call you.') }}</p>
                            </div>
                            <span class="sidebar-open-nav">
                                <i class="ph-list"></i>
                            </span>
                        </div>

                        @if ($labor->hidden_by_owner)
                            <div class="sl-status hidden">
                                <i class="ph-eye-slash"></i>
                                <div>
                                    <strong>{{ __('Hidden from the website') }}</strong>
                                    <div>
                                        {{ __('You have hidden your listing, so people cannot see it now.') }}
                                        @if (! $labor->status)
                                            {{ __('It is also still waiting for admin approval.') }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @elseif ($labor->status)
                            <div class="sl-status approved">
                                <i class="ph-check-circle"></i>
                                <div>
                                    <strong>{{ __('Approved') }}</strong>
                                    <div>{{ __('Your listing is live on the Skilled Helper page.') }}
                                        <a href="{{ route('skilled-labour.index') }}">{{ __('View Skilled Helper page') }}</a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="sl-status pending">
                                <i class="ph-hourglass-medium"></i>
                                <div>
                                    <strong>{{ __('Waiting for admin approval') }}</strong>
                                    <div>{{ __('Your listing will be shown on the website after an admin approves it.') }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="sl-detail">
                            <div class="d-flex align-items-center flex-wrap mb-3" style="gap: 16px;">
                                <img src="{{ asset($labor->image) }}" alt="{{ $labor->name }}" class="sl-photo">
                                <div class="flex-grow-1">
                                    <h5 class="mb-1">{{ $labor->name }}</h5>
                                    <div class="text-muted">{{ $labor->profession?->name }} @if ($labor->skill) - {{ $labor->skill->name }} @endif</div>
                                </div>
                                <a href="{{ route('candidate.skilled-labour.edit') }}" class="btn btn-primary">
                                    <i class="ph-pencil-simple"></i> {{ __('Edit') }}
                                </a>
                            </div>

                            <dl class="row mb-0">
                                <dt class="col-sm-4">CNIC</dt>
                                <dd class="col-sm-8">{{ $labor->cnic }}</dd>
                                <dt class="col-sm-4">{{ __('Phone Number') }}</dt>
                                <dd class="col-sm-8">{{ $labor->phone }}</dd>
                                <dt class="col-sm-4">{{ __('Gender') }}</dt>
                                <dd class="col-sm-8">{{ ucfirst($labor->gender) }}</dd>
                                <dt class="col-sm-4">{{ __('Date of Birth') }}</dt>
                                <dd class="col-sm-8">{{ $labor->birth_date ? \Carbon\Carbon::parse($labor->birth_date)->format('d M Y') : '-' }}</dd>
                                <dt class="col-sm-4">{{ __('Marital Status') }}</dt>
                                <dd class="col-sm-8">{{ $labor->marital_status ? ucfirst($labor->marital_status) : '-' }}</dd>
                                <dt class="col-sm-4">{{ __('Wage per day') }}</dt>
                                <dd class="col-sm-8">{{ $labor->vage_per_day }}</dd>
                                <dt class="col-sm-4">{{ __('Work location') }}</dt>
                                <dd class="col-sm-8">{{ $labor->work_location }}</dd>
                                <dt class="col-sm-4">{{ __('About your work') }}</dt>
                                <dd class="col-sm-8" style="white-space: pre-line;">{{ $labor->description }}</dd>
                            </dl>

                            <div class="row mt-2">
                                <div class="col-md-6 mb-2">
                                    <div class="small text-muted mb-1">{{ __('CNIC Front') }}</div>
                                    <img src="{{ asset($labor->cnic_front_image) }}" alt="CNIC front" class="sl-doc">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="small text-muted mb-1">{{ __('CNIC Back') }}</div>
                                    <img src="{{ asset($labor->cnic_back_image) }}" alt="CNIC back" class="sl-doc">
                                </div>
                            </div>
                        </div>

                        {{-- the candidate can take their listing off the website, or delete it --}}
                        <div class="sl-manage">
                            <h6 class="mb-3">{{ __('Manage your listing') }}</h6>
                            <div class="sl-manage-row">
                                <div>
                                    @if ($labor->hidden_by_owner)
                                        <strong>{{ __('Show on the website again') }}</strong>
                                        <div class="small text-muted">{{ __('People will be able to find and call you again.') }}</div>
                                    @else
                                        <strong>{{ __('Hide from the website') }}</strong>
                                        <div class="small text-muted">{{ __('Not available for work right now? Hide your listing. You can show it again any time.') }}</div>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('candidate.skilled-labour.visibility') }}">
                                    @csrf
                                    <input type="hidden" name="hidden" value="{{ $labor->hidden_by_owner ? 0 : 1 }}">
                                    @if ($labor->hidden_by_owner)
                                        <button type="submit" class="btn btn-success"><i class="ph-eye"></i> {{ __('Show listing') }}</button>
                                    @else
                                        <button type="submit" class="btn btn-outline-secondary"><i class="ph-eye-slash"></i> {{ __('Hide listing') }}</button>
                                    @endif
                                </form>
                            </div>
                            <div class="sl-manage-row">
                                <div>
                                    <strong class="text-danger">{{ __('Delete listing') }}</strong>
                                    <div class="small text-muted">{{ __('Your listing, photo and CNIC pictures will be deleted. This cannot be undone.') }}</div>
                                </div>
                                <form method="POST" action="{{ route('candidate.skilled-labour.destroy') }}"
                                    onsubmit="return confirm(@js(__('Delete your skilled labour listing? This cannot be undone.')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger"><i class="ph-trash"></i> {{ __('Delete listing') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-footer text-center body-font-4 text-gray-500">
            <x-website.footer-copyright />
        </div>
    </div>
@endsection
