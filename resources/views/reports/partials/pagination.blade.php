@if(!($isPdf ?? false))
<div class="report-pagination">

    <div class="muted">

        @if($paginator->total() > 0)

            Showing

            {{ $paginator->firstItem() }}

            -

            {{ $paginator->lastItem() }}

            of

            {{ number_format(
                $paginator->total()
            ) }}

            records

        @else

            No records found

        @endif

    </div>


    @if($paginator->hasPages())

        <div class="report-pagination-actions">

            @if($paginator->onFirstPage())

                <button type="button"
                        disabled>

                    Previous

                </button>

            @else

                <a href="{{ $paginator->previousPageUrl() }}"
                   class="btn btn-secondary">

                    Previous

                </a>

            @endif


            <span class="muted">

                Page {{ $paginator->currentPage() }}

                of {{ $paginator->lastPage() }}

            </span>


            @if($paginator->hasMorePages())

                <a href="{{ $paginator->nextPageUrl() }}"
                   class="btn btn-secondary">

                    Next

                </a>

            @else

                <button type="button"
                        disabled>

                    Next

                </button>

            @endif

        </div>

    @endif

</div>
@endif