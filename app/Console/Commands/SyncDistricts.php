<?php

namespace App\Console\Commands;

use App\Services\PrayerTimeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Diyanet ilçe listesini config/districts.php dosyasına yazar; yalnızca liste değişince çalıştırılır. */
class SyncDistricts extends Command
{
    private const SOURCE = 'https://ezanvakti.emushaf.net';

    private const TURKEY = 2;

    /** Kaynakta Türkçe harfi eksik ya da kısaltılmış adlar */
    private const NAME_FIXES = [
        'Karaısalı' => 'Karaisalı', 'Suhut' => 'Şuhut', 'Cubuk' => 'Çubuk', 'Kigı' => 'Kiğı', 'Doğubeyazıt' => 'Doğubayazıt',
        'Çeltikci' => 'Çeltikçi', 'Büyük Orhan' => 'Büyükorhan', 'Mustafa Kemalpaşa' => 'Mustafakemalpaşa', 'Cerkeş' => 'Çerkeş',
        'Şarki Karaağaç' => 'Şarkikaraağaç', 'Yenisar Bademli' => 'Yenişarbademli', 'Arnavutkoy' => 'Arnavutköy',
        'Ceşme' => 'Çeşme', 'Seferıhisar' => 'Seferihisar', 'Balıseyh' => 'Balışeyh', 'Celebı' => 'Çelebi', 'Delıce' => 'Delice',
        'Karakecılı' => 'Karakeçili', 'Demırkoy' => 'Demirköy', 'Luleburgaz' => 'Lüleburgaz', 'Pehlıvankoy' => 'Pehlivanköy',
        'Pınarhısar' => 'Pınarhisar', 'Vıze' => 'Vize', 'Cıcekdagı' => 'Çiçekdağı', 'Dargecit' => 'Dargeçit', 'Şırvan' => 'Şirvan',
        'M.ereğlisi' => 'Marmaraereğlisi', 'Esme' => 'Eşme',
    ];

    protected $signature = 'districts:sync';

    protected $description = 'İlçe listesini Diyanet kaynağından yeniler';

    public function handle(PrayerTimeService $prayerTimes): int
    {
        $provinces = Http::timeout(15)->get(self::SOURCE.'/sehirler/'.self::TURKEY)->throw()->json();
        $districts = [];

        foreach ($provinces as $province) {
            $city = $prayerTimes->normalizeCity($province['SehirAdi']);

            if (! $prayerTimes->isValidCity($city)) {
                $this->error("Bilinmeyen il: {$province['SehirAdi']}");

                return self::FAILURE;
            }

            // Kaynak sık isteği geri çevirebiliyor; bekleyip yeniden denenir.
            $rows = Http::timeout(15)->retry(5, fn (int $attempt) => $attempt * 2000)
                ->get(self::SOURCE.'/ilceler/'.$province['SehirID'])->throw()->json();
            $districts[$city] = [];

            foreach ($rows as $row) {
                if ((int) $row['IlceID'] === $prayerTimes->getCityId($city)) {
                    continue; // İl merkezi kendi sayfasında
                }

                $name = $this->cleanName($row['IlceAdi']);
                $districts[$city][Str::slug($name, '-', 'tr')] = ['name' => $name, 'id' => (int) $row['IlceID']];
            }

            ksort($districts[$city]);
        }

        ksort($districts);
        file_put_contents(config_path('districts.php'), $this->export($districts));
        $this->info(count($districts).' il, '.array_sum(array_map(count(...), $districts)).' ilçe yazıldı.');

        return self::SUCCESS;
    }

    private function cleanName(string $name): string
    {
        $name = $this->titleCase(preg_replace('/\s*\(\p{L}\)$/u', '', trim($name))); // "Ovacık (K)"

        return self::NAME_FIXES[$name] ?? $name;
    }

    private function titleCase(string $name): string
    {
        $lower = mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], trim($name)));

        return preg_replace_callback(
            '/(^|[\s(-])(\p{L})/u',
            fn (array $m): string => $m[1].($m[2] === 'i' ? 'İ' : mb_strtoupper($m[2])),
            $lower,
        );
    }

    private function export(array $districts): string
    {
        $php = "<?php\n\n// php artisan districts:sync ile üretilir, elle değiştirmeyin.\nreturn [\n";

        foreach ($districts as $city => $rows) {
            $php .= "    '{$city}' => [\n";

            foreach ($rows as $slug => $row) {
                $php .= "        '{$slug}' => ['name' => ".var_export($row['name'], true).", 'id' => {$row['id']}],\n";
            }

            $php .= "    ],\n";
        }

        return $php."];\n";
    }
}
