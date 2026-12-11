<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Newsletter Controller
 *
 * Handles newsletter subscriptions cleanly for both AJAX JSON callers and standard browser forms.
 *
 * @package App\Http\Controllers\Front
 * @author Renatus Bernardo
 */
class NewsletterController extends Controller
{
    /**
     * Validate and persist a newly created newsletter subscriber.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:190'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        $email = strtolower(trim($data['email']));
        $existing = NewsletterSubscriber::where('email', $email)->first();

        if ($existing) {
            $msg = 'You are already subscribed! Look out for new courses and study guides in your inbox.';
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'already_subscribed' => true, 'message' => $msg]);
            }
            ToastMagic::info($msg);
            return redirect()->to(url()->previous() . '#newsletter-box')->with('newsletter_success', $msg);
        }

        NewsletterSubscriber::create([
            'email' => $email,
            'name' => $data['name'] ?? null,
            'source' => $request->input('source', 'homepage'),
        ]);

        $msg = 'Subscribed successfully! Thank you — check your inbox for newly launched courses and study guides.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        ToastMagic::success($msg);
        return redirect()->to(url()->previous() . '#newsletter-box')->with('newsletter_success', $msg);
    }
}
