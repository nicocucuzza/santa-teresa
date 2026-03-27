<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_cost', 12, 6);
            $table->decimal('import_cost', 12, 6);
            $table->decimal('packaging_cost', 12, 6);
            $table->decimal('total_cost', 12, 6);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['variant_id', 'created_at']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER prevent_cost_updates BEFORE UPDATE ON costs BEGIN SELECT RAISE(ABORT, 'costs_are_immutable'); END;");
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
CREATE FUNCTION prevent_cost_updates() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'costs_are_immutable';
END;
$$ LANGUAGE plpgsql;
SQL);

            DB::unprepared('CREATE TRIGGER prevent_cost_updates BEFORE UPDATE ON costs FOR EACH ROW EXECUTE FUNCTION prevent_cost_updates();');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS prevent_cost_updates;');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS prevent_cost_updates ON costs;');
            DB::unprepared('DROP FUNCTION IF EXISTS prevent_cost_updates();');
        }

        Schema::dropIfExists('costs');
    }
};
