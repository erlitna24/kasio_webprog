<?php

return [
    'title' => 'Invoices',
    'subtitle' => 'Customers paying on credit, down payment, or installments.',
    'new' => 'New invoice',

    'summary' => [
        'outstanding' => 'Unpaid',
        'overdue' => 'Overdue',
        'overdue_meta' => ':count invoices · needs follow-up',
        'not_due' => 'Not yet due',
        'count' => ':count invoices',
        'paid_month' => 'Paid this month',
        'paid_month_meta' => ':count invoices paid',
    ],

    'tabs' => [
        'label' => 'Filter invoice status',
        'open' => 'Unpaid',
        'overdue' => 'Overdue',
        'paid' => 'Paid',
    ],

    'card' => [
        'remaining_of' => 'remaining of :total',
        'paid' => 'Paid :amount',
        'record_payment' => 'Record payment',
        'detail' => 'Details',
        'progress' => ':percent% paid',
    ],

    'due' => [
        'overdue' => ':days days overdue · due :date',
        'today' => 'Due today · :date',
        'soon' => 'Due in :days days · :date',
        'later' => 'Due :date',
        'no_due' => 'No due date',
        'paid' => 'Paid :date',
    ],

    'tag' => [
        'overdue' => ':days days overdue',
        'today' => 'Due today',
        'soon' => 'In :days days',
        'later' => 'Not yet due',
        'no_due' => 'No due date',
        'paid' => 'Paid',
    ],

    'paid_list' => [
        'title' => 'Paid this month',
        'count' => ':count invoices',
        'paid_on' => 'Paid :date',
    ],

    'how' => [
        'title' => 'How it works',
        'step1' => 'Record an invoice when a customer orders on credit, down payment, or installments.',
        'step2' => 'Each payment is automatically recorded in Transactions as money in.',
        'step3' => 'Once the remaining balance is Rp0, the invoice moves to Paid.',
    ],

    'empty' => [
        'title' => 'No invoices yet',
        'text' => 'Create an invoice for customers paying on credit, down payment, or installments.',
        'open' => 'All invoices are paid.',
        'overdue' => 'No overdue invoices.',
        'paid' => 'No paid invoices yet.',
    ],

    'form' => [
        'title' => 'New invoice',
        'subtitle' => 'Invoice number is generated automatically.',
        'customer_name' => 'Customer name',
        'customer_phone' => 'Phone number',
        'invoice_date' => 'Invoice date',
        'due_date' => 'Due date',
        'due_help' => 'Optional.',
        'total_amount' => 'Invoice amount',
        'description' => 'Description',
        'down_payment_section' => 'Down payment (optional)',
        'down_payment' => 'Down payment',
        'down_payment_help' => 'Down payment is recorded immediately as money in.',
        'received_date' => 'Date received',
        'old_invoice_note' => 'Have an old unpaid invoice? Use the recording start date or later, then enter the remaining balance.',
        'submit' => 'Save invoice',
    ],

    'detail' => [
        'total' => 'Total',
        'paid' => 'Paid',
        'remaining' => 'Remaining',
        'invoice_date' => 'Invoice date',
        'due_date' => 'Due date',
        'description' => 'Description',
        'history' => 'Payment history',
        'no_payments' => 'No payments yet.',
        'delete_payment' => 'Delete',
        'delete_invoice' => 'Delete invoice',
        'due_on' => 'Due :date',
    ],

    'payment' => [
        'title' => 'Record payment',
        'remaining' => 'Remaining balance',
        'amount' => 'Amount',
        'date' => 'Date received',
        'note' => 'Note',
        'note_help' => 'Optional.',
        'note_placeholder' => 'For example: 2nd installment',
        'submit' => 'Save payment',
    ],

    'delete_payment' => [
        'title' => 'Delete payment of :amount?',
        'text' => 'The related inflow will also be deleted and the remaining balance will increase.',
        'invoice' => 'Invoice',
        'date' => 'Date',
        'note' => 'Note',
        'submit' => 'Delete payment',
    ],

    'delete' => [
        'title' => 'Delete this invoice?',
        'text' => 'This action cannot be undone.',
        'customer' => 'Customer',
        'total' => 'Total',
        'submit' => 'Delete invoice',
    ],

    'delete_refused' => [
        'title' => 'Invoice cannot be deleted yet',
        'text' => 'Delete all payments first. Deleting a payment will reduce the cash balance.',
        'ok' => 'Got it',
    ],

    'flash' => [
        'invoice_saved' => 'Invoice saved.',
        'payment_saved' => 'Payment saved and recorded as money in.',
    ],

    'validation' => [
        'due_before_invoice' => 'Due date cannot be before the invoice date.',
        'phone_invalid' => 'Phone number may only contain digits, spaces, +, and -.',
        'down_payment_date_required' => 'Please enter the down payment received date.',
    ],

    'down_payment_note' => 'Down payment',

    'attributes' => [
        'customer_name' => 'customer name',
        'customer_phone' => 'phone number',
        'invoice_date' => 'invoice date',
        'due_date' => 'due date',
        'total_amount' => 'invoice amount',
        'description' => 'description',
        'initial_payment_amount' => 'down payment',
        'initial_payment_date' => 'date received',
        'amount' => 'amount',
        'payment_date' => 'date received',
        'note' => 'note',
    ],
];