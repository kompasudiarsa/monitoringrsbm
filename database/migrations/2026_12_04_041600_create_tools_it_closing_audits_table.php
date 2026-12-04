<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// Jhon | 2026-12-04 12:16 WITA | PINDAH: audit ke koneksi default monitoring, bukan koneksi API/SIMRS.
class CreateToolsItClosingAuditsTable extends Migration
{
    public function up()
    {
        Schema::create('tools_it_closing_audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('registration_norec',64)->index();
            $table->string('actor_id',100);
            $table->timestamp('old_tglpulang')->nullable();
            $table->timestamp('old_tglclosing')->nullable();
            $table->timestamp('new_tglpulang'); $table->timestamp('new_tglclosing');
            $table->text('reason');
            $table->string('status',24)->index();
            $table->timestamp('created_at'); $table->timestamp('updated_at');
        });
    }
    public function down() { Schema::dropIfExists('tools_it_closing_audits'); }
}
