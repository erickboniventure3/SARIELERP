@once
    @push('css')
        <style>
            .content-wrapper {
                background: #f4f7fb;
            }

            .content-header h1 {
                font-weight: 700;
                color: #1f2d3d;
            }

            .content-header .text-muted {
                color: #6b778c !important;
            }

            .card {
                border: 0;
                border-radius: 8px;
                box-shadow: 0 10px 28px rgba(31, 45, 61, .07);
            }

            .card-header {
                border-bottom-color: #e8edf4;
                background: #fff;
                border-top-left-radius: 8px !important;
                border-top-right-radius: 8px !important;
            }

            .module-actions {
                display: flex;
                gap: .5rem;
                flex-wrap: wrap;
                justify-content: flex-end;
            }

            .module-actions .btn {
                border-radius: 6px;
                font-weight: 600;
            }

            .module-panel {
                margin-bottom: 1rem;
            }

            .module-panel .card {
                border-left: 4px solid #17a2b8;
            }

            .table thead th {
                border-top: 0;
                color: #53627a;
                font-size: .78rem;
                letter-spacing: .02em;
                text-transform: uppercase;
            }

            .table td {
                vertical-align: middle;
            }

            .form-control,
            .custom-select,
            .input-group-text {
                border-radius: 6px;
            }

            .btn-block {
                border-radius: 6px;
                font-weight: 600;
            }

            .pagination {
                align-items: center;
                flex-wrap: wrap;
                gap: .25rem;
                margin-bottom: 0;
            }

            .pagination .page-link {
                align-items: center;
                border-radius: 6px !important;
                display: inline-flex;
                font-size: .875rem;
                font-weight: 600;
                justify-content: center;
                line-height: 1;
                min-height: 32px;
                min-width: 32px;
                padding: .45rem .65rem;
            }

            .pagination .page-link svg {
                height: 1rem;
                width: 1rem;
            }
        </style>
    @endpush
@endonce
