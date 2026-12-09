<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/*
|--------------------------------------------------------------------------
| Office Coordinator Report Types
|--------------------------------------------------------------------------
*/

function getmsOcReportTypes(): array
{
    return [

        'registration' => [

            'title' => 'Annual Candidate Registration Report',

            'columns' => [

                'registration_id' => 'Registration ID',
                'name' => 'Candidate Name',
                'designation' => 'Designation',
                'department' => 'Department',
                'year' => 'Training Year',
                'registered_date' => 'Registration Date',
                'requested_count' => 'Requested Courses',
                'registration_status' => 'Registration Status',

            ],

        ],

        'requested-courses' => [

            'title' => 'Requested Course Summary Report',

            'columns' => [

                'course_code' => 'Course Code',
                'course_name' => 'Course Name',
                'year' => 'Training Year',
                'valid_requests' => 'Valid Requests',
                'cancelled_requests' => 'Cancelled Requests',
                'total_requests' => 'Total Requests',

            ],

        ],

    ];
}


/*
|--------------------------------------------------------------------------
| Security Response Headers
|--------------------------------------------------------------------------
*/

function getmsOcReportHeaders(): array
{
    return [

        'Cache-Control' => 'private, no-store, max-age=0',
        'Pragma' => 'no-cache',
        'Referrer-Policy' => 'no-referrer',
        'X-Content-Type-Options' => 'nosniff',

    ];
}


/*
|--------------------------------------------------------------------------
| Report Authorization and Filters
|--------------------------------------------------------------------------
*/

function getmsOcReportContext(Request $request): array
{
    $user = getmsCandidateActor($request);

    $office = DB::table('offices')

        ->where('id', $user->office_id)

        ->where('active', true)

        ->select('id', 'code', 'name')

        ->first();

    abort_unless($office, 403);

    $reportTypes = getmsOcReportTypes();

    $input = $request->isMethod('GET')
        ? $request->query()
        : $request->post();

    $input = array_merge(
        ['report' => 'registration'],
        $input
    );

    $dateToRules = [
        'nullable',
        'date_format:Y-m-d'
    ];

    if (!empty($input['date_from'])) {

        $dateToRules[] = 'after_or_equal:date_from';

    }

    $validator = Validator::make($input, [

        'report' => 'required|string|in:registration,requested-courses',

        'year' => 'nullable|integer|min:2000|max:2100|exists:training_years,year',

        'date_from' => 'nullable|date_format:Y-m-d',

        'date_to' => $dateToRules,

        'course_id' => 'nullable|integer|min:1',

        'status' => 'nullable|string|in:registered,cancelled',

        'page' => 'nullable|integer|min:1',

        'office_id' => 'prohibited',

    ]);

    abort_if(
        $validator->fails(),
        422,
        'Invalid report filters. Check the selected values and date range.'
    );

    $validated = $validator->validated();

    $filters = [

        'report' => $validated['report'],
        'year' => $validated['year'] ?? null,
        'date_from' => $validated['date_from'] ?? null,
        'date_to' => $validated['date_to'] ?? null,
        'course_id' => $validated['course_id'] ?? null,
        'status' => $validated['status'] ?? null,

    ];

    $selectedReport = $filters['report'];

    $report = $reportTypes[$selectedReport];

    /*
    |--------------------------------------------------------------------------
    | Training Year Options
    |--------------------------------------------------------------------------
    */

    $years = DB::table('training_years')

        ->orderByDesc('year')

        ->select('id', 'year')

        ->get();

    /*
    |--------------------------------------------------------------------------
    | Courses Requested by This Office
    |--------------------------------------------------------------------------
    */

    $courses = DB::table('candidate_course_requests as ccr')

        ->join(
            'candidate_registrations as cr',
            'cr.id',
            '=',
            'ccr.registration_id'
        )

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'ccr.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->where('cr.office_id', $office->id)

        ->whereIn('cr.status', ['registered', 'cancelled'])

        ->whereColumn(
            'co.training_year_id',
            'cr.training_year_id'
        )

        ->select(
            'c.id',
            'c.code',
            'c.name'
        )

        ->distinct()

        ->orderBy('c.name')

        ->get();

    $selectedCourse = null;

    if ($filters['course_id'] !== null) {

        $selectedCourse = $courses->firstWhere(
            'id',
            $filters['course_id']
        );

        abort_unless(
            $selectedCourse,
            422,
            'Invalid requested course filter.'
        );

    }

    $filterLabels = [

        'Training Year' => $filters['year'] ?? 'All Years',

        'From Date' => $filters['date_from'] ?? 'Not specified',

        'To Date' => $filters['date_to'] ?? 'Not specified',

        'Requested Course' => $selectedCourse

            ? $selectedCourse->code . ' - ' . $selectedCourse->name

            : 'All Courses',

        'Registration Status' => match ($filters['status']) {

            'registered' => 'Valid',

            'cancelled' => 'Cancelled',

            default => 'All Registration Records',

        },

        'Date Basis' => 'Candidate registration date',

    ];

    return compact(

        'user',
        'office',
        'reportTypes',
        'selectedReport',
        'report',
        'filters',
        'filterLabels',
        'years',
        'courses'

    );
}


/*
|--------------------------------------------------------------------------
| Generate Office-Scoped Report Query
|--------------------------------------------------------------------------
*/

function getmsOcReportQuery(array $context)
{
    $filters = $context['filters'];

    $office = $context['office'];

    $query = DB::table('candidate_registrations as cr')

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'cr.training_year_id'
        )

        ->where('cr.office_id', $office->id)

        ->whereIn('cr.status', ['registered', 'cancelled']);

    if ($filters['year'] !== null) {

        $query->where('ty.year', $filters['year']);

    }

    if ($filters['date_from'] !== null) {

        $query->whereDate(
            'cr.created_at',
            '>=',
            $filters['date_from']
        );

    }

    if ($filters['date_to'] !== null) {

        $query->whereDate(
            'cr.created_at',
            '<=',
            $filters['date_to']
        );

    }

    if ($filters['status'] !== null) {

        $query->where('cr.status', $filters['status']);

    }

    /*
    |--------------------------------------------------------------------------
    | Annual Candidate Registration Report
    |--------------------------------------------------------------------------
    */

    if ($context['selectedReport'] === 'registration') {

        if ($filters['course_id'] !== null) {

            $query->whereExists(function ($subQuery) use ($filters) {

                $subQuery

                    ->selectRaw('1')

                    ->from('candidate_course_requests as ccr')

                    ->join(
                        'course_offerings as co',
                        'co.id',
                        '=',
                        'ccr.course_offering_id'
                    )

                    ->whereColumn(
                        'ccr.registration_id',
                        'cr.id'
                    )

                    ->whereColumn(
                        'co.training_year_id',
                        'cr.training_year_id'
                    )

                    ->where(
                        'co.course_id',
                        $filters['course_id']
                    );

            });

        }

        return $query

            ->select(

                'cr.id as registration_id',
                'cr.name',
                'cr.designation',
                'cr.department',
                'ty.year'

            )

            ->selectRaw(
                'DATE(cr.created_at) as registered_date'
            )

            ->selectRaw(
                "CASE
                    WHEN cr.status = 'cancelled'
                    THEN 'Cancelled'
                    ELSE 'Valid'
                END as registration_status"
            )

            ->selectSub(

                DB::table('candidate_course_requests as ccr')

                    ->join(
                        'course_offerings as co',
                        'co.id',
                        '=',
                        'ccr.course_offering_id'
                    )

                    ->whereColumn(
                        'ccr.registration_id',
                        'cr.id'
                    )

                    ->whereColumn(
                        'co.training_year_id',
                        'cr.training_year_id'
                    )

                    ->selectRaw('COUNT(*)'),

                'requested_count'

            )

            ->orderByDesc('ty.year')

            ->orderByDesc('cr.id');

    }

    /*
    |--------------------------------------------------------------------------
    | Requested Course Summary Report
    |--------------------------------------------------------------------------
    */

    abort_unless(
        $context['selectedReport'] === 'requested-courses',
        422
    );

    $query

        ->join(
            'candidate_course_requests as ccr',
            'ccr.registration_id',
            '=',
            'cr.id'
        )

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'ccr.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->whereColumn(
            'co.training_year_id',
            'cr.training_year_id'
        );

    if ($filters['course_id'] !== null) {

        $query->where(
            'c.id',
            $filters['course_id']
        );

    }

    return $query

        ->select(

            'c.code as course_code',
            'c.name as course_name',
            'ty.year'

        )

        ->selectRaw(
            "SUM(
                CASE
                    WHEN cr.status = 'registered'
                    THEN 1
                    ELSE 0
                END
            ) as valid_requests"
        )

        ->selectRaw(
            "SUM(
                CASE
                    WHEN cr.status = 'cancelled'
                    THEN 1
                    ELSE 0
                END
            ) as cancelled_requests"
        )

        ->selectRaw(
            'COUNT(ccr.id) as total_requests'
        )

        ->groupBy(

            'c.id',
            'c.code',
            'c.name',
            'ty.year'

        )

        ->orderByDesc('ty.year')

        ->orderBy('c.name')

        ->orderBy('c.id');
}


/*
|--------------------------------------------------------------------------
| Retrieve All Export Records
|--------------------------------------------------------------------------
*/

function getmsOcExportRows(array $context)
{
    $rows = getmsOcReportQuery($context)

        ->limit(2001)

        ->get();

    abort_if(

        $rows->count() > 2000,

        422,

        'A maximum of 2000 report rows can be exported. Please narrow the filters.'

    );

    return $rows;
}


/*
|--------------------------------------------------------------------------
| Office Report Export Audit
|--------------------------------------------------------------------------
*/

function getmsOcAuditExport(
    array $context,
    string $format
): void {

    $filters = $context['filters'];

    $entity =

        'oc_report:' . $context['selectedReport']

        . ':year=' . ($filters['year'] ?? 'all')

        . ':from=' . ($filters['date_from'] ?? 'all')

        . ':to=' . ($filters['date_to'] ?? 'all')

        . ':course=' . ($filters['course_id'] ?? 'all')

        . ':status=' . ($filters['status'] ?? 'all');

    DB::table('management_audits')->insert([

        'actor_id' => $context['user']->id,

        'action' => 'export_' . $format,

        'entity' => $entity,

        'entity_id' => $context['office']->id,

        'created_at' => now(),

        'updated_at' => now(),

    ]);
}


/*
|--------------------------------------------------------------------------
| Office Coordinator Report Preview
|--------------------------------------------------------------------------
*/

Route::get('/office-coordinator/reports', function (
    Request $request
) {

    $context = getmsOcReportContext($request);

    $rows = getmsOcReportQuery($context)

        ->paginate(20)

        ->appends($context['filters']);

    return response()

        ->view(

            'candidates.reports',

            array_merge($context, [

                'rows' => $rows,

            ])

        )

        ->withHeaders(getmsOcReportHeaders());

})->name('oc.reports.index');


/*
|--------------------------------------------------------------------------
| Office Coordinator PDF Export
|--------------------------------------------------------------------------
*/

Route::post('/office-coordinator/reports/pdf', function (
    Request $request
) {

    $context = getmsOcReportContext($request);

    getmsCheckReportExportLimit($context['user']);

    $rows = getmsOcExportRows($context);

    $generatedAt = now('Asia/Colombo');

    $pdf = Pdf::loadView(

        'candidates.reports-pdf',

        array_merge($context, compact(
            'rows',
            'generatedAt'
        ))

    )

        ->setPaper('a4', 'landscape')

        ->setOption([

            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,

        ]);

    $filename =

        'GETMS-OC-'

        . $context['selectedReport']

        . '-'

        . $generatedAt->format('Ymd-His')

        . '.pdf';

    $response = $pdf->download($filename);

    getmsOcAuditExport($context, 'pdf');

    $response->headers->add(getmsOcReportHeaders());

    return $response;

})->middleware('throttle:30,1')
  ->name('oc.reports.pdf');


/*
|--------------------------------------------------------------------------
| Office Coordinator Excel Export
|--------------------------------------------------------------------------
*/

Route::post('/office-coordinator/reports/excel', function (
    Request $request
) {

    $context = getmsOcReportContext($request);

    getmsCheckReportExportLimit($context['user']);

    $rows = getmsOcExportRows($context);

    $generatedAt = now('Asia/Colombo');

    $book = new Spreadsheet();

    $path = null;

    try {

        $book->getProperties()

            ->setCreator('GETMS')

            ->setTitle($context['report']['title'])

            ->setSubject('Internal Use Only');

        /*
        |--------------------------------------------------------------------------
        | Report Information Worksheet
        |--------------------------------------------------------------------------
        */

        $info = $book->getActiveSheet();

        $info->setTitle('Report Information');

        $metadata = [

            'System' => 'GETMS - MDTU',

            'Report' => $context['report']['title'],

            'Office Code' => $context['office']->code,

            'Office Name' => $context['office']->name,

            'Generated By' => $context['user']->name,

            'Generated At' => $generatedAt->format('Y-m-d H:i:s')
                . ' (Sri Lanka)',

            'Exported Rows' => $rows->count(),

            'Classification' => 'Internal Use Only',

        ] + $context['filterLabels'];

        $info->setCellValue('A1', 'Item');

        $info->setCellValue('B1', 'Value');

        $rowNumber = 2;

        foreach ($metadata as $label => $value) {

            $info->setCellValueExplicit(

                'A' . $rowNumber,

                (string) $label,

                DataType::TYPE_STRING

            );

            $info->setCellValueExplicit(

                'B' . $rowNumber,

                (string) $value,

                DataType::TYPE_STRING

            );

            $rowNumber++;

        }

        $info->getColumnDimension('A')->setWidth(30);

        $info->getColumnDimension('B')->setWidth(70);

        $info->getStyle('A1:B1')
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setRGB('FFFFFF');

        $info->getStyle('A1:B1')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('0F4C5C');

        /*
        |--------------------------------------------------------------------------
        | Report Data Worksheet
        |--------------------------------------------------------------------------
        */

        $sheet = $book->createSheet();

        $sheet->setTitle('Report Data');

        $columns = $context['report']['columns'];

        $columnNumber = 1;

        foreach ($columns as $field => $label) {

            $letter = Coordinate::stringFromColumnIndex(
                $columnNumber
            );

            $sheet->setCellValueExplicit(

                $letter . '1',

                $label,

                DataType::TYPE_STRING

            );

            $sheet->getColumnDimension($letter)

                ->setWidth(

                    in_array(
                        $field,
                        ['name', 'course_name', 'designation', 'department'],
                        true
                    )

                        ? 35

                        : 23

                );

            $columnNumber++;

        }

        $numericFields = [

            'registration_id',
            'year',
            'requested_count',
            'valid_requests',
            'cancelled_requests',
            'total_requests',

        ];

        $rowNumber = 2;

        foreach ($rows as $row) {

            $columnNumber = 1;

            foreach ($columns as $field => $label) {

                $letter = Coordinate::stringFromColumnIndex(
                    $columnNumber
                );

                $value = $row->{$field} ?? '';

                $isNumeric = in_array(
                    $field,
                    $numericFields,
                    true
                );

                $sheet->setCellValueExplicit(

                    $letter . $rowNumber,

                    $isNumeric
                        ? (int) $value
                        : (string) $value,

                    $isNumeric
                        ? DataType::TYPE_NUMERIC
                        : DataType::TYPE_STRING

                );

                $columnNumber++;

            }

            $rowNumber++;

        }

        $lastColumn = Coordinate::stringFromColumnIndex(
            count($columns)
        );

        $lastRow = max(1, $rowNumber - 1);

        $headerRange = 'A1:' . $lastColumn . '1';

        $sheet->getStyle($headerRange)

            ->getFont()

            ->setBold(true)

            ->getColor()

            ->setRGB('FFFFFF');

        $sheet->getStyle($headerRange)

            ->getFill()

            ->setFillType(Fill::FILL_SOLID)

            ->getStartColor()

            ->setRGB('0F4C5C');

        $sheet->getStyle(
            'A1:' . $lastColumn . $lastRow
        )

            ->getAlignment()

            ->setWrapText(true);

        $sheet->freezePane('A2');

        $sheet->setAutoFilter(
            'A1:' . $lastColumn . $lastRow
        );

        $book->setActiveSheetIndex(1);

        /*
        |--------------------------------------------------------------------------
        | Generate Private Temporary Excel File
        |--------------------------------------------------------------------------
        */

        $directory = storage_path(
            'app/private/report-exports'
        );

        if (

            !is_dir($directory)

            && !mkdir($directory, 0700, true)

            && !is_dir($directory)

        ) {

            throw new \RuntimeException(
                'Unable to create private export directory.'
            );

        }

        if (is_link($directory)) {

            throw new \RuntimeException(
                'Invalid export directory.'
            );

        }

        $temporaryPath =

            $directory

            . DIRECTORY_SEPARATOR

            . 'getms_oc_'

            . bin2hex(random_bytes(16))

            . '.tmp';

        $handle = fopen($temporaryPath, 'xb');

        if ($handle === false) {

            throw new \RuntimeException(
                'Unable to create export file.'
            );

        }

        $path = $temporaryPath;

        fclose($handle);

        $writer = new Xlsx($book);

        $writer->setPreCalculateFormulas(false);

        $writer->save($path);

        $filename =

            'GETMS-OC-'

            . $context['selectedReport']

            . '-'

            . $generatedAt->format('Ymd-His')

            . '.xlsx';

        $headers = getmsOcReportHeaders();

        $headers['Content-Type'] =

            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        clearstatcache(true, $path);

        $response = response()

            ->download($path, $filename, $headers)

            ->deleteFileAfterSend(true);

        getmsOcAuditExport($context, 'excel');

        return $response;

    } catch (\Throwable $exception) {

        if (is_string($path) && is_file($path)) {

            unlink($path);

        }

        throw $exception;

    } finally {

        $book->disconnectWorksheets();

    }

})->middleware('throttle:30,1')
  ->name('oc.reports.excel');