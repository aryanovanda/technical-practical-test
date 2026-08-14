<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('currency', 3);
            $table->decimal('rate', 18, 6);
            $table->date('rate_date');
            $table->string('source', 100);
            $table->string('erp_status', 20)->default('NOT_SYNCED');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['currency', 'rate_date']);
            $table->index('rate_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
