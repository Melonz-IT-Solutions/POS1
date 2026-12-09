<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CalendlyBooking;
use App\Services\CalendlyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function __construct(private readonly CalendlyService $calendly) {}

    public function index(Request $request): Response
    {
        $query = CalendlyBooking::query()->latest('starts_at');

        if ($search = $request->get('search')) {
            $query->search($search);
        }

        if ($status = $request->get('status')) {
            $query->status($status);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('starts_at', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('starts_at', '<=', $to);
        }

        return Inertia::render('super-admin/Bookings', [
            'bookings' => $query->paginate(25)->withQueryString(),
            'filters'  => $request->only(['search', 'status', 'from', 'to']),
            'statuses' => ['scheduled', 'canceled', 'completed', 'no_show'],
        ]);
    }

    public function show(CalendlyBooking $booking): Response
    {
        return Inertia::render('super-admin/BookingShow', [
            'booking' => $booking,
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $days = (int) $request->input('days', 30);
        $days = max(1, min($days, 365)); // clamp 1-365

        try {
            $count = $this->calendly->syncBookings($days);
        } catch (\Throwable $e) {
            return back()->with('error', "Sync failed: {$e->getMessage()}");
        }

        return back()->with('success', "Sync complete — {$count} booking(s) created or updated.");
    }
}
