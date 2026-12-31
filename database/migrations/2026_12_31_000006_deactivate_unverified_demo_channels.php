<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const DEMO_CHANNELS = [
        'canal-demo', 'dw-news', 'dw-espanol', 'nasa-plus', 'dw-deutsch',
        'france-24-english', 'france-24-francais', 'nhk-world-japan', 'bloomberg-tv', 'cna',
        'pluto-tv-acao', 'mtv-pluto-tv', 'pluto-tv-kids', 'pluto-tv-natureza',
        'cbs-sports-golazo-network', 'bein-sports-xtra', 'bein-sports-xtra-espanol',
        'red-bull-tv', 'pga-tour', 'sportsgrid', 'world-poker-tour', 'willow-sports',
        'world-of-freesports', 'swerve-sports',
    ];

    public function up(): void
    {
        $ids = DB::table('channels')->whereIn('slug', self::DEMO_CHANNELS)->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::table('channels')->whereIn('id', $ids)->update([
            'active' => false,
            'status' => 'offline',
            'updated_at' => now(),
        ]);

        DB::table('media_sources')
            ->where('playable_type', 'channel')
            ->whereIn('playable_id', $ids)
            ->update([
                'active' => false,
                'verified_at' => null,
                'verified_by' => null,
                'license' => '',
                'rights_holder' => null,
                'license_type' => null,
                'rights_url' => null,
                'territories' => null,
                'valid_until' => null,
                'auto_disabled' => false,
                'priority' => 0,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Fontes sem prova de autorização não devem ser reativadas automaticamente.
    }
};
