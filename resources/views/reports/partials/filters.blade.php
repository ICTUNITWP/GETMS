
<div class="card">

    <div class="report-section-header">

        <div>

            <h2>Report Filters</h2>

            <p class="muted">

                Select the criteria for the selected report.

            </p>

        </div>

        <span class="report-filter-count">

            {{ $activeFilterCount }} Active Filters

        </span>

    </div>


    <form method="GET"
          action="{{ route('reports.index') }}">

        <input type="hidden"
               name="report"
               value="{{ $selectedReport }}">


        <div class="report-filter-grid">


            {{-- Training Year --}}

            @if(in_array('year', $report['filters'], true))

                <div>

                    <label for="reportYear">

                        Training Year

                    </label>

                    <select name="year" id="reportYear">

                        <option value="">

                            All Training Years

                        </option>

                        @foreach($years as $year)

                            <option value="{{ $year->id }}"

                                @selected(
                                    (string) $filters['year']
                                    === (string) $year->id
                                )>

                                {{ $year->year }}

                                {{ !$year->registration_open
                                    ? ' (Registration Closed)'
                                    : '' }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endif


            {{-- Course --}}

            @if(in_array('course', $report['filters'], true))

                <div>

                    <label for="reportCourse">

                        Course

                    </label>

                    <select name="course" id="reportCourse">

                        <option value="">

                            All Courses

                        </option>

                        @foreach($courses as $course)

                            <option value="{{ $course->id }}"

                                @selected(
                                    (string) $filters['course']
                                    === (string) $course->id
                                )>

                                {{ $course->code }}
                                -
                                {{ $course->name }}

                                {{ !$course->active
                                    ? ' (Inactive)'
                                    : '' }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endif


            {{-- Office --}}

            @if(in_array('office', $report['filters'], true))

                <div>

                    <label for="reportOffice">

                        Office

                    </label>

                    <select name="office" id="reportOffice">

                        <option value="">

                            All Offices

                        </option>

                        @foreach($offices as $office)

                            <option value="{{ $office->id }}"

                                @selected(
                                    (string) $filters['office']
                                    === (string) $office->id
                                )>

                                {{ $office->code }}
                                -
                                {{ $office->name }}

                                {{ !$office->active
                                    ? ' (Inactive)'
                                    : '' }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endif


            {{-- Status --}}

            @if(in_array('status', $report['filters'], true))

                <div>

                    <label for="reportStatus">

                        Status

                    </label>

                    <select name="status" id="reportStatus">

                        <option value="">

                            All Statuses

                        </option>

                        @foreach($report['statuses'] as $value => $label)

                            <option value="{{ $value }}"

                                @selected(
                                    $filters['status'] === $value
                                )>

                                {{ $label }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endif


            {{-- From Date --}}

            @if(in_array('date_from', $report['filters'], true))

                <div>

                    <label for="reportDateFrom">

                        From Date

                    </label>

                    <input type="date"

                           name="date_from"

                           id="reportDateFrom"

                           value="{{ $filters['date_from'] }}">

                </div>

            @endif


            {{-- To Date --}}

            @if(in_array('date_to', $report['filters'], true))

                <div>

                    <label for="reportDateTo">

                        To Date

                    </label>

                    <input type="date"

                           name="date_to"

                           id="reportDateTo"

                           value="{{ $filters['date_to'] }}">

                </div>

            @endif


        </div>


        @if(in_array('date_from', $report['filters'], true))

            <p class="report-date-note">

                <strong>Date range applies to:</strong>

                {{ $report['date_basis'] }}

            </p>

        @endif


        <div class="report-actions">

            <button type="submit" class="btn">

                Apply Filters

            </button>


            <a href="{{ route('reports.index', [
                'report' => $selectedReport
            ]) }}"

               class="btn btn-secondary">

                Reset Filters

            </a>

        </div>

    </form>

</div>
