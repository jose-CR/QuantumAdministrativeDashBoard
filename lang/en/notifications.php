<?php

return [
    'users' => [
        'create' => [
            'title' => 'User created',
            'body' => 'The user was created successfully.',
        ],

        'delete' => [
            'title' => 'Users deleted',
            'body' => 'The selected users were deleted successfully.',
        ],

        'update' => [
            'title' => 'User updated',
            'body' => 'The user was updated successfully.',
        ],
    ],

    'inventory' => [

        'more_credits' => 'and :count more',

        'category' => [
            'create' => [
                'title' => 'Category created',
                'body' => 'The category was created successfully.',
            ],

            'update' => [
                'title' => 'Category updated',
                'body' => 'The category was updated successfully.',
            ],

            'delete' => [
                'title' => 'Categories deleted',
                'body' => 'The selected categories were deleted successfully.',
                'cascade' => 'This will also delete :articles articles and their :units units. This action cannot be undone.',
            ],

            'restore' => [
                'title' => 'Category restored',
                'body' => 'The category was restored successfully.',
            ],

            'force_delete' => [
                'title' => 'Category permanently deleted',
                'body' => 'The category was permanently deleted successfully.',
            ],

            'blocked' => [
                'title' => 'The category cannot be deleted',
                'body' => '":name" has :units units used in credits: :credits. Remove them from those credits before deleting the category.',
                'bulk' => 'These categories have units used in credits: :names. None was deleted.',
            ],
        ],

        'articleUnits' => [
            'create' => [
                'title' => 'Article Unit created',
                'body' => 'The article unit was created successfully.',
            ],

            'update' => [
                'title' => 'Article Unit updated',
                'body' => 'The article unit was updated successfully.',
            ],

            'delete' => [
                'title' => 'Article Units deleted',
                'body' => 'The selected article units were deleted successfully.',
            ],

            'restore' => [
                'title' => 'Article Unit restored',
                'body' => 'The article unit was restored successfully.',
            ],

            'force_delete' => [
                'title' => 'Article Unit permanently deleted',
                'body' => 'The article unit was permanently deleted successfully.',
            ],
        ],

        'article' => [
            'create' => [
                'title' => 'Article created',
                'body' => 'The article was created successfully.',
            ],

            'update' => [
                'title' => 'Article updated',
                'body' => 'The article was updated successfully.',
            ],

            'delete' => [
                'title' => 'Articles deleted',
                'body' => 'The selected articles were deleted successfully.',
                'cascade' => 'This will also delete its :units units. This action cannot be undone.',
            ],

            'restore' => [
                'title' => 'Article restored',
                'body' => 'The article was restored successfully.',
            ],

            'force_delete' => [
                'title' => 'Article permanently deleted',
                'body' => 'The article was permanently deleted successfully.',
            ],

            'blocked' => [
                'title' => 'The article cannot be deleted',
                'body' => '":name" has :units units used in credits: :credits. Remove them from those credits before deleting the article.',
                'bulk' => 'These articles have units used in credits: :names. None was deleted.',
            ],
        ],

        'part_consumption' => [
            'create' => [
                'title' => 'Part exit recorded',
                'body' => 'The part stock was reduced.',
            ],
            'update' => [
                'title' => 'Part exit updated',
                'body' => 'The stock was adjusted to the change.',
            ],
            'delete' => [
                'title' => 'Part exit deleted',
                'body' => 'The part stock was restored.',
            ],
        ],
    ],

    'clients' => [
        'create' => [
            'title' => 'User created',
            'body' => 'The user was created successfully.',
        ],

        'delete' => [
            'blocked_title' => 'The client cannot be deleted',
            'blocked_modal' => 'This client has history and cannot be deleted.',
            'blocked_body' => 'It has :credits credits (:list) and :invoices invoices. Deleting it would take its payment history.',
            'title' => 'Client deleted',
            'body' => 'The  clients were deleted successfully.',
        ],

        'update' => [
            'title' => 'User updated',
            'body' => 'The user was updated successfully.',
        ],

        'import' => [
            'title' => 'Customer import completed',
            'body' => ':rows rows were imported.',
            'failed' => ':rows failed.',
        ],

        'deletes' => [
            'title' => 'Clients deleted',
            'body' => 'The selected clients were deleted successfully.',
        ],
    ],

    'alert' => [
        'create' => [
            'title' => 'Alert created',
            'body' => 'The alert was created successfully.',
        ],
        
        'message' => '%s must pay installment #%d on %s.',
    ],

    'create' => [
        'title' => 'Record created',
        'body' => 'The record was created successfully.',
    ],
];
