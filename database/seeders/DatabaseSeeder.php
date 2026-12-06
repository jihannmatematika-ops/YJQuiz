<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@app.com'],
            [
                'name' => 'Admin Kuis Math',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'avatar_emoji' => '🛡️',
                'school_name' => 'SDN Nusantara 01',
            ]
        );

        $guru = User::updateOrCreate(
            ['email' => 'guru@app.com'],
            [
                'name' => 'Ibu Sari',
                'password' => Hash::make('guru123'),
                'role' => 'guru',
                'avatar_emoji' => '👩‍🏫',
                'school_name' => 'SDN Nusantara 01',
                'class_name' => 'Kelas 5A',
                'nip_or_nis' => '198705122010012004',
                'bio' => 'Wali Kelas 5A - Mengajar Matematika dengan cara menyenangkan.',
            ]
        );

        User::updateOrCreate(
            ['email' => 'siswa@app.com'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('siswa123'),
                'role' => 'siswa',
                'avatar_emoji' => '🎒',
                'school_name' => 'SDN Nusantara 01',
                'class_name' => 'Kelas 5A',
                'nip_or_nis' => '20260501',
                'bio' => 'Suka berhitung dan bermain kuis matematika!',
                'teacher_id' => $guru->id,
            ]
        );

        $quiz = Quiz::firstOrCreate(
            ['title' => 'Petualangan Hitung Kelas 5'],
            [
                'brand_label' => 'MATEMATIKA SD • KELAS 5',
                'badge_label' => 'KUIS INTERAKTIF',
                'subtitle' => '10 soal pilihan ganda • Tanpa waktu • Langsung kelihatan jawabannya',
                'is_active' => true,
            ]
        );

        $questions = [
            [
                'topic' => 'Pecahan',
                'question_text' => 'Pizza dipotong 8 sama besar. Adik makan 3 potong, Kakak makan 2 potong. Berapa bagian yang sudah dimakan?',
                'illustration_svg' => '<svg width="104" height="104" viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="42" fill="#ffd54f" stroke="#540000" stroke-width="4"/>
            <path d="M50,50 L50,8 A42,42 0 0,1 92,50 Z" fill="#c62828"/>
            <path d="M50,50 L92,50 A42,42 0 0,1 50,92 Z" fill="#c62828"/>
            <path d="M50,50 L50,92 A42,42 0 0,1 20,80 Z" fill="#ef6c00"/>
            <line x1="50" y1="8" x2="50" y2="92" stroke="#540000" stroke-width="2.5"/>
            <line x1="8" y1="50" x2="92" y2="50" stroke="#540000" stroke-width="2.5"/>
            <line x1="20" y1="20" x2="80" y2="80" stroke="#540000" stroke-width="2.5"/>
            <line x1="80" y1="20" x2="20" y2="80" stroke="#540000" stroke-width="2.5"/>
        </svg>',
                'options' => ['5/8 bagian', '3/8 bagian', '5/16 bagian', '6/8 bagian'],
                'correct_index' => 0,
            ],
            [
                'topic' => 'Bangun Ruang',
                'question_text' => 'Akuarium kubus panjang sisinya 10 cm. Berapa volume air maksimal di dalamnya?',
                'illustration_svg' => '<svg width="114" height="100" viewBox="0 0 120 106">
            <polygon points="32,32 82,32 82,82 32,82" fill="#4fc3f7" fill-opacity="0.65" stroke="#540000" stroke-width="3.5"/>
            <polygon points="47,17 97,17 82,32 32,32" fill="#81d4fa" stroke="#540000" stroke-width="3.5"/>
            <polygon points="82,32 97,17 97,67 82,82" fill="#29b6f6" stroke="#540000" stroke-width="3.5"/>
            <text x="60" y="99" text-anchor="middle" font-size="13" font-weight="bold" fill="#540000">sisi = 10 cm</text>
        </svg>',
                'options' => ['100 cm³', '300 cm³', '1.000 cm³', '600 cm³'],
                'correct_index' => 2,
            ],
            [
                'topic' => 'Kecepatan',
                'question_text' => 'Kecepatan sepeda Budi 15 km/jam. Jika jarak ke sekolah 30 km, berapa jam waktu tempuhnya?',
                'illustration_svg' => '<svg width="130" height="86" viewBox="0 0 136 88">
            <circle cx="34" cy="64" r="15" fill="none" stroke="#540000" stroke-width="4"/>
            <circle cx="102" cy="64" r="15" fill="none" stroke="#540000" stroke-width="4"/>
            <polyline points="34,64 58,40 88,40 102,64" fill="none" stroke="#ffb300" stroke-width="4"/>
            <line x1="58" y1="40" x2="68" y2="64" stroke="#540000" stroke-width="4"/>
            <text x="68" y="20" text-anchor="middle" font-size="13" font-weight="bold" fill="#540000">15 km/jam</text>
        </svg>',
                'options' => ['1 jam', '2 jam', '3 jam', '45 menit'],
                'correct_index' => 1,
            ],
            [
                'topic' => 'Desimal',
                'question_text' => 'Hasil penjumlahan desimal 2,5 + 1,75 adalah...',
                'illustration_svg' => '<svg width="136" height="72" viewBox="0 0 140 74">
            <rect x="8" y="10" width="124" height="52" rx="15" fill="#540000" stroke="#ffc107" stroke-width="3.5"/>
            <text x="70" y="43" text-anchor="middle" font-size="21" font-weight="bold" fill="#ffd54f">2,5 + 1,75</text>
        </svg>',
                'options' => ['3,25', '4,25', '4,15', '3,80'],
                'correct_index' => 1,
            ],
            [
                'topic' => 'Bangun Ruang',
                'question_text' => 'Balok berukuran panjang 12 cm, lebar 5 cm, dan tinggi 4 cm. Berapa volumenya?',
                'illustration_svg' => '<svg width="130" height="90" viewBox="0 0 136 92">
            <rect x="18" y="26" width="78" height="44" fill="#ffd54f" stroke="#540000" stroke-width="3.5"/>
            <polygon points="18,26 38,12 116,12 96,26" fill="#ffe082" stroke="#540000" stroke-width="3.5"/>
            <polygon points="96,26 116,12 116,56 96,70" fill="#ffb300" stroke="#540000" stroke-width="3.5"/>
            <text x="62" y="86" text-anchor="middle" font-size="12" font-weight="bold" fill="#540000">12 × 5 × 4 cm</text>
        </svg>',
                'options' => ['120 cm³', '200 cm³', '240 cm³', '60 cm³'],
                'correct_index' => 2,
            ],
            [
                'topic' => 'Skala',
                'question_text' => 'Jarak di peta 4 cm dengan skala 1 : 500.000. Berapa jarak sebenarnya?',
                'illustration_svg' => '<svg width="126" height="84" viewBox="0 0 132 86">
            <rect x="14" y="14" width="104" height="58" rx="12" fill="#fffde7" stroke="#540000" stroke-width="3.5"/>
            <circle cx="35" cy="44" r="6" fill="#c62828"/>
            <circle cx="97" cy="44" r="6" fill="#c62828"/>
            <line x1="35" y1="44" x2="97" y2="44" stroke="#540000" stroke-width="2.5" stroke-dasharray="5,5"/>
            <text x="66" y="34" text-anchor="middle" font-size="12" font-weight="bold" fill="#540000">4 cm</text>
        </svg>',
                'options' => ['2 km', '20 km', '200 km', '2.000 km'],
                'correct_index' => 1,
            ],
            [
                'topic' => 'Pecahan',
                'question_text' => 'Bentuk pecahan paling sederhana dari 18/24 adalah...',
                'illustration_svg' => '<svg width="108" height="86" viewBox="0 0 112 88">
            <rect x="21" y="9" width="70" height="70" rx="16" fill="#ffb300" stroke="#540000" stroke-width="3.5"/>
            <text x="56" y="38" text-anchor="middle" font-size="20" font-weight="bold" fill="#540000">18</text>
            <line x1="36" y1="44" x2="76" y2="44" stroke="#540000" stroke-width="3.5"/>
            <text x="56" y="67" text-anchor="middle" font-size="20" font-weight="bold" fill="#540000">24</text>
        </svg>',
                'options' => ['2/3', '3/4', '4/6', '6/8'],
                'correct_index' => 1,
            ],
            [
                'topic' => 'Bangun Datar',
                'question_text' => 'Persegi panjang panjangnya 15 m dan lebarnya 8 m. Berapa kelilingnya?',
                'illustration_svg' => '<svg width="132" height="84" viewBox="0 0 138 86">
            <rect x="22" y="18" width="88" height="48" fill="#ffe082" stroke="#540000" stroke-width="4"/>
            <text x="66" y="14" text-anchor="middle" font-size="12" font-weight="bold" fill="#540000">15 m</text>
            <text x="124" y="47" text-anchor="middle" font-size="12" font-weight="bold" fill="#540000">8 m</text>
        </svg>',
                'options' => ['23 meter', '46 meter', '120 meter', '30 meter'],
                'correct_index' => 1,
            ],
            [
                'topic' => 'Rasio',
                'question_text' => 'Perbandingan kelereng Andi dan Doni 3 : 5. Kelereng Andi 12 butir. Berapa kelereng Doni?',
                'illustration_svg' => '<svg width="126" height="76" viewBox="0 0 132 78">
            <circle cx="35" cy="34" r="13" fill="#c62828"/>
            <circle cx="66" cy="34" r="13" fill="#ffb300"/>
            <circle cx="97" cy="34" r="13" fill="#540000"/>
            <text x="66" y="68" text-anchor="middle" font-size="13" font-weight="bold" fill="#540000">Rasio 3 : 5</text>
        </svg>',
                'options' => ['15 butir', '18 butir', '20 butir', '25 butir'],
                'correct_index' => 2,
            ],
            [
                'topic' => 'Pecahan',
                'question_text' => 'Hasil dari 3/4 × 20 adalah...',
                'illustration_svg' => '<svg width="136" height="72" viewBox="0 0 140 74">
            <rect x="8" y="10" width="124" height="52" rx="15" fill="#540000" stroke="#ffc107" stroke-width="3.5"/>
            <text x="70" y="43" text-anchor="middle" font-size="20" font-weight="bold" fill="#ffd54f">3/4 × 20 = ?</text>
        </svg>',
                'options' => ['12', '15', '16', '18'],
                'correct_index' => 1,
            ],
        ];

        if ($quiz->questions()->count() === 0) {
            foreach ($questions as $index => $item) {
                Question::create([
                    'quiz_id' => $quiz->id,
                    'question_text' => $item['question_text'],
                    'illustration_svg' => $item['illustration_svg'],
                    'options' => $item['options'],
                    'correct_index' => $item['correct_index'],
                    'points' => 10,
                    'topic' => $item['topic'],
                    'sort_order' => $index + 1,
                ]);
            }
        }
    }
}
