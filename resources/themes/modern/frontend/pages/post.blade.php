@extends('frontend.layouts.native')

@section('title', $post->title)
@section('description', strip_tags($post->description))
@section('og:image', asset($post->image))

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header">
        <div class="container narrow">
            <x-iw.breadcrumb :current="Str::limit($post->title, 60)" :links="[[__('blog'), route('website.posts')]]" />
            <h1>{{ $post->title }}</h1>
            <div class="post-meta">
                <span class="post-author">
                    @if ($post->author)<img src="{{ asset($post->author->image_url) }}" alt="">{{ $post->author->name }}@endif
                </span>
                <span><i class="bi bi-calendar-event"></i>{{ date('M d, Y', strtotime($post->created_at)) }}</span>
                @if (count($post->comments) != 0)
                    <a href="#comments"><i class="bi bi-chat-dots"></i>{{ $post->commentsCount() }} {{ __('comments') }}</a>
                @endif
            </div>
        </div>
    </section>

    <x-iw.ad code="blog_detailpage_inside_blog" />

    <section class="section--sm">
        <div class="container narrow">
            <article>
                <img class="post-hero" src="{{ $post->image_url }}" alt="">
                @if ($post->short_description)<p class="lead">{{ $post->short_description }}</p>@endif
                <div class="prose post-body">{!! $post->description !!}</div>
            </article>

            <div class="card mt-8">
                <h2 class="card-title">{{ __('Share this post') }}</h2>
                <div class="copy-link">
                    <input class="input" type="text" value="{{ url()->current() }}" readonly aria-label="{{ __('Link') }}" onfocus="this.select()">
                    <button class="btn btn-soft" type="button" data-copy="{{ url()->current() }}"><i class="bi bi-link-45deg"></i>{{ __('Copy link') }}</button>
                </div>
                <div class="share">
                    @foreach (['facebook' => 'bi-facebook', 'pinterest' => 'bi-pinterest', 'twitter' => 'bi-twitter-x', 'whatsapp' => 'bi-whatsapp', 'linkedin' => 'bi-linkedin', 'mail' => 'bi-envelope', 'telegram' => 'bi-telegram', 'skype' => 'bi-skype'] as $network => $icon)
                        <button type="button" data-share="{{ socialMediaShareLinks(url()->current(), $network) }}" aria-label="{{ ucfirst($network) }}"><i class="bi {{ $icon }}"></i></button>
                    @endforeach
                </div>
            </div>

            <div class="comments mt-8" id="comments">
                <h2>{{ __('comments') }}</h2>
                <form class="card form-stack" action="{{ route('website.comment', $post->slug) }}" method="POST">
                    @csrf
                    <x-iw.field name="body" for="commentBody" :label="__('write_a_comment')">
                        <textarea class="textarea" id="commentBody" name="body" rows="4" minlength="2" maxlength="2500" required placeholder="{{ __('share_your_thoughts_on_this_post') }}?"></textarea>
                    </x-iw.field>
                    <div><button class="btn btn-primary @guest('user') login_required @endguest" type="submit">{{ __('post_a_comment') }}</button></div>
                </form>

                <div class="comments__list">
                    @forelse ($post->comments as $comment)
                        <div class="comment" id="replies-{{ $comment->id }}">
                            <img src="{{ $comment->user?->image_url }}" alt="" loading="lazy">
                            <div>
                                <strong>{{ $comment->user?->name }}</strong><time>{{ $comment->created_at->diffForHumans() }}</time>
                                <p>{!! nl2br(e($comment->body)) !!}</p>
                                <button class="comment__reply" type="button" data-toggle-panel="reply-{{ $comment->id }}" aria-expanded="false"><i class="bi bi-reply"></i>{{ __('reply') }}</button>
                                <form class="form-stack" id="reply-{{ $comment->id }}" action="{{ route('website.comment', $post->slug) }}" method="POST" hidden>
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                    <textarea class="textarea" name="body" rows="2" minlength="2" maxlength="2500" required placeholder="{{ __('share_your_thoughts_on_this_comment') }}?" aria-label="{{ __('reply') }}"></textarea>
                                    <div><button class="btn btn-primary btn-sm @guest('user') login_required @endguest" type="submit">{{ __('post_a_reply') }}</button></div>
                                </form>
                                @if (count($comment->replies))
                                    <div class="comments__list">
                                        @foreach ($comment->replies as $reply)
                                            <div class="comment">
                                                <img src="{{ $reply->user?->image_url }}" alt="" loading="lazy">
                                                <div>
                                                    <strong>{{ $reply->user?->name }}</strong><time>{{ $reply->created_at->diffForHumans() }}</time>
                                                    <p>{!! nl2br(e($reply->body)) !!}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">{{ __('no_comments') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        $('[data-copy]').on('click', function() {
            const input = $(this).siblings('input')[0], done = () => toastr.success(@js(__('Link copied')));
            if (navigator.clipboard) {
                navigator.clipboard.writeText(this.dataset.copy).then(done);
            } else {
                input.select();
                document.execCommand('copy');
                done();
            }
        });
        $('[data-share]').on('click', function() {
            const w = 600, h = 400, left = (innerWidth - w) / 2 + screenX, top = (innerHeight - h) / 2 + screenY;
            window.open(this.dataset.share, 'popup', `width=${w},height=${h},left=${left},top=${top}`);
        });
    </script>
@endsection
