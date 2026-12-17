<?php

namespace App\Controllers;

use App\Libraries\Mailer;
use App\Models\ContactModel;
use App\Models\NewsletterModel;

class ContactController extends BaseController
{
    public const TOPICS = ['General enquiry', 'Request a quote', 'Business account', 'Order support', 'Product question'];

    public function index()
    {
        return $this->page('pages/contact', [
            'topics'     => self::TOPICS,
            'topic'      => $this->request->getGet('topic'),
            'meta_title' => 'Contact us | ' . setting('store_name'),
        ]);
    }

    public function store()
    {
        // Honeypot: bots fill hidden fields
        if ($this->request->getPost('website')) {
            return redirect()->to('contact')->with('success', 'Thanks — your message has been received.');
        }
        $rules = [
            'name'    => 'required|min_length[2]|max_length[150]',
            'email'   => 'required|valid_email|max_length[150]',
            'phone'   => 'permit_empty|max_length[50]',
            'company' => 'permit_empty|max_length[150]',
            'topic'   => 'permit_empty|in_list[' . implode(',', self::TOPICS) . ']',
            'message' => 'required|min_length[10]|max_length[5000]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $throttler = service('throttler');
        if (! $throttler->check('contact-' . md5($this->request->getIPAddress()), 5, HOUR)) {
            return redirect()->back()->withInput()->with('error', 'You have sent several messages recently. Please try again later or call us.');
        }
        $data = $this->validator->getValidated() + ['created_at' => now_dt(), 'ip_address' => $this->request->getIPAddress()];
        model(ContactModel::class)->insert($data);
        Mailer::admin('New website enquiry: ' . ($data['topic'] ?? 'General') . ' — ' . $data['name'], 'admin_contact', ['c' => $data], $data['email']);
        Mailer::send($data['email'], 'We have received your message', 'contact_ack', ['c' => $data]);

        return redirect()->to('contact')->with('contact_done', true)->with('success', "Thanks {$data['name']} — your message has been received. We'll be in touch within one business day.");
    }

    public function newsletter()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->respond(false, 'Please enter a valid email address.');
        }
        $m = model(NewsletterModel::class);
        if (! $m->where('email', $email)->first()) {
            $m->insert(['email' => $email, 'source' => 'footer', 'created_at' => now_dt()]);
        }
        return $this->respond(true, "You're subscribed — look out for product news and bulk-buy specials.");
    }
}
