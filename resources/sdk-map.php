<?php

declare(strict_types=1);

/*
 * How the official contract is named in PHP. Wire names, types and requiredness
 * always come from official-contract.json; only PHP naming is decided here.
 *
 * Operation: [resource, method, response class, extra options]
 */
return [
    'operations' => [
        'GET /analytics/list_results' => ['analytics', 'results', 'AnalyticsResult'],

        'GET /appointment/list' => ['appointments', 'list', 'AgendaItem'],
        'GET /appointment/get_appointment' => ['appointments', 'get', 'OnlineAppointment'],
        'GET /appointment/list_info' => ['appointments', 'info', 'AppointmentInfo', ['list' => true]],
        'GET /appointment/list_categories' => ['appointments', 'categories', 'AppointmentCategory'],
        'GET /appointment/status_list' => ['appointments', 'statuses', 'AppointmentStatus', ['envelope' => 'list']],
        'GET /appointment/schedule_occupation' => ['appointments', 'occupation', 'ScheduleOccupation'],
        'POST /appointment/create_appointment_by_api' => ['appointments', 'create', 'CreatedAppointment', ['write' => true]],
        'POST /appointment/confirm_appointment' => ['appointments', 'confirm', 'ConfirmedAppointment', ['write' => true]],
        'POST /appointment/cancel_appointment' => ['appointments', 'cancel', 'CanceledAppointment', ['write' => true]],
        'GET /appointment/change_status' => ['appointments', 'changeStatus', 'AppointmentStatusChange', ['write' => true, 'idList' => ['id']]],
        'POST /appointment/create_online_scheduling' => ['appointments', 'createOnlineScheduling', 'OnlineScheduling', ['write' => true]],
        'GET /appointment/get_avaliable_days' => ['appointments', 'availableDays', 'AvailableDay'],
        'GET /appointment/get_avaliable_times_calendar' => ['appointments', 'onlineAvailableTimes', 'OnlineAvailableTime'],

        'GET /business/list' => ['businesses', 'list', 'Business'],
        'GET /business/list_chairs' => ['businesses', 'chairs', 'Chair'],
        'GET /business/list_available_times' => ['businesses', 'availableTimes', 'AvailableDate'],

        'POST /crm/add_leads' => ['crm', 'addLead', 'LeadResult', ['write' => true]],
        'GET /crm/list_active_campaigns' => ['crm', 'activeCampaigns', 'Campaign'],

        'GET /estimates/get' => ['estimates', 'get', 'Estimate'],
        'GET /estimates/list' => ['estimates', 'list', 'EstimateSummary'],

        'POST /file/upload' => ['files', 'upload', 'FileUploadResult', ['write' => true, 'items' => 'FileUpload']],

        'GET /financial/average_installments' => ['financial', 'averageInstallments', 'AverageInstallments'],
        'GET /financial/list_cash_flow' => ['financial', 'cashFlow', 'CashFlow', ['list' => true]],
        'GET /financial/list_invoices' => ['financial', 'invoices', 'Invoice'],
        'GET /financial/list_payments' => ['financial', 'payments', 'PaymentTotals', ['list' => true]],
        'GET /financial/list_receipt' => ['financial', 'receipts', 'Receipt'],
        'GET /financial/list_summary' => ['financial', 'summary', 'FinancialSummary'],

        // For franchise operations subscriber_id is the target unit, not the authenticated account.
        'POST /franchise/create_goals' => ['franchise', 'createGoal', null, ['write' => true, 'explicitSubscriber' => 'unitSubscriberId', 'goalValue' => true]],
        'POST /franchise/update_goals' => ['franchise', 'updateGoal', null, ['write' => true, 'explicitSubscriber' => 'unitSubscriberId', 'goalValue' => true, 'defaults' => ['Franchise' => true, 'New' => true]]],

        // Declared as one object, but described as the list of units and seen answering `[]`.
        'GET /group/list_subscribers' => ['groups', 'subscribers', 'FranchiseUnit', ['list' => true]],
        'GET /group/list_subscribers_clinics' => ['groups', 'subscribersWithClinics', 'SubscriberClinic'],

        'POST /migration/connection' => ['migrations', 'createFromConnection', 'MigrationStatus', ['write' => true, 'items' => 'ConnectionMigration', 'flatten' => 'DataAccess']],
        'POST /migration/file' => ['migrations', 'createFromFile', 'MigrationStatus', ['write' => true, 'items' => 'FileMigration', 'flatten' => 'DataAccess']],
        'POST /migration/file/upload' => ['migrations', 'requestUploadUrls', 'MigrationUploadUrl', ['write' => true, 'items' => 'MigrationUpload', 'flatten' => 'DataAccess']],

        'GET /operational/list_misses_goals' => ['operational', 'missGoals', 'MissGoal', ['list' => true]],
        'GET /operational/list_sales_goals' => ['operational', 'salesGoals', 'SalesGoal'],

        // One upstream operation, two response shapes: by id (object) and by filters (list).
        'GET /patient/get' => [
            ['patients', 'get', 'Patient', ['only' => ['PatientId'], 'force' => ['PatientId'], 'nullable' => true]],
            ['patients', 'search', 'Patient', ['only' => ['Name', 'OtherDocumentId', 'Phone', 'Email'], 'anyOf' => true, 'list' => true]],
        ],
        'GET /patient/birthdays' => ['patients', 'birthdays', 'BirthdayPatient'],
        'POST /patient/create' => ['patients', 'create', 'CreatedPatient', ['write' => true]],
        'POST /patient/update' => ['patients', 'update', 'Patient', ['write' => true]],
        'GET /patient/list_appointments' => ['patients', 'appointments', 'PatientAppointment'],
        'GET /patient/list_estimates' => ['patients', 'estimateTotals', 'PatientEstimateTotals'],

        'GET /payment/list' => ['payments', 'list', 'Payment'],
        'GET /payment/list_reconcile_claim' => ['payments', 'healthInsuranceClaims', 'HealthInsuranceClaim', ['envelope' => 'listClaim']],

        'GET /procedures/list' => ['procedures', 'list', 'Procedure', ['envelope' => '*']],
        'GET /procedures/list_specialties' => ['procedures', 'specialties', 'Specialty'],

        'POST /products/orders' => ['products', 'createOrder', 'ProductOrderResult', ['write' => true]],

        'GET /professional/list_all_professionals' => ['professionals', 'list', 'Professional'],

        'GET /sales/estimates_and_conversion' => ['sales', 'estimatesAndConversion', 'ConversionSummary'],
        'GET /sales/expertise_revenue' => ['sales', 'revenueBySpecialty', 'SpecialtyRevenue'],
        'GET /sales/sales_oportunities' => ['sales', 'opportunities', 'SalesOpportunity'],

        'GET /security/list_users' => ['users', 'list', 'User', ['envelope' => 'list']],
    ],

    // Wire name => PHP name, for inputs and responses. Anything else is camelCased.
    'names' => [
        'Clinic_BusinessId' => 'clinicId',
        'Dentist_PersonId' => 'dentistId',
        'Patient_PersonId' => 'patientId',
        'business_id' => 'businessId',
        'clinic_id' => 'clinicId',
        'NoListCanceled' => 'excludeCanceled',
        'get_amount_with_discounts' => 'amountWithDiscounts',
        'isAPI' => 'onlyClinicGoals',
        'New' => 'isNew',
        'FirsAppointmentTotal' => 'firstAppointmentTotal',
        'AppoinmentsFinished' => 'appointmentsFinished',
        'Ocupaccion' => 'occupancy',
        'ShedulingReason' => 'schedulingReason',
        'ShedulingAccepted' => 'schedulingAccepted',
        'StatusDescrition' => 'statusDescription',
        'SubscriberBussinessUID' => 'subscriberBusinessUid',
        'z_LastChange_Date' => 'lastChangeDate',
        'z_LastChange_UserId' => 'lastChangeUserId',
        'SK_DateFirstTime' => 'dateFirstTime',
        'APPROVED' => 'approved',
        'REJECTED' => 'rejected',
        'OPEN' => 'open',
        'FOLLOWUP' => 'followUp',
        'REJECTED_OPPORTUNITY' => 'rejectedOpportunity',
        'TOTAL' => 'total',
        'Procedure_CharacteristicId' => 'procedureCharacteristicId',
    ],

    // Class names of nested response objects, keyed by wire name.
    'nested' => [
        'slots' => 'AvailableSlot',
        'AvailableTimes' => 'AvailableDayTime',
        'ProcedureList' => 'EstimateProcedure',
        'APPROVED' => 'EstimateTotals',
        'REJECTED' => 'EstimateTotals',
        'OPEN' => 'EstimateTotals',
        'FOLLOWUP' => 'EstimateTotals',
        'REJECTED_OPPORTUNITY' => 'EstimateTotals',
        'TOTAL' => 'EstimateTotals',
    ],

    // Class names of nested request lists.
    'lists' => ['products' => 'ProductOrderItem'],

    // Request enums: wire name (optionally "METHOD /path:name") => enum class.
    'enums' => [
        'Sex' => 'Sex',
        'TypeValue' => 'GoalValueType',
        'status' => 'EstimateStatusFilter',
        'search_type' => 'PaymentSearchType',
        'type' => 'ClaimStatusFilter',
        'unitOfMeasurement' => 'UnitOfMeasurement',
        'date_type' => 'PaymentDateType',
        'LocalFile' => 'UploadDestination',
        'ScheduleToType' => 'ScheduleToType',
    ],

    // Strings that the official description defines as "X when wanted", without declaring an enum.
    'flags' => ['include_total_amount', 'get_amount_with_discounts', 'showAvailableTimes', 'isAPI'],

    // Closed values that the official descriptions list without declaring an enum.
    'documentedValues' => [
        'date_type' => ['postDate', 'checkoutDate'],
        'LocalFile' => ['Person.Profile', 'Person.Photo', 'Person.Document', 'Person.File'],
    ],

    // Response records whose documented field stands for keys named after the data.
    'dynamic' => [
        'SpecialtyRevenue' => ['field' => 'Expertise', 'property' => 'revenueByExpertise', 'fixed' => ['month']],
    ],

    // Response keys real accounts spell differently: class => documented => observed.
    'aliases' => [
        'MissGoal' => ['From' => 'from', 'To' => 'to'],
        'SalesGoal' => ['From' => 'from', 'To' => 'to'],
    ],

    // Response keys real accounts send that the contract does not document: class => name => type.
    'observed' => [
        'ScheduleOccupation' => ['from' => 'string', 'to' => 'string'],
    ],

    // Constraints from the official descriptions, shown in the docblocks and the reference.
    'notes' => [
        'GET /group/list_subscribers' => 'Empty for accounts that are not franchises.',
        'GET /appointment/status_list' => 'Also accepts the list wrapped in `list`, as real accounts answer.',
        'GET /security/list_users' => 'Also accepts the list wrapped in `list`, as real accounts answer.',
        'GET /payment/list_reconcile_claim' => 'Also accepts the list wrapped in `listClaim`, as real accounts answer.',
        'GET /procedures/list' => 'Also accepts lists wrapped in account-specific keys, as real accounts answer.',
        'GET /appointment/list_info' => 'Documented as one object; real accounts answer one row per month.',
        'GET /financial/list_cash_flow' => 'Documented as one object; real accounts answer one row per month.',
        'GET /financial/list_payments' => 'Documented as one object; real accounts answer one row per month.',
        'GET /estimates/list' => 'The period may span at most 31 days. Each status is filtered by its own outcome date.',
        'GET /appointment/change_status' => 'Writes despite being a GET. Pass an array to change several appointments.',
        'GET /appointment/schedule_occupation' => 'Rows are always grouped by month.',
        'GET /appointment/list' => 'Group accounts need a subscriber ID. Only appointments are returned unless includeAssigns is set.',
        'GET /operational/list_misses_goals' => 'Documented as one object; real accounts answer one row per month. onlyClinicGoals drops unit-wide goals: use it together with businessId, or Goal comes back 0.',
        'GET /operational/list_sales_goals' => 'onlyClinicGoals drops unit-wide goals: use it together with businessId.',
        'POST /appointment/create_online_scheduling' => 'alreadyPatient: true requires otherDocumentId (the CPF, or at least its first 3 digits).',
        'POST /franchise/create_goals' => 'Franchise accounts only. name is the goal type, e.g. total_revenue_financial; value is its target.',
        'POST /franchise/update_goals' => 'Franchise accounts only. Replaces the whole goal: send every field, not only the changed ones.',
        'POST /file/upload' => 'Identify the patient by patientId, patientImportedId, patientOtherDocument or patientName.',
    ],

    // Dates by wire name and their format.
    'dates' => ['from' => 'Y-m-d', 'to' => 'Y-m-d', 'date' => 'Y-m-d', 'BirthDate' => 'Y-m-d', 'orderDate' => 'Y-m-d', 'expirationDate' => 'Y-m-d', 'fromDate' => 'Ymd', 'toDate' => 'Ymd'],

    // Documented by the official API as ignored, so deliberately not exposed.
    'ignored' => [
        'GET /appointment/get_avaliable_days' => ['includeHolidays'],
        'GET /appointment/schedule_occupation' => ['group_by'],
        'POST /appointment/create_appointment_by_api' => ['CategoryColor'],
    ],

    // Response fields whose declared type contradicts their content or its description.
    'responseTypes' => [
        'PriceListName' => 'any',
        'Category' => 'any',
        'Conversion' => 'number',
    ],
];
