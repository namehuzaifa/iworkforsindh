<?php

namespace Modules\Contact\Http\Controllers;

use App\Services\Contact\ContactInbox;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Contact\Entities\Contact;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            abort_if(! userCan('contact.view'), 403);

            $contacts = Contact::all();

            return view('contact::index', compact('contacts'));
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Renderable
     */
    public function store(Request $request)
    {
        // the errors go back to the form, under each field
        $data = $request->validate(
            [
                'name' => 'required|string|min:3|max:255',
                'email' => 'required|email|max:255',
                'subject' => 'required|string|min:5|max:255',
                'message' => 'required|string|min:10|max:5000',
                'g-recaptcha-response' => config('captcha.active') ? 'required|captcha' : '',
            ],
            [
                'g-recaptcha-response.required' => 'Please verify that you are not a robot.',
                'g-recaptcha-response.captcha' => 'Captcha error! try again later or contact site admin.',
            ],
        );

        try {
            ContactInbox::receive($data, ContactInbox::WEBSITE);
            flashSuccess(__('your_contact_mail_has_been_sent'));
        } catch (\Exception $e) {
            report($e);
            flashError(__('Messages cannot be sent right now. Please try again later.'));
        }

        return back();
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function show($id)
    {
        try {
            if (! enableModule('contact')) {
                abort(404);
            }
            $contact = Contact::find($id);

            return [
                'name' => $contact->name,
                'email' => $contact->email,
                'message' => $contact->message,
            ];
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Contact $contact)
    {
        try {
            $contact->delete();

            session()->flash('success', __('contact_deleted_successfully'));

            return back();
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());

            return back();
        }
    }

    /**
     * Remove multiple resource from storage.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\Response
     */
}
