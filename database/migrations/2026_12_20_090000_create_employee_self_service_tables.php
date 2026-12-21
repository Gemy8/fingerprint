<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('locations')) {
            Schema::create('locations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('radius_meters')->default(150);
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('employee_accounts')) {
            Schema::create('employee_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('username')->unique();
                $table->string('password');
                $table->boolean('must_change_password')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->string('device_token_hash', 64)->nullable();
                $table->timestamp('device_bound_at')->nullable();
                $table->string('pending_device_token_hash', 64)->nullable();
                $table->timestamp('device_requested_at')->nullable();
                $table->unsignedSmallInteger('failed_attempts')->default(0);
                $table->timestamp('locked_until')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_location')) {
            Schema::create('employee_location', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->foreignId('location_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['employee_id', 'location_id']);
            });
        }

        if (! Schema::hasTable('pending_location_punches')) {
            Schema::create('pending_location_punches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
                $table->dateTime('punch_time');
                $table->string('type', 8)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('accuracy_m', 8, 2)->nullable();
                $table->decimal('distance_m', 10, 2)->nullable();
                $table->string('flag_reason')->nullable();
                $table->string('status', 20)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note')->nullable();
                $table->foreignId('fingerprint_log_id')->nullable()->constrained('fingerprint_logs')->nullOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'status']);
                $table->index(['employee_id', 'punch_time']);
            });
        }

        if (! Schema::hasColumn('fingerprint_logs', 'location_id')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->foreignId('location_id')->nullable()->after('device_id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('fingerprint_logs', 'latitude')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->decimal('latitude', 10, 7)->nullable()->after('location_id');
            });
        }

        if (! Schema::hasColumn('fingerprint_logs', 'longitude')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            });
        }

        if (! Schema::hasColumn('fingerprint_logs', 'accuracy_m')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->decimal('accuracy_m', 8, 2)->nullable()->after('longitude');
            });
        }

        if (! Schema::hasColumn('fingerprint_logs', 'distance_m')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->decimal('distance_m', 10, 2)->nullable()->after('accuracy_m');
            });
        }

        if (! Schema::hasColumn('employees', 'location_restricted')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->boolean('location_restricted')->default(false)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'location_restricted')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->dropColumn('location_restricted');
            });
        }

        if (Schema::hasColumn('fingerprint_logs', 'location_id')) {
            Schema::table('fingerprint_logs', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('location_id');
            });
        }

        $logColumns = [];

        foreach (['latitude', 'longitude', 'accuracy_m', 'distance_m'] as $column) {
            if (Schema::hasColumn('fingerprint_logs', $column)) {
                $logColumns[] = $column;
            }
        }

        if ($logColumns !== []) {
            Schema::table('fingerprint_logs', function (Blueprint $table) use ($logColumns): void {
                $table->dropColumn($logColumns);
            });
        }

        Schema::dropIfExists('pending_location_punches');
        Schema::dropIfExists('employee_location');
        Schema::dropIfExists('employee_accounts');
        Schema::dropIfExists('locations');
    }
};
