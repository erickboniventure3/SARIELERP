<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advance_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('advance_requests', 'funding_source')) {
                $table->string('funding_source')->nullable()->after('project');
            }

            if (! Schema::hasColumn('advance_requests', 'activity')) {
                $table->string('activity')->nullable()->after('funding_source');
            }

            if (! Schema::hasColumn('advance_requests', 'budget_line')) {
                $table->string('budget_line')->nullable()->after('activity');
            }

            if (! Schema::hasColumn('advance_requests', 'activity_location')) {
                $table->string('activity_location')->nullable()->after('budget_line');
            }

            if (! Schema::hasColumn('advance_requests', 'start_date')) {
                $table->date('start_date')->nullable()->after('activity_location');
            }

            if (! Schema::hasColumn('advance_requests', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }

            if (! Schema::hasColumn('advance_requests', 'participants')) {
                $table->text('participants')->nullable()->after('end_date');
            }

            if (! Schema::hasColumn('advance_requests', 'budget_available')) {
                $table->decimal('budget_available', 15, 2)->nullable()->after('amount_requested');
            }

            if (! Schema::hasColumn('advance_requests', 'payment_date')) {
                $table->date('payment_date')->nullable()->after('paid_at');
            }

            if (! Schema::hasColumn('advance_requests', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('payment_date');
            }

            if (! Schema::hasColumn('advance_requests', 'payment_reference')) {
                $table->string('payment_reference')->nullable()->after('payment_method');
            }

            if (! Schema::hasColumn('advance_requests', 'payment_proof_document_id')) {
                $table->foreignId('payment_proof_document_id')->nullable()->after('payment_reference')->constrained('advance_request_documents')->nullOnDelete();
            }

            if (! Schema::hasColumn('advance_requests', 'finance_reviewed_by')) {
                $table->foreignId('finance_reviewed_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('advance_requests', 'finance_reviewed_at')) {
                $table->timestamp('finance_reviewed_at')->nullable()->after('supervisor_reviewed_at');
            }

            if (! Schema::hasColumn('advance_requests', 'returned_by')) {
                $table->foreignId('returned_by')->nullable()->after('finance_reviewed_by')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('advance_requests', 'returned_at')) {
                $table->timestamp('returned_at')->nullable()->after('finance_reviewed_at');
            }

            if (! Schema::hasColumn('advance_requests', 'return_comment')) {
                $table->text('return_comment')->nullable()->after('finance_comment');
            }

            if (! Schema::hasColumn('advance_requests', 'unused_balance')) {
                $table->decimal('unused_balance', 15, 2)->default(0)->after('amount_retired');
            }

            if (! Schema::hasColumn('advance_requests', 'amount_overspent')) {
                $table->decimal('amount_overspent', 15, 2)->default(0)->after('unused_balance');
            }
        });
    }

    public function down(): void
    {
        foreach (['payment_proof_document_id', 'finance_reviewed_by', 'returned_by'] as $column) {
            if (Schema::hasColumn('advance_requests', $column)) {
                Schema::table('advance_requests', function (Blueprint $table) use ($column) {
                    $table->dropConstrainedForeignId($column);
                });
            }
        }

        $columns = array_values(array_filter([
            'funding_source',
            'activity',
            'budget_line',
            'activity_location',
            'start_date',
            'end_date',
            'participants',
            'budget_available',
            'payment_date',
            'payment_method',
            'payment_reference',
            'finance_reviewed_at',
            'returned_at',
            'return_comment',
            'unused_balance',
            'amount_overspent',
        ], fn (string $column) => Schema::hasColumn('advance_requests', $column)));

        if ($columns !== []) {
            Schema::table('advance_requests', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
