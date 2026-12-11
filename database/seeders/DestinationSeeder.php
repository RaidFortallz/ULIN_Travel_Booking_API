<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
             [
                'slug' => 'mount-bromo',
                'name' => 'Mount Bromo',
                'city' => 'Probolinggo',
                'province' => 'East Java',
                'category' => 'mountain',
                'description' => 'An active volcano inside Bromo Tengger Semeru National Park, famous for its sunrise view over a sea of sand and clouds. Visitors usually start before dawn from the Penanjakan viewpoint and then cross the sand sea to the crater rim.',
                'ticket_price' => 35000,
                'rating' => 4.9,
                'reviews_count' => 3200,
                'latitude' => -7.9425,
                'longitude' => 112.9530,
                'facilities' => ['Parking', 'Toilet', 'Local guide', 'Food stalls'],
            ],
            [
                'slug' => 'borobudur-temple',
                'name' => 'Borobudur Temple',
                'city' => 'Magelang',
                'province' => 'Central Java',
                'category' => 'temple',
                'description' => 'The largest Buddhist temple in the world, built in the 9th century and listed as a UNESCO World Heritage Site. Its stepped terraces are decorated with thousands of relief panels and stupas.',
                'ticket_price' => 50000,
                'rating' => 4.9,
                'reviews_count' => 5400,
                'latitude' => -7.6079,
                'longitude' => 110.2038,
                'facilities' => ['Parking', 'Toilet', 'Museum', 'Local guide'],
            ],
            [
                'slug' => 'raja-ampat',
                'name' => 'Raja Ampat',
                'city' => 'Waisai',
                'province' => 'Southwest Papua',
                'category' => 'beach',
                'description' => 'An archipelago of more than a thousand small islands known for some of the richest coral reefs on the planet. A favourite for diving, snorkeling and island hopping.',
                'ticket_price' => 1000000,
                'rating' => 4.9,
                'reviews_count' => 1800,
                'latitude' => -0.2333,
                'longitude' => 130.5167,
                'facilities' => ['Diving', 'Snorkeling', 'Homestay', 'Boat tour'],
            ],
            [
                'slug' => 'komodo-national-park',
                'name' => 'Komodo National Park',
                'city' => 'Labuan Bajo',
                'province' => 'East Nusa Tenggara',
                'category' => 'nature',
                'description' => 'Home of the Komodo dragon, the largest living lizard. The park combines dry savanna islands, pink sand beaches and clear water for snorkeling.',
                'ticket_price' => 150000,
                'rating' => 4.8,
                'reviews_count' => 2600,
                'latitude' => -8.5500,
                'longitude' => 119.4900,
                'facilities' => ['Ranger guide', 'Boat tour', 'Snorkeling', 'Toilet'],
            ],
            [
                'slug' => 'tanah-lot',
                'name' => 'Tanah Lot',
                'city' => 'Tabanan',
                'province' => 'Bali',
                'category' => 'temple',
                'description' => 'A sea temple standing on a rock formation just off the coast of Bali. It is most popular around sunset, when the sky turns orange behind the temple.',
                'ticket_price' => 60000,
                'rating' => 4.7,
                'reviews_count' => 4100,
                'latitude' => -8.6212,
                'longitude' => 115.0868,
                'facilities' => ['Parking', 'Toilet', 'Food stalls', 'Souvenir shops'],
            ],
            [
                'slug' => 'lake-toba',
                'name' => 'Lake Toba',
                'city' => 'Samosir',
                'province' => 'North Sumatra',
                'category' => 'lake',
                'description' => 'The largest volcanic lake in the world, with Samosir Island at its centre. Visitors come for the cool climate, Batak culture and the views over the caldera.',
                'ticket_price' => 20000,
                'rating' => 4.7,
                'reviews_count' => 1900,
                'latitude' => 2.6845,
                'longitude' => 98.8756,
                'facilities' => ['Homestay', 'Boat rental', 'Local guide', 'Food stalls'],
            ],
            [
                'slug' => 'prambanan-temple',
                'name' => 'Prambanan Temple',
                'city' => 'Sleman',
                'province' => 'Yogyakarta',
                'category' => 'temple',
                'description' => 'A 9th century Hindu temple complex dedicated to the Trimurti, with tall spires rising above the plain near Yogyakarta. Also a UNESCO World Heritage Site.',
                'ticket_price' => 50000,
                'rating' => 4.8,
                'reviews_count' => 3800,
                'latitude' => -7.7520,
                'longitude' => 110.4914,
                'facilities' => ['Parking', 'Toilet', 'Museum', 'Local guide'],
            ],
            [
                'slug' => 'kawah-ijen',
                'name' => 'Kawah Ijen',
                'city' => 'Banyuwangi',
                'province' => 'East Java',
                'category' => 'mountain',
                'description' => 'A volcano with an acidic turquoise crater lake and the rare blue fire seen at night from burning sulfuric gas. The trek starts in the early hours of the morning.',
                'ticket_price' => 100000,
                'rating' => 4.8,
                'reviews_count' => 1500,
                'latitude' => -8.0584,
                'longitude' => 114.2420,
                'facilities' => ['Local guide', 'Gas mask rental', 'Toilet', 'Food stalls'],
            ],
            [
                'slug' => 'nusa-penida',
                'name' => 'Nusa Penida',
                'city' => 'Klungkung',
                'province' => 'Bali',
                'category' => 'beach',
                'description' => 'An island southeast of Bali with dramatic limestone cliffs, such as Kelingking Beach, and clear water where manta rays can be seen.',
                'ticket_price' => 25000,
                'rating' => 4.7,
                'reviews_count' => 2200,
                'latitude' => -8.7275,
                'longitude' => 115.5444,
                'facilities' => ['Parking', 'Snorkeling', 'Food stalls', 'Scooter rental'],
            ],
            [
                'slug' => 'mount-rinjani',
                'name' => 'Mount Rinjani',
                'city' => 'East Lombok',
                'province' => 'West Nusa Tenggara',
                'category' => 'mountain',
                'description' => 'The second highest volcano in Indonesia, with a crater lake called Segara Anak inside its caldera. A multi-day trek for experienced hikers.',
                'ticket_price' => 150000,
                'rating' => 4.8,
                'reviews_count' => 1300,
                'latitude' => -8.4112,
                'longitude' => 116.4573,
                'facilities' => ['Porter', 'Local guide', 'Camping', 'Toilet'],
            ],
        ];

        foreach ($items as $item) {
            $slug = $item['slug'];

            $destination = Destination::updateOrCreate(
              ['slug' => $slug],
              $item + ['cover_image' => $this->coverPath($slug), 'is_active' => true]
        );

            $destination->photos()->delete();

            foreach ($this->photoPaths($slug) as $order => $path) {
            $destination->photos()->create([
                'path' => $path,
                'sort_order' => $order,
            ]);
        }

        }
    }

    private function coverPath(string $slug): string
{
    foreach (Destination::IMAGE_EXTENSIONS as $extension) {
        $path = "destinations/{$slug}.{$extension}";

        if (Storage::disk('public')->exists($path)) {
            return $path;
        }
    }

    return "destinations/{$slug}";
}

private function photoPaths(string $slug): array
{
    $pattern = '/^'.preg_quote($slug, '/').'-(\d+)\.(webp|jpe?g|png)$/i';
    $found = [];

    foreach (Storage::disk('public')->files('destinations') as $file) {
        if (preg_match($pattern, basename($file), $matches)) {
            $found[(int) $matches[1]] = $file;
        }
    }

    ksort($found);

    return $found;
}
}
