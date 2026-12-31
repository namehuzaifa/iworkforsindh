@extends('backend.layouts.app')

@section('title')
    {{ __('Counseling reviews') }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Counseling reviews') }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Counseling reviews') }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header ui-tools">
            <div>
                @if ($total)
                    <strong>{{ number_format($average, 1) }} {{ __('out of 5') }}</strong>
                    <span class="text-muted">{{ trans_choice('{1} from 1 review|[2,*] from :count reviews', $total, ['count' => number_format($total)]) }}</span>
                @endif
            </div>
            <form action="{{ route('admin.counseling-reviews.index') }}" method="GET">
                <select name="counselor" class="form-control" onchange="this.form.submit()" aria-label="{{ __('Counselor') }}">
                    <option value="">{{ __('All counselors') }}</option>
                    @foreach ($counselors as $counselor)
                        <option value="{{ $counselor->id }}" @selected((string) request('counselor') === (string) $counselor->id)>{{ $counselor->name }}</option>
                    @endforeach
                </select>
                <select name="rating" class="form-control" onchange="this.form.submit()" aria-label="{{ __('Stars') }}">
                    <option value="">{{ __('Any stars') }}</option>
                    @foreach ([5, 4, 3, 2, 1] as $stars)
                        <option value="{{ $stars }}" @selected(request('rating') === (string) $stars)>{{ trans_choice('{1} 1 star|[2,*] :count stars', $stars) }}</option>
                    @endforeach
                </select>
                @if (request()->anyFilled(['counselor', 'rating']))
                    <a href="{{ route('admin.counseling-reviews.index') }}" class="btn btn-default">{{ __('clear') }}</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>{{ __('Candidate') }}</th>
                        <th>{{ __('Counselor') }}</th>
                        <th>{{ __('Review') }}</th>
                        <th>{{ __('date') }}</th>
                        @if (userCan('candidate.delete'))
                            <th class="text-right">{{ __('action') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                @if ($review->candidate)
                                    <a class="dash-strong" href="{{ route('candidate.show', $review->candidate->id) }}">{{ $review->candidate->user?->name ?? '-' }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                {{ $review->session?->counselor?->user?->name ?? '-' }}
                                @if ($review->session)
                                    <small class="d-block"><a href="{{ route('admin.counseling-sessions.show', $review->session->id) }}">{{ $review->session->title }}</a></small>
                                @endif
                            </td>
                            <td class="ui-wide"><x-website.counseling-stars :review="$review" /></td>
                            <td class="text-nowrap text-muted">{{ $review->created_at?->format('d M Y') }}</td>
                            @if (userCan('candidate.delete'))
                                <td class="text-right">
                                    <form action="{{ route('admin.counseling-reviews.destroy', $review->id) }}" method="POST" onsubmit="return confirm(@js(__('Delete this review for good?')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger" aria-label="{{ __('delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <p class="mb-1 font-weight-bold">{{ request()->anyFilled(['counselor', 'rating']) ? __('No review matches.') : __('No reviews yet.') }}</p>
                                <span class="text-muted">{{ __('Candidates can review a session after it is over.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())
            <div class="card-footer">{{ $reviews->links() }}</div>
        @endif
    </div>
@endsection
