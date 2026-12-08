
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>
        {{ $report['title'] }}
    </title>

    <style>

        @page {
            margin: 28px 30px 42px 30px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9px;
            line-height: 1.5;
            color: #1E293B;
            margin: 0;
        }

        h1, h2, h3, h4 {
            color: #0F4C5C;
        }

        h1 {
            font-size: 19px;
            margin: 8px 0;
        }

        h2 {
            font-size: 15px;
            margin: 6px 0;
        }

        h3 {
            font-size: 12px;
            margin: 14px 0 8px;
        }

        h4 {
            font-size: 10px;
            margin: 10px 0 6px;
        }

        p {
            margin: 6px 0;
        }

        .muted {
            color: #64748B;
            font-size: 8px;
        }

        /* Institutional header */

        .pdf-header {
            text-align: center;
            border-bottom: 2px solid #087E8B;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .pdf-organization {
            font-size: 16px;
            font-weight: bold;
            color: #0F4C5C;
        }

        .pdf-unit {
            font-size: 13px;
            font-weight: bold;
            margin-top: 4px;
        }

        .pdf-system {
            font-size: 9px;
            color: #64748B;
            margin-top: 4px;
        }

        .pdf-report-title {
            text-align: center;
            margin: 12px 0;
        }

        /* Metadata and filters */

        .pdf-metadata {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .pdf-metadata td {
            border: 1px solid #CBD5E1;
            padding: 6px;
        }

        .pdf-meta-label {
            background: #F1F5F9;
            font-weight: bold;
            width: 18%;
        }

        .pdf-filter-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .pdf-filter-table td {
            border: 1px solid #CBD5E1;
            padding: 6px;
        }

        .pdf-filter-table td:first-child {
            width: 22%;
            background: #F1F5F9;
            font-weight: bold;
        }

        /* Shared report tables */

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        th {
            background: #0F4C5C;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 8px;
            text-align: left;
            padding: 6px 4px;
            border: 1px solid #CBD5E1;
            white-space: normal;
        }

        td {
            font-size: 8px;
            vertical-align: top;
            padding: 6px 4px;
            border: 1px solid #CBD5E1;
            word-wrap: break-word;
            white-space: normal;
        }

        tbody tr:nth-child(even) {
            background: #F6F9FB;
        }

        tr {
            page-break-inside: avoid;
        }

        .table-wrapper {
            width: 100%;
            overflow: visible;
        }

        /* Summary cards */

        .report-summary-grid {
            margin: 10px 0;
            font-size: 0;
        }

        .report-summary-card {
            display: inline-block;
            width: 23%;
            margin: 0 1% 8px 0;
            padding: 8px;
            border: 1px solid #CBD5E1;
            border-top: 2px solid #087E8B;
            background: #F6F9FB;
            vertical-align: top;
            page-break-inside: avoid;
            font-size: 9px;
        }

        .report-summary-card h2 {
            font-size: 14px;
            margin: 4px 0;
        }

        .report-money {
            font-size: 12px !important;
        }

        /* Status labels */

        .report-status {
            display: inline-block;
            padding: 3px 5px;
            font-size: 7px;
            font-weight: bold;
            white-space: normal;
        }

        .report-status-success {
            color: #15803D;
            background: #DCFCE7;
        }

        .report-status-danger {
            color: #B91C1C;
            background: #FEE2E2;
        }

        .report-status-warning {
            color: #92400E;
            background: #FEF3C7;
        }

        .report-status-neutral {
            color: #0F4C5C;
            background: #E7F5F4;
        }

        /* Notes */

        .report-date-note {
            background: #F1F5F9;
            padding: 8px;
            border-left: 3px solid #087E8B;
            font-size: 8px;
            margin: 10px 0;
        }

        .report-financial-warning {
            background: #FFF7ED;
            border: 1px solid #FDBA74;
            color: #9A3412;
            padding: 8px;
            margin: 10px 0;
        }

        /* Enrollment history */

        details {
            display: block;
        }

        summary {
            display: block;
            font-weight: bold;
            color: #0F4C5C;
        }

        .report-history-item {
            padding: 5px;
            border-left: 2px solid #087E8B;
            background: #F1F5F9;
            margin: 4px 0;
            font-size: 7px;
        }

        /* Financial and annual reports */

        .report-financial-section,
        .report-annual-section {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid #CBD5E1;
        }

        .report-financial-chart,
        .report-category-chart,
        .report-attendance-chart {
            border: 1px solid #CBD5E1;
            padding: 10px;
            margin: 8px 0;
            page-break-inside: avoid;
        }

        .report-financial-bar-label {
            margin: 6px 0 3px;
            font-size: 8px;
        }

        .report-financial-track,
        .report-day-track,
        .report-attendance-track {
            width: 100%;
            height: 10px;
            background: #E2E8F0;
            font-size: 0;
        }

        .report-financial-track > div,
        .report-day-track > div,
        .report-attendance-track > div {
            display: inline-block;
            height: 10px;
        }

        .report-financial-amount {
            text-align: right;
        }

        .report-financial-legend,
        .report-attendance-legend,
        .report-budget-outcomes {
            margin: 8px 0;
        }

        .report-financial-legend span,
        .report-attendance-legend span,
        .report-budget-outcomes span {
            display: inline-block;
            margin-right: 10px;
        }

        .report-annual-year {
            margin-bottom: 20px;
        }

        .report-annual-year + .report-annual-year {
            page-break-before: always;
        }

        .report-annual-header {
            border-bottom: 2px solid #087E8B;
            padding-bottom: 8px;
        }

        .report-annual-subcard {
            margin: 10px 0;
        }

        .report-annual-variance {
            border-top: 1px solid #CBD5E1;
            margin-top: 10px;
            padding-top: 8px;
        }

        /* Hide browser-only controls */

        .btn,
        button,
        .report-actions,
        .report-pagination,
        .report-pagination-actions,
        .report-drilldown-actions,
        .report-annual-links {
            display: none !important;
        }

        .pdf-end-note {
            border-top: 1px solid #CBD5E1;
            padding-top: 8px;
            margin-top: 18px;
            font-size: 8px;
            color: #64748B;
        }

    </style>

</head>


<body>

    {{-- Institutional Header --}}

    <div class="pdf-header">

        <div class="pdf-organization">

            WESTERN PROVINCIAL COUNCIL

        </div>

        <div class="pdf-unit">

            Management Development Training Unit

        </div>

        <div class="pdf-system">

            Government Employee Training
            Management System (GETMS)

        </div>

    </div>


    {{-- Report Title --}}

    <div class="pdf-report-title">

        <h1>

            {{ $report['title'] }}

        </h1>

    </div>


    {{-- Generation Metadata --}}

    <table class="pdf-metadata">

        <tr>

            <td class="pdf-meta-label">

                Generated At

            </td>

            <td>

                {{ $generatedAt->format(
                    'Y-m-d H:i:s'
                ) }}

                (Sri Lanka Time)

            </td>

            <td class="pdf-meta-label">

                Generated By

            </td>

            <td>

                {{ $user->name }}

            </td>

        </tr>

        <tr>

            <td class="pdf-meta-label">

                Report Type

            </td>

            <td>

                {{ $report['title'] }}

            </td>

            <td class="pdf-meta-label">

                Exported Rows

            </td>

            <td>

                {{ number_format(
                    $reportData['rows']->total()
                ) }}

            </td>

        </tr>

    </table>


    {{-- Applied Filters --}}

    <h3>Applied Filters</h3>

    <table class="pdf-filter-table">

        @forelse($filterLabels as $label => $value)

            <tr>

                <td>{{ $label }}</td>

                <td>{{ $value }}</td>

            </tr>

        @empty

            <tr>

                <td colspan="2">

                    No filters applied.

                </td>

            </tr>

        @endforelse


        <tr>

            <td>Date Basis</td>

            <td>

                {{ $report['date_basis']
                    ?? 'Not Applicable' }}

            </td>

        </tr>

    </table>


    {{-- Reuse Existing Report Content --}}

    @include($reportTemplate)


    {{-- Report End Note --}}

    <div class="pdf-end-note">

        This report was generated electronically
        by the Government Employee Training
        Management System.

        It contains records matching the selected
        filters at the time of generation.

        For authorized internal use only.

    </div>

</body>

</html>
