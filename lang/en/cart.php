<?php

declare(strict_types=1);

return [
    'delivery_days' => ':days day|:days days',
    'delivery_days_range' => ':min–:max days',

    'errors' => [
        'unavailable' => 'That fragrance is no longer available.',
        'out_of_stock' => ':product is out of stock.',
        'empty_bag' => 'Your bag is empty.',
        'box_unavailable' => 'The gift box is not available for :product.',
        'not_enough_stock' => 'Only :available left of :product.',
    ],

    'adjusted' => 'We adjusted your bag: :products changed while you were away.',
    'added' => 'Added to your bag.',
    'removed' => 'Removed from your bag.',
    'updated' => 'Your bag has been updated.',
    'cleared' => 'Your bag is empty again.',
];
