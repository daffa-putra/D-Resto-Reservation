<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeStatusRequest;
use App\Http\Requests\Admin\UpdatePaymentRequest;
use App\Http\Requests\Admin\UpdateReservationRequest;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        protected ReservationService $bookings,
        protected AvailabilityService $availability,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'in:pending,confirmed,completed,cancelled'],
            'payment' => ['nullable', 'string', 'in:unpaid,pending_verification,paid'],
            'booking_type' => ['nullable', 'string', 'in:standard,group'],
            'arrangement' => ['nullable', 'string', 'in:pending_review,quotation_pending,arrangement_proposed,confirmed,rejected'],
        ]);

        $reservations = Reservation::with(['table.area', 'preferredArea', 'package'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('reservation_code', 'ilike', "%{$q}%")
                        ->orWhere('customer_name', 'ilike', "%{$q}%")
                        ->orWhere('customer_phone', 'ilike', "%{$q}%");
                });
            })
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('reservation_date', $date))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('reservation_status', $status))
            ->when($filters['payment'] ?? null, fn ($query, $payment) => $query->where('payment_status', $payment))
            ->when($filters['booking_type'] ?? null, fn ($query, $type) => $query->where('booking_type', $type))
            ->when($filters['arrangement'] ?? null, fn ($query, $arr) => $query->where('arrangement_status', $arr))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reservations.index', [
            'reservations' => $reservations,
            'filters' => $filters,
            'transitions' => ReservationService::STATUS_TRANSITIONS,
        ]);
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['table.area', 'preferredArea', 'package.addons', 'items', 'allocatedTables.area', 'review']);

        $candidates = [];
        if ($reservation->isGroup()) {
            $tables = RestaurantTable::with('area')->where('is_active', true)->orderBy('id')->get();
            foreach ($tables as $table) {
                $check = $this->availability->checkTable(
                    $table->id, $reservation->start_at, $reservation->end_at, 1, $reservation->id
                );
                $candidates[] = ['table' => $table, 'eligible' => $check['eligible'], 'reason' => $check['reason']];
            }
        }

        return view('admin.reservations.show', [
            'reservation' => $reservation,
            'transitions' => ReservationService::STATUS_TRANSITIONS[$reservation->reservation_status] ?? [],
            'arrangementTransitions' => $reservation->isGroup()
                ? (Reservation::ARRANGEMENT_TRANSITIONS[$reservation->arrangement_status] ?? [])
                : [],
            'paymentStatuses' => ReservationService::PAYMENT_STATUSES,
            'paymentMethods' => ReservationService::PAYMENT_METHODS,
            'candidates' => $candidates,
            'allocatedIds' => $reservation->allocatedTables->pluck('id')->all(),
            'capacityMap' => collect($candidates)->mapWithKeys(fn ($c) => [$c['table']->id => $c['table']->capacity])->all(),
            'allocatedSeats' => $reservation->allocatedTables->sum('capacity'),
        ]);
    }

    public function proposeAllocation(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*' => ['integer', 'exists:restaurant_tables,id'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'quoted_total' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        try {
            $this->bookings->proposeAllocation(
                $reservation, $data['tables'], $data['admin_notes'] ?? null,
                isset($data['quoted_total']) ? (float) $data['quoted_total'] : null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Seating arrangement proposed. Confirm only when seats cover the party.');
    }

    public function setArrangement(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'string', 'in:quotation_pending,arrangement_proposed,confirmed,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'quoted_total' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        try {
            $this->bookings->setArrangementStatus(
                $reservation, $data['to'], $data['admin_notes'] ?? null,
                isset($data['quoted_total']) ? (float) $data['quoted_total'] : null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Arrangement moved to {$data['to']}.");
    }

    public function edit(Reservation $reservation): View|RedirectResponse
    {
        if (! in_array($reservation->reservation_status, ['pending', 'confirmed'], true)) {
            return redirect()->route('admin.reservations.show', $reservation)
                ->withErrors(['reservation_status' => 'Only pending or confirmed reservations can be edited.']);
        }

        $slot = $this->bookings->buildSlot(
            $reservation->reservation_date->format('Y-m-d'),
            $reservation->start_at->format('H:i'),
            (int) $reservation->start_at->diffInMinutes($reservation->end_at)
        );

        $tables = RestaurantTable::with('area')->where('is_active', true)->orderBy('id')->get();
        $statuses = [];
        foreach ($tables as $table) {
            $statuses[$table->id] = $this->availability->checkTable(
                $table->id, $slot['start'], $slot['end'], $reservation->guest_count, $reservation->id
            );
        }

        return view('admin.reservations.edit', [
            'reservation' => $reservation,
            'tables' => $tables,
            'statuses' => $statuses,
            'durations' => config('dresto.reservation.durations'),
        ]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->bookings->updateBooking($reservation, [
                'date' => $request->validated()['date'],
                'start_time' => $request->validated()['start_time'],
                'duration' => $request->validated()['duration'],
                'guests' => $request->validated()['guests'],
                'table_id' => $request->validated()['table_id'],
                'name' => $request->validated()['name'],
                'phone' => $request->validated()['phone'],
                'email' => $request->validated()['email'] ?? null,
                'special_request' => $request->validated()['special_request'] ?? null,
            ]);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('admin.reservations.show', $reservation)
            ->with('success', 'Reservation updated. Totals preserved from booking snapshots.');
    }

    public function changeStatus(ChangeStatusRequest $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->bookings->changeStatus($reservation, $request->validated()['to']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.reservations.show', $reservation)
            ->with('success', 'Reservation status updated to '.$request->validated()['to'].'.');
    }

    public function updatePayment(UpdatePaymentRequest $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->bookings->recordPayment(
                $reservation,
                $request->validated()['payment_status'],
                $request->validated()['payment_method'] ?? null,
                $request->validated()['payment_reference'] ?? null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.reservations.show', $reservation)
            ->with('success', 'Payment recorded by '.$request->user()->name.'.');
    }
}
