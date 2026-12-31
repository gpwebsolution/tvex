<?php
namespace Database\Seeders;

use App\Models\{ChannelCategory, Role};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrador']);
        foreach (['TV aberta','Notícias','Esportes','Entretenimento','Infantil','Música','Documentários','Cultura'] as $name) {
            ChannelCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
        $this->call(DemoCatalogSeeder::class);
    }
}
