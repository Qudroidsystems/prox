<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Messages from the website's contact page: read, answer by email, close (permission website.manage). */
class TicketController extends Controller
{
    public function index(Request $r)
    {
        $status = in_array($r->query('status'), ['open', 'answered', 'closed', 'all'], true) ? $r->query('status') : 'open';
        return view('website.tickets', [
            'tickets' => Ticket::when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(40)->withQueryString(),
            'status' => $status,
            'counts' => Ticket::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Ticket $ticket)
    {
        return view('website.ticket', ['t' => $ticket->load('customer.licenses')]);
    }

    public function reply(Request $r, Ticket $ticket)
    {
        $d = $r->validate(['reply' => 'required|string|max:10000']);
        try {
            Mail::raw($d['reply'] . "\n\n— The SoleXpro team\n\nYour message:\n> " . str_replace("\n", "\n> ", $ticket->message),
                fn ($m) => $m->to($ticket->email, $ticket->name)->subject("Re: {$ticket->subject} [SoleXpro #{$ticket->id}]"));
        } catch (Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'The email could not be sent: check the MAIL_ settings in .env. The answer was not saved.');
        }
        $ticket->update(['reply' => $d['reply'], 'replied_at' => now(), 'replied_by' => $r->user()->id, 'status' => 'answered']);
        Audit::log('ticket.answered', $ticket);
        return redirect()->route('tickets.index')->with('success', "Answer sent to {$ticket->email}.");
    }

    public function status(Request $r, Ticket $ticket)
    {
        $d = $r->validate(['status' => 'required|in:open,answered,closed']);
        $ticket->update(['status' => $d['status']]);
        Audit::log('ticket.' . $d['status'], $ticket);
        return back()->with('success', "Message #{$ticket->id} is now {$d['status']}.");
    }
}
