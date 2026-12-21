<?php

return [
    'types' => [
        'qt' => ['pattern' => 'PN-{BRAND}/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'so' => ['pattern' => 'SO/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'sa' => ['pattern' => 'SA/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'pot' => ['pattern' => 'POT/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'do' => ['pattern' => 'DO/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'sj' => ['pattern' => '{BRANCH_CODE}-{SEQ:4}/{YYYY}', 'reset' => 'yearly'],
        'po' => ['pattern' => 'PO-{SUPPLIER_CODE}/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:3}', 'reset' => 'yearly'],
        'gr' => ['pattern' => 'GR/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
        'inv' => ['pattern' => 'INV/{BRANCH_CODE}/{ROMAN_MONTH}/{YYYY}/{SEQ:5}', 'reset' => 'yearly'],
    ],
];
