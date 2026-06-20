<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advance_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('advance_requests', 'refund_amount')) {
                $table->decimal('refund_amount', 15, 2)->default(0)->after('amount_overspent');
            }

            if (! Schema::hasColumn('advance_requests', 'refund_received_at')) {
                $table->date('refund_received_at')->nullable()->after('refund_amount');
            }

            if (! Schema::hasColumn('advance_requests', 'refund_reference')) {
                $table->string('refund_reference')->nullable()->after('refund_received_at');
            }

            if (! Schema::hasColumn('advance_requests', 'refund_receipt_document_id')) {
                $table->foreignId('refund_receipt_document_id')->nullable()->after('refund_reference')->constrained('advance_request_documents')->nullOnDelete();
            }

            if (! Schema::hasColumn('advance_requests', 'reimbursement_amount')) {
                $table->decimal('reimbursement_amount', 15, 2)->default(0)->after('refund_receipt_document_id');
            }

            if (! Schema::hasColumn('advance_requests', 'reimbursement_paid_at')) {
                $table->date('reimbursement_paid_at')->nullable()->after('reimbursement_amount');
            }

            if (! Schema::hasColumn('advance_requests', 'reimbursement_reference')) {
                $table->string('reimbursement_reference')->nullable()->after('reimbursement_paid_at');
            }

            if (! Schema::hasColumn('advance_requests', 'reimbursement_document_id')) {
                $table->foreignId('reimbursement_document_id')->nullable()->after('reimbursement_reference')->constrained('advance_request_documents')->nullOnDelete();
            }

            if (! Schema::hasColumn('advance_requests', 'retirement_closed_at')) {
                $table->timestamp('retirement_closed_at')->nullable()->after('retired_at');
            }

            if (! Schema::hasColumn('advance_requests', 'retirement_closed_by')) {
                $table->foreignId('retirement_closed_by')->nullable()->after('retirement_closed_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        foreach (['refund_receipt_document_id', 'reimbursement_document_id', 'retirement_closed_by'] as $column) {
            if (Schema::hasColumn('advance_requests', $column)) {
                Schema::table('advance_requests', function (Blueprint $table) use ($column) {
                    $table->dropConstrainedForeignId($column);
                });
            }
        }

        $columns = array_values(array_filter([
            'refund_amount',
            'refund_received_at',
            'refund_reference',
            'reimbursement_amount',
            'reimbursement_paid_at',
            'reimbursement_reference',
            'retirement_closed_at',
        ], fn (string $column) => Schema::hasColumn('advance_requests', $column)));

        if ($columns !== []) {
            Schema::table('advance_requests', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
