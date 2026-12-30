{{--
    The pop-up with a candidate's profile. A link with data-profile="username" opens it; the data comes from
    website.candidate.profile.details, which counts the view of a company. Only for people who are logged in.
    Companies can also write to the candidate, download the CV and save the candidate in one of their categories.
--}}
@php $isCompany = auth('user')->user()?->role === 'company'; @endphp

@auth('user')
    <div class="modal" id="candidateProfile" role="dialog" aria-modal="true" aria-labelledby="candidateProfileName" hidden>
        <div class="modal__box people-modal">
            <button type="button" class="btn btn-ghost btn-sm btn-icon modal__close" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>

            <div class="profile-head">
                <span class="initials initials--lg"><img data-cp="photo" src="{{ asset('backend/image/default.png') }}" alt="{{ __('candidate_image') }}"></span>
                <div class="profile-head__info">
                    <h2 id="candidateProfileName" data-cp="name"></h2>
                    <p data-cp="profession"></p>
                    <span class="status-dot" data-cp="available" hidden>{{ __('i_am_available') }}</span>
                </div>
                @if ($isCompany)
                    <div class="job-hero__actions">
                        <button type="button" class="btn btn-outline btn-sm" data-cp="message"><i class="bi bi-envelope"></i>{{ __('message') }}</button>
                        <button type="button" class="btn btn-outline btn-sm" data-cp="download"><i class="bi bi-download"></i>{{ __('download') }}</button>
                        <button type="button" class="btn btn-soft btn-sm btn-icon" data-cp="save" aria-label="{{ __('Save candidate') }}"><i class="bi bi-bookmark"></i></button>
                    </div>
                @endif
            </div>

            <div class="people-modal__grid">
                <div>
                    <section><h3>{{ Str::ucfirst(__('biography')) }}</h3><div class="rich" data-cp="bio"></div></section>
                    <section><h3>{{ __('experience') }}</h3><ul class="timeline" data-cp="experiences"></ul><p class="text-muted mb-0" data-none="experiences" hidden>{{ __('Nothing added yet') }}</p></section>
                    <section><h3>{{ __('education') }}</h3><ul class="timeline" data-cp="educations"></ul><p class="text-muted mb-0" data-none="educations" hidden>{{ __('Nothing added yet') }}</p></section>
                    <section data-cp="social-box" hidden><h3>{{ __('follow_me_social_media') }}</h3><div class="share" data-cp="social"></div></section>
                </div>
                <div>
                    <div class="people-modal__side">
                        <h3>{{ __('skills') }}</h3>
                        <div class="skill-tags mb-4" data-cp="skills"></div>
                        <h3>{{ __('languages') }}</h3>
                        <div class="skill-tags" data-cp="languages"></div>
                    </div>
                    <div class="people-modal__side">
                        <div class="overview">
                            @foreach ([
                                ['birth_date', 'bi-calendar-event', __('date_of_birth')], ['country', 'bi-globe2', __('country')],
                                ['marital_status', 'bi-heart', __('marital_status')], ['gender', 'bi-person', __('gender')],
                                ['experience', 'bi-briefcase', __('experience')], ['education', 'bi-mortarboard', __('education')],
                            ] as [$key, $icon, $label])
                                <div class="overview__item"><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong data-cp="{{ $key }}"></strong></div></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="people-modal__side">
                        <h3>{{ __('contact_information') }}</h3>
                        <a class="btn btn-green btn-sm btn-block mb-4" data-cp="whatsapp" target="_blank" rel="noopener" href="https://wa.me" hidden><i class="bi bi-whatsapp"></i>WhatsApp</a>
                        <div class="info-list">
                            @foreach ([
                                ['website', 'bi-globe2', __('website')], ['location', 'bi-geo-alt', __('location')], ['phone', 'bi-telephone', __('phone')],
                                ['secondary_phone', 'bi-telephone-plus', __('secondary_phone')], ['email', 'bi-envelope', __('email_address')],
                            ] as [$key, $icon, $label])
                                <div><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong data-cp="{{ $key }}"></strong></div></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($isCompany)
        <div class="modal" id="candidateSave" role="dialog" aria-modal="true" aria-labelledby="candidateSaveTitle" hidden>
            <div class="modal__box">
                <button type="button" class="btn btn-ghost btn-sm btn-icon modal__close" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
                <h2 id="candidateSaveTitle">{{ __('save_to') }}</h2>
                <div class="pick-list pick-list--save" id="candidateSaveList"></div>
                <a class="btn btn-soft btn-sm mt-4" target="_blank" href="{{ route('company.bookmark.category.index') }}"><i class="bi bi-plus-lg"></i>{{ __('create_category') }}</a>
            </div>
        </div>

        <div class="modal" id="candidateMessage" role="dialog" aria-modal="true" aria-labelledby="candidateMessageTitle" hidden>
            <div class="modal__box">
                <button type="button" class="btn btn-ghost btn-sm btn-icon modal__close" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
                <h2 id="candidateMessageTitle">{{ __('message_candidate') }}</h2>
                <div class="person-card__head mb-4">
                    <span class="initials"><img id="candidateMessagePhoto" src="{{ asset('backend/image/default.png') }}" alt=""></span>
                    <div><h3 class="company-name" id="candidateMessageName"></h3><span class="person-card__role" id="candidateMessageRole"></span></div>
                </div>
                <form action="{{ route('company.message.candidate') }}" method="POST" data-busy-submit>
                    @csrf
                    <input type="hidden" name="candidate_id" id="candidateMessageId">
                    <input type="hidden" name="request_type" value="non_api">
                    <x-iw.field name="message" :label="__('your_message')" required for="candidateMessageText">
                        <textarea class="textarea" id="candidateMessageText" name="message" rows="5" placeholder="{{ __('write_your_message') }}" required></textarea>
                    </x-iw.field>
                    <div class="form-actions">
                        <button type="button" class="btn btn-ghost" data-modal-close>{{ __('cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('send_message') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('frontend_scripts')
        <script>
            (function() {
                var box = document.getElementById('candidateProfile');
                var none = @js(__('N/A'));
                var token = @js(csrf_token());
                var now = null; // the candidate in the pop-up
                var busy = false;

                function part(name) { return box.querySelector('[data-cp="' + name + '"]'); }
                function put(name, value) { part(name).textContent = value || none; }
                function first(value) { value = String(value || ''); return value.charAt(0).toUpperCase() + value.slice(1); }
                function make(tag, value, className) {
                    var el = document.createElement(tag);
                    if (className) el.className = className;
                    el.textContent = value;
                    return el;
                }
                function webAddress(value) { return /^https?:\/\//i.test(value || '') ? value : null; }
                function failed() { Swal.fire('Error', @js(__('something_went_wrong')), 'error'); }

                // the biography is HTML written by the candidate: keep the formatting only
                function richText(html) {
                    var body = new DOMParser().parseFromString(html || '', 'text/html').body;
                    body.querySelectorAll('script,style,iframe,object,embed,form,input,button,link,meta,svg,math,template,img,video,audio').forEach(function(el) { el.remove(); });
                    body.querySelectorAll('*').forEach(function(el) {
                        var href = el.tagName === 'A' ? webAddress(el.getAttribute('href')) : null;
                        Array.from(el.attributes).forEach(function(a) { el.removeAttribute(a.name); });
                        if (href) { el.href = href; el.target = '_blank'; el.rel = 'noopener nofollow'; }
                    });
                    return Array.from(body.childNodes);
                }

                // a refusal of the server: its message and, when the plan is used up, the way to a bigger one
                function refused(answer) {
                    if (!answer.redirect_url) return Swal.fire('Error', answer.message, 'error');
                    Swal.fire({
                        title: 'Oops...', text: answer.message, icon: 'error', showCancelButton: true,
                        confirmButtonColor: '#0A65CC', confirmButtonText: @js(__('upgrade_plan')), cancelButtonText: @js(__('cancel')),
                    }).then(function(result) { if (result.value) window.location.href = answer.redirect_url; });
                }

                function list(name, items) {
                    part(name).replaceChildren.apply(part(name), items);
                    part(name).hidden = !items.length;
                    box.querySelector('[data-none="' + name + '"]').hidden = items.length > 0;
                }
                function tags(name, items) {
                    part(name).replaceChildren.apply(part(name), items.length ? items.map(function(item) { return make('span', item.name, name === 'skills' ? 'badge' : 'badge badge-gray'); }) : [make('span', none, 'text-muted')]);
                }
                function moment(when, title, where, notes) {
                    var li = document.createElement('li');
                    li.append(make('time', when), make('strong', title), make('span', where));
                    if (notes) li.append(make('p', notes));
                    return li;
                }
                function joined(values, glue) { return values.filter(Boolean).join(glue); }

                function fill(user) {
                    var c = user.candidate, contact = user.contact_info || {};
                    var icons = { facebook: 'facebook', twitter: 'twitter-x', linkedin: 'linkedin', pinterest: 'pinterest', instagram: 'instagram', youtube: 'youtube', github: 'github', reddit: 'reddit' };

                    part('photo').src = c.photo;
                    put('name', user.name);
                    part('profession').textContent = c.profession ? first(c.profession.name) : '';
                    part('available').hidden = c.status !== 'available';
                    part('bio').replaceChildren.apply(part('bio'), c.bio ? richText(c.bio) : [make('p', none, 'text-muted')]);
                    list('experiences', c.experiences.slice().reverse().map(function(x) {
                        return moment(joined([x.formatted_start, x.currently_working ? @js(__('Currently Working')) : x.end ? x.formatted_end : ''], ' – '), x.designation, joined([x.company, x.department], ' / '), x.responsibilities);
                    }));
                    list('educations', c.educations.slice().reverse().map(function(x) { return moment(x.year, x.degree, x.level, x.notes); }));
                    tags('skills', c.skills);
                    tags('languages', c.languages);

                    var social = (user.social_info || []).filter(function(link) { return webAddress(link.url); }).map(function(link) {
                        var a = document.createElement('a');
                        a.href = link.url; a.target = '_blank'; a.rel = 'noopener nofollow';
                        a.setAttribute('aria-label', link.social_media);
                        a.append(make('i', '', 'bi bi-' + (icons[link.social_media] || 'link-45deg')));
                        return a;
                    });
                    part('social').replaceChildren.apply(part('social'), social);
                    part('social-box').hidden = !social.length;

                    put('birth_date', c.birth_date);
                    put('country', contact.country && contact.country.name || c.country);
                    put('marital_status', first(c.marital_status));
                    put('gender', first(c.gender));
                    put('experience', c.experience && c.experience.name);
                    put('education', c.education && first(c.education.name));
                    put('website', c.website);
                    if (webAddress(c.website)) {
                        var site = make('a', c.website);
                        site.href = c.website; site.target = '_blank'; site.rel = 'noopener nofollow';
                        part('website').replaceChildren(site);
                    }
                    put('location', c.exact_location || c.full_address);
                    put('phone', contact.phone);
                    put('secondary_phone', contact.secondary_phone);
                    put('email', contact.email);
                    part('whatsapp').hidden = !c.whatsapp_number;
                    if (c.whatsapp_number) part('whatsapp').href = 'https://wa.me/' + encodeURIComponent(c.whatsapp_number);
                }

                document.addEventListener('click', function(e) {
                    if (e.target.closest('[data-not-active]')) {
                        toastr.warning(@js(__('your_account_is_not_active_please_wait_until_the_account_is_activated_by_admin')));
                        return;
                    }
                    var link = e.target.closest('[data-profile]');
                    if (!link) return;
                    e.preventDefault();
                    if (busy) return;
                    busy = true;
                    fetch(@js(route('website.candidate.profile.details')) + '?' + new URLSearchParams({ username: link.dataset.profile, count_view: 1 }), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function(r) { return r.json(); })
                        .then(function(answer) {
                            if (!answer.success) return refused(answer);
                            var c = answer.data.candidate;
                            now = { id: c.id, name: answer.data.name, photo: c.photo, role: c.profession ? c.profession.name : '', resume: link.dataset.resume, saved: !!c.bookmarked };
                            fill(answer.data);
                            showSaved();
                            IW.openModal('candidateProfile');
                            box.querySelector('.modal__box').scrollTop = 0;
                            box.querySelector('.modal__close').focus();
                            if (answer.profile_view_limit && !c.already_view) toastr.success(answer.profile_view_limit, 'Success');
                            var eye = document.querySelector('[data-candidate="' + c.id + '"] [data-seen]');
                            if (eye) eye.hidden = false;
                        })
                        .catch(failed)
                        .finally(function() { busy = false; });
                });

                // the bookmark in the pop-up and on the card of the same candidate
                function showSaved() {
                    if (!now) return;
                    [part('save'), document.querySelector('[data-save-candidate="' + now.id + '"]')].forEach(function(button) {
                        if (!button) return;
                        button.classList.toggle('is-saved', now.saved);
                        button.setAttribute('aria-pressed', String(now.saved));
                        button.firstElementChild.className = 'bi ' + (now.saved ? 'bi-bookmark-fill' : 'bi-bookmark');
                    });
                }

                @if ($isCompany)
                    var saveUrl = @js(route('company.companybookmarkcandidate', ':id'));
                    var categoriesUrl = @js(route('company.bookmark.category.index', ['ajax' => 1]));
                    var saveList = document.getElementById('candidateSaveList');

                    // The server saves with a category, or removes a saved candidate without one. It answers with a refusal
                    // or goes "back": the referrer makes that the short list of categories instead of this whole page.
                    function toggleSaved(category) {
                        if (busy) return;
                        busy = true;
                        var data = new FormData();
                        data.append('_token', token);
                        if (category) data.append('cat', category);
                        fetch(saveUrl.replace(':id', now.id), { method: 'POST', body: data, referrer: categoriesUrl, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(function(r) {
                                if (!r.ok) throw r;
                                return r.redirected ? { success: true } : r.json();
                            })
                            .then(function(answer) {
                                IW.closeModal('candidateSave');
                                if (!answer.success) return refused(answer);
                                now.saved = !now.saved;
                                showSaved();
                                toastr.success(now.saved ? @js(__('candidate_added_to_bookmark_list')) : @js(__('candidate_removed_from_bookmark_list')), 'Success');
                            })
                            .catch(failed)
                            .finally(function() { busy = false; });
                    }

                    function save() {
                        if (now.saved) return toggleSaved();
                        IW.closeModal('candidateProfile');
                        saveList.replaceChildren(make('p', @js(__('loading').'...'), 'text-muted'));
                        IW.openModal('candidateSave');
                        fetch(categoriesUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(function(r) { return r.json(); })
                            .then(function(categories) {
                                saveList.replaceChildren.apply(saveList, categories.length ? categories.map(function(category) {
                                    var label = make('label', '', 'check'), radio = document.createElement('input');
                                    radio.type = 'radio'; radio.name = 'bookmark_category'; radio.value = category.id;
                                    radio.addEventListener('change', function() { toggleSaved(category.id); });
                                    label.append(radio, category.name);
                                    return label;
                                }) : [make('p', @js(__('You have no categories yet. Create one, then save the candidate in it.')), 'text-muted')]);
                            })
                            .catch(function() { IW.closeModal('candidateSave'); failed(); });
                    }
                    part('save').addEventListener('click', save);
                    document.addEventListener('click', function(e) {
                        var button = e.target.closest('[data-save-candidate]');
                        if (!button || busy) return;
                        now = { id: button.dataset.saveCandidate, saved: button.classList.contains('is-saved') };
                        save();
                    });

                    part('message').addEventListener('click', function() {
                        document.getElementById('candidateMessageId').value = now.id;
                        document.getElementById('candidateMessageName').textContent = now.name;
                        document.getElementById('candidateMessageRole').textContent = now.role;
                        document.getElementById('candidateMessagePhoto').src = now.photo;
                        IW.closeModal('candidateProfile');
                        IW.openModal('candidateMessage');
                        document.getElementById('candidateMessageText').focus();
                    });

                    // The server gives a CV only to a company the candidate has applied to; otherwise it redirects.
                    part('download').addEventListener('click', function() {
                        var button = this, refusal = @js(__('You can download the CV after this candidate has applied to one of your jobs.'));
                        if (!now.resume) return toastr.warning(@js(__('This candidate has not uploaded a CV.')));
                        button.disabled = true;
                        fetch(@js(url('/candidates/download/cv')) + '/' + now.resume, { redirect: 'manual' })
                            .then(function(r) { if (!r.ok || !(r.headers.get('content-disposition') || '').includes('attachment')) throw r; return r.blob(); })
                            .then(function(file) {
                                var a = document.createElement('a'), address = URL.createObjectURL(file);
                                a.href = address;
                                a.download = 'candidate_resume_' + now.id + '.pdf';
                                document.body.append(a);
                                a.click();
                                a.remove();
                                URL.revokeObjectURL(address);
                            })
                            .catch(function() { toastr.warning(refusal); })
                            .finally(function() { button.disabled = false; });
                    });
                @endif
            })();
        </script>
    @endpush
@endauth
