<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('customer_type', ['PERSONAL', 'MITRA'])->default('PERSONAL')->after('role');
            $table->string('company_name', 150)->nullable()->after('name');
            $table->string('company_address', 255)->nullable()->after('company_name');
            $table->string('company_pic_name', 100)->nullable()->after('company_address');
            $table->string('company_npwp', 50)->nullable()->after('company_pic_name');

            $table->index('customer_type');
        });

        // Backfill existing seeded Mitra accounts safely for live cPanel databases
        DB::table('users')
            ->where('username', 'mitra_logistik')
            ->update([
                'customer_type' => 'MITRA',
                'company_name' => 'PT Logistik Nusantara',
                'company_address' => 'Jl. Raya Driyorejo KM 24, Kawasan Industri Gresik, Jawa Timur',
                'company_pic_name' => 'Rina Kusumawati (Akuntan)',
                'company_npwp' => '01.234.567.8-612.000',
            ]);

        DB::table('users')
            ->where('username', 'mitra_karya')
            ->update([
                'customer_type' => 'MITRA',
                'company_name' => 'CV Karya Mandiri',
                'company_address' => 'Jl. Veteran No. 112, Kabupaten Gresik, Jawa Timur',
                'company_pic_name' => 'Bambang Setiawan (Kepala Operasional)',
                'company_npwp' => '02.987.654.3-612.000',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['customer_type']);
            $table->dropColumn([
                'customer_type',
                'company_name',
                'company_address',
                'company_pic_name',
                'company_npwp',
            ]);
        });
    }
};
