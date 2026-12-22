
<?php

return [
    'payroll' => [
        'title' => 'Payroll :label',
        'subheading' => 'From :start to :end · Total to pay: $:total',

        'sections' => [
            'period' => 'Pay period',
            'period_help' => 'Pick the month and the half: dates are calculated (1 to 15, and 16 to the last day of the month).',
        ],

        'fields' => [
            'year' => 'Year',
            'month' => 'Month',
            'half' => 'Half',
            'half_first' => 'First (1 to 15)',
            'half_second' => 'Second (16 to last day)',
            'label' => 'Period',
            'start_date' => 'From',
            'end_date' => 'To',
            'payment_date' => 'Payment date',
            'payment_date_help' => 'The day the payslip is handed over. It is printed on the paper.',
            'notes' => 'Notes',
            'employee' => 'Employee',
            'salary' => 'Salary',
            'isss' => 'ISSS',
            'afp' => 'AFP',
            'penalty' => 'Penalty',
            'penalty_reason' => 'Penalty reason',
            'loan' => 'Loan',
            'bonus' => 'Bonus',
            'net' => 'Net pay',
            'total_to_receive' => 'Total to receive',
            'employees' => 'Employees',
            'total' => 'Total to pay',
            'status' => 'Status',
        ],

        'statuses' => [
            'open' => 'Open',
            'paid' => 'Paid',
        ],

        'actions' => [
            'generate' => 'Generate payslips',
            'generate_help' => 'One payslip per active employee with their salary and statutory deductions. Bonus, penalty and loan are edited afterwards.',
            'generated' => ':count payslip(s) generated',
            'generated_skipped' => ':count already existed and were left untouched.',
            'generated_no_salary' => 'No salary set (no payslip generated): :names.',
            'excel' => 'Payslips to Excel',
            'excel_ready' => 'Payslips ready',
            'download' => 'Download',
            'mark_paid' => 'Mark as paid',
            'mark_paid_help' => 'The payment date is stamped on every payslip and the period is closed.',
            'marked_paid' => 'Pay period marked as paid',
        ],

        'settings' => [
            'isss_rate' => 'ISSS (%)',
            'isss_cap' => 'Monthly ISSS cap',
            'isss_cap_help' => 'It is monthly: the payslip applies half, because pay is every two weeks.',
            'afp_rate' => 'AFP (%)',
            'example_title' => 'Example with a two-week salary of $204.40: ISSS 3% = $6.13 · AFP 7.25% = $14.82 · deductions $20.95 · net pay $183.45.',
        ],
    ],

    'employees' => [
        'sections' => [
            'identity' => 'Person details',
            'contact' => 'Contact',
            'employment' => 'Position and status',
        ],

        'fields' => [
            'code' => 'Code',
            'code_help' => 'Internal or payroll code. Can be left empty.',
            'name' => 'Full name',
            'document_type' => 'Document type',
            'document_number' => 'Document number',
            'job_title' => 'Position',
            'phone' => 'Phone',
            'email' => 'Email',
            'address' => 'Address',
            'salary_amount' => 'Salary per pay period',
            'salary_amount_help' => 'What they earn every two weeks. Payslips take it from here.',
            'hire_date' => 'Hire date',
            'termination_date' => 'Termination date',
            'status' => 'Status',
            'user' => 'Panel user',
            'user_help' => 'Only if this person signs in to the panel. Not required.',
            'no_user' => 'No user',
            'notes' => 'Notes',
        ],

        'job_titles' => [
            'vendedor' => 'Salesperson',
            'tecnico' => 'Technician',
            'bodega' => 'Warehouse',
            'administracion' => 'Administration',
            'otro' => 'Other',
        ],

        'statuses' => [
            'active' => 'Active',
            'inactive' => 'Inactive',
        ],

        'document_types' => [
            'dui' => 'DUI',
            'nit' => 'NIT',
            'passport' => 'Passport',
            'res_carnet' => 'Resident card',
            'otro' => 'Other',
        ],

        'actions' => [
            'deactivate' => 'Deactivate',
            'reactivate' => 'Reactivate',
            'cannot_delete' => 'Cannot delete: this employee has sales on record',
            'delete' => 'Delete employee',
            'has_payslips' => 'It has payslips: delete those payslips first or deactivate the employee.',
        ],
    ],


    'users' => [

        'user' => 'User',
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'last_seen' => 'Last Connection',
    ],

    'statuses' => [
        'credit' => [
            'active' => 'Active',
            'completed' => 'Completed',
            'refinanced' => 'Refinanced',
            'cancelled' => 'Cancelled',
            'pending' => 'Pending',
            'paid' => 'Paid',
            'defaulted' => 'Defaulted',
            'returned' => 'Returned',
        ],
    ],

    'clients' => [

        'sections' => [

            'client' => 'Client',
            'financed_article' => 'Financed Article',
            'credit_summary' => 'Credit Summary',
            'credit_status' => 'Credit Status',
            'latest_payments' => 'Latest Payments',
            'latest_payments_description' => 'Recent payment history for the credit.',
            'account_receivable' => 'Accounts Receivable',
            'account_receivable_description' => 'What this client owes today.',
            'active_credit' => 'Active Credit',
            'customer_data' => 'Customer Data',
            'personal_information' => 'Personal Information',
            'contact' => 'Contact',
            'references' => 'References',
            'credit' => 'Credit',
        ],

        'fields' => [

            'full_name' => 'Full Name',
            'phones' => 'Phone',
            'identity_document' => 'Identity Document',

            'document_type' => [

                'document_type' => 'Document Type',
                'DUI' => 'DUI',
                'NIT' => 'NIT',
                'PASSPORT' => 'Passport',
                'RES_CARNET' => 'Residence Card',
                'Otro' => 'Other',
                'otro' => 'Other',
            ],

            'document_number' => 'Document Number',
            'identity_document_placeholder' => 'Enter identity document',
            'birth_date' => 'Birth Date',
            'gender' => 'Gender',
            'nationality' => 'Nationality',
            'phone_primary' => 'Primary Phone',
            'phone_secondary' => 'Secondary Phone',
            'email' => 'Email',
            'address' => 'Address',
            'vehicle' => 'Vehicle',
            'article' => 'Article',
            'initial_amount' => 'Initial Amount',
            'down_payment' => 'Down Payment',
            'installments' => 'Installments',
            'installment_amount' => 'Installment Amount',
            'total_amount' => 'Total Amount',
            'pending_balance' => 'Pending Balance',
            'start_date' => 'Start Date',
            'payment_day' => 'Payment Day',
            'salesperson' => 'Salesperson',
            'periodicity' => 'Payment Frequency',

            'status' => [

                'status' => 'Status',
                'active' => 'Active',
                'refinanced' => 'Refinanced',
                'closed' => 'Closed',
            ],

            'refinanced_from' => 'Refinanced From',
            'reference_type' => 'Reference Type',
            'relationship' => 'Relationship',
            'phone' => 'Phone',
            'occupation' => 'Occupation',
            'remaining_installments' => 'Remaining Installments',
            'credit_progress' => 'Progress',
            'total_receivable' => 'Total Receivable',
            'overdue_amount' => 'Overdue',
            'next_due_date' => 'Next Due Date',
            'installments_paid' => 'Paid Installments',
            'active_credits' => 'Active Credits',
            'nothing_pending' => 'Nothing pending',
            'nothing_pending_description' => 'This client has no active credits.',
            'recent_payments' => 'Recent Payments',
            'payment_date' => 'Payment Date',
            'amount' => 'Amount',
            'payment_method' => 'Payment Method',
            'receipt_number' => 'Receipt Number',
            'marital_status' => 'Marital Status',
            'type' => 'Type',
            'bank' => 'Bank',
            'price' => 'Price',

            'tags' => [
                'tags' => 'Tags',
            ],

            'enterprise' => [

                'nrc' => 'NRC',
                'economic_activity' => 'Economic Activity',
                'location' => 'Location',
                'departament' => 'Department',
                'municipality' => 'Municipality',
                'distric' => 'District',
                'created_at' => 'Created At',
                'updated_at' => 'Updated At',
            ],
        ],

        'genders' => [

            'male' => 'Male',
            'female' => 'Female',
        ],

        'marital_statuses' => [

            'single' => 'Single',
            'married' => 'Married',
            'divorced' => 'Divorced',
            'widowed' => 'Widowed',
        ],

        'reference_types' => [

            'family' => 'Family',
            'friend' => 'Friend',
        ],

        'periodicities' => [

            'weekly' => 'Weekly',
            'biweekly' => 'Biweekly',
            'monthly' => 'Monthly',
        ],

        'statuses' => [

            'pending' => 'Pending',
            'partial' => 'Partial',
            'active' => 'Active',
            'paid' => 'Paid',
            'cancelled' => 'Cancelled',
            'completed' => 'Completed',
        ],

        'messages' => [

            'no_credits' => 'No credits registered',
            'progress_empty' => '0%',
            'remaining_installments_format' => ':remaining of :total',
            'new_reference' => 'New Reference',
        ],

        'actions' => [

            'add_reference' => 'Add Reference',
        ],
    ],

    'inventory' => [
        'category' => [

            'id' => 'ID',
            'name' => 'Category',
            'description' => 'Description',
        ],

        'article_units' => [

            'id' => 'ID',
            'article' => 'Article',
            'article_help' => 'Only serialized articles are listed; those tracked by quantity use stock.',
            'brand' => 'Brand',
            'model' => 'Model',
            'vin' => 'VIN / Serial number',
            'vin_help' => 'Identifies the piece. On a vehicle it is the VIN; on other serialized equipment, its serial number.',
            'engine_number' => 'Engine Number',
            'cash_price' => 'Cash Price',
            'plate' => 'License Plate',
            'color' => 'Color',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ],

        'article' => [

            'id' => 'ID',
            'category' => 'Category',
            'article' => 'Article',
            'name' => 'Name',
            'name_placeholder' => 'Built from brand, model and year',
            'name_help' => 'Leave it empty and it will be composed from brand and model. Two articles with the same name in a category are the same product.',
            'sku' => 'Code (SKU)',
            'sku_help' => 'Internal reference. Optional, but it cannot be repeated.',
            'tracking' => 'Storage',
            'tracking_serial' => 'Serialized: one unit per VIN or serial number',
            'tracking_none' => 'By quantity: tracked with stock, no VIN',
            'tracking_serial_short' => 'Serialized',
            'tracking_none_short' => 'By quantity',
            'tracking_help' => 'Vehicles and equipment with a VIN are serialized. Helmets, spare parts and consumables are tracked by stock.',
            'brand' => 'Brand',
            'model' => 'Model',
            'year' => 'Year',
            'color' => 'Color',
            'cash_price' => 'List price',
            'cash_price_help' => 'Cash price. On serialized articles each unit can have its own.',
            'stock' => 'Stock',
            'stock_help' => 'How many pieces are available. It is reduced when selling.',
            'location_letter' => 'Letter',
            'location_letter_help' => 'Aisle or storage section (A, B, C…).',
            'location' => 'Location',
            'location_help' => 'Shelf, bin or exact position within the letter.',
            'min_stock' => 'Minimum stock',
            'min_stock_help' => 'Below this quantity the item is marked in red to reorder.',
            'units' => 'Units',
            'description' => 'Description',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ],

        'part_consumption' => [
            'article' => 'Part',
            'quantity' => 'Quantity',
            'date' => 'Date',
            'note' => 'Reason',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ],
    ],

    'credits' => [
        'periodicities' => [
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'yearly' => 'Yearly',
        ],

        'clients' => [

            'client' => 'Client',
            'identity_document' => 'DUI',
            'phone_primary' => 'Primary Phone',
            'address' => 'Address',
            'vehicle' => 'Vehicle',
            'refinanced' => 'Refinance Credit',
            'status' => 'Status',

            'pay_installment' => [

                'installment' => 'Installment',
                'installment_to_pay' => 'Installment to Pay',
                'amount' => 'Amount to Pay',

                'payment_method' => 'Payment Method',

                'payment_methods' => [
                    'cash' => 'Cash',
                    'card' => 'Card',
                    'cheque' => 'Bank Check',
                    'transfer' => 'Transfer',
                    'bank_transfer' => 'Bank transfer',
                    'quedan' => '"Quedan" formal receipt for invoices received for future payment',
                ],

                'bank' => 'Bank',
                'receipt_number' => 'Receipt Number',
                'payment_date' => 'Payment Date',
                'installment_format' => 'Installment #:number - Balance: $:balance',
                'installment_format_credit' => 'Credit #:credit · Installment #:number - Balance: $:balance',
            ],

            'refinance' => [

                // Sections
                'current_credit_section' => 'Current Credit',
                'current_credit_description' => 'Information about the credit that will be refinanced.',
                'new_credit_section' => 'New Credit',
                'new_credit_description' => 'Enter the information for the new credit.',

                // Fields
                'current_credit' => 'Current Credit',
                'pending_balance' => 'Pending Balance',
                'remaining_installments' => 'Remaining Installments',

                'initial_amount' => 'Financed Amount',
                'down_payment' => 'Down Payment',
                'installments' => 'Installments',
                'installment_amount' => 'Installment Amount',
                'periodicity' => 'Payment Frequency',
                'start_date' => 'Start Date',
                'payment_day' => 'Payment Day',

                // Helper texts
                'helper_initial_amount' => 'It may be different from the pending balance.',
                'credit_format' => 'Credit #:credit • :article • (:installments installments)',

                // Options
                'weekly' => 'Weekly',
                'biweekly' => 'Biweekly',
                'monthly' => 'Monthly',
            ],
        ],

        'payment_histories' => [

            'amount' => 'Amount',
            'payment_method' => 'Payment Method',
            'bank' => 'Bank',
            'payment_date' => 'Payment Date',
            'receipt_number' => 'Receipt Number',
            'previous_balance' => 'Previous Balance',
            'new_balance' => 'New Balance',
            'credit' => 'Credit',
            'id' => '#',
            'notes' => 'Notes',
            'user' => 'User',
        ],

        'fields' => [
            'no_item' => 'No item recorded: add it by editing the credit',
            'id' => '#',
            'client' => 'Customer',
            'article_unit' => 'Unit',
            'down_payment' => 'Down payment',
            'financed_amount' => 'Financed amount',
            'initial_amount' => 'Initial amount',
            'installment_amount' => 'Installment amount',
            'installments' => 'Installments',
            'interest_rate' => 'Interest rate',
            'payment_day' => 'Payment day',
            'payment_month' => 'Payment month',
            'pending_balance' => 'Pending balance',
            'periodicity' => 'Payment frequency',
            'refinanced_from' => 'Refinanced from',
            'salesperson' => 'Salesperson',
            'start_date' => 'Start date',
            'status' => 'Status',
            'total_amount' => 'Total amount',
            'total_interest' => 'Total interest',
        ],

        'references' => [
            'id' => '#',
            'client' => 'Customer',
            'reference_type' => 'Reference type',
            'full_name' => 'Full name',
            'relationship' => 'Relationship',
            'phone' => 'Phone',
            'address' => 'Address',
            'occupation' => 'Occupation',
        ],

        'credits' => [

            'vehicle' => 'Vehicle',
            'down_payment' => 'Down Payment',
            'financed_amount' => 'Financed Amount',
            'installments' => 'Installments',
            'installment_amount' => 'Installment Amount',
            'pending_balance' => 'Pending Balance',
            'status' => 'Status',
            'initial_amount' => 'Initial Amount',
            'interest_rate' => 'Interest Rate',
            'interest_type' => 'Interest',
            'interest_type_auto' => 'Calculated',
            'interest_type_fixed' => 'Fixed',
            'total_interest' => 'Total Interest',
            'total_amount' => 'Total Amount',
            'periodicity' => 'Payment Frequency',
            'start_date' => 'Start Date',
            'payment_day' => 'Payment Day',
            'payment_month' => 'Payment Month',
            'salesperson' => 'Salesperson',
            'originalCredit' => 'Original Credit',
        ],

        'installment' => [

            'credit' => 'Credit',
            'vehicle' => 'Vehicle',
            'number' => 'Installment',
            'amount' => 'Amount',
            'remaining_balance' => 'Remaining Balance',
            'paid_amount' => 'Paid Amount',
            'due_date' => 'Due Date',
            'paid_at' => 'Paid At',
            'status' => 'Status',
        ],
    ],

    'alert' => [

        'label' => 'Alert',
        'assigned_user' => 'Assigned User',
        'installment' => 'Installment',
        'type' => 'Alert Type',
        'title' => 'Title',
        'alert_at' => 'Alert Date and Time',
        'message' => 'Message',
        'upcoming_message' => '%s must pay installment #%d on %s.',
        'upcoming_payment' => 'Upcoming Payment',
        'overdue_message' => '%s has installment #%d overdue since %s for $%s.',
        'overdue_payment' => 'Overdue installment',
        'title_placeholder' => 'E.g. Remember to call the client',
        'message_placeholder' => 'Write the alert message...',
        'installment_format' => 'Installment #%d • Due: %s • Balance: $%s',
    ],

    'payment_history' => [

        'cash' => 'Cash',
        'card' => 'Card',
        'bank_transfer' => 'Bank Transfer',
    ],

    'flow' => [

        'attachment' => 'Attachment',
        'delete' => 'Delete this invoice',
        'see_attachment' => 'View Attachment',
        'close' => 'Close',

        'outflow' => [
            'date' => 'Date',
            'company' => 'Company',
            'cod_invoice' => 'Invoice Number',
            'quantity' => 'Quantity',
            'amount' => 'Amount',
            'source' => 'Cash Register',
            'area' => 'Area',
            'description' => 'Description',
        ],

        'inflow' => [
            'date' => 'Date',
            'client' => 'Client',
            'cod_invoice' => 'Invoice Number',
            'amount' => 'Amount',
            'amount_paid' => 'Collected',
            'receivable' => 'Receivable',
            'description' => 'Description',
            'payment_method' => 'Payment Method',
            'transfer_number' => 'Transfer Number',
            'transfer_date' => 'Transfer Date',
            'payment_status' => 'Payment Status',
            'salesperson' => 'Sales Person',
            'notes' => 'Notes'
        ],

    ],

];
