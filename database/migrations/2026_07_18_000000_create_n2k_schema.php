<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $sql = file_get_contents(database_path('sql/schema.mysql.sql'));
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
            $statement = trim($statement);
            if ($statement !== '') DB::unprepared($statement);
        }
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['site_content','audit_logs','analytics_events','review_tokens','review_photos','reviews','partner_submissions','availability_blocks','reservations','special_prices','pricing_rules','ota_links','villa_admins','unit_connections','villa_destination_distances','destinations','villa_categories','categories','villa_facilities','facilities','villa_media','villas','users'] as $table) {
            DB::statement("DROP TABLE IF EXISTS `$table`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
