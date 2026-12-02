<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE products ADD CONSTRAINT products_stock_availability_check CHECK ".
                "((availability = 'ready_stock' AND stock_quantity IS NOT NULL AND stock_quantity >= 0) OR ".
                "(availability = 'preorder' AND (stock_quantity IS NULL OR stock_quantity >= 0)))"
            );

            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('Product stock constraints are supported only on MySQL and SQLite.');
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER products_stock_availability_insert
            BEFORE INSERT ON products
            WHEN NOT (
                (NEW.availability = 'ready_stock' AND NEW.stock_quantity IS NOT NULL AND NEW.stock_quantity >= 0)
                OR (NEW.availability = 'preorder' AND (NEW.stock_quantity IS NULL OR NEW.stock_quantity >= 0))
            )
            BEGIN
                SELECT RAISE(ABORT, 'Invalid stock quantity for product availability');
            END
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER products_stock_availability_update
            BEFORE UPDATE ON products
            WHEN NOT (
                (NEW.availability = 'ready_stock' AND NEW.stock_quantity IS NOT NULL AND NEW.stock_quantity >= 0)
                OR (NEW.availability = 'preorder' AND (NEW.stock_quantity IS NULL OR NEW.stock_quantity >= 0))
            )
            BEGIN
                SELECT RAISE(ABORT, 'Invalid stock quantity for product availability');
            END
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products DROP CHECK products_stock_availability_check');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS products_stock_availability_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS products_stock_availability_update');
    }
};
