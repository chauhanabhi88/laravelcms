<?php

namespace Modules\Contact\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Modules\Contact\Emails\ContactMail;
use Modules\Contact\Http\Requests\Front\StoreContactRequest;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Http\Controllers\FrontendController;
use Throwable;

class ContactController extends FrontendController
{
    public function __construct(private ContactRepository $contact)
    {
        parent::__construct();
    }

    /**
     * The contact page with its form.
     */
    public function index(Request $request)
    {
        return view('contact::frontend.index');
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $contact = $this->contact->create($request->safe()->only(['name', 'email', 'contact_number', 'content']));

        // An email that cannot be sent is logged; the message is already saved.
        try {
            Mail::send(new ContactMail($contact));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('contact.index', updateUrlParams(['type' => config('core.route_type')]))
            ->with('success', trans('contact::contact_front.messages.success'));
    }
}
