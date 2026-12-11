<?php

return [
    'required' => 'The :attribute field is required.',
    'string' => 'The :attribute must be a string.',
    'email' => 'The :attribute format is invalid.',
    'confirmed' => 'The password confirmation does not match.',
    'unique' => 'The :attribute has already been taken.',
    'date_format' => 'The :attribute format is invalid.',
    'before_or_equal' => 'The :attribute must not be after :date.',
    'after_or_equal' => 'The :attribute must not be before :date.',
    'in' => 'The selected :attribute is invalid.',
    'exists' => 'The selected :attribute is invalid.',
    'integer' => 'The :attribute must be an integer.',
    'regex' => 'The :attribute format is invalid.',
    'uuid' => 'The :attribute must be a valid UUID.',
    'max' => [
        'string' => 'The :attribute must not be greater than :max characters.',
    ],
    'min' => [
        'string' => 'The :attribute must not be less than :min characters.',
    ],

    'attributes' => [
        'name' => 'name',
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
        'business_name' => 'business name',
        'opening_balance' => 'opening balance',
        'opening_balance_date' => 'recording start date',
        'type' => 'type',
        'amount' => 'amount',
        'transaction_date' => 'date',
        'category_id' => 'category',
        'description' => 'description',
    ],
];