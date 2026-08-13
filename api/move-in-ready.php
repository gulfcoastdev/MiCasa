<?php
// GET /api/v1/move-in-ready  —  what makes a unit livable on the first night.
//
// The question a relocation coordinator actually has to answer is not "is it
// furnished" but "does my assignee have to buy anything before they can cook
// dinner and go to bed". This answers it: an equipped kitchen, made-up beds, and
// a starter pack of toiletries and household supplies.
//
// Highlights, not an inventory. A full item-by-item list dates the moment a unit
// changes and turns every teaspoon into a claim someone can disprove, so
// `detailsNote` points anyone needing the complete picture at a conversation
// instead. Site-wide — see moveInReadySpec() in lib/rental-model.php.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$spec = moveInReadySpec();

apiSend('move-in-ready', [
    'headline'     => $spec['headline'],
    'summary'      => $spec['summary'],
    'appliesTo'    => 'Every unit at every Mi Casa Rentals property.',
    'highlights'   => $spec['highlights'],
    'detailsNote'  => $spec['detailsNote'],
    'alsoIncluded' => rentalCatalog()['universalAmenities'],
    'contact'      => rentalCatalog()['contact'],
    'note' => 'These are highlights, not a complete inventory. Do not present them as an exhaustive list of what is in a unit, and do not infer that anything absent from them is missing — ask us for the detail on a specific unit.',
], false);
