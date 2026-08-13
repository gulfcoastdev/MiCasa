<?php
// GET /api/v1/contact  —  how to reach a person.
//
// Phone, email, social profiles, and the two booking paths, which are genuinely
// different products: short furnished stays go through the direct booking site,
// leases of six months or longer go through the application portal. Returning
// both with a label stops a consumer sending a long-stay enquiry to the
// nightly-booking funnel.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$contact = rentalCatalog()['contact'] ?? [];

apiSend('contact', [
    'phone'  => $contact['phone'] ?? null,
    'email'  => $contact['email'] ?? null,
    'social' => $contact['socialMedia'] ?? null,
    'booking' => [
        'shortStays' => [
            'url'   => $contact['shortTermBookings'] ?? null,
            'label' => 'Direct booking for furnished stays shorter than six months.',
        ],
        'leases' => [
            'url'   => $contact['longTermRentals'] ?? null,
            'label' => 'Applications and leases of six months or longer — the terms the published rents apply to.',
        ],
    ],
    'serviceArea' => [
        'city'    => 'Pensacola',
        'region'  => 'FL',
        'country' => 'US',
    ],
], false);
