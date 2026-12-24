<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;

class BookingDetailResource extends BookingResource
{
    public function toArray(Request $request): array
    {
        $payment = $this->payments->sortByDesc('attempt')->first();

        $open = $this->status === Booking::PENDING
            && $payment
            && $payment->status === 'pending'
            && $payment->redirect_url
            && $payment->expires_at?->isFuture();

        $paid = in_array($this->status, [Booking::CONFIRMED, Booking::COMPLETED], true);

        return array_merge(parent::toArray($request), [
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'contact' => [
                'name' => $this->contact_name,
                'email' => $this->contact_email,
                'phone' => $this->contact_phone,
            ],
            'notes' => $this->notes,
            'items' => $this->items->map(fn ($item) => [
                'kind' => $item->kind,
                'name' => $item->name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
            ])->values(),
            'travelers' => $this->travelers->map(fn ($traveler) => [
                'full_name' => $traveler->full_name,
                'type' => $traveler->type,
                'is_lead' => $traveler->is_lead,
            ])->values(),
            'can_pay' => $open,
            'can_cancel' => $this->status === Booking::PENDING,
            'payment' => $payment ? [
                'status' => $payment->status,
                'method' => $payment->payment_type,
                'redirect_url' => $open ? $payment->redirect_url : null,
            ] : null,
            'voucher' => $paid ? [
                'code' => $this->code,
                'qr' => $this->code,
                'holder' => $this->contact_name,
                'visit_date' => $this->visit_date->toDateString(),
                'participants' => $this->participants,
            ] : null,
        ]);
    }
}